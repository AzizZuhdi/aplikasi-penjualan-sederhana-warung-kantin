<?php
// Memastikan pengguna sudah login sebelum membuka halaman kasir
include 'cek_login.php';
// Menghubungkan halaman dengan database MySQL ($koneksi)
include 'koneksi.php';

// Menyimpan role dari session dengan fallback string kosong agar aman jika key belum ada
$role = $_SESSION['role'] ?? '';

// Proteksi akses halaman: akun 'pemilik' tidak boleh membuka halaman atau mengirim transaksi kasir
if ($role === 'pemilik') {
    header("Location: dashboard.php");
    exit; // Hentikan eksekusi kode di bawahnya setelah redirect
}

// Mengaktifkan mode exception MySQLi agar setiap error SQL otomatis ditangkap oleh blok try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Menyelaraskan zona waktu PHP ke Waktu Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

// Pastikan keranjang belanja di session selalu ada dan berbentuk array
if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Fungsi bantu untuk menyimpan notifikasi sementara (flash message) lalu redirect (pola PRG)
// Pola PRG (Post-Redirect-Get) mencegah transaksi tersimpan dua kali jika halaman di-refresh
function pesanKasir($tipe, $pesan) {
    $_SESSION['pesan_kasir'] = [
        'tipe'  => $tipe,
        'pesan' => $pesan
    ];

    header("Location: kasir.php");
    exit;
}

// ===== 1. PROSES BATAL TRANSAKSI =====
if (isset($_POST['batal'])) {
    $_SESSION['keranjang'] = [];
    pesanKasir('info', 'Transaksi dibatalkan dan keranjang dikosongkan.');
}

// ===== 2. PROSES TAMBAH PRODUK KE KERANJANG =====
if (isset($_POST['tambah'])) {
    // Membersihkan spasi berlebih pada nama produk dan memvalidasi qty harus bilangan bulat
    $nama = trim($_POST['produk'] ?? '');
    $qty  = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT);

    if ($nama === '') {
        pesanKasir('warning', 'Silakan pilih produk terlebih dahulu.');
    }

    if ($qty === false || $qty < 1) {
        pesanKasir('warning', 'Jumlah produk harus lebih dari 0.');
    }

    try {
        // Prepared statement (?) melindungi query dari SQL Injection
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT kode_produk, nama_produk, harga, stok
             FROM produk
             WHERE LOWER(TRIM(nama_produk)) = LOWER(?)
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "s", $nama);
        mysqli_stmt_execute($stmt);

        $hasil  = mysqli_stmt_get_result($stmt);
        $produk = mysqli_fetch_assoc($hasil);
        mysqli_stmt_close($stmt);

        if (!$produk) {
            pesanKasir('error', 'Produk tidak ditemukan.');
        }

        $kode         = $produk['kode_produk'];
        $qtyKeranjang = (int) ($_SESSION['keranjang'][$kode]['qty'] ?? 0);

        // Cek ketersediaan stok sebelum masuk ke keranjang
        if ((int) $produk['stok'] <= 0) {
            pesanKasir('warning', 'Stok produk sedang habis.');
        }

        if (($qtyKeranjang + $qty) > (int) $produk['stok']) {
            pesanKasir(
                'warning',
                'Stok tidak mencukupi. Stok tersedia: ' . (int) $produk['stok']
            );
        }

        // Jika produk sudah ada di keranjang, tambahkan qty & segarkan harga terbaru dari database
        if (isset($_SESSION['keranjang'][$kode])) {
            $_SESSION['keranjang'][$kode]['qty']   += $qty;
            $_SESSION['keranjang'][$kode]['harga']  = (float) $produk['harga'];
        } else {
            $_SESSION['keranjang'][$kode] = [
                'kode'  => $produk['kode_produk'],
                'nama'  => $produk['nama_produk'],
                'harga' => (float) $produk['harga'],
                'qty'   => $qty
            ];
        }

        pesanKasir('success', 'Produk berhasil ditambahkan ke keranjang.');
    } catch (Throwable $e) {
        error_log($e->getMessage());
        pesanKasir('error', 'Gagal menambahkan produk. Silakan coba lagi.');
    }
}

// ===== 3. PROSES SIMPAN TRANSAKSI =====
if (isset($_POST['simpan'])) {
    // Pastikan keranjang tidak kosong terlebih dahulu sebelum menghitung total & validasi bayar
    if (empty($_SESSION['keranjang'])) {
        pesanKasir('warning', 'Keranjang masih kosong.');
    }

    // Hitung ulang total belanja di sisi server agar nominal tidak bisa dimanipulasi dari browser
    $total = 0;
    foreach ($_SESSION['keranjang'] as $item) {
        $total += (float) $item['harga'] * (int) $item['qty'];
    }

    $bayar = filter_var($_POST['bayar'] ?? null, FILTER_VALIDATE_INT);

    if ($bayar === false || $bayar < 0) {
        pesanKasir('warning', 'Masukkan jumlah pembayaran yang valid.');
    }

    if ($bayar < $total) {
        pesanKasir('warning', 'Uang pembayaran kurang dari total belanja.');
    }

    $transaksiDimulai = false;
    $pesanStokKurang  = '';

    try {
        // Memulai Database Transaction: semua query di bawah wajib sukses bersama atau dibatalkan bersama
        mysqli_begin_transaction($koneksi);
        $transaksiDimulai = true;

        // 3a. Simpan nota utama ke tabel transaksi
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO transaksi (total) VALUES (?)"
        );
        mysqli_stmt_bind_param($stmt, "d", $total);
        mysqli_stmt_execute($stmt);

        // Ambil ID nota yang baru terbentuk (auto increment) untuk relasi detail_transaksi
        $id_transaksi = mysqli_insert_id($koneksi);
        mysqli_stmt_close($stmt);

        // 3b. Proses setiap barang di keranjang: kurangi stok lalu catat detail transaksi
        foreach ($_SESSION['keranjang'] as $item) {
            $kode     = $item['kode'];
            $nama     = $item['nama'];
            $harga    = (float) $item['harga'];
            $qty      = (int) $item['qty'];
            $subtotal = $harga * $qty;

            // Update stok bersyarat (AND stok >= ?) mencegah stok menjadi minus jika ada transaksi bersamaan
            $stmtStok = mysqli_prepare(
                $koneksi,
                "UPDATE produk
                 SET stok = stok - ?
                 WHERE kode_produk = ? AND stok >= ?"
            );
            mysqli_stmt_bind_param($stmtStok, "isi", $qty, $kode, $qty);
            mysqli_stmt_execute($stmtStok);

            // Jika tidak tepat 1 baris yang berubah, artinya stok tidak cukup atau produk sudah terhapus
            if (mysqli_stmt_affected_rows($stmtStok) !== 1) {
                mysqli_stmt_close($stmtStok);
                $pesanStokKurang = 'Stok produk "' . $nama . '" tidak mencukupi atau produk sudah tidak tersedia.';
                throw new Exception($pesanStokKurang);
            }
            mysqli_stmt_close($stmtStok);

            // Simpan rincian barang ke detail_transaksi ("issdid" = int, string, string, double, int, double)
            $stmtDetail = mysqli_prepare(
                $koneksi,
                "INSERT INTO detail_transaksi
                (id_transaksi, kode_produk, nama_produk, harga, qty, subtotal)
                VALUES (?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $stmtDetail,
                "issdid",
                $id_transaksi,
                $kode,
                $nama,
                $harga,
                $qty,
                $subtotal
            );
            mysqli_stmt_execute($stmtDetail);
            mysqli_stmt_close($stmtDetail);
        }

        // Jika seluruh query berhasil, simpan permanen semua perubahan ke database
        mysqli_commit($koneksi);
        $transaksiDimulai = false;

        $kembalian = $bayar - $total;
        // Kosongkan keranjang setelah transaksi berhasil disimpan
        $_SESSION['keranjang'] = [];

        pesanKasir(
            'success',
            'Transaksi berhasil disimpan! Kembalian: Rp ' . number_format($kembalian, 0, ',', '.')
        );
    } catch (Throwable $e) {
        // Jika ada satu saja langkah yang gagal, batalkan seluruh perubahan agar data tetap konsisten
        if ($transaksiDimulai) {
            mysqli_rollback($koneksi);
        }

        error_log($e->getMessage());

        // Tampilkan pesan spesifik jika gagal karena stok, atau pesan umum untuk error teknis lainnya
        $pesanError = ($pesanStokKurang !== '')
            ? $pesanStokKurang
            : 'Transaksi gagal disimpan. Periksa kembali data dan stok produk.';

        pesanKasir('error', $pesanError);
    }
}

// ===== 4. AMBIL & NORMALISASI NOTIFIKASI FLASH =====
$pesanKasir = $_SESSION['pesan_kasir'] ?? null;
unset($_SESSION['pesan_kasir']); // Hapus langsung agar tidak muncul ulang saat di-refresh

// Menyesuaikan pesan berbentuk string biasa dari file edit_keranjang.php & hapus_keranjang.php
if (is_string($pesanKasir)) {
    $tipePesan = 'success';

    if (
        stripos($pesanKasir, 'tidak ditemukan') !== false ||
        stripos($pesanKasir, 'melebihi') !== false ||
        stripos($pesanKasir, 'harus lebih') !== false
    ) {
        $tipePesan = 'warning';
    }

    $pesanKasir = [
        'tipe'  => $tipePesan,
        'pesan' => $pesanKasir
    ];
} elseif (!is_array($pesanKasir) || !isset($pesanKasir['tipe'], $pesanKasir['pesan'])) {
    $pesanKasir = null;
}

// ===== 5. AMBIL DATA PRODUK UNTUK DROPDOWN PENCARIAN & PERHITUNGAN SUBTOTAL JS =====
$daftarProdukTampil = [];
$daftarHarga        = [];
$produkGagalDimuat  = false;

try {
    $queryProduk = mysqli_query(
        $koneksi,
        "SELECT * FROM produk ORDER BY nama_produk ASC"
    );

    while ($p = mysqli_fetch_assoc($queryProduk)) {
        $namaAsli = trim($p['nama_produk']);
        $daftarProdukTampil[] = $namaAsli;
        // Kunci array disimpan huruf kecil agar cocok dengan pencarian input di JavaScript
        $daftarHarga[mb_strtolower($namaAsli, 'UTF-8')] = (float) $p['harga'];
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    $produkGagalDimuat = true;
}

// ===== 6. HITUNG TOTAL KERANJANG UNTUK TAMPILAN =====
$total = 0;
foreach ($_SESSION['keranjang'] as $item) {
    $total += (float) $item['harga'] * (int) $item['qty'];
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <!-- Agar ukuran tampilan menyesuaikan layar HP, tablet, dan laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kasir / Penjualan - Aplikasi Kantin</title>

    <!-- Bootstrap 5.3.3 untuk tata letak grid, tombol, tabel, modal, dan utilitas order -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6.5.2 untuk ikon navigasi dan tombol aksi -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <!-- CSS proyek sendiri; ?v=2 memaksa browser mengambil versi terbaru, bukan cache lama -->
    <link rel="stylesheet" href="style.css?v=2">
</head>

<body>

<!-- TOPBAR / NAVBAR ATAS -->
<nav class="navbar navbar-expand navbar-dark topbar">
    <a href="dashboard.php" class="brand">
        <i class="fa-solid fa-store"></i>
        Aplikasi Penjualan Sederhana Warung/Kantin
    </a>

    <!-- Dropdown profil pengguna; ms-auto mendorong posisinya ke paling kanan -->
    <div class="admin-dropdown dropdown ms-auto">
        <button class="btn btn-link text-white text-decoration-none d-flex align-items-center gap-2 dropdown-toggle shadow-none"
            type="button"
            id="userDropdown"
            data-bs-toggle="dropdown"
            aria-expanded="false">
            <i class="fa-solid fa-circle-user fs-4"></i>
            <div class="text-start d-none d-sm-block">
                <span class="d-block fw-bold" style="font-size:14px;line-height:1">
                    <?= ($role === 'pemilik') ? 'Pemilik' : 'Kasir/Admin'; ?>
                </span>
                <span class="badge <?= ($role === 'pemilik') ? 'bg-warning text-dark' : 'bg-info text-dark'; ?> mt-1"
                    style="font-size:10px">
                    Status
                </span>
            </div>
        </button>

        <ul class="dropdown-menu dropdown-menu-end shadow mt-2"
            aria-labelledby="userDropdown">
            <li>
                <a class="dropdown-item text-danger fw-bold" href="logout.php">
                    <i class="fa-solid fa-arrow-right-from-bracket me-2"></i>
                    Logout
                </a>
            </li>
        </ul>
    </div>
</nav>

<!-- LAYOUT UTAMA: Sidebar di kiri, Konten Utama di kanan -->
<div class="page-layout">
    <!-- SIDEBAR NAVIGASI (bersih tanpa badge, seragam dengan dashboard.php, kategori.php, dan produk.php) -->
    <aside class="sidebar">
        <nav class="nav flex-column" id="sidebarMenu">
            <a class="nav-link d-flex justify-content-between align-items-center" href="dashboard.php">
                <div><i class="fa-solid fa-house"></i><span>Dashboard</span></div>
            </a>

            <!-- Menu operasional: hanya ditampilkan jika role bukan 'pemilik' -->
            <?php if ($role !== 'pemilik'): ?>
            <a class="nav-link d-flex justify-content-between align-items-center" href="kategori.php">
                <div><i class="fa-solid fa-tags"></i><span>Kategori</span></div>
            </a>

            <a class="nav-link d-flex justify-content-between align-items-center" href="produk.php">
                <div><i class="fa-solid fa-layer-group"></i><span>Produk</span></div>
            </a>

            <!-- Class 'active' menandai bahwa halaman Kasir/Penjualan sedang dibuka -->
            <a class="nav-link active d-flex justify-content-between align-items-center" href="kasir.php">
                <div><i class="fa-solid fa-bag-shopping"></i><span>Kasir/Penjualan</span></div>
            </a>
            <?php endif; ?>

            <a class="nav-link d-flex justify-content-between align-items-center" href="riwayat.php">
                <div><i class="fa-regular fa-clock"></i><span>Riwayat</span></div>
            </a>

            <a class="nav-link d-flex justify-content-between align-items-center" href="laporan.php">
                <div><i class="fa-solid fa-book"></i><span>Laporan</span></div>
            </a>

            <!-- Menu Rekap Penjualan: khusus untuk 'pemilik' -->
            <?php if ($role === 'pemilik'): ?>
            <a class="nav-link menu-pemilik d-flex justify-content-between align-items-center" href="rekap.php">
                <div><i class="fa-solid fa-chart-pie"></i><span>Rekap Penjualan</span></div>
            </a>
            <?php endif; ?>
        </nav>
    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main-content">
        <h1 class="page-title">Kasir / Penjualan</h1>
        <p class="breadcrumb-text">Menu &gt; Kasir / Penjualan</p>

        <?php if ($produkGagalDimuat): ?>
            <!-- Peringatan ringan jika daftar produk gagal diambil dari database -->
            <div class="alert alert-danger" role="alert">
                Daftar produk belum dapat dimuat. Pastikan koneksi dan tabel <strong>produk</strong> tersedia.
            </div>
        <?php endif; ?>

        <div class="cashier-panel">
            <div class="row g-4">

                <!-- KOLOM KIRI: FORM CARI & INPUT PRODUK -->
                <div class="col-lg-5">
                    <div class="input-panel">
                        <h3>
                            <i class="fa-solid fa-circle-dollar-to-slot me-2"></i>
                            Cari &amp; Input produk
                        </h3>

                        <form action="kasir.php" method="POST">
                            <div class="input-card">
                                <h4>Tambah ke keranjang</h4>

                                <label class="form-label" for="productSearch">
                                    Cari produk
                                </label>

                                <!-- autocomplete="off" agar riwayat ketikan browser tidak menutupi pilihan datalist -->
                                <input
                                    type="search"
                                    class="form-control"
                                    name="produk"
                                    id="productSearch"
                                    list="productOptions"
                                    placeholder="Cari nama produk..."
                                    autocomplete="off"
                                    required
                                >

                                <!-- Datalist memberi saran otomatis daftar nama produk saat mengetik -->
                                <datalist id="productOptions">
                                    <?php foreach ($daftarProdukTampil as $namaProduk): ?>
                                        <option value="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8'); ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>

                                <label class="form-label mt-3" for="quantity">
                                    Jumlah (qty)
                                </label>

                                <input
                                    type="number"
                                    class="form-control quantity-input"
                                    name="qty"
                                    id="quantity"
                                    min="1"
                                    step="1"
                                    value="1"
                                    required
                                >
                            </div>

                            <!-- Estimasi subtotal otomatis dihitung oleh JavaScript sebelum dikirim -->
                            <div class="subtotal-text">
                                Subtotal:
                                <span id="subtotalProduk">Rp. 0</span>
                            </div>

                            <button type="submit" name="tambah" class="add-cart-button">
                                <i class="fa-solid fa-plus me-2"></i>
                                Tambah ke keranjang
                            </button>
                        </form>
                    </div>
                </div>

                <!-- KOLOM KANAN: KERANJANG BELANJA & PEMBAYARAN -->
                <div class="col-lg-7">
                    <div class="cart-panel">
                        <h2 class="cart-title">
                            Keranjang Belanja
                            (<?= count($_SESSION['keranjang']); ?> Item)
                        </h2>

                        <div class="table-responsive">
                            <table class="table cart-table mb-0">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama produk</th>
                                        <th>Harga</th>
                                        <th>Qty</th>
                                        <th>Subtotal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php if (!empty($_SESSION['keranjang'])): ?>
                                        <?php
                                        $no = 1;
                                        foreach ($_SESSION['keranjang'] as $item):
                                            $subtotal = (float) $item['harga'] * (int) $item['qty'];
                                        ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <td><?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td>Rp <?= number_format((float) $item['harga'], 0, ',', '.'); ?></td>
                                                <td><?= (int) $item['qty']; ?></td>
                                                <td>Rp <?= number_format($subtotal, 0, ',', '.'); ?></td>
                                                <td>
                                                    <!-- Atribut data-* mengirim data item ke modal Edit melalui JavaScript -->
                                                    <button type="button"
                                                        class="btn btn-warning btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalEdit"
                                                        data-kode="<?= htmlspecialchars($item['kode'], ENT_QUOTES, 'UTF-8'); ?>"
                                                        data-nama="<?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8'); ?>"
                                                        data-qty="<?= (int) $item['qty']; ?>">
                                                        <i class="fa-solid fa-pen"></i>
                                                        Edit
                                                    </button>

                                                    <!-- Form hapus item; konfirmasi ditangani JS lewat data-nama -->
                                                    <form action="hapus_keranjang.php"
                                                        method="POST"
                                                        class="form-hapus-keranjang d-inline"
                                                        data-nama="<?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8'); ?>">
                                                        <input type="hidden"
                                                            name="kode"
                                                            value="<?= htmlspecialchars($item['kode'], ENT_QUOTES, 'UTF-8'); ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm">
                                                            <i class="fa-solid fa-trash"></i>
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                Keranjang masih kosong
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="cart-summary">
                            Total Belanja<br>
                            Total:
                            <span id="totalBelanja">
                                Rp. <?= number_format($total, 0, ',', '.'); ?>
                            </span>
                        </div>

                        <!-- FORM PEMBAYARAN -->
                        <form action="kasir.php" method="POST">
                            <div class="payment-row">
                                <label for="payment">Bayar (Rp):</label>
                                <input
                                    type="number"
                                    class="form-control"
                                    name="bayar"
                                    id="payment"
                                    min="0"
                                    step="1"
                                    placeholder="Masukkan bayar"
                                    required
                                >
                            </div>

                            <!-- Kembalian dihitung real-time oleh JavaScript -->
                            <div class="mt-3 text-end">
                                Kembalian:
                                <strong id="change">Rp. 0</strong>
                            </div>

                            <!-- Tombol Simpan ditaruh lebih dulu di HTML agar tombol Enter memicu Simpan (bukan Batal),
                                 sedangkan class order-1/order-2 mempertahankan posisi Batal di kiri & Simpan di kanan -->
                            <div class="cart-actions">
                                <button type="submit"
                                    name="simpan"
                                    class="btn btn-primary order-2">
                                    <i class="fa-solid fa-floppy-disk me-1"></i>
                                    Simpan transaksi
                                </button>

                                <!-- formnovalidate agar Batal tetap jalan walaupun kolom bayar masih kosong -->
                                <button type="submit"
                                    name="batal"
                                    id="btnBatal"
                                    class="btn btn-secondary order-1"
                                    formnovalidate
                                    data-kosong="<?= empty($_SESSION['keranjang']) ? '1' : '0'; ?>">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </main>
</div>

<!-- MODAL EDIT JUMLAH PRODUK DI KERANJANG (di luar <table> agar HTML valid) -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">
                    <i class="fa-solid fa-pen"></i>
                    Edit Jumlah Produk
                </h5>
                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Tutup">
                </button>
            </div>

            <!-- Mengirim perubahan qty ke edit_keranjang.php -->
            <form action="edit_keranjang.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="kode" id="editKode">

                    <div class="mb-3">
                        <label class="form-label">Nama Produk</label>
                        <input type="text"
                            class="form-control"
                            id="editNama"
                            readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jumlah (Qty)</label>
                        <input type="number"
                            name="qty"
                            id="editQty"
                            class="form-control"
                            min="1"
                            step="1"
                            required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit"
                        name="simpan"
                        class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Library SweetAlert2 untuk pop-up notifikasi -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- JavaScript Bootstrap untuk dropdown profil dan modal edit -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // ===== 1. HITUNG SUBTOTAL PRODUK SECARA OTOMATIS =====
    // JSON_HEX_TAG mengamankan karakter '<' dan '>' agar tidak merusak blok <script>
    const hargaProduk = <?= json_encode($daftarHarga, JSON_HEX_TAG); ?>;

    const produk = document.getElementById("productSearch");
    const qty = document.getElementById("quantity");
    const subtotal = document.getElementById("subtotalProduk");

    function hitungSubtotal() {
        const nama = produk.value.trim().toLowerCase();
        const harga = hargaProduk[nama] || 0;
        const jumlah = Math.max(0, parseInt(qty.value, 10) || 0);
        const hasil = harga * jumlah;

        subtotal.textContent = "Rp. " + hasil.toLocaleString("id-ID");
    }

    if (produk && qty && subtotal) {
        produk.addEventListener("input", hitungSubtotal);
        qty.addEventListener("input", hitungSubtotal);
    }

    // ===== 2. HITUNG KEMBALIAN SECARA OTOMATIS =====
    const payment = document.getElementById("payment");
    const change = document.getElementById("change");
    const totalBelanja = <?= (float) $total; ?>;

    function hitungKembalian() {
        const bayar = Number(payment.value) || 0;
        const kembali = bayar - totalBelanja;

        // Math.max(0, kembali) menjaga agar tampilan kembalian tidak menampilkan angka minus
        change.textContent = "Rp. " + Math.max(0, kembali).toLocaleString("id-ID");
    }

    if (payment && change) {
        payment.addEventListener("input", hitungKembalian);
    }

    // ===== 3. MENGISI DATA KE MODAL EDIT SAAT TOMBOL EDIT DIKLIK =====
    const modalEdit = document.getElementById("modalEdit");
    if (modalEdit) {
        modalEdit.addEventListener("show.bs.modal", function (event) {
            const tombol = event.relatedTarget;
            if (!tombol) return;

            document.getElementById("editKode").value = tombol.getAttribute("data-kode") || "";
            document.getElementById("editNama").value = tombol.getAttribute("data-nama") || "";
            document.getElementById("editQty").value = tombol.getAttribute("data-qty") || 1;
        });
    }

    // ===== 4. KONFIRMASI HAPUS ITEM KERANJANG =====
    document.querySelectorAll(".form-hapus-keranjang").forEach((form) => {
        form.addEventListener("submit", function (e) {
            const nama = this.dataset.nama || "produk ini";
            if (!confirm(`Yakin ingin menghapus "${nama}" dari keranjang?`)) {
                e.preventDefault();
            }
        });
    });

    // ===== 5. KONFIRMASI BATAL TRANSAKSI (JIKA KERANJANG BERISI ITEM) =====
    const btnBatal = document.getElementById("btnBatal");
    if (btnBatal) {
        btnBatal.addEventListener("click", function (e) {
            // Jika keranjang masih berisi barang, minta konfirmasi agar tidak terklik tanpa sengaja
            if (this.dataset.kosong === "0") {
                if (!confirm("Yakin ingin membatalkan transaksi dan mengosongkan keranjang?")) {
                    e.preventDefault();
                }
            }
        });
    }
</script>

<!-- ===== 6. NOTIFIKASI SWEETALERT2 DARI SESSION FLASH ===== -->
<?php if ($pesanKasir): ?>
<script>
    Swal.fire({
        icon: <?= json_encode($pesanKasir['tipe'], JSON_HEX_TAG); ?>,
        title: <?= json_encode(
            $pesanKasir['tipe'] === 'success' ? 'Berhasil!' :
            ($pesanKasir['tipe'] === 'warning' ? 'Perhatian!' :
            ($pesanKasir['tipe'] === 'info' ? 'Informasi' : 'Gagal!')),
            JSON_HEX_TAG
        ); ?>,
        text: <?= json_encode($pesanKasir['pesan'], JSON_HEX_TAG); ?>,
        confirmButtonColor: '#1470f9'
    });
</script>
<?php endif; ?>

</body>
</html>