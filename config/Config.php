<?php
/**
 * Class Config
 *
 * Global configuration loader for the application.
 * Loads environment-specific configuration files (e.g., database.dev.php)
 * and merges them with base config files automatically.
 */
class Config
{
    /** @var array<string, mixed> $config Loaded configuration values */
    private static array $config = [];

    /**
     * Initialize and load all configuration files.
     *
     * Loads `config/app.php` first, determines the environment,
     * and then loads environment-specific configurations such as
     * `config/database.dev.php` or `config/database.prod.php`.
     *
     * @throws Exception If the base app configuration is missing
     */
    public static function load(): void
    {
        $appConfigPath = __DIR__ . '/app.php';
        if (!file_exists($appConfigPath)) {
            throw new Exception("Missing config file: {$appConfigPath}");
        }

        $app = require $appConfigPath;
        self::$config['app'] = $app;

        $env = $app['env'] ?? 'prod';
        $dbConfigPath = __DIR__ . "/database.{$env}.php";

        // Fallback to generic database.php if env-specific one doesn’t exist
        if (!file_exists($dbConfigPath)) {
            $dbConfigPath = __DIR__ . '/database.php';
        }

        if (!file_exists($dbConfigPath)) {
            throw new Exception("Missing database config file for environment: {$env}");
        }

        self::$config['database'] = require $dbConfigPath;

        // Set global PHP settings
        if (isset($app['timezone'])) {
            date_default_timezone_set($app['timezone']);
        }

        if ($app['debug'] ?? false) {
            ini_set('display_errors', '1');
            error_reporting(E_ALL);
        } else {
            ini_set('display_errors', '0');
            error_reporting(0);
        }
    }

    /**
     * Retrieve a configuration value.
     *
     * Example:
     * ```php
     * Config::get('app.env');
     * Config::get('database.host');
     * ```
     *
     * @param string $key Dot-notated key (e.g., "database.host")
     * @param mixed|null $default Default value if not found
     * @return mixed|null
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $keys = explode('.', $key);
        $value = self::$config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }
}