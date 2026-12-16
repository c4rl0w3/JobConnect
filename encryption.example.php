<?php
// Copy this file to config/encryption.php and set your own keys.
// config/encryption.php is listed in .gitignore. Never commit it.
// Generate each key with:  php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
// Do not change the keys after records are encrypted, unless you re-encrypt them first.
define('ENCRYPTION_KEY_BASE64', 'REPLACE_WITH_32_BYTE_BASE64_KEY');
define('HASH_KEY_BASE64', 'REPLACE_WITH_ANOTHER_32_BYTE_BASE64_KEY');
