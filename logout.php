<?php
session_start();

// Hapus semua session
session_unset();
session_destroy();

// HAPUS COOKIE REMEMBER ME UNTUK ADMIN
if (isset($_COOKIE['admin_remember_token'])) {
    setcookie('admin_remember_token', '', time() - 3600, '/');
}
if (isset($_COOKIE['admin_username'])) {
    setcookie('admin_username', '', time() - 3600, '/');
}

header("Location: admin.php");
exit();
?>