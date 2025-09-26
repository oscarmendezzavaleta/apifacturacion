<?php

if (!function_exists('get_pdo')) {
function get_pdo(): PDO {
    $host = getenv('DB_HOST') ?: 'KAYL';
    $db = getenv('DB_NAME') ?: 'snet';
    $user = getenv('DB_USER') ?: 'sa';
    $pass = getenv('DB_PASS') ?: '123';
    $encrypt = getenv('DB_ENCRYPT') ?: 'no'; // yes|no
    $trustCert = getenv('DB_TRUST_CERT') ?: 'yes'; // yes|no

    $connectionOptions = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    $dsn = "sqlsrv:Server={$host};Database={$db}";

    // Opcionales: cifrado en tránsito
    if (strtolower($encrypt) === 'yes') {
        $dsn .= ';Encrypt=true';
        if (strtolower($trustCert) === 'yes') {
            $dsn .= ';TrustServerCertificate=true';
        }
    }

    return new PDO($dsn, $user, $pass, $connectionOptions);
}
}

