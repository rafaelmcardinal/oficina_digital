<?php
/**
 * Class PageRenderer
 *
 * Renders a full page layout with sidebar, main content, and responsive behavior.
 * Automatically determines the route (like /profile) based on the file name,
 * or allows manual override via options['path'].
 *
 * Example:
 * --------
 * echo PageRenderer::render('Profile', '<h1>My Profile</h1>');
 */

class PageRenderer
{
    public static function render(string $title, string $content, ?array $options = null): string
    {
        $options ??= [];

        $css = $options['css'] ?? '';
        $js  = $options['js'] ?? null;
        $sidebarPath = $options['sidebar'] ?? __DIR__ . '/includes/sidebar.php';

        $path = $options['path'] ?? self::determinePath();

        // --- Buttons support ---
        $buttonsHtml = self::renderButtons($options['buttons'] ?? []);

        ob_start();
        include $sidebarPath;
        $sidebar = ob_get_clean();
        // Flash (Bootstrap Toast)
        $flashToast = self::renderFlashToast();
        $jsTag = $js ? "<script src=\"{$js}\"></script>" : '';

        return <<<HTML
        <!doctype html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <title>Oficina Digital</title>
            <meta name="viewport" content="width=device-width,initial-scale=1">
            <link rel="stylesheet" href="{$css}">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@latest/css/materialdesignicons.min.css">
        </head>
        <body data-path="{$path}">
          
            <div class="layout">
                {$sidebar}
                  {$flashToast}
                <br><br>
                <div class="main-content" id="mainContent">
                    <h2>{$title}</h2>
                    {$buttonsHtml}
                    {$content}
                </div>
            </div>

            <script>
                const sidebar = document.getElementById('appSidebar');
                const main = document.getElementById('mainContent');
                const toggle = document.getElementById('sidebarToggle');

                toggle?.addEventListener('click', () => {
                    if (window.innerWidth <= 768) {
                        sidebar.classList.toggle('show');
                    } else {
                        sidebar.classList.toggle('show');
                        main.classList.toggle('shifted');
                    }
                });
            </script>
            <script>
            document.addEventListener('DOMContentLoaded', function () {
                const toastEl = document.querySelector('.toast');
                if (toastEl) {
                    const t = new bootstrap.Toast(toastEl);
                    t.show();
                }
            });
            </script>
            {$jsTag}
        </body>
        </html>
        HTML;
    }
 private static function renderFlashToast(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['flash'])) {
            return '';
        }

        $msg = $_SESSION['flash']['message'];
        $type = $_SESSION['flash']['type'] ?? 'info';

        unset($_SESSION['flash']);

        // Bootstrap contextual classes
        $bg = match ($type) {
            'success' => 'bg-success text-white',
            'error' => 'bg-danger text-white',
            'warning' => 'bg-warning',
            default => 'bg-info text-white'
        };

        return '
            <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:2000;">
                <div class="toast align-items-center '.$bg.' border-0 w-100 w-sm-auto " 
                    role="alert" aria-live="assertive" aria-atomic="true"
                    data-bs-autohide="true"  data-bs-delay="3000">
                    <div class="d-flex">
                        <div class="toast-body">
                            '.$msg.'
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto p-3" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            </div>

            <style>
            @media (max-width: 576px) {
                .toast-container {
                    top: auto !important;
                    bottom: 0 !important;
                    left: 50% !important;
                    transform: translateX(-50%);
                    width: 100%;
                    padding: 1rem;
                }
            }
            </style>
            ';

    }
    private static function renderButtons(array $buttons): string
    {
        if (empty($buttons)) {
            return '';
        }

        $html = '<div class="page-buttons" style="margin-bottom:15px; display:flex; gap:10px;">';

        foreach ($buttons as $btn) {
            $label = htmlspecialchars($btn['label'] ?? 'Button');
            $url   = $btn['url'] ?? '#';
            $class = $btn['class'] ?? 'btn';

            $html .= "<a href='" . htmlspecialchars((string)$url, ENT_QUOTES, 'UTF-8') . "' class=\"{$class}\">{$label}</a>";
        }

        $html .= '</div>';

        return $html;
    }

    private static function determinePath(): string
    {
        $script = basename($_SERVER['SCRIPT_NAME'], '.php');
        return '/' . ($script === 'index' ? '' : $script);
    }
}

