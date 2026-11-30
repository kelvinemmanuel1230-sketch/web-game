<?php

declare(strict_types=1);

/**
 * Plantilla de configuración local.
 * Copia este archivo como config/config.php y completa valores reales.
 * config/config.php NO debe versionarse.
 */
return [
    'app_env' => 'local', // local | production
    'app_debug' => true,
    'base_url' => 'http://localhost:8080',

    'db_host' => 'localhost',
    'db_name' => 'gamesa',
    'db_user' => 'gamesa_web',
    'db_pass' => 'CAMBIA_ESTA_CONTRASENA',
    'db_charset' => 'utf8mb4',
];
