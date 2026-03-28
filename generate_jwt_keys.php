<?php
// generate_jwt_keys.php
// run with: php generate_jwt_keys.php

$passphrase = getenv('JWT_PASSPHRASE') ?: 'change_me';
$dir = __DIR__ . '/config/jwt';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$config = [
    'digest_alg' => 'sha256',
    'private_key_bits' => 4096,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
];

$res = openssl_pkey_new($config);
if ($res === false) {
    echo "Failed to generate key pair: " . openssl_error_string() . "\n";
    exit(1);
}

// export private key
if (!openssl_pkey_export($res, $privKey, $passphrase)) {
    echo "Failed to export private key\n";
    exit(1);
}

$pubKey = openssl_pkey_get_details($res);
if ($pubKey === false) {
    echo "Failed to get public key details\n";
    exit(1);
}

file_put_contents($dir . '/private.pem', $privKey);
file_put_contents($dir . '/public.pem', $pubKey['key']);

echo "JWT key pair generated under $dir\n";
echo "Passphrase: $passphrase\n";
?>