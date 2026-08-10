<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;

/**
 * Database connection singleton using PDO.
 *
 * Centralizes database configuration and provides a single
 * reusable connection instance throughout the application.
 * Uses the Singleton pattern to avoid opening multiple connections.
 */
class Database
{
    private static ?PDO $instance = null;

    // Connection parameters — update these for your environment
    private const HOST = 'localhost';
    private const DB_NAME = 'it_asset_manager';
    private const USERNAME = 'root';
    private const PASSWORD = '';
    private const CHARSET = 'utf8mb4';

    /**
     * Private constructor prevents direct instantiation (Singleton pattern).
     */
    private function __construct()
    {
    }

    /**
     * Returns the PDO connection instance.
     * Creates it on first call, reuses it on subsequent calls.
     *
     * PDO configuration:
     * - ERRMODE_EXCEPTION: throws exceptions on SQL errors instead of silent failures
     * - FETCH_ASSOC: returns associative arrays by default (cleaner than numeric indexes)
     * - EMULATE_PREPARES false: uses real prepared statements for security
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;dbname=%s;charset=%s',
                    self::HOST,
                    self::DB_NAME,
                    self::CHARSET
                );

                self::$instance = new PDO($dsn, self::USERNAME, self::PASSWORD, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                // In production, log the error instead of exposing details
                throw new PDOException('Database connection failed: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }
}
