<?php
/**
 * PDO / PostgreSQL connection settings.
 * Adjust these values to match your local PostgreSQL installation.
 */

const DB_HOST = '127.0.0.1';
const DB_PORT = '5432';
const DB_NAME = 'library';
const DB_USER = 'postgres';
const DB_PASS = 'Palak@123';

/**
 * Returns a shared PDO connection (lazy singleton).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
        }
    }

    return $pdo;
}
