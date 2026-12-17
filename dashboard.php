<?php
// Memastikan pengguna sudah login sebelum bisa membuka halaman dashboard
include 'cek_login.php';
// Menghubungkan halaman ini dengan database MySQL ($koneksi)
include 'koneksi.php';

// Mengatur zona waktu PHP ke Waktu Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

// Menyimpan role pengguna ke variabel agar lebih ringkas dan aman jika session kosong
$role = $_SESSION['role'] ?? '';
// Mengambil tanggal hari ini versi WIB (format YYYY-MM-DD) agar sinkron dengan query MySQL
$hari_ini = date('Y-m-d');

// Nilai awal kartu ringkasan (mencegah error jika tabel transaksi belum ada atau masih kosong)
$omzet_hari_ini = 0;
$jumlah_transaksi = 0;

// Mengambil total omzet dan jumlah transaksi hari ini dengan blok try/catch agar tidak fatal error
try {
    // Mengecek terlebih dahulu apakah tabel 'transaksi' sudah ada di database
    $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'transaksi'");

    if ($cek_tabel && mysqli_num_rows($cek_tabel) > 0) {
        // COUNT(*) menghitung jumlah nota, COALESCE mengubah nilai NULL menjadi 0 saat belum ada transaksi
        $q_trx = mysqli_query(
            $koneksi,
            "SELECT
                COUNT(*) AS jml,
                COALESCE(SUM(total), 0) AS omzet
             FROM transaksi
             WHERE DATE(tanggal) = '$hari_ini'"
        );

        // Menyimpan hasil query ke variabel angka bulat (int)
        if ($q_trx && $data_trx = mysqli_fetch_assoc($q_trx)) {
            $jumlah_transaksi = (int) $data_trx['jml'];
            $omzet_hari_ini = (int) $data_trx['omzet'];
        }
    }
} catch (Throwable $e) {
    // Jika terjadi kesalahan query, kembalikan nilai kartu ke 0
    $omzet_hari_ini = 0;
    $jumlah_transaksi = 0;
}

// Menyiapkan variabel hasil query produk stok rendah
$q_stok_rendah = false;

// Mengambil daftar produk dengan sisa stok <= 5, diurutkan dari stok paling sedikit
try {
    $cek_produk = mysqli_query($koneksi, "SHOW TABLES LIKE 'produk'");

    if ($cek_produk && mysqli_num_rows($cek_produk) > 0) {
        $q_stok_rendah = mysqli_query(
            $koneksi,
            "SELECT kode_produk, nama_produk, stok
             FROM produk
             WHERE stok <= 5
             ORDER BY stok ASC, nama_produk ASC"
        );
    }
} catch (Throwable $e) {
    // Biarkan bernilai false agar tampilan bisa membedakan error/tabel kosong dengan stok aman
    $q_stok_rendah = false;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <!-- Agar ukuran tampilan menyesuaikan layar HP, tablet, dan laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard Aplikasi Kantin</title>

    <!-- Bootstrap 5.3.3 untuk tata letak, tabel, dropdown, dan utilitas class -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    />

    <!-- Font Awesome 6.5.2 untuk ikon toko, menu sidebar, kartu, dan peringatan -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    />

    <!-- CSS proyek sendiri; ?v=2 memaksa browser mengambil file terbaru (bukan cache lama) -->
    <link rel="stylesheet" href="style.css?v=2" />
</head>

<body>

<!-- TOPBAR / NAVBAR ATAS -->
<nav class="navbar navbar-expand navbar-dark topbar">
    <!-- Logo dan nama aplikasi; mengarah kembali ke dashboard saat diklik -->
    <a href="dashboard.php" class="brand">
        <i class="fa-solid fa-store"></i>
        Aplikasi Penjualan Sederhana Warung/Kantin
    </a>

    <!-- Menu dropdown profil user; class ms-auto mendorong posisinya ke paling kanan -->
    <div class="admin-dropdown dropdown ms-auto">
        <button
            class="btn btn-link text-white text-decoration-none d-flex align-items-center gap-2 dropdown-toggle shadow-none"
            type="button"
            id="userDropdown"
            data-bs-toggle="dropdown"
            aria-expanded="false"
        >
            <i class="fa-solid fa-circle-user fs-4"></i>

            <div class="text-start d-none d-sm-block">
                <!-- Menampilkan label nama role sesuai akun yang login -->
                <span class="d-block fw-bold" style="font-size: 14px; line-height: 1">
                    <?= ($role === 'pemilik') ? 'Pemilik' : 'Kasir/Admin'; ?>
                </span>

                <!-- Warna badge status: kuning untuk Pemilik, biru muda untuk Kasir/Admin -->
                <span
                    class="badge <?= ($role === 'pemilik') ? 'bg-warning text-dark' : 'bg-info text-dark'; ?> mt-1"
                    style="font-size: 10px"
                >
                    Status
                </span>
            </div>
        </button>

        <!-- Pilihan menu dropdown untuk keluar dari akun (menghapus session di logout.php) -->
        <ul
            class="dropdown-menu dropdown-menu-end shadow mt-2"
            aria-labelledby="userDropdown"
        >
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
    <!-- SIDEBAR NAVIGASI (tanpa badge agar bersih dan seragam) -->
    <aside class="sidebar">
        <nav class="nav flex-column" id="sidebarMenu">
            <!-- Menu Dashboard: tampil untuk Pemilik maupun Kasir/Admin; class 'active' menandai halaman aktif -->
            <a
                class="nav-link active d-flex justify-content-between align-items-center"
                href="dashboard.php"
            >
                <div><i class="fa-solid fa-house"></i><span>Dashboard</span></div>
            </a>

            <!-- Menu operasional: disembunyikan dari Pemilik, tampil untuk selain 'pemilik' (Kasir/Admin) -->
            <?php if ($role !== 'pemilik'): ?>
            <a
                class="nav-link d-flex justify-content-between align-items-center"
                href="kategori.php"
            >
                <div><i class="fa-solid fa-tags"></i><span>Kategori</span></div>
            </a>

            <a
                class="nav-link d-flex justify-content-between align-items-center"
                href="produk.php"
            >
                <div><i class="fa-solid fa-layer-group"></i><span>Produk</span></div>
            </a>

            <a
                class="nav-link d-flex justify-content-between align-items-center"
                href="kasir.php"
            >
                <div><i class="fa-solid fa-bag-shopping"></i><span>Kasir/Penjualan</span></div>
            </a>
            <?php endif; ?>

            <!-- Menu Riwayat & Laporan: tampil untuk Pemilik maupun Kasir/Admin -->
            <a
                class="nav-link d-flex justify-content-between align-items-center"
                href="riwayat.php"
            >
                <div><i class="fa-regular fa-clock"></i><span>Riwayat</span></div>
            </a>

            <a
                class="nav-link d-flex justify-content-between align-items-center"
                href="laporan.php"
            >
                <div><i class="fa-solid fa-book"></i><span>Laporan</span></div>
            </a>

            <!-- Menu Rekap Penjualan: khusus ditampilkan jika role adalah 'pemilik' -->
            <?php if ($role === 'pemilik'): ?>
            <a
                class="nav-link menu-pemilik d-flex justify-content-between align-items-center"
                href="rekap.php"
            >
                <div><i class="fa-solid fa-chart-pie"></i><span>Rekap Penjualan</span></div>
            </a>
            <?php endif; ?>
        </nav>
    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main-content">
        <!-- Judul halaman dan penunjuk lokasi menu (breadcrumb) -->
        <section id="ringkasan">
            <h1 class="page-title">Dashboard</h1>
            <p class="breadcrumb-text">Menu &gt; Dashboard</p>
        </section>

        <!-- BARIS 2 KARTU RINGKASAN HARI INI -->
        <section class="summary-row">
            <!-- Kartu 1: Total pendapatan (omzet) hari ini -->
            <div class="summary-card sales-card">
                <div>
                    <p class="summary-label">Omzet hari ini</p>
                    <!-- number_format mengubah angka menjadi format ribuan Indonesia (contoh: 50.000) -->
                    <h2 class="summary-value" id="totalOmzet">
                        Rp. <?= number_format($omzet_hari_ini, 0, ',', '.'); ?>
                    </h2>
                </div>

                <i class="fa-solid fa-box summary-icon"></i>
            </div>

            <!-- Kartu 2: Banyaknya transaksi hari ini -->
            <div class="summary-card transaction-card">
                <div>
                    <p class="summary-label">Jumlah Transaksi</p>
                    <h2 class="summary-value" id="totalTransaksi">
                        <?= $jumlah_transaksi; ?> Transaksi
                    </h2>
                </div>

                <i class="fa-solid fa-cart-shopping summary-icon"></i>
            </div>
        </section>

        <!-- KARTU TABEL PERINGATAN STOK RENDAH (STOK <= 5) -->
        <section class="product-card" id="produk">
            <div class="product-header">
                <i class="fa-solid fa-triangle-exclamation"></i> Stok rendah
            </div>

            <hr class="white-line" />

            <div class="product-body">
                <!-- Input pencarian cepat langsung di tabel tanpa reload halaman -->
                <div class="px-2 mb-3">
                    <input
                        type="search"
                        id="stokSearchInput"
                        class="form-control"
                        placeholder="Cari kode produk atau nama produk..."
                    />
                </div>

                <!-- table-responsive membuat tabel bisa digeser ke samping pada layar kecil -->
                <div class="table-responsive px-2">
                    <table class="table table-bordered custom-table align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode produk</th>
                                <th>Nama produk</th>
                                <th>Sisa stok</th>
                            </tr>
                        </thead>
                        <tbody id="productTable">
                            <?php if ($q_stok_rendah === false): ?>
                                <!-- Tampil jika tabel produk belum tersedia atau query gagal -->
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">
                                        Data produk belum dapat dimuat.
                                    </td>
                                </tr>
                            <?php elseif (mysqli_num_rows($q_stok_rendah) > 0): ?>
                                <?php
                                $no = 1;
                                // Mengulang setiap baris produk stok <= 5 dari database
                                while ($row = mysqli_fetch_assoc($q_stok_rendah)):
                                ?>
                                    <!-- Class stok-row dipakai JavaScript sebagai penanda baris yang bisa dicari -->
                                    <tr class="stok-row">
                                        <td><?= $no++; ?></td>
                                        <!-- htmlspecialchars mencegah karakter HTML berbahaya (XSS) merusak tabel -->
                                        <td><?= htmlspecialchars($row['kode_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= htmlspecialchars($row['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="fw-bold text-danger"><?= (int) $row['stok']; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                                <!-- Baris tersembunyi; muncul lewat JS jika hasil pencarian tidak ada yang cocok -->
                                <tr id="noSearchResult" class="d-none">
                                    <td colspan="4" class="text-center text-muted py-3">
                                        Produk tidak ditemukan.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <!-- Tampil jika query berhasil dan tidak ada produk dengan stok <= 5 -->
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">
                                        Semua stok produk aman (lebih dari 5).
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

<!-- JavaScript Bootstrap (wajib agar menu dropdown profil bisa diklik) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Ambil elemen kotak pencarian, semua baris produk stok rendah, dan baris pesan kosong pencarian
    const stokSearchInput = document.getElementById('stokSearchInput');
    const stokRows = document.querySelectorAll('#productTable tr.stok-row');
    const noSearchResult = document.getElementById('noSearchResult');

    // Jalankan fitur pencarian hanya jika kotak pencarian ada dan minimal ada 1 baris data produk
    if (stokSearchInput && stokRows.length > 0) {
        // Event 'input' langsung aktif setiap kali pengguna mengetik atau menghapus karakter
        stokSearchInput.addEventListener('input', function () {
            // Ubah ke huruf kecil dan hapus spasi awal/akhir agar pencarian tidak sensitif huruf besar
            const keyword = this.value.toLowerCase().trim();
            let jumlahTampil = 0;

            stokRows.forEach((row) => {
                // cells[1] adalah kolom Kode produk, cells[2] adalah kolom Nama produk
                const kode = row.cells[1].textContent.toLowerCase();
                const nama = row.cells[2].textContent.toLowerCase();
                const cocok = kode.includes(keyword) || nama.includes(keyword);

                // Tampilkan baris jika cocok, sembunyikan jika tidak cocok
                row.style.display = cocok ? '' : 'none';
                if (cocok) jumlahTampil++;
            });

            // Tampilkan pesan "Produk tidak ditemukan." bila tidak ada satu pun baris yang cocok
            if (noSearchResult) {
                noSearchResult.classList.toggle('d-none', jumlahTampil > 0);
            }
        });
    }
</script>

</body>
</html>