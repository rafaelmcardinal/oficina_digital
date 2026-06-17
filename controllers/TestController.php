<?php

require_once __DIR__ . '/../policies/Gate.php';
require_once __DIR__ . '/../policies/Auth.php';
require_once __DIR__ . '/../view/Redirect.php';

abstract class BaseController
{
    // -----------------------
    // Detecção de AJAX
    // -----------------------
    protected static function isAjaxRequest(): bool
    {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            return true;
        }

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (strpos($accept, 'application/json') !== false) {
            return true;
        }

        if (isset($_REQUEST['format']) && strtolower($_REQUEST['format']) === 'json') {
            return true;
        }

        return false;
    }

    // -----------------------
    // JSON helpers (internos)
    // -----------------------
    protected static function jsonResponse(mixed $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected static function jsonSuccess(mixed $data = [], int $status = 200): void
    {
        self::jsonResponse(['success' => true, 'data' => $data], $status);
    }

    protected static function jsonError(string $message, int $status = 400, array $meta = []): void
    {
        $payload = ['success' => false, 'error' => $message];
        if (!empty($meta)) $payload['meta'] = $meta;
        self::jsonResponse($payload, $status);
    }

    // -----------------------
    // Redirect helpers (internos)
    // -----------------------
    protected static function redirect(string $url, ?string $messageCode = null, array $params = [], string $type = 'info'): void
    {
        Redirect::to($url, $messageCode, $params, $type);
    }

    protected static function redirectBack(?string $messageCode = null, array $params = [], string $type = 'info'): void
    {
        Redirect::back($messageCode, $params, $type);
    }

    // -----------------------
    // API genérica híbrida
    // -----------------------

    /**
     * Responder sucesso de forma genérica:
     * - se AJAX retorna JSON { success:true, data: ... }
     * - senão faz Redirect com flash (ou volta atrás)
     */
    protected static function respondSuccess(array $data = [], ?string $redirectUrl = null, ?string $messageCode = null, array $messageParams = [], string $messageType = 'info'): void
    {
        if (self::isAjaxRequest()) {
            self::jsonSuccess($data, 200);
        } else {
            if ($redirectUrl) {
                self::redirect($redirectUrl, $messageCode, $messageParams, $messageType);
            } else {
                self::redirectBack($messageCode, $messageParams, $messageType);
            }
        }
    }

    /**
     * Responder erro de forma genérica:
     * - se AJAX retorna JSON { success:false, error: 'code' }
     * - senão faz Redirect com flash de erro (ou volta atrás)
     */
    protected static function respondError(string $errorCode, ?string $redirectUrl = null, ?string $messageCode = null, array $messageParams = [], string $messageType = 'error', int $httpStatus = 400): void
    {
        if (self::isAjaxRequest()) {
            self::jsonError($errorCode, $httpStatus);
        } else {
            if ($redirectUrl) {
                self::redirect($redirectUrl, $messageCode, $messageParams, $messageType);
            } else {
                self::redirectBack($messageCode, $messageParams, $messageType);
            }
        }
    }

    // -----------------------
    // Autenticação / Autorização (AGORA híbridas e GENÉRICAS)
    // -----------------------

    /**
     * Exige autenticação:
     * - se AJAX: devolve JSON 401
     * - senão: redireciona para /login com flash
     */
    protected static function requireAuth(): void
    {
        if (!Auth::check()) {
            if (self::isAjaxRequest()) {
                self::jsonError('unauthenticated', 401);
            } else {
                Redirect::to('/login','auth.required',[],'error');
            }
        }
    }

    /**
     * Autorizar uma ação sobre um recurso:
     * - se AJAX: devolve JSON 403
     * - senão: redireciona (comportamento anterior)
     */
    protected static function authorize(string $ability, $resource, string $msg = 'auth.not_authorized'): void
    {
        if (!Gate::allows($ability, $resource)) {
            if (self::isAjaxRequest()) {
                self::jsonError('forbidden', 403);
            } else {
                Redirect::to('/login', $msg, [], 'warning');
            }
        }
    }
}