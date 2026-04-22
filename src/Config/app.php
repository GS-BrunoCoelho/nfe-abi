<?php

declare(strict_types=1);

return [
    'env'      => $_ENV['APP_ENV'] ?? 'production',
    'debug'    => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'America/Sao_Paulo',

    'sefaz' => [
        'ambiente' => (int) ($_ENV['SEFAZ_AMBIENTE'] ?? 2),
        'timeout'  => (int) ($_ENV['SEFAZ_TIMEOUT'] ?? 30),
    ],

    'certificate' => [
        'path'     => $_ENV['CERT_PATH'] ?? '',
        'password' => $_ENV['CERT_PASSWORD'] ?? '',
    ],

    'nfe_abi' => [
        'versao' => $_ENV['NFE_ABI_VERSAO'] ?? '1.00',
        'namespace' => 'http://www.portalfiscal.inf.br/nfeabi',
    ],
];
