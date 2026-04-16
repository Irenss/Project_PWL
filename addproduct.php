<?php
session_start();
require_once 'config.php';

// Cek login
if (!isset($_SESSION['admin_login']) || $_SESSION['admin_login'] !== true) {
    header("Location: admin.php");
    exit();
}

$error = '';

// Proses form tambah produk
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $harga = trim($_POST['harga'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $stok = trim($_POST['stok'] ?? 0);
    
    // Handle upload gambar
    $gambar = 'assets/uploads/default.jpg';
    $gambar_thumb = 'assets/uploads/thumbs/default_thumb.jpg';
    
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
        $upload_result = uploadImage($_FILES['gambar']);
        if (isset($upload_result['error'])) {
            $error = $upload_result['error'];
        } else {
            $gambar = $upload_result['gambar'];
            $gambar_thumb = $upload_result['gambar_thumb'];
        }
    }
    
    // Validasi data
    if (empty($nama)) {
        $error = 'Nama produk harus diisi!';
    } else if (!is_numeric($harga) || $harga <= 0) {
        $error = 'Harga harus berupa angka dan lebih dari 0!';
    } else if (!is_numeric($stok) || $stok < 0) {
        $error = 'Stok harus berupa angka positif!';
    }
    
    if (empty($error)) {
        $data = [
            'nama' => $nama,
            'harga' => (float)$harga,
            'gambar' => $gambar,
            'gambar_thumb' => $gambar_thumb,
            'deskripsi' => $deskripsi,
            'kategori' => $kategori,
            'stok' => (int)$stok
        ];
        
        if (addProduct($data)) {
            $_SESSION['success'] = 'Produk berhasil ditambahkan!';
            header("Location: dashboard.php");
            exit();
        } else {
            $error = 'Gagal menambahkan produk! Cek koneksi database.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk - LensaVista</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Style sama seperti file Anda, pertahankan */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #000; color: #fff; min-height: 100vh; }
        .container { max-width: 800px; margin: 50px auto; padding: 20px; }
        .card { background: #111; border: 1px solid #222; border-radius: 10px; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #222; }
        .header h1 { font-size: 24px; font-weight: 600; }
        .back-btn { padding: 10px 20px; background: #222; color: #fff; text-decoration: none; border-radius: 5px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #aaa; font-size: 14px; }
        input, select, textarea { width: 100%; padding: 12px 15px; background: #222; border: 1px solid #333; border-radius: 5px; color: #fff; font-size: 14px; }
        textarea { min-height: 100px; resize: vertical; }
        .btn { padding: 12px 30px; background: #4CAF50; color: #fff; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; font-weight: 600; }
        .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert-error { background: rgba(244, 67, 54, 0.2); border: 1px solid #f44336; color: #f44336; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
        .required::after { content: " *"; color: #f44336; }
        .image-preview { margin-top: 10px; text-align: center; }
        .image-preview img { max-width: 200px; max-height: 200px; border-radius: 5px; border: 1px solid #333; }
        .form-note { color: #666; font-size: 12px; margin-top: 5px; display: block; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <h1><i class="fas fa-plus-circle"></i> Tambah Produk Baru</h1>
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                </a>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" id="productForm">
                <div class="form-group">
                    <label for="nama" class="required">Nama Produk</label>
                    <input type="text" id="nama" name="nama" required 
                           placeholder="Contoh: Sony A6400" 
                           value="<?php echo isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="harga" class="required">Harga (Rp)</label>
                        <input type="number" id="harga" name="harga" required 
                               placeholder="Contoh: 15000000" min="0" step="1000"
                               value="<?php echo isset($_POST['harga']) ? htmlspecialchars($_POST['harga']) : ''; ?>">
                        <span class="form-note">Tanpa titik atau koma</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="kategori">Kategori</label>
                        <select id="kategori" name="kategori">
                            <option value="">Pilih Kategori</option>
                            <option value="APS-C Mirrorless">APS-C Mirrorless</option>
                            <option value="Full Frame Mirrorless">Full Frame Mirrorless</option>
                            <option value="Vlog Camera">Vlog Camera</option>
                            <option value="Cinema Line">Cinema Line</option>
                            <option value="Lensa">Lensa</option>
                            <option value="Aksesoris">Aksesoris</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="stok">Stok Unit</label>
                        <input type="number" id="stok" name="stok" 
                               placeholder="Jumlah stok" min="0" value="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="gambar">Gambar Produk</label>
                        <input type="file" id="gambar" name="gambar" accept="image/*" onchange="previewImage(this)">
                        <div id="imagePreview" class="image-preview"></div>
                        <span class="form-note">Format: JPG, PNG, GIF, WebP (Maks 5MB)</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="deskripsi">Deskripsi Produk</label>
                    <textarea id="deskripsi" name="deskripsi" 
                              placeholder="Deskripsi lengkap produk..."></textarea>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Simpan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.maxWidth = '200px';
                    img.style.maxHeight = '200px';
                    preview.appendChild(img);
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const nama = document.getElementById('nama').value.trim();
            const harga = document.getElementById('harga').value;
            
            if (!nama) {
                e.preventDefault();
                alert('Nama produk harus diisi!');
                return false;
            }
            if (!harga || harga <= 0) {
                e.preventDefault();
                alert('Harga harus lebih dari 0!');
                return false;
            }
            return true;
        });
    </script>
</body>
</html>