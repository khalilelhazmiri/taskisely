<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Generate a throwaway RSA key pair for the test environment so the suite runs anywhere (CI included).
(static function (): void {
    $dir = dirname(__DIR__).'/var/jwt-test';
    if (is_file($dir.'/private.pem') && is_file($dir.'/public.pem')) {
        return;
    }
    if (!is_dir($dir) && !mkdir($dir, 0o777, true) && !is_dir($dir)) {
        throw new RuntimeException("Cannot create $dir");
    }

    $config = ['private_key_bits' => 2048, 'private_key_type' => \OPENSSL_KEYTYPE_RSA];
    // Windows PHP builds often ship without a default openssl.cnf
    if (false === getenv('OPENSSL_CONF') && is_file($cnf = dirname(\PHP_BINARY).'/extras/ssl/openssl.cnf')) {
        $config['config'] = $cnf;
    }

    $key = openssl_pkey_new($config);
    if (false === $key) {
        throw new RuntimeException('Unable to generate the test JWT key pair: '.openssl_error_string());
    }
    openssl_pkey_export($key, $private, $_SERVER['JWT_PASSPHRASE'] ?? 'test_passphrase', $config);
    file_put_contents($dir.'/private.pem', $private);
    $details = openssl_pkey_get_details($key);
    if (false === $details) {
        throw new RuntimeException('Unable to read the generated test JWT public key.');
    }
    file_put_contents($dir.'/public.pem', $details['key']);
})();
