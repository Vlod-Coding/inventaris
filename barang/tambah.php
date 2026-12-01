<?php
/**
 * ========================================
 * FORM TAMBAH BARANG
 * ========================================
 * File: barang/tambah.php
 * Fungsi: Form untuk menambah data barang baru
 */

session_start();
require_once '../config/koneksi.php';
require_once '../config/cek_session.php';
require_once '../config/permissions.php';

check_page_access('manage_barang');

// Set variabel untuk template
$page_title = 'Tambah Barang';
$page_icon = 'plus-circle';
$breadcrumb = [
    ['label' => 'Dashboard', 'url' => '../index.php'],
    ['label' => 'Data Barang', 'url' => 'index.php'],
    ['label' => 'Tambah Barang']
];

// Include header
include '../includes/header.php';
?>

<!-- Sidebar -->
<?php include '../includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <!-- Navbar -->
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Main Content -->
    <div class="container-fluid px-4">
        
        <div class="row">
            <div class="col-lg-8">
                <!-- Card Form Tambah -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-plus-circle me-2"></i>
                        Form Tambah Barang Baru
                    </div>
                    <div class="card-body">
                        <?php if (($_GET['status'] ?? '') === 'error'): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= htmlspecialchars($_GET['msg'] ?? 'Terjadi kesalahan.', ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>
                        <form action="proses.php?aksi=tambah" method="POST" id="formTambah">
                            
                            <!-- Kode Barang -->
                            <div class="mb-3">
                                <label for="kode_barang" class="form-label">
                                    Kode Barang <span class="text-danger">*</span>
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="kode_barang" 
                                       name="kode_barang" 
                                       placeholder="BRG001"
                                       required
                                       autofocus
                                       readonly>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Kode barang otomatis dibuat berdasarkan nomor terakhir di database. Format: BRG001, BRG002, dst.
                                </small>
                            </div>
                            
                            <!-- Nama Barang -->
                            <div class="mb-3">
                                <label for="nama_barang" class="form-label">
                                    Nama Barang <span class="text-danger">*</span>
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="nama_barang" 
                                       name="nama_barang" 
                                       placeholder="Contoh: Laptop Dell Inspiron 15"
                                       required>
                                <div class="invalid-feedback" id="namaBarangFeedback">
                                    Nama barang sudah digunakan. Gunakan nama yang berbeda.
                                </div>
                                <small class="text-muted">Nama barang harus unik; perbedaan huruf besar/kecil tidak dianggap sebagai nama berbeda.</small>
                            </div>
                            
                            <!-- Kategori -->
                            <div class="mb-3">
                                <label for="kategori" class="form-label">
                                    Kategori <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="kategori" name="kategori" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <option value="Elektronik">Elektronik</option>
                                    <option value="Alat Tulis">Alat Tulis</option>
                                    <option value="Furniture">Furniture</option>
                                    <option value="Makanan">Makanan</option>
                                    <option value="Minuman">Minuman</option>
                                    <option value="Pakaian">Pakaian</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                            
                            <!-- Satuan -->
                            <div class="mb-3">
                                <label for="satuan" class="form-label">
                                    Satuan <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="satuan" name="satuan" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    <option value="Pcs">Pcs (Pieces)</option>
                                    <option value="Unit">Unit</option>
                                    <option value="Box">Box</option>
                                    <option value="Kg">Kg (Kilogram)</option>
                                    <option value="Gram">Gram</option>
                                    <option value="Liter">Liter</option>
                                    <option value="Meter">Meter</option>
                                    <option value="Set">Set</option>
                                    <option value="Lusin">Lusin</option>
                                </select>
                            </div>
                            
                            <!-- Stok Awal -->
                            <div class="mb-3">
                                <label for="stok" class="form-label">
                                    Stok Awal <span class="text-danger">*</span>
                                </label>
                                <input type="number" 
                                       class="form-control" 
                                       id="stok" 
                                       name="stok" 
                                       placeholder="Masukkan jumlah stok awal"
                                       min="0"
                                       value="0"
                                       required>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Masukkan jumlah stok awal barang (bisa 0)
                                </small>
                            </div>
                            
                            <hr>
                            
                            <!-- Tombol Aksi -->
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Simpan Data
                                </button>
                                <button type="reset" class="btn btn-secondary">
                                    <i class="fas fa-redo me-2"></i>Reset Form
                                </button>
                                <a href="index.php" class="btn btn-danger">
                                    <i class="fas fa-arrow-left me-2"></i>Kembali
                                </a>
                            </div>
                            
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar Info -->
            <div class="col-lg-4">
                <!-- Panduan Pengisian -->
                <div class="card border-info">
                    <div class="card-header bg-info text-white">
                        <i class="fas fa-lightbulb me-2"></i>
                        Panduan Pengisian
                    </div>
                    <div class="card-body">
                        <ol class="mb-0">
                            <li class="mb-2">
                                <strong>Kode Barang:</strong> Harus unik dan tidak boleh sama dengan kode lain
                            </li>
                            <li class="mb-2">
                                <strong>Nama Barang:</strong> Tulis nama lengkap dan jelas
                            </li>
                            <li class="mb-2">
                                <strong>Kategori:</strong> Pilih sesuai jenis barang
                            </li>
                            <li class="mb-2">
                                <strong>Satuan:</strong> Pilih satuan yang sesuai
                            </li>
                            <li class="mb-0">
                                <strong>Stok Awal:</strong> Boleh diisi 0 jika barang baru masuk nanti
                            </li>
                        </ol>
                    </div>
                </div>
                
                <!-- Tips -->
                <div class="card border-warning mt-3">
                    <div class="card-header bg-warning text-white">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Perhatian
                    </div>
                    <div class="card-body">
                        <ul class="mb-0">
                            <li>Pastikan kode barang belum pernah digunakan</li>
                            <li>Semua field bertanda <span class="text-danger">*</span> wajib diisi</li>
                            <li>Stok dapat diupdate melalui menu transaksi</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>

<!-- Validasi Form dengan JavaScript -->
<script>
const formTambah = document.getElementById('formTambah');
const kodeBarangInput = document.getElementById('kode_barang');
const namaBarangInput = document.getElementById('nama_barang');
const namaBarangFeedback = document.getElementById('namaBarangFeedback');
let kodeCheckTimer = null;
let namaCheckTimer = null;
let namaCheckRequest = 0;

async function cekNamaBarangDuplicate() {
    const requestId = ++namaCheckRequest;
    const value = namaBarangInput.value.trim();
    namaBarangInput.classList.remove('is-invalid', 'is-valid');

    if (!value) {
        return;
    }

    try {
        const response = await fetch(`proses.php?aksi=cek_nama&nama_barang=${encodeURIComponent(value)}`);
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        if (requestId !== namaCheckRequest) {
            return;
        }

        namaBarangInput.classList.add(data.exists ? 'is-invalid' : 'is-valid');
        namaBarangFeedback.textContent = data.exists
            ? 'Nama barang sudah digunakan. Gunakan nama yang berbeda.'
            : '';
    } catch (error) {
        console.error('Gagal cek nama barang:', error);
    }
}

function formatBarangCode(value) {
    const clean = String(value || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
    if (!clean) return '';
    if (clean.startsWith('BRG')) {
        return clean;
    }
    return 'BRG' + clean.replace(/^BRG/i, '');
}

async function generateNextKodeBarang() {
    try {
        const response = await fetch('proses.php?aksi=next_kode');
        const data = await response.json();
        const nextKode = formatBarangCode(data.kode || 'BRG001');
        kodeBarangInput.value = nextKode;
        kodeBarangInput.setAttribute('readonly', true);
        kodeBarangInput.classList.remove('is-invalid', 'is-valid');
    } catch (error) {
        console.error('Gagal generate kode otomatis:', error);
        kodeBarangInput.value = 'BRG001';
    }
}

function setKodeBarangState(isDuplicate) {
    kodeBarangInput.classList.remove('is-invalid', 'is-valid');

    if (!kodeBarangInput.value.trim()) {
        return;
    }

    if (!/^BRG\d+$/.test(kodeBarangInput.value.trim())) {
        kodeBarangInput.classList.add('is-invalid');
        return;
    }

    if (isDuplicate) {
        kodeBarangInput.classList.add('is-invalid');
    } else {
        kodeBarangInput.classList.add('is-valid');
    }
}

async function cekKodeBarangDuplicate() {
    const value = kodeBarangInput.value.trim();

    if (!value || !/^BRG\d+$/.test(value)) {
        setKodeBarangState(false);
        return;
    }

    try {
        const response = await fetch(`proses.php?aksi=cek_kode&kode_barang=${encodeURIComponent(value)}`);
        const data = await response.json();

        if (data.exists) {
            setKodeBarangState(true);
            Swal.fire({
                icon: 'error',
                title: 'Kode Barang Sudah Ada',
                text: `Kode "${value}" sudah dipakai. Sistem akan membuat kode berikutnya secara otomatis.`,
                showConfirmButton: true,
                timer: 2200,
                timerProgressBar: true
            });
            return;
        }

        setKodeBarangState(false);
    } catch (error) {
        console.error('Gagal cek kode barang:', error);
    }
}

kodeBarangInput.addEventListener('keydown', function(e) {
    if (['Backspace', 'Delete', 'Tab', 'ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) {
        return;
    }

    if (e.ctrlKey || e.metaKey) {
        return;
    }

    e.preventDefault();
});

window.addEventListener('load', function() {
    generateNextKodeBarang();
});

namaBarangInput.addEventListener('input', function() {
    clearTimeout(namaCheckTimer);
    namaCheckRequest++;
    namaBarangInput.classList.remove('is-invalid', 'is-valid');
    namaCheckTimer = setTimeout(cekNamaBarangDuplicate, 350);
});

namaBarangInput.addEventListener('blur', function() {
    clearTimeout(namaCheckTimer);
    cekNamaBarangDuplicate();
});

formTambah.addEventListener('submit', function(e) {
    const kodeBarang = kodeBarangInput.value.trim();
    const regex = /^BRG\d+$/;
    
    if (!regex.test(kodeBarang)) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Kode Barang Tidak Valid',
            text: 'Kode barang harus berformat BRG001, BRG002, dst.',
        });
        return false;
    }

    if (kodeBarangInput.classList.contains('is-invalid')) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Kode Barang Sudah Ada',
            text: 'Kode barang yang otomatis dibuat sudah ada. Silakan muat ulang form.',
        });
        return false;
    }

    // Validasi stok (tidak boleh negatif)
    const stok = parseInt(document.getElementById('stok').value);
    if (stok < 0) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Stok Tidak Valid',
            text: 'Stok tidak boleh bernilai negatif!',
        });
        return false;
    }
});
</script>

<?php include '../includes/footer.php'; ?>