<?php

/**
 * Establishes a connection to the PostgreSQL database
 * The database connection is configured through the DATABASE_URL environment variable
 */

$databaseUrl = getenv('DATABASE_URL');

if (!$databaseUrl) {
    throw new RuntimeException(
        'DATABASE_URL environment variable is not set'
    );
}

// Parse the database connection URL
$dbConfig = parse_url($databaseUrl);

if (
    $dbConfig === false ||
    !isset($dbConfig['host'], $dbConfig['user'], $dbConfig['pass'], $dbConfig['path'])
) {
    throw new RuntimeException('Invalid DATABASE_URL configuration');
}

// Extract database connection information
$host = $dbConfig['host'];
$port = $dbConfig['port'] ?? 5432;
$dbname = ltrim($dbConfig['path'], '/');
$username = urldecode($dbConfig['user']);
$password = urldecode($dbConfig['pass']);

// Create the PostgreSQL PDO connection
$dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);

} catch (PDOException $e) {
    // Log the actual error on the server, not to the user
    error_log('Database connection failed: ' . $e->getMessage());

    throw new RuntimeException('Unable to connect to the database.');
}
