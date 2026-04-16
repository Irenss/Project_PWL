<?php
// Jalankan file ini sekali untuk generate password hash
// Simpan hasil hash ke database

$passwords = [
    'admin' => 'admin123',
    'superadmin' => 'super123',
    'lensavista' => 'lensa2024'
];

echo "<h2>Password Hashes for Database</h2>";
echo "<pre>";
foreach ($passwords as $username => $password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "Username: $username\n";
    echo "Password: $password\n";
    echo "Hash: $hash\n";
    echo "UPDATE admin_users SET password = '$hash' WHERE username = '$username';\n";
    echo "----------------------------------------\n";
}
echo "</pre>";
?>