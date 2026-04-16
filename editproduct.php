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
$product = getProductById($id);

if (!$product) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'] ?? '';
    $harga = $_POST['harga'] ?? 0;
    $deskripsi = $_POST['deskripsi'] ?? '';
    $kategori = $_POST['kategori'] ?? '';
    $stok = $_POST['stok'] ?? 0;
    
    $gambar = $product['gambar'] ?? 'assets/uploads/default.jpg';
    $gambar_thumb = $product['gambar_thumb'] ?? 'assets/uploads/thumbs/default_thumb.jpg';
    
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
        $upload_result = uploadImage($_FILES['gambar'], $gambar);
        if (isset($upload_result['error'])) {
            $error = $upload_result['error'];
        } else {
            $gambar = $upload_result['gambar'];
            $gambar_thumb = $upload_result['gambar_thumb'];
        }
    }
    
    if (empty($nama) || empty($harga)) {
        $error = 'Nama produk dan harga harus diisi!';
    } else {
        $data = [
            'nama' => $nama,
            'harga' => (float)$harga,
            'gambar' => $gambar,
            'gambar_thumb' => $gambar_thumb,
            'deskripsi' => $deskripsi,
            'kategori' => $kategori,
            'stok' => (int)$stok
        ];
        
        if (updateProduct($id, $data)) {
            $_SESSION['success'] = 'Produk berhasil diperbarui!';
            header("Location: dashboard.php");
            exit();
        } else {
            $error = 'Gagal memperbarui produk!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - LensaVista</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Style sama seperti addproduct.php */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #000; color: #fff; min-height: 100vh; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        .card { background: #111; border: 1px solid #222; border-radius: 12px; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #222; }
        .header h1 { font-size: 24px; font-weight: 600; }
        .back-btn { padding: 10px 20px; background: #222; color: #fff; text-decoration: none; border-radius: 8px; }
        .form-group { margin-bottom: 25px; }
        label { display: block; margin-bottom: 10px; color: #ddd; font-size: 14px; font-weight: 600; }
        input, select, textarea { width: 100%; padding: 14px 16px; background: #222; border: 2px solid #333; border-radius: 8px; color: #fff; font-size: 15px; }
        textarea { min-height: 120px; resize: vertical; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 25px; }
        .submit-btn { width: 100%; padding: 16px; background: #4CAF50; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 25px; display: flex; align-items: center; gap: 12px; }
        .alert-error { background: rgba(244, 67, 54, 0.15); border: 1px solid #f44336; color: #f44336; }
        .current-image { margin-top: 15px; text-align: center; }
        .current-image img { width: 150px; height: 150px; object-fit: cover; border-radius: 8px; border: 2px solid #333; }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <h1><i class="fas fa-edit"></i> Edit Produk</h1>
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Nama Produk *</label>
                    <input type="text" name="nama" required 
                           value="<?php echo htmlspecialchars($product['nama']); ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Harga (Rp) *</label>
                        <input type="number" name="harga" required 
                               value="<?php echo $product['harga']; ?>" min="0" step="1000">
                    </div>
                    
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="kategori">
                            <option value="">Pilih Kategori</option>
                            <option value="APS-C Mirrorless" <?php echo $product['kategori'] == 'APS-C Mirrorless' ? 'selected' : ''; ?>>APS-C Mirrorless</option>
                            <option value="Full Frame Mirrorless" <?php echo $product['kategori'] == 'Full Frame Mirrorless' ? 'selected' : ''; ?>>Full Frame Mirrorless</option>
                            <option value="Vlog Camera" <?php echo $product['kategori'] == 'Vlog Camera' ? 'selected' : ''; ?>>Vlog Camera</option>
                            <option value="Cinema Line" <?php echo $product['kategori'] == 'Cinema Line' ? 'selected' : ''; ?>>Cinema Line</option>
                            <option value="Lensa" <?php echo $product['kategori'] == 'Lensa' ? 'selected' : ''; ?>>Lensa</option>
                            <option value="Aksesoris" <?php echo $product['kategori'] == 'Aksesoris' ? 'selected' : ''; ?>>Aksesoris</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Stok Unit</label>
                        <input type="number" name="stok" value="<?php echo $product['stok']; ?>" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label>Gambar Produk</label>
                        <input type="file" name="gambar" accept="image/*">
                        <?php if (!empty($product['gambar'])): ?>
                            <div class="current-image">
                                <img src="<?php echo htmlspecialchars($product['gambar_thumb'] ?? $product['gambar']); ?>" alt="Gambar saat ini">
                                <p style="color: #666; font-size: 12px; margin-top: 5px;">Gambar saat ini</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi Produk</label>
                    <textarea name="deskripsi" rows="5"><?php echo htmlspecialchars($product['deskripsi']); ?></textarea>
                </div>
                
                <button type="submit" class="submit-btn">
                    <i class="fas fa-save"></i> Update Produk
                </button>
            </form>
        </div>
    </div>
</body>
</html>