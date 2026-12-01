<?php
/**
 * ========================================
 * PROSES STOK MASUK
 * ========================================
 * File: transaksi/proses_masuk.php
 * Fungsi: Memproses transaksi stok masuk (support multiple items)
 */

session_start();
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
require_once '../config/permissions.php';
require_once '../config/log_helper.php';

check_page_access('transaksi');

// Validasi form sudah disubmit
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: stok_masuk.php');
    exit;
}

// Ambil data common fields
$tanggal = escape($_POST['tanggal']);
$supplier = escape($_POST['supplier']);
$items = $_POST['items'] ?? [];

// Validasi common fields
if (empty($tanggal) || empty($supplier)) {
    header('Location: stok_masuk.php?status=error&msg=Tanggal dan Supplier wajib diisi!');
    exit;
}

// Validasi tanggal
if (strtotime($tanggal) > strtotime(date('Y-m-d'))) {
    header('Location: stok_masuk.php?status=error&msg=Tanggal tidak boleh melebihi hari ini');
    exit;
}

// Validasi items
if (empty($items) || count($items) == 0) {
    header('Location: stok_masuk.php?status=error&msg=Minimal harus ada 1 barang!');
    exit;
}

// Generate unique batch_id
$batch_id = 'BATCH-' . date('Ymd-His') . '-' . $_SESSION['user_id'];

// Validasi dan prepare items
$validated_items = [];
$barang_ids = [];

foreach ($items as $item) {
    $barang_id = (int)($item['barang_id'] ?? 0);
    $jumlah = (int)($item['jumlah'] ?? 0);
    $keterangan = escape($item['keterangan'] ?? '');
    
    // Skip empty items
    if ($barang_id <= 0 || $jumlah <= 0) {
        continue;
    }
    
    // Check duplicate
    if (in_array($barang_id, $barang_ids)) {
        header('Location: stok_masuk.php?status=error&msg=Tidak boleh ada barang yang sama dalam satu transaksi!');
        exit;
    }
    
    $barang_ids[] = $barang_id;
    $validated_items[] = [
        'barang_id' => $barang_id,
        'jumlah' => $jumlah,
        'keterangan' => $keterangan
    ];
}

// Final check
if (empty($validated_items)) {
    header('Location: stok_masuk.php?status=error&msg=Tidak ada barang yang valid!');
    exit;
}

// Mulai transaction
mysqli_begin_transaction($conn);

try {
    $total_items = 0;
    $barang_names = [];
    
    foreach ($validated_items as $item) {
        $barang_id = $item['barang_id'];
        $jumlah = $item['jumlah'];
        $keterangan = $item['keterangan'];
        
        // Cek barang dan stok
        $cek_barang = "SELECT id, nama_barang, stok FROM barang WHERE id = $barang_id LIMIT 1";
        $result_barang = mysqli_query($conn, $cek_barang);
        
        if (mysqli_num_rows($result_barang) == 0) {
            throw new Exception("Barang dengan ID $barang_id tidak ditemukan");
        }
        
        $data_barang = mysqli_fetch_assoc($result_barang);
        
        // Insert ke stok_masuk
        $query_insert = "INSERT INTO stok_masuk 
                         (batch_id, barang_id, tanggal, jumlah, keterangan, supplier) 
                         VALUES 
                         ('$batch_id', $barang_id, '$tanggal', $jumlah, '$keterangan', '$supplier')";
        
        if (!mysqli_query($conn, $query_insert)) {
            throw new Exception('Gagal menyimpan transaksi: ' . mysqli_error($conn));
        }
        
        // Update stok barang (tambah stok)
        $query_update = "UPDATE barang SET stok = stok + $jumlah WHERE id = $barang_id";
        
        if (!mysqli_query($conn, $query_update)) {
            throw new Exception('Gagal mengupdate stok: ' . mysqli_error($conn));
        }
        
        
        $total_items++;
        $barang_names[] = $data_barang['nama_barang'];
    }
    
    // Commit transaction
    mysqli_commit($conn);
    
    // Log activity
    $barang_list = implode(', ', $barang_names);
    log_activity(
        $_SESSION['user_id'], 
        $_SESSION['username'], 
        'CREATE', 
        'STOK_MASUK_MULTI', 
        "Input stok masuk (batch): $total_items item - $barang_list"
    );
    
    // Redirect ke halaman stok masuk dengan status sukses
    header('Location: stok_masuk.php?status=success');
    exit;
    
} catch (Exception $e) {
    // Rollback jika error
    mysqli_rollback($conn);
    
    // Redirect dengan pesan error
    header('Location: stok_masuk.php?status=error&msg=' . urlencode($e->getMessage()));
    exit;
}
?>
