// Crie o arquivo: config/pagseguro.php

<?php

return [
    'environment' => env('PAGSEGURO_ENVIRONMENT', 'sandbox'),
    'token' => env('PAGSEGURO_ENVIRONMENT', 'sandbox') == 'sandbox'
        ? env('PAGSEGURO_SANDBOX_TOKEN')
        : env('PAGSEGURO_PRODUCTION_TOKEN'),
    'url' => env('PAGSEGURO_ENVIRONMENT', 'sandbox') == 'sandbox'
        ? env('PAGSEGURO_SANDBOX_URL')
        : env('PAGSEGURO_PRODUCTION_URL'),
];
