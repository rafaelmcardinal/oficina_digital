<?php

class Redirect
{
    public static function to(string $url, ?string $messageCode = null, array $params = [], string $type = 'info'): void
    {
        if ($messageCode !== null) {
            self::flashFromCode($messageCode, $params, $type);
        }

        header("Location: {$url}", true);
        exit();
    }

    public static function back(?string $messageCode = null, array $params = [], string $type = 'info'): void
    {
        if ($messageCode !== null) {
            self::flashFromCode($messageCode, $params, $type);
        }

        $previous = $_SERVER['HTTP_REFERER'] ?? '/';
        header("Location: {$previous}", true, 302);
        exit();
    }

    public static function withParams(string $url, array $urlParams, ?string $messageCode = null, array $params = [], string $type = 'info'): void
    {
        if ($messageCode !== null) {
            self::flashFromCode($messageCode, $params, $type);
        }

        $query = http_build_query($urlParams);
        header("Location: {$url}?{$query}", true, 302);
        exit();
    }


    /**
     * Load message from config, replace placeholders, save flash
     */
    private static function flashFromCode(string $code, array $params, string $type): void
    {
        $message = self::resolveMessage($code, $params);
        self::flash($message, $type);
    }


    /**
     * Reads message from /config/messages.php and replaces placeholders
     */
    private static function resolveMessage(string $code, array $params): string
    {
        $file = __DIR__ . '/../config/messages.php';

        if (!file_exists($file)) {
            return "Message file not found.";
        }

        $messages = require $file;

        if (!array_key_exists($code, $messages)) {
            return "Unknown message code: {$code}";
        }

        $message = $messages[$code];

        // Replace :placeholders with param values
        foreach ($params as $key => $value) {
            $message = str_replace(':' . $key, $value, $message);
        }

        return $message;
    }


    /**
     * Stores flash message in session
     */
    private static function flash(string $message, string $type): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['flash'] = [
            'message' => $message,
            'type'    => $type,
        ];
    }
}
