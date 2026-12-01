<?php
/**
 * ========================================
 * PROSES CRUD BARANG
 * ========================================
 * File: barang/proses.php
 * Fungsi: Memproses tambah, edit, dan hapus data barang
 */

session_start();
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
require_once '../config/permissions.php';
require_once '../config/log_helper.php';

function barangNamaSudahAda($conn, $nama_barang, $exclude_id = 0)
{
    $nama_barang = escape(trim((string)$nama_barang));
    $query = "SELECT id FROM barang
              WHERE LOWER(TRIM(nama_barang)) = LOWER(TRIM('$nama_barang'))";

    if ($exclude_id > 0) {
        $query .= " AND id != " . (int)$exclude_id;
    }

    $query .= " LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result === false) {
        error_log('Gagal memeriksa duplikasi nama barang: ' . mysqli_error($conn));
        return null;
    }

    $exists = mysqli_num_rows($result) > 0;
    mysqli_free_result($result);
    return $exists;
}

// Cek parameter aksi
if (!isset($_GET['aksi'])) {
    header('Location: index.php');
    exit;
}

$aksi = $_GET['aksi'];

if (in_array($aksi, ['tambah', 'edit', 'hapus', 'cek_nama'], true)) {
    check_page_access('manage_barang');
}

if ($aksi == 'cek_nama') {
    header('Content-Type: application/json');

    $nama_barang = trim((string)($_GET['nama_barang'] ?? ''));
    $exclude_id = isset($_GET['exclude_id']) ? (int)$_GET['exclude_id'] : 0;

    if ($nama_barang === '') {
        echo json_encode(['exists' => false]);
        exit;
    }

    $exists = barangNamaSudahAda($conn, $nama_barang, $exclude_id);
    if ($exists === null) {
        http_response_code(500);
        echo json_encode(['error' => 'Gagal memeriksa nama barang.']);
        exit;
    }

    echo json_encode(['exists' => $exists]);
    exit;
}

if ($aksi == 'cek_kode') {
    header('Content-Type: application/json');

    $kode_barang = strtoupper(trim((string)($_GET['kode_barang'] ?? '')));
    $exclude_id = isset($_GET['exclude_id']) ? (int)$_GET['exclude_id'] : 0;

    if ($kode_barang === '') {
        echo json_encode(['exists' => false]);
        exit;
    }

    $kode_barang = preg_replace('/[^A-Z0-9]/', '', $kode_barang);
    $query = "SELECT id FROM barang WHERE UPPER(kode_barang) = UPPER('$kode_barang')";
    if ($exclude_id > 0) {
        $query .= " AND id != $exclude_id";
    }

    $result = mysqli_query($conn, $query);
    echo json_encode([
        'exists' => mysqli_num_rows($result) > 0,
        'kode' => $kode_barang
    ]);
    exit;
}

if ($aksi == 'next_kode') {
    header('Content-Type: application/json');

    $query = "SELECT kode_barang FROM barang WHERE kode_barang LIKE 'BRG%' ORDER BY CAST(REPLACE(UPPER(kode_barang), 'BRG', '') AS UNSIGNED) DESC LIMIT 1";
    $result = mysqli_query($conn, $query);

    $next_number = 1;
    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $last_code = strtoupper(trim($row['kode_barang']));
        preg_match('/(\d+)$/', $last_code, $matches);
        if (!empty($matches[1])) {
            $next_number = (int)$matches[1] + 1;
        }
    }

    $next_code = 'BRG' . str_pad((string)$next_number, 3, '0', STR_PAD_LEFT);
    echo json_encode(['kode' => $next_code]);
    exit;
}

/**
 * ========================================
 * PROSES TAMBAH BARANG
 * ========================================
 */
if ($aksi == 'tambah') {
    
    // Validasi form sudah disubmit
    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        header('Location: tambah.php');
        exit;
    }
    
    // Ambil dan sanitasi data dari form
    $kode_barang = escape($_POST['kode_barang']);
    $nama_barang_input = trim((string)($_POST['nama_barang'] ?? ''));
    $nama_barang = escape($nama_barang_input);
    $kategori = escape($_POST['kategori']);
    $satuan = escape($_POST['satuan']);
    $stok = (int)$_POST['stok'];
    
    if ($nama_barang_input === '') {
        header('Location: tambah.php?status=error&msg=' . urlencode('Nama barang wajib diisi'));
        exit;
    }

    $nama_duplikat = barangNamaSudahAda($conn, $nama_barang_input);
    if ($nama_duplikat === null) {
        header('Location: tambah.php?status=error&msg=' . urlencode('Gagal memeriksa nama barang'));
        exit;
    }
    if ($nama_duplikat) {
        header('Location: tambah.php?status=error&msg=' . urlencode('Nama barang sudah digunakan'));
        exit;
    }

    // Validasi kode barang tidak boleh duplikat
    $cek_kode = "SELECT id FROM barang WHERE kode_barang = '$kode_barang'";
    $result_cek = mysqli_query($conn, $cek_kode);
    
    if (mysqli_num_rows($result_cek) > 0) {
        // Kode barang sudah ada
        header('Location: tambah.php?status=error&msg=Kode barang sudah digunakan');
        exit;
    }
    
    // Query insert data barang
    $query = "INSERT INTO barang 
              (kode_barang, nama_barang, kategori, satuan, stok) 
              VALUES 
              ('$kode_barang', '$nama_barang', '$kategori', '$satuan', $stok)";
    
    // Eksekusi query
    if (mysqli_query($conn, $query)) {
        // Log activity
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'CREATE', 'BARANG', 
            "Menambah barang: $nama_barang (Kode: $kode_barang)");
        
        // Berhasil tambah data
        header('Location: index.php?status=success_add');
    } else {
        // Gagal tambah data
        $error_msg = mysqli_error($conn);
        header('Location: tambah.php?status=error&msg=' . urlencode($error_msg));
    }
    exit;
}

/**
 * ========================================
 * PROSES EDIT BARANG
 * ========================================
 */
elseif ($aksi == 'edit') {
    
    // Validasi form sudah disubmit
    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        header('Location: index.php');
        exit;
    }
    
    // Ambil dan sanitasi data dari form
    $id = (int)$_POST['id'];
    $kode_barang = escape($_POST['kode_barang']);
    $nama_barang_input = trim((string)($_POST['nama_barang'] ?? ''));
    $nama_barang = escape($nama_barang_input);
    $kategori = escape($_POST['kategori']);
    $satuan = escape($_POST['satuan']);
    
    if ($nama_barang_input === '') {
        header('Location: edit.php?id=' . $id . '&status=error&msg=' . urlencode('Nama barang wajib diisi'));
        exit;
    }

    $nama_duplikat = barangNamaSudahAda($conn, $nama_barang_input, $id);
    if ($nama_duplikat === null) {
        header('Location: edit.php?id=' . $id . '&status=error&msg=' . urlencode('Gagal memeriksa nama barang'));
        exit;
    }
    if ($nama_duplikat) {
        header('Location: edit.php?id=' . $id . '&status=error&msg=' . urlencode('Nama barang sudah digunakan'));
        exit;
    }

    // Validasi kode barang tidak boleh duplikat (kecuali dengan dirinya sendiri)
    $cek_kode = "SELECT id FROM barang 
                 WHERE kode_barang = '$kode_barang' 
                 AND id != $id";
    $result_cek = mysqli_query($conn, $cek_kode);
    
    if (mysqli_num_rows($result_cek) > 0) {
        // Kode barang sudah digunakan oleh data lain
        header('Location: edit.php?id=' . $id . '&status=error&msg=Kode barang sudah digunakan');
        exit;
    }
    
    // Query update data barang (stok tidak diupdate di sini)
    $query = "UPDATE barang SET 
              kode_barang = '$kode_barang',
              nama_barang = '$nama_barang',
              kategori = '$kategori',
              satuan = '$satuan'
              WHERE id = $id";
    
    // Eksekusi query
    if (mysqli_query($conn, $query)) {
        // Log activity
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'UPDATE', 'BARANG', 
            "Mengubah data barang: $nama_barang (Kode: $kode_barang)");
        
        // Berhasil update data
        header('Location: index.php?status=success_edit');
    } else {
        // Gagal update data
        $error_msg = mysqli_error($conn);
        header('Location: edit.php?id=' . $id . '&status=error&msg=' . urlencode($error_msg));
    }
    exit;
}

/**
 * ========================================
 * PROSES HAPUS BARANG
 * ========================================
 */
elseif ($aksi == 'hapus') {
    
    // Cek parameter id
    if (!isset($_GET['id'])) {
        header('Location: index.php');
        exit;
    }
    
    $id = (int)$_GET['id'];
    
    // Cek apakah barang masih memiliki transaksi
    $cek_transaksi = "SELECT 
                      (SELECT COUNT(*) FROM stok_masuk WHERE barang_id = $id) +
                      (SELECT COUNT(*) FROM stok_keluar WHERE barang_id = $id) as total_transaksi";
    $result_transaksi = mysqli_query($conn, $cek_transaksi);
    $total_transaksi = mysqli_fetch_assoc($result_transaksi)['total_transaksi'];
    
    if ($total_transaksi > 0) {
        // Barang masih memiliki transaksi, tidak bisa dihapus
        header('Location: index.php?status=error&msg=Barang tidak bisa dihapus karena masih memiliki riwayat transaksi');
        exit;
    }
    
    // Get nama barang for logging
    $get_nama = "SELECT nama_barang FROM barang WHERE id = $id";
    $result_nama = mysqli_query($conn, $get_nama);
    $nama_barang = mysqli_fetch_assoc($result_nama)['nama_barang'] ?? 'Unknown';
    
    // Query hapus data barang
    $query = "DELETE FROM barang WHERE id = $id";
    
    // Eksekusi query
    if (mysqli_query($conn, $query)) {
        // Log activity
        log_activity($_SESSION['user_id'], $_SESSION['username'], 'DELETE', 'BARANG', 
            "Menghapus barang: $nama_barang (ID: $id)");
        
        // Berhasil hapus data
        header('Location: index.php?status=success_delete');
    } else {
        // Gagal hapus data
        $error_msg = mysqli_error($conn);
        header('Location: index.php?status=error&msg=' . urlencode($error_msg));
    }
    exit;
}

/**
 * ========================================
 * AKSI TIDAK DIKENALI
 * ========================================
 */
else {
    header('Location: index.php');
    exit;
}
?>