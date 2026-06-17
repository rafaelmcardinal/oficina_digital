<?php
require_once __DIR__ . '/DBTransaction.php';
require_once __DIR__ . '/../config/Config.php';

/**
 * Class DatabaseFactory
 *
 * Provides a centralized way to create and manage database transactions.
 *
 * This factory ensures there is only one active DBTransaction instance
 * (a singleton) reused across repositories during a single request.
 *
 * It loads database configuration details from `/config/database.php`,
 * allowing credentials and connection settings to be managed in one place.
 */
class DatabaseFactory
{
    /** 
     * @var DBTransaction|null $transaction Cached singleton instance of DBTransaction 
     */
    private static ?DBTransaction $transaction = null;

    /**
     * Returns a shared instance of DBTransaction.
     *
     * This method reads database credentials from `config/database.php`,
     * validates required keys, and then creates (or reuses) a DBTransaction object.
     *
     * Usage example:
     * ```php
     * $transaction = DatabaseFactory::getTransaction();
     * ```
     *
     * @return DBTransaction The shared DBTransaction instance
     * @throws Exception If the configuration file is missing or invalid
     */
   public static function getTransaction(): DBTransaction
    {
        if (self::$transaction === null) {

            Config::load(); // ensure config is loaded
            $host = Config::get('database.host');
            $user = Config::get('database.user');
            $pass = Config::get('database.pass');
            $name = Config::get('database.name');

            self::$transaction = new DBTransaction($host, $user, $pass, $name);
        }

        return self::$transaction;
    }
}
