<?php
/**
 * SmartSale AI — генератор хешей паролей для seed.sql
 * Запускать ОДИН РАЗ: http://localhost/smartsale/database/generate_passwords.php
 * После получения хешей — удали этот файл!
 */

$accounts = [
    'admin@smartsale.kz'   => 'admin123',
    'aigerkm@example.kz'   => 'customer1',
    'nurlan@example.kz'    => 'customer1',
    'daniya@example.kz'    => 'customer1',
];

echo '<pre style="font-family:monospace; font-size:14px; padding:20px;">';
echo "=== SmartSale AI — Хеши паролей для seed.sql ===\n\n";

foreach ($accounts as $email => $password) {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    echo "Email   : {$email}\n";
    echo "Пароль  : {$password}\n";
    echo "Хеш     : {$hash}\n";
    echo str_repeat('-', 80) . "\n";
}

echo "\n⚠️  УДАЛИ ЭТОТ ФАЙЛ ПОСЛЕ ИСПОЛЬЗОВАНИЯ!\n";
echo "</pre>";
