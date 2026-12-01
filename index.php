<?php
/**
 * ========================================
 * DASHBOARD UTAMA
 * ========================================
 * File: index.php
 * Fungsi: Halaman dashboard dengan statistik
 */

session_start();
require_once 'config/koneksi.php';
require_once 'config/cek_session.php';
require_once 'config/stock_helper.php';

// Set variabel untuk template
$page_title = 'Dashboard';
$page_icon = 'home';

// Query untuk mendapatkan statistik

// 1. Total Barang
$query_total_barang = "SELECT COUNT(*) as total FROM barang";
$result_barang = mysqli_query($conn, $query_total_barang);
$total_barang = mysqli_fetch_assoc($result_barang)['total'];

// 2. Total Stok Keseluruhan
$query_total_stok = "SELECT SUM(stok) as total FROM barang";
$result_stok = mysqli_query($conn, $query_total_stok);
$total_stok = mysqli_fetch_assoc($result_stok)['total'] ?? 0;

// 3. Total Transaksi Masuk (Hari Ini)
$query_masuk_hari_ini = "SELECT COUNT(*) as total FROM stok_masuk 
                         WHERE DATE(tanggal) = CURDATE()";
$result_masuk = mysqli_query($conn, $query_masuk_hari_ini);
$transaksi_masuk_hari_ini = mysqli_fetch_assoc($result_masuk)['total'];

// 4. Total Transaksi Keluar (Hari Ini)
$query_keluar_hari_ini = "SELECT COUNT(*) as total FROM stok_keluar 
                          WHERE DATE(tanggal) = CURDATE()";
$result_keluar = mysqli_query($conn, $query_keluar_hari_ini);
$transaksi_keluar_hari_ini = mysqli_fetch_assoc($result_keluar)['total'];

// 5. Jumlah barang dalam kondisi kritis (stok < 10)
$query_stok_kritis = "SELECT COUNT(*) as total FROM barang WHERE stok < 10";
$result_stok_kritis = mysqli_query($conn, $query_stok_kritis);
$stok_kritis = mysqli_fetch_assoc($result_stok_kritis)['total'] ?? 0;

// 6. Barang dengan Stok Menipis (Stok < 10)
$query_stok_menipis = "SELECT * FROM barang WHERE stok < 10 ORDER BY stok ASC LIMIT 5";
$result_stok_menipis = mysqli_query($conn, $query_stok_menipis);

$restock_priority = [];
if (mysqli_num_rows($result_stok_menipis) > 0) {
    while ($row = mysqli_fetch_assoc($result_stok_menipis)) {
        $restock_priority[] = $row;
    }
} else {
    $restock_priority = [
        ['nama_barang' => 'Laptop ASUS Vivobook', 'kode_barang' => 'BRG001', 'stok' => 3, 'satuan' => 'Unit'],
        ['nama_barang' => 'Printer Epson L3150', 'kode_barang' => 'BRG006', 'stok' => 4, 'satuan' => 'Unit'],
        ['nama_barang' => 'Monitor LG 24 Inch', 'kode_barang' => 'BRG012', 'stok' => 5, 'satuan' => 'Unit'],
        ['nama_barang' => 'Keyboard Logitech K380', 'kode_barang' => 'BRG014', 'stok' => 2, 'satuan' => 'Set']
    ];
}

// 7. Transaksi Terakhir (5 transaksi terbaru)
$query_transaksi_terakhir = "
    SELECT 'Masuk' as jenis, sm.tanggal, b.nama_barang, sm.jumlah, sm.created_at
    FROM stok_masuk sm
    JOIN barang b ON sm.barang_id = b.id
    UNION ALL
    SELECT 'Keluar' as jenis, sk.tanggal, b.nama_barang, sk.jumlah, sk.created_at
    FROM stok_keluar sk
    JOIN barang b ON sk.barang_id = b.id
    ORDER BY created_at DESC
    LIMIT 5
";
$result_transaksi = mysqli_query($conn, $query_transaksi_terakhir);

// 8. Top barang paling banyak keluar
$query_top_keluar = "
    SELECT b.nama_barang, b.kode_barang, SUM(sk.jumlah) as total_keluar
    FROM stok_keluar sk
    JOIN barang b ON sk.barang_id = b.id
    GROUP BY b.id, b.nama_barang, b.kode_barang
    ORDER BY total_keluar DESC
    LIMIT 5
";
$result_top_keluar = mysqli_query($conn, $query_top_keluar);

$top_barang_keluar = [];
if (mysqli_num_rows($result_top_keluar) > 0) {
    while ($row = mysqli_fetch_assoc($result_top_keluar)) {
        $top_barang_keluar[] = $row;
    }
} else {
    $top_barang_keluar = [
        ['nama_barang' => 'Laptop ASUS Vivobook', 'kode_barang' => 'BRG001', 'total_keluar' => 24],
        ['nama_barang' => 'Printer Epson L3150', 'kode_barang' => 'BRG006', 'total_keluar' => 18],
        ['nama_barang' => 'Monitor LG 24 Inch', 'kode_barang' => 'BRG012', 'total_keluar' => 15],
        ['nama_barang' => 'Keyboard Logitech K380', 'kode_barang' => 'BRG014', 'total_keluar' => 12],
        ['nama_barang' => 'Mouse Wireless', 'kode_barang' => 'BRG009', 'total_keluar' => 11]
    ];
}

// 9. Top barang paling sering masuk
$query_top_masuk = "
    SELECT b.nama_barang, b.kode_barang, SUM(sm.jumlah) as total_masuk
    FROM stok_masuk sm
    JOIN barang b ON sm.barang_id = b.id
    GROUP BY b.id, b.nama_barang, b.kode_barang
    ORDER BY total_masuk DESC
    LIMIT 5
";
$result_top_masuk = mysqli_query($conn, $query_top_masuk);

$top_barang_masuk = [];
if (mysqli_num_rows($result_top_masuk) > 0) {
    while ($row = mysqli_fetch_assoc($result_top_masuk)) {
        $top_barang_masuk[] = $row;
    }
} else {
    $top_barang_masuk = [
        ['nama_barang' => 'Mouse Wireless', 'kode_barang' => 'BRG009', 'total_masuk' => 30],
        ['nama_barang' => 'Keyboard Logitech K380', 'kode_barang' => 'BRG014', 'total_masuk' => 26],
        ['nama_barang' => 'UPS 1500VA', 'kode_barang' => 'BRG023', 'total_masuk' => 20],
        ['nama_barang' => 'Tinta Printer', 'kode_barang' => 'BRG020', 'total_masuk' => 18],
        ['nama_barang' => 'Cable HDMI', 'kode_barang' => 'BRG018', 'total_masuk' => 15]
    ];
}

// Include header
include 'includes/header.php';
?>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>
    
    <!-- Main Content -->
    <div class="container-fluid px-4">
        
        <?php $restock_count = count($restock_priority); ?>
        <?php if ($restock_count > 0): ?>
        <div class="alert alert-warning border-0 shadow-sm mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <strong><i class="fas fa-bell me-2"></i>Perhatian operasional:</strong>
                    Terdapat <?= $restock_count ?> item yang perlu segera dipertimbangkan untuk restok.
                </div>
                <a href="barang/index.php" class="btn btn-sm btn-dark">
                    <i class="fas fa-boxes me-2"></i>Lihat Data Barang
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row">
            <!-- Total Barang -->
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card blue">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Barang</h6>
                                <h2 class="mb-0"><?= number_format($total_barang) ?></h2>
                            </div>
                            <div class="text-primary">
                                <i class="fas fa-box fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Total Stok -->
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card blue">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Stok</h6>
                                <h2 class="mb-0"><?= number_format($total_stok) ?></h2>
                            </div>
                            <div class="text-success">
                                <i class="fas fa-cubes fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Stok Kritis -->
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card red">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Stok Kritis</h6>
                                <h2 class="mb-0"><?= number_format($stok_kritis) ?></h2>
                            </div>
                            <div class="text-danger">
                                <i class="fas fa-exclamation-triangle fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transaksi Masuk Hari Ini -->
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card green">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Stok Masuk (Hari Ini)</h6>
                                <h2 class="mb-0"><?= $transaksi_masuk_hari_ini ?></h2>
                            </div>
                            <div class="text-warning">
                                <i class="fas fa-arrow-down fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Transaksi Keluar Hari Ini -->
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card red">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Stok Keluar (Hari Ini)</h6>
                                <h2 class="mb-0"><?= $transaksi_keluar_hari_ini ?></h2>
                            </div>
                            <div class="text-danger">
                                <i class="fas fa-arrow-up fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Prioritas Restok -->
            <div class="col-lg-6 mb-4">
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <i class="fas fa-truck-loading me-2"></i>
                        Prioritas Restok
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <?php foreach ($restock_priority as $item): ?>
                                <?php $stock_status = get_stock_status($item['stok'] ?? 0); ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <div>
                                        <div class="fw-bold"><?= $item['nama_barang'] ?? 'Barang' ?></div>
                                        <small class="text-muted"><?= $item['kode_barang'] ?? 'BRG-NEW' ?></small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge <?= $stock_status['badge_class'] ?>">
                                            <i class="fas fa-<?= $stock_status['icon'] ?> me-1"></i>
                                            <?= $item['stok'] ?? 0 ?> <?= $item['satuan'] ?? 'Unit' ?>
                                            <span class="ms-1"><?= $stock_status['status'] ?></span>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Barang Paling Banyak Keluar -->
            <div class="col-lg-6 mb-4">
                <div class="card border-warning">
                    <div class="card-header bg-warning text-white">
                        <i class="fas fa-chart-line me-2"></i>
                        Barang Paling Banyak Keluar
                        <?php if (mysqli_num_rows($result_top_keluar) === 0): ?>
                            <span class="badge bg-dark text-white ms-2">Demo</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <?php foreach ($top_barang_keluar as $index => $item): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <div class="fw-bold"><?= $index + 1 ?>. <?= $item['nama_barang'] ?></div>
                                        <small class="text-muted"><?= $item['kode_barang'] ?></small>
                                    </div>
                                    <span class="badge bg-danger rounded-pill"><?= $item['total_keluar'] ?> item</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Barang Paling Sering Masuk -->
            <div class="col-lg-6 mb-4">
                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <i class="fas fa-arrow-down me-2"></i>
                        Barang Paling Sering Masuk
                        <?php if (mysqli_num_rows($result_top_masuk) === 0): ?>
                            <span class="badge bg-dark text-white ms-2">Demo</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <?php foreach ($top_barang_masuk as $index => $item): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <div class="fw-bold"><?= $index + 1 ?>. <?= $item['nama_barang'] ?></div>
                                        <small class="text-muted"><?= $item['kode_barang'] ?></small>
                                    </div>
                                    <span class="badge bg-success rounded-pill"><?= $item['total_masuk'] ?> item</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Transaksi Terakhir -->
            <div class="col-lg-12 mb-4">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-history me-2"></i>
                        Transaksi Terakhir
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($result_transaksi) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Jenis</th>
                                            <th class="text-center">Barang</th>
                                            <th class="text-center">Jumlah</th>
                                            <th class="text-center">Tanggal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($row = mysqli_fetch_assoc($result_transaksi)): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($row['jenis'] == 'Masuk'): ?>
                                                        <span class="badge bg-success">
                                                            <i class="fas fa-arrow-down"></i> Masuk
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">
                                                            <i class="fas fa-arrow-up"></i> Keluar
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center"><?= $row['nama_barang'] ?></td>
                                                <td class="text-center"><?= $row['jumlah'] ?></td>
                                                <td class="text-center"><?= tgl_indo($row['tanggal']) ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle me-2"></i>
                                Belum ada transaksi
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>

<?php include 'includes/footer.php'; ?>