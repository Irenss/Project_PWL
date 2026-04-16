<?php
session_start();
require_once 'config.php';

// Cek login admin
if (!isset($_SESSION['admin_login']) || $_SESSION['admin_login'] !== true) {
    header("Location: admin.php");
    exit();
}

// Ambil data real-time dari database
$total_produk = getTotalProducts();
$total_stok = getTotalStock();
$total_terjual = getTotalTerjual();
$produk_stok_menipis = getLowStockProducts(5);

// Ambil data produk dari database
try {
    $kamera = getAllProducts();
    // Urutkan dari ID terbaru ke terlama
    usort($kamera, function($a, $b) {
        return $b['id'] - $a['id'];
    });
} catch (Exception $e) {
    $kamera = [];
    error_log("Error getting products: " . $e->getMessage());
}

// Data penjualan per bulan
$penjualan_bulanan = getMonthlySales();

// Produk terlaris (ambil dari database)
$produk_terlaris = [];
if (is_array($kamera) && count($kamera) > 0) {
    foreach ($kamera as $item) {
        $name = isset($item['nama']) ? $item['nama'] : 'Unknown Product';
        $harga = isset($item['harga']) ? $item['harga'] : 0;
        $terjual = isset($item['terjual']) ? $item['terjual'] : rand(10, 50);
        
        $produk_terlaris[] = [
            'name' => $name,
            'terjual' => $terjual,
            'pendapatan' => 'Rp ' . number_format(($harga * $terjual), 0, ',', '.'),
            'stok' => $item['stok'] ?? 0
        ];
    }

    // Ambil 5 produk terlaris berdasarkan terjual terbanyak
    usort($produk_terlaris, function($a, $b) {
        return $b['terjual'] - $a['terjual'];
    });
    $produk_terlaris = array_slice($produk_terlaris, 0, 5);
} else {
    // Data default jika tidak ada produk
    $produk_terlaris = [
        ['name' => 'Sony A6400', 'terjual' => 42, 'pendapatan' => 'Rp 210.000.000', 'stok' => 15],
        ['name' => 'Sony A6700', 'terjual' => 38, 'pendapatan' => 'Rp 228.000.000', 'stok' => 12],
        ['name' => 'Sony ZV-E10 Mark II', 'terjual' => 35, 'pendapatan' => 'Rp 175.000.000', 'stok' => 20],
        ['name' => 'Sony A7C', 'terjual' => 28, 'pendapatan' => 'Rp 112.000.000', 'stok' => 8],
        ['name' => 'Sony A7CR', 'terjual' => 25, 'pendapatan' => 'Rp 125.000.000', 'stok' => 5]
    ];
}

// Pesanan terbaru (contoh statis - nanti bisa diambil dari database orders)
$pesanan_terbaru = [
    ['id' => 'ORD-001245', 'customer' => 'Budi Santoso', 'produk' => 'Sony A7 IV', 'total' => 'Rp 18.500.000', 'status' => 'Selesai'],
    ['id' => 'ORD-001244', 'customer' => 'Sari Dewi', 'produk' => 'Sony FE 24-70mm', 'total' => 'Rp 12.750.000', 'status' => 'Diproses'],
    ['id' => 'ORD-001243', 'customer' => 'Ahmad Rizki', 'produk' => 'Sony A7C', 'total' => 'Rp 24.300.000', 'status' => 'Dikirim'],
    ['id' => 'ORD-001242', 'customer' => 'Maya Putri', 'produk' => 'Sony ZV-E10 Mark II', 'total' => 'Rp 22.100.000', 'status' => 'Selesai'],
    ['id' => 'ORD-001241', 'customer' => 'Rizky Pratama', 'produk' => 'Sony FE 70-200mm', 'total' => 'Rp 28.500.000', 'status' => 'Menunggu']
];

// Hitung total pendapatan (estimasi dari produk terjual)
$total_pendapatan = 0;
foreach ($produk_terlaris as $p) {
    $angka = (int) preg_replace('/[^0-9]/', '', $p['pendapatan']);
    $total_pendapatan += $angka;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - LensaVista</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* RESET & BASE */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #000;
            color: #fff;
            min-height: 100vh;
        }
        
        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            height: 100vh;
            background: #111;
            border-right: 1px solid #222;
            padding: 20px 0;
            z-index: 1000;
            transition: all 0.3s;
        }
        
        .logo {
            padding: 0 20px 30px;
            border-bottom: 1px solid #222;
            margin-bottom: 30px;
        }
        
        .logo h2 {
            font-size: 22px;
            font-weight: 700;
            color: #fff;
            letter-spacing: 1px;
        }
        
        .logo span {
            color: #666;
            font-size: 12px;
            font-weight: 400;
        }
        
        .nav-menu {
            padding: 0 20px;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: #aaa;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 8px;
            transition: all 0.3s;
        }
        
        .nav-item:hover, .nav-item.active {
            background: #222;
            color: #fff;
        }
        
        .nav-item i {
            width: 20px;
            text-align: center;
        }
        
        .logout-btn {
            position: absolute;
            bottom: 30px;
            left: 20px;
            right: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            background: #222;
            color: #ff5555;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: #333;
        }
        
        /* MAIN CONTENT */
        .main-content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        
        /* HEADER */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: #111;
            border-radius: 10px;
            margin-bottom: 30px;
            border: 1px solid #222;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: 600;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .user-info span {
            color: #aaa;
        }
        
        .admin-badge {
            background: #333;
            color: #fff;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        
        /* STATS CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #111;
            border: 1px solid #222;
            border-radius: 10px;
            padding: 25px;
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.3);
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: #222;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #fff;
        }
        
        .stat-title {
            font-size: 14px;
            color: #aaa;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 5px;
        }
        
        .stat-trend {
            font-size: 12px;
            color: #4CAF50;
        }
        
        .stat-trend.danger {
            color: #f44336;
        }
        
        /* TABLES */
        .section {
            background: #111;
            border: 1px solid #222;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #fff;
        }
        
        .btn {
            padding: 10px 20px;
            background: #222;
            color: #fff;
            border: 1px solid #333;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn:hover {
            background: #333;
        }
        
        .btn-primary {
            background: #4CAF50;
            border-color: #4CAF50;
        }
        
        .btn-primary:hover {
            background: #45a049;
        }
        
        .btn-warning {
            background: #ff9800;
            border-color: #ff9800;
        }
        
        .btn-warning:hover {
            background: #f57c00;
        }
        
        /* DATA TABLE */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            text-align: left;
            padding: 15px;
            background: #222;
            color: #aaa;
            font-weight: 600;
            border-bottom: 2px solid #333;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .data-table td {
            padding: 15px;
            border-bottom: 1px solid #222;
            color: #ccc;
            vertical-align: middle;
        }
        
        .data-table tr:hover {
            background: #1a1a1a;
        }
        
        .status {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        
        .status.selesai, .status.completed {
            background: rgba(76, 175, 80, 0.2);
            color: #4CAF50;
        }
        
        .status.diproses, .status.processing {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }
        
        .status.dikirim, .status.shipped {
            background: rgba(33, 150, 243, 0.2);
            color: #2196f3;
        }
        
        .status.menunggu, .status.pending {
            background: rgba(244, 67, 54, 0.2);
            color: #f44336;
        }
        
        /* ACTION BUTTONS */
        .action-btns {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 6px 12px;
            background: #222;
            color: #fff;
            border: 1px solid #333;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .action-btn:hover {
            background: #333;
        }
        
        .action-btn.edit {
            background: rgba(33, 150, 243, 0.2);
            border-color: #2196f3;
            color: #2196f3;
        }
        
        .action-btn.delete {
            background: rgba(244, 67, 54, 0.2);
            border-color: #f44336;
            color: #f44336;
        }
        
        /* PRODUCT CARD */
        .product-card {
            background: #1a1a1a;
            border: 1px solid #222;
            border-radius: 10px;
            padding: 15px;
            transition: all 0.3s;
        }
        
        .product-card:hover {
            transform: translateY(-3px);
            border-color: #333;
        }
        
        .product-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .product-name {
            font-size: 16px;
            font-weight: 600;
            color: #fff;
        }
        
        .product-price {
            font-size: 18px;
            font-weight: 700;
            color: #4CAF50;
        }
        
        .product-info {
            display: flex;
            gap: 20px;
            margin-top: 10px;
            font-size: 14px;
            color: #aaa;
        }
        
        /* CHART */
        .chart-container {
            height: 300px;
            margin-top: 20px;
        }
        
        /* WARNING CARD */
        .warning-card {
            background: rgba(255, 152, 0, 0.1);
            border-left: 4px solid #ff9800;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .warning-card h4 {
            color: #ff9800;
            margin-bottom: 10px;
        }
        
        .warning-card ul {
            margin-left: 20px;
            color: #ccc;
        }
        
        /* SEARCH */
        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .search-bar input {
            flex: 1;
            padding: 10px;
            background: #222;
            border: 1px solid #333;
            color: #fff;
            border-radius: 5px;
        }
        
        .search-bar select {
            padding: 10px;
            background: #222;
            border: 1px solid #333;
            color: #fff;
            border-radius: 5px;
        }
        
        /* RESPONSIVE */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .logo h2, .nav-item span, .logout-btn span {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
                padding: 10px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .data-table {
                font-size: 12px;
                display: block;
                overflow-x: auto;
            }
            
            .data-table th, .data-table td {
                padding: 8px 5px;
                font-size: 12px;
            }
        }
        
        /* PRODUCT IMAGE */
        .product-image {
            width: 40px;
            height: 40px;
            background: #222;
            border-radius: 5px;
            object-fit: cover;
        }
        
        .product-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .product-details {
            flex: 1;
        }
        
        .product-title {
            font-weight: 600;
            color: #fff;
            margin-bottom: 4px;
        }
        
        .product-desc {
            font-size: 12px;
            color: #aaa;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        /* PAGINATION */
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .pagination-buttons {
            display: flex;
            gap: 5px;
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="logo">
            <h2>LensaVista</h2>
            <span>Admin Panel</span>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-item active">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="dashboard.php#products" class="nav-item">
                <i class="fas fa-camera"></i>
                <span>Produk Kamera</span>
            </a>
            <a href="orders.php" class="nav-item">
                <i class="fas fa-shopping-cart"></i>
                <span>Pesanan</span>
            </a>
            <a href="customers.php" class="nav-item">
                <i class="fas fa-users"></i>
                <span>Pelanggan</span>
            </a>
            <a href="reports.php" class="nav-item">
                <i class="fas fa-chart-bar"></i>
                <span>Laporan</span>
            </a>
            <a href="settings.php" class="nav-item">
                <i class="fas fa-cog"></i>
                <span>Pengaturan</span>
            </a>
        </div>
        
        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
    
    <!-- MAIN CONTENT -->
    <div class="main-content">
        <!-- HEADER -->
        <div class="header">
            <h1>Dashboard Admin <small style="font-size: 14px; color: #666;" id="dateDisplay"></small></h1>
            <div class="user-info">
                <span>Selamat datang, <?php echo isset($_SESSION['admin_nama']) ? $_SESSION['admin_nama'] : 'Admin'; ?></span>
                <div class="admin-badge"><?php echo isset($_SESSION['admin_level']) ? $_SESSION['admin_level'] : 'admin'; ?></div>
            </div>
        </div>
        
        <!-- STATISTICS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                <div class="stat-title">Total Produk</div>
                <div class="stat-value"><?php echo $total_produk; ?> produk</div>
                <div class="stat-trend"><i class="fas fa-box"></i> Di database</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #4CAF50, #45a049);">
                        <i class="fas fa-boxes"></i>
                    </div>
                </div>
                <div class="stat-title">Total Stok</div>
                <div class="stat-value"><?php echo $total_stok; ?> unit</div>
                <div class="stat-trend"><?php echo count($produk_stok_menipis); ?> produk stok menipis</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #2196f3, #1976d2);">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <div class="stat-title">Total Terjual</div>
                <div class="stat-value"><?php echo $total_terjual; ?> unit</div>
                <div class="stat-trend">Dari seluruh produk</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #ff9800, #f57c00);">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
                <div class="stat-title">Estimasi Pendapatan</div>
                <div class="stat-value">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></div>
                <div class="stat-trend">Dari produk terjual</div>
            </div>
        </div>
        
        <!-- LOW STOCK WARNING -->
        <?php if (count($produk_stok_menipis) > 0): ?>
        <div class="warning-card">
            <h4><i class="fas fa-exclamation-triangle"></i> Peringatan Stok Menipis!</h4>
            <ul>
                <?php foreach ($produk_stok_menipis as $item): ?>
                <li><?php echo htmlspecialchars($item['nama']); ?> - Stok tersisa <?php echo $item['stok']; ?> unit</li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <!-- CHART SECTION -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-chart-line"></i> Grafik Penjualan 2024</h2>
            </div>
            <div class="chart-container">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
        
        <!-- PRODUCTS SECTION -->
        <div id="products" class="section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-camera"></i> Produk Kamera Sony</h2>
                <div style="display: flex; gap: 10px;">
                    <a href="addproduct.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Produk
                    </a>
                    <a href="#" class="btn" onclick="exportToCSV()">
                        <i class="fas fa-download"></i> Export CSV
                    </a>
                </div>
            </div>
            
            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="🔍 Cari produk...">
                <select id="sortSelect">
                    <option value="default">Urutkan</option>
                    <option value="price_asc">Harga: Rendah ke Tinggi</option>
                    <option value="price_desc">Harga: Tinggi ke Rendah</option>
                    <option value="name_asc">Nama: A ke Z</option>
                    <option value="stock_desc">Stok Terbanyak</option>
                </select>
            </div>
            
            <?php if (is_array($kamera) && count($kamera) > 0): ?>
            <div style="overflow-x: auto;">
                <table class="data-table" id="productTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NAMA PRODUK</th>
                            <th>HARGA</th>
                            <th>KATEGORI</th>
                            <th>STOK</th>
                            <th>TERJUAL</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($kamera as $item): 
                            $id = $item['id'] ?? 'N/A';
                            $name = $item['nama'] ?? 'Unknown Product';
                            $harga = $item['harga'] ?? 0;
                            $deskripsi = $item['deskripsi'] ?? '';
                            $kategori = $item['kategori'] ?? '';
                            $stok = $item['stok'] ?? 0;
                            $terjual = $item['terjual'] ?? 0;
                            $gambar = $item['gambar_thumb'] ?? ($item['gambar'] ?? '');
                        ?>
                        <tr>
                            <td>#<?php echo $id; ?></td>
                            <td>
                                <div class="product-cell">
                                    <?php if (!empty($gambar) && file_exists($gambar)): ?>
                                        <img src="<?php echo htmlspecialchars($gambar); ?>" alt="<?php echo htmlspecialchars($name); ?>" class="product-image">
                                    <?php else: ?>
                                        <div class="product-image" style="background: #333; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-camera"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="product-details">
                                        <div class="product-title"><?php echo htmlspecialchars($name); ?></div>
                                        <div class="product-desc"><?php echo htmlspecialchars(substr($deskripsi, 0, 60)) . (strlen($deskripsi) > 60 ? '...' : ''); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td style="font-weight: 700; color: #4CAF50; white-space: nowrap;">Rp <?php echo number_format($harga, 0, ',', '.'); ?></td>
                            <td>
                                <?php if (!empty($kategori)): ?>
                                <span style="padding: 3px 8px; background: #222; border-radius: 15px; font-size: 12px; display: inline-block;">
                                    <?php echo htmlspecialchars($kategori); ?>
                                </span>
                                <?php else: ?>
                                <span style="color: #666;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="color: <?php echo $stok > 5 ? '#4CAF50' : ($stok > 0 ? '#ff9800' : '#f44336'); ?>; font-weight: 600;">
                                    <?php echo $stok; ?> unit
                                </span>
                            </td>
                            <td><?php echo $terjual; ?> unit</td>
                            <td>
                                <div class="action-btns">
                                    <a href="editproduct.php?id=<?php echo $id; ?>" class="action-btn edit">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="hapusproduct.php?id=<?php echo $id; ?>" class="action-btn delete" onclick="return confirm('Apakah Anda yakin ingin menghapus produk <?php echo htmlspecialchars($name); ?>?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="pagination">
                <div style="color: #aaa; font-size: 14px;">
                    <i class="fas fa-database"></i> Total <?php echo count($kamera); ?> produk
                </div>
            </div>
            <?php else: ?>
            <div style="text-align: center; padding: 40px; color: #aaa;">
                <i class="fas fa-box-open" style="font-size: 48px; margin-bottom: 20px;"></i>
                <p>Tidak ada produk ditemukan.</p>
                <a href="addproduck.php" class="btn btn-primary" style="margin-top: 15px;">
                    <i class="fas fa-plus"></i> Tambah Produk Pertama
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- RECENT ORDERS -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-shopping-cart"></i> Pesanan Terbaru</h2>
                <a href="orders.php" class="btn">Lihat Semua <i class="fas fa-arrow-right"></i></a>
            </div>
            
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Produk</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pesanan_terbaru as $order): ?>
                        <tr>
                            <td><strong><?php echo $order['id']; ?></strong></td>
                            <td><?php echo $order['customer']; ?></td>
                            <td><?php echo $order['produk']; ?></td>
                            <td style="font-weight: 700; color: #4CAF50;"><?php echo $order['total']; ?></td>
                            <td>
                                <span class="status <?php echo strtolower($order['status']); ?>">
                                    <i class="fas <?php echo $order['status'] == 'Selesai' ? 'fa-check-circle' : ($order['status'] == 'Diproses' ? 'fa-spinner fa-pulse' : 'fa-clock'); ?>"></i>
                                    <?php echo $order['status']; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <a href="#" class="action-btn">Detail</a>
                                    <?php if ($order['status'] != 'Selesai'): ?>
                                    <a href="#" class="action-btn edit">Proses</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- BEST SELLERS -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-trophy"></i> Produk Terlaris</h2>
                <a href="reports.php" class="btn">Lihat Laporan <i class="fas fa-chart-bar"></i></a>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 15px;">
                <?php foreach($produk_terlaris as $index => $product): ?>
                <div class="product-card">
                    <div class="product-header">
                        <div class="product-name">
                            <?php if ($index == 0): ?>
                                <i class="fas fa-crown" style="color: #ffd700;"></i>
                            <?php elseif ($index == 1): ?>
                                <i class="fas fa-medal" style="color: #c0c0c0;"></i>
                            <?php elseif ($index == 2): ?>
                                <i class="fas fa-medal" style="color: #cd7f32;"></i>
                            <?php endif; ?>
                            <?php echo $product['name']; ?>
                        </div>
                        <div class="product-price"><?php echo $product['pendapatan']; ?></div>
                    </div>
                    <div class="product-info">
                        <div>
                            <div style="color: #aaa; font-size: 12px;">Terjual</div>
                            <div style="color: #fff; font-weight: 600;"><?php echo $product['terjual']; ?> unit</div>
                        </div>
                        <div>
                            <div style="color: #aaa; font-size: 12px;">Sisa Stok</div>
                            <div style="color: <?php echo $product['stok'] > 5 ? '#4CAF50' : '#ff9800'; ?>; font-weight: 600;"><?php echo $product['stok']; ?> unit</div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Update date display
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('dateDisplay').innerHTML = '- ' + new Date().toLocaleDateString('id-ID', options);
        
        // Chart.js - Grafik Penjualan
        const ctx = document.getElementById('salesChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_keys($penjualan_bulanan)); ?>,
                datasets: [{
                    label: 'Jumlah Penjualan (unit)',
                    data: <?php echo json_encode(array_values($penjualan_bulanan)); ?>,
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#4CAF50',
                    pointBorderColor: '#fff',
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: '#fff' }
                    }
                },
                scales: {
                    y: {
                        grid: { color: '#333' },
                        ticks: { color: '#aaa' }
                    },
                    x: {
                        grid: { color: '#333' },
                        ticks: { color: '#aaa' }
                    }
                }
            }
        });
        
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = document.querySelectorAll('#productTable tbody tr');
                
                rows.forEach(row => {
                    const productName = row.querySelector('.product-title')?.textContent.toLowerCase() || '';
                    if (productName.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
        
        // Sort functionality
        const sortSelect = document.getElementById('sortSelect');
        if (sortSelect) {
            sortSelect.addEventListener('change', function() {
                const tbody = document.querySelector('#productTable tbody');
                const rows = Array.from(tbody.querySelectorAll('tr'));
                const sortValue = this.value;
                
                rows.sort((a, b) => {
                    if (sortValue === 'price_asc') {
                        const priceA = parseInt(a.cells[2]?.textContent.replace(/[^0-9]/g, '') || 0);
                        const priceB = parseInt(b.cells[2]?.textContent.replace(/[^0-9]/g, '') || 0);
                        return priceA - priceB;
                    } else if (sortValue === 'price_desc') {
                        const priceA = parseInt(a.cells[2]?.textContent.replace(/[^0-9]/g, '') || 0);
                        const priceB = parseInt(b.cells[2]?.textContent.replace(/[^0-9]/g, '') || 0);
                        return priceB - priceA;
                    } else if (sortValue === 'name_asc') {
                        const nameA = a.cells[1]?.querySelector('.product-title')?.textContent || '';
                        const nameB = b.cells[1]?.querySelector('.product-title')?.textContent || '';
                        return nameA.localeCompare(nameB);
                    } else if (sortValue === 'stock_desc') {
                        const stockA = parseInt(a.cells[4]?.textContent || 0);
                        const stockB = parseInt(b.cells[4]?.textContent || 0);
                        return stockB - stockA;
                    }
                    return 0;
                });
                
                rows.forEach(row => tbody.appendChild(row));
            });
        }
        
        // Export to CSV
        function exportToCSV() {
            const rows = document.querySelectorAll('#productTable tbody tr');
            let csv = "ID,Nama Produk,Harga,Kategori,Stok,Terjual\n";
            
            rows.forEach(row => {
                if (row.style.display !== 'none') {
                    const id = row.cells[0]?.textContent || '';
                    const name = row.cells[1]?.querySelector('.product-title')?.textContent || '';
                    const price = row.cells[2]?.textContent || '';
                    const category = row.cells[3]?.textContent || '';
                    const stock = row.cells[4]?.textContent || '';
                    const sold = row.cells[5]?.textContent || '';
                    
                    csv += `"${id}","${name}","${price}","${category}","${stock}","${sold}"\n`;
                }
            });
            
            const blob = new Blob([csv], { type: 'text/csv' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'products_export.csv';
            link.click();
        }
        
        // Auto hide success message
        setTimeout(() => {
            const successMsg = document.querySelector('.alert-success');
            if (successMsg) successMsg.style.display = 'none';
        }, 3000);
    </script>
</body>
</html>