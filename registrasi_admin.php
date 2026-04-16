<?php
// File: admin/registrasi_admin.php
// Jalankan file ini sekali untuk membuat akun admin baru

require_once 'config.php';

echo "<h1>🔐 Registrasi Akun Admin</h1>";
echo "<hr>";

$conn = getConnection();

// Data admin yang akan dibuat
$admin_data = [
    [
        'username' => 'admin',
        'password' => 'admin123',
        'nama' => 'Administrator Utama',
        'email' => 'admin@lensavista.com',
        'level' => 'superadmin'
    ],
    [
        'username' => 'superadmin',
        'password' => 'super123',
        'nama' => 'Super Administrator',
        'email' => 'superadmin@lensavista.com',
        'level' => 'superadmin'
    ],
    [
        'username' => 'lensavista',
        'password' => 'lensa2024',
        'nama' => 'LensaVista Admin',
        'email' => 'lensavista@lensavista.com',
        'level' => 'admin'
    ],
    // Tambahan akun untuk jaga-jaga
    [
        'username' => 'root',
        'password' => 'root123',
        'nama' => 'Root Administrator',
        'email' => 'root@lensavista.com',
        'level' => 'superadmin'
    ],
    [
        'username' => 'admin2',
        'password' => 'password123',
        'nama' => 'Admin Kedua',
        'email' => 'admin2@lensavista.com',
        'level' => 'admin'
    ]
];

// Hapus tabel dan buat ulang (untuk bersih-bersih)
$conn->query("DROP TABLE IF EXISTS admin_users");

// Buat tabel baru
$create_table = "CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `nama` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `level` ENUM('superadmin', 'admin') DEFAULT 'admin',
    `remember_token` VARCHAR(255),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($create_table)) {
    echo "<p style='color:green'>✓ Tabel admin_users berhasil dibuat</p>";
} else {
    echo "<p style='color:red'>✗ Gagal membuat tabel: " . $conn->error . "</p>";
}

// Insert data admin
echo "<h2>Data Admin yang Dibuat:</h2>";
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
echo "<tr style='background:#333;'>
        <th>Username</th>
        <th>Password</th>
        <th>Nama</th>
        <th>Level</th>
        <th>Status</th>
       </tr>";

foreach ($admin_data as $admin) {
    // Buat hash password
    $hashed_password = password_hash($admin['password'], PASSWORD_DEFAULT);
    $token = $admin['username'] . '_token_' . date('Ymd');
    
    // Cek apakah username sudah ada
    $check = $conn->query("SELECT id FROM admin_users WHERE username = '{$admin['username']}'");
    
    if ($check->num_rows == 0) {
        $sql = "INSERT INTO admin_users (username, password, nama, email, level, remember_token) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssss", 
            $admin['username'], 
            $hashed_password, 
            $admin['nama'], 
            $admin['email'], 
            $admin['level'], 
            $token
        );
        
        if ($stmt->execute()) {
            $status = "<span style='color:green'>✓ Berhasil</span>";
        } else {
            $status = "<span style='color:red'>✗ Gagal: " . $stmt->error . "</span>";
        }
        $stmt->close();
    } else {
        // Update password yang benar
        $update = $conn->prepare("UPDATE admin_users SET password = ? WHERE username = ?");
        $update->bind_param("ss", $hashed_password, $admin['username']);
        if ($update->execute()) {
            $status = "<span style='color:orange'>✓ Diupdate</span>";
        } else {
            $status = "<span style='color:orange'>⚠ Sudah ada</span>";
        }
        $update->close();
    }
    
    echo "<tr>";
    echo "<td><strong>{$admin['username']}</strong></td>";
    echo "<td><code>{$admin['password']}</code></td>";
    echo "<td>{$admin['nama']}</td>";
    echo "<td>{$admin['level']}</td>";
    echo "<td>{$status}</td>";
    echo "</tr>";
}
echo "</table>";

// Tampilkan hash untuk referensi
echo "<h2>📝 Informasi Login:</h2>";
echo "<ul>";
echo "<li><strong>URL Login:</strong> http://localhost/project-uas/admin/admin.php</li>";
echo "<li><strong>Username & Password yang bisa digunakan:</strong></li>";
echo "<ul>";
foreach ($admin_data as $admin) {
    echo "<li><strong>{$admin['username']}</strong> : <code>{$admin['password']}</code></li>";
}
echo "</ul>";
echo "</ul>";

// Test verifikasi
echo "<h2>🔍 Test Verifikasi Password:</h2>";
$test = $conn->query("SELECT username, password FROM admin_users LIMIT 1");
if ($test->num_rows > 0) {
    $row = $test->fetch_assoc();
    echo "Test verifikasi untuk username '{$row['username']}':<br>";
    
    // Cari password asli dari array
    $original_pass = "";
    foreach ($admin_data as $ad) {
        if ($ad['username'] == $row['username']) {
            $original_pass = $ad['password'];
            break;
        }
    }
    
    if ($original_pass && password_verify($original_pass, $row['password'])) {
        echo "<span style='color:green'>✓ Verifikasi BERHASIL! Password '{$original_pass}' cocok dengan hash di database.</span>";
    } else {
        echo "<span style='color:red'>✗ Verifikasi GAGAL!</span>";
    }
}

$conn->close();

echo "<hr>";
echo "<a href='admin.php' style='display:inline-block;padding:10px 20px;background:#4CAF50;color:white;text-decoration:none;border-radius:5px;'>→ Login ke Admin Panel ←</a>";
echo "<br><br>";
echo "<p style='color:orange;'>⚠️ Setelah berhasil login, hapus file <strong>registrasi_admin.php</strong> untuk keamanan!</p>";
?>