<?php
// config.php - Konfigurasi Database dengan fitur lengkap

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'project-pwl');

// Folder upload
define('UPLOAD_DIR', 'assets/uploads/');
define('THUMB_DIR', 'assets/uploads/thumbs/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('THUMB_WIDTH', 150);
define('THUMB_HEIGHT', 150);

/**
 * Membuat koneksi ke database
 */
function getConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (Exception $e) {
        error_log("Database error: " . $e->getMessage());
        die("Database error. Please check your configuration.");
    }
}

/**
 * Membuat thumbnail dari gambar
 */
function createThumbnail($source, $destination, $width, $height) {
    if (!file_exists($source)) return false;
    
    list($orig_width, $orig_height, $type) = getimagesize($source);
    
    // Hitung rasio
    $ratio_orig = $orig_width / $orig_height;
    if ($width / $height > $ratio_orig) {
        $width = $height * $ratio_orig;
    } else {
        $height = $width / $ratio_orig;
    }
    
    // Buat image resource berdasarkan tipe
    switch ($type) {
        case IMAGETYPE_JPEG:
            $src = imagecreatefromjpeg($source);
            break;
        case IMAGETYPE_PNG:
            $src = imagecreatefrompng($source);
            break;
        case IMAGETYPE_GIF:
            $src = imagecreatefromgif($source);
            break;
        case IMAGETYPE_WEBP:
            $src = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }
    
    // Buat gambar thumbnail
    $dst = imagecreatetruecolor($width, $height);
    
    // Preserve transparansi untuk PNG
    if ($type == IMAGETYPE_PNG) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $width, $height, $transparent);
    }
    
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $width, $height, $orig_width, $orig_height);
    
    // Simpan thumbnail
    switch ($type) {
        case IMAGETYPE_JPEG:
            imagejpeg($dst, $destination, 85);
            break;
        case IMAGETYPE_PNG:
            imagepng($dst, $destination, 8);
            break;
        case IMAGETYPE_GIF:
            imagegif($dst, $destination);
            break;
        case IMAGETYPE_WEBP:
            imagewebp($dst, $destination, 85);
            break;
    }
    
    imagedestroy($src);
    imagedestroy($dst);
    
    return true;
}

/**
 * Upload gambar dan buat thumbnail
 */
function uploadImage($file, $existing_image = '') {
    // Buat folder jika belum ada
    if (!file_exists(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0777, true);
    }
    if (!file_exists(THUMB_DIR)) {
        mkdir(THUMB_DIR, 0777, true);
    }
    
    // Hapus gambar lama jika bukan default
    if ($existing_image && !str_contains($existing_image, 'default.jpg')) {
        if (file_exists($existing_image)) {
            @unlink($existing_image);
        }
        $old_thumb = str_replace(UPLOAD_DIR, THUMB_DIR, $existing_image);
        if (file_exists($old_thumb)) {
            @unlink($old_thumb);
        }
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $new_filename = uniqid() . '_' . date('Ymd_His') . '.' . $file_extension;
    $target_file = UPLOAD_DIR . $new_filename;
    $thumb_file = THUMB_DIR . $new_filename;
    
    // Validasi file
    if (!in_array($file_extension, ALLOWED_TYPES)) {
        return ['error' => 'Format gambar tidak didukung! Hanya JPG, PNG, GIF, WebP'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['error' => 'Ukuran gambar terlalu besar (maks 5MB)!'];
    }
    
    // Upload file asli
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        // Buat thumbnail
        createThumbnail($target_file, $thumb_file, THUMB_WIDTH, THUMB_HEIGHT);
        return ['success' => true, 'gambar' => $target_file, 'gambar_thumb' => $thumb_file];
    }
    
    return ['error' => 'Gagal mengupload gambar!'];
}

// ========== FUNGSI PRODUK ==========

function getAllProducts() {
    $conn = getConnection();
    $sql = "SELECT * FROM products ORDER BY id DESC";
    $result = $conn->query($sql);
    $products = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
    $conn->close();
    return $products;
}

function getProductById($id) {
    $conn = getConnection();
    $sql = "SELECT * FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $product;
}

function addProduct($data) {
    $conn = getConnection();
    
    $sql = "INSERT INTO products (nama, harga, gambar, gambar_thumb, deskripsi, kategori, stok) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        $conn->close();
        return false;
    }
    
    $stmt->bind_param("sdssssi", 
        $data['nama'],
        $data['harga'],
        $data['gambar'],
        $data['gambar_thumb'],
        $data['deskripsi'],
        $data['kategori'],
        $data['stok']
    );
    
    $result = $stmt->execute();
    
    if (!$result) {
        error_log("Execute failed: " . $stmt->error);
    }
    
    $stmt->close();
    $conn->close();
    return $result;
}

function updateProduct($id, $data) {
    $conn = getConnection();
    
    $sql = "UPDATE products SET 
            nama = ?, 
            harga = ?, 
            gambar = ?, 
            gambar_thumb = ?,
            deskripsi = ?, 
            kategori = ?, 
            stok = ? 
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        $conn->close();
        return false;
    }
    
    $stmt->bind_param("sdssssii",
        $data['nama'],
        $data['harga'],
        $data['gambar'],
        $data['gambar_thumb'],
        $data['deskripsi'],
        $data['kategori'],
        $data['stok'],
        $id
    );
    
    $result = $stmt->execute();
    
    if (!$result) {
        error_log("Update failed: " . $stmt->error);
    }
    
    $stmt->close();
    $conn->close();
    return $result;
}

function deleteProduct($id) {
    // Ambil data produk untuk hapus gambar
    $product = getProductById($id);
    if ($product) {
        if ($product['gambar'] && !str_contains($product['gambar'], 'default.jpg')) {
            if (file_exists($product['gambar'])) {
                @unlink($product['gambar']);
            }
            if ($product['gambar_thumb'] && file_exists($product['gambar_thumb'])) {
                @unlink($product['gambar_thumb']);
            }
        }
    }
    
    $conn = getConnection();
    $sql = "DELETE FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $result = $stmt->execute();
    
    $stmt->close();
    $conn->close();
    return $result;
}

// ========== FUNGSI AUTENTIKASI ADMIN ==========

function verifyAdminLogin($username, $password) {
    $conn = getConnection();
    
    $sql = "SELECT * FROM admin_users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($admin = $result->fetch_assoc()) {
        if (password_verify($password, $admin['password'])) {
            $stmt->close();
            $conn->close();
            return $admin;
        }
    }
    
    $stmt->close();
    $conn->close();
    return false;
}

function setAdminRememberToken($username, $token) {
    $conn = getConnection();
    $sql = "UPDATE admin_users SET remember_token = ? WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $token, $username);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

function getAdminByRememberToken($token, $username) {
    $conn = getConnection();
    $sql = "SELECT * FROM admin_users WHERE username = ? AND remember_token = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $admin;
}

// ========== FUNGSI STATISTIK DASHBOARD ==========

function getTotalProducts() {
    $conn = getConnection();
    $result = $conn->query("SELECT COUNT(*) as total FROM products");
    $total = $result->fetch_assoc()['total'];
    $conn->close();
    return $total;
}

function getTotalStock() {
    $conn = getConnection();
    $result = $conn->query("SELECT SUM(stok) as total FROM products");
    $total = $result->fetch_assoc()['total'] ?? 0;
    $conn->close();
    return $total;
}

function getTotalTerjual() {
    $conn = getConnection();
    $result = $conn->query("SELECT SUM(terjual) as total FROM products");
    $total = $result->fetch_assoc()['total'] ?? 0;
    $conn->close();
    return $total;
}

function getLowStockProducts($threshold = 5) {
    $conn = getConnection();
    $sql = "SELECT * FROM products WHERE stok <= ? ORDER BY stok ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $threshold);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    $stmt->close();
    $conn->close();
    return $products;
}

function getMonthlySales() {
    return [
        'Jan' => 45, 'Feb' => 52, 'Mar' => 48, 'Apr' => 60,
        'Mei' => 75, 'Jun' => 82, 'Jul' => 90, 'Agu' => 85,
        'Sep' => 78, 'Okt' => 92, 'Nov' => 88, 'Des' => 95
    ];
}
?>