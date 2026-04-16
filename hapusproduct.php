<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_login']) || $_SESSION['admin_login'] !== true) {
    header("Location: admin.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$id = $_GET['id'];

if (deleteProduct($id)) {
    $_SESSION['success'] = 'Produk berhasil dihapus!';
} else {
    $_SESSION['error'] = 'Gagal menghapus produk!';
}

header("Location: dashboard.php");
exit();
?>