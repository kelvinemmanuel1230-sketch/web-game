<?php

declare(strict_types=1);

function app_config(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }

    $path = dirname(__DIR__) . '/config/config.php';
    if (!is_file($path)) {
        http_response_code(500);
        exit('Falta config/config.php. Copia config/config.example.php y completa las credenciales.');
    }

    $loaded = require $path;
    if (!is_array($loaded)) {
        http_response_code(500);
        exit('config/config.php inválido.');
    }

    $defaults = [
        'app_env' => 'local',
        'app_debug' => false,
        'base_url' => '',
        'db_host' => 'localhost',
        'db_name' => '',
        'db_user' => '',
        'db_pass' => '',
        'db_charset' => 'utf8mb4',
    ];

    $config = array_merge($defaults, $loaded);
    return $config;
}

function is_local_env(): bool
{
    return app_config()['app_env'] === 'local';
}
