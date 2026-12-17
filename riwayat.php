<?php
// Memastikan pengguna sudah login sebelum membuka halaman riwayat
include 'cek_login.php';
// Menghubungkan halaman dengan database MySQL ($koneksi)
include 'koneksi.php';

// Mengatur zona waktu PHP ke Waktu Indonesia Barat (WIB) agar filter tanggal sinkron
date_default_timezone_set('Asia/Jakarta');

// Menyimpan role pengguna dengan fallback string kosong agar aman jika key session belum ada
// Halaman Riwayat boleh diakses oleh Pemilik maupun Kasir/Admin (tanpa redirect)
$role = $_SESSION['role'] ?? '';

// Menangkap nilai filter pencarian dan rentang tanggal dari URL (?search=...&date=...)
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date   = isset($_GET['date']) ? $_GET['date'] : 'all';

// Whitelist nilai filter tanggal agar input URL sembarangan otomatis kembali ke 'all'
$daftar_filter_tanggal = ['all', 'today', 'week', 'month', 'last_month'];
if (!in_array($date, $daftar_filter_tanggal, true)) {
    $date = 'all';
}

// Menyiapkan penampung data transaksi, rincian per transaksi, dan status query
$daftar_transaksi     = [];
$detail_per_transaksi = [];
$tabel_detail_ada     = false;
$query_gagal          = false;

try {
    // Mengecek keberadaan tabel 'transaksi' dan 'detail_transaksi' sebelum menjalankan query
    $cek_transaksi = mysqli_query($koneksi, "SHOW TABLES LIKE 'transaksi'");
    $tabel_trx_ada = ($cek_transaksi && mysqli_num_rows($cek_transaksi) > 0);

    $cek_detail = mysqli_query($koneksi, "SHOW TABLES LIKE 'detail_transaksi'");
    $tabel_detail_ada = ($cek_detail && mysqli_num_rows($cek_detail) > 0);

    if ($tabel_trx_ada) {
        // Array penampung syarat WHERE, string tipe parameter ('s'/'i'), dan nilai parameter untuk prepared statement
        $where  = [];
        $types  = '';
        $params = [];

        // ===== 1. FILTER PENCARIAN (No. Transaksi atau Nama Produk) =====
        if ($search !== '') {
            // Tanda '%' artinya cocok dengan teks di awal, tengah, maupun akhir
            $likeSearch = '%' . $search . '%';

            if ($tabel_detail_ada) {
                // EXISTS mengecek apakah di dalam rincian transaksi tersebut ada produk yang namanya cocok
                $where[] = "(
                    CONCAT('TRX-', t.id_transaksi) LIKE ?
                    OR CAST(t.id_transaksi AS CHAR) LIKE ?
                    OR EXISTS (
                        SELECT 1 FROM detail_transaksi d
                        WHERE d.id_transaksi = t.id_transaksi
                        AND d.nama_produk LIKE ?
                    )
                )";
                $types   .= 'sss';
                $params[] = $likeSearch;
                $params[] = $likeSearch;
                $params[] = $likeSearch;
            } else {
                // Fallback jika tabel detail_transaksi belum tersedia: cari hanya berdasarkan nomor nota
                $where[] = "(
                    CONCAT('TRX-', t.id_transaksi) LIKE ?
                    OR CAST(t.id_transaksi AS CHAR) LIKE ?
                )";
                $types   .= 'ss';
                $params[] = $likeSearch;
                $params[] = $likeSearch;
            }
        }

        // ===== 2. FILTER RENTANG TANGGAL (dihitung dari WIB via DateTimeImmutable) =====
        $sekarang = new DateTimeImmutable('today');

        if ($date === 'today') {
            $where[]  = "DATE(t.tanggal) = ?";
            $types   .= 's';
            $params[] = $sekarang->format('Y-m-d');
        } elseif ($date === 'week') {
            // 7 hari kalender terakhir termasuk hari ini (hari ini + 6 hari ke belakang)
            $where[]  = "DATE(t.tanggal) >= ?";
            $types   .= 's';
            $params[] = $sekarang->modify('-6 days')->format('Y-m-d');
        } elseif ($date === 'month') {
            $where[]  = "MONTH(t.tanggal) = ? AND YEAR(t.tanggal) = ?";
            $types   .= 'ii';
            $params[] = (int) $sekarang->format('n'); // Angka bulan 1-12
            $params[] = (int) $sekarang->format('Y'); // Angka tahun 4 digit
        } elseif ($date === 'last_month') {
            // Mulai dari tanggal 1 bulan ini lalu mundur 1 bulan agar tidak meleset saat tanggal 31
            $bulanLalu = $sekarang->modify('first day of this month')->modify('-1 month');
            $where[]  = "MONTH(t.tanggal) = ? AND YEAR(t.tanggal) = ?";
            $types   .= 'ii';
            $params[] = (int) $bulanLalu->format('n');
            $params[] = (int) $bulanLalu->format('Y');
        }

        // Merangkai query utama; tambah id_transaksi DESC agar urutan tetap pasti bila jamnya sama
        $sql = "SELECT * FROM transaksi t";
        if (count($where) > 0) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
        $sql .= " ORDER BY t.tanggal DESC, t.id_transaksi DESC";

        // Eksekusi query utama menggunakan Prepared Statement agar aman dari SQL Injection
        $stmt = mysqli_prepare($koneksi, $sql);
        if ($stmt) {
            // Jika ada filter aktif, tempelkan parameter secara dinamis memakai operator unpacking (...)
            if (!empty($params)) {
                mysqli_stmt_bind_param($stmt, $types, ...$params);
            }

            mysqli_stmt_execute($stmt);
            $hasilTransaksi = mysqli_stmt_get_result($stmt);

            if ($hasilTransaksi) {
                while ($trx = mysqli_fetch_assoc($hasilTransaksi)) {
                    $daftar_transaksi[] = $trx;
                }
            } else {
                $query_gagal = true;
            }

            mysqli_stmt_close($stmt);
        } else {
            $query_gagal = true;
        }

        // ===== 3. AMBIL SEMUA DETAIL TRANSAKSI DALAM 1 QUERY (mencegah N+1 query) =====
        if (!$query_gagal && $tabel_detail_ada && count($daftar_transaksi) > 0) {
            // Kumpulkan seluruh ID transaksi yang sedang ditampilkan
            $daftar_id = array_map(static function ($trx) {
                return (int) $trx['id_transaksi'];
            }, $daftar_transaksi);

            // Buat placeholder '?,?,?' sebanyak jumlah ID yang ditemukan
            $placeholders = implode(',', array_fill(0, count($daftar_id), '?'));
            $detailTypes  = str_repeat('i', count($daftar_id));

            $sqlDetail  = "SELECT * FROM detail_transaksi WHERE id_transaksi IN ($placeholders)";
            $stmtDetail = mysqli_prepare($koneksi, $sqlDetail);

            if ($stmtDetail) {
                mysqli_stmt_bind_param($stmtDetail, $detailTypes, ...$daftar_id);
                mysqli_stmt_execute($stmtDetail);
                $hasilDetail = mysqli_stmt_get_result($stmtDetail);

                if ($hasilDetail) {
                    // Kelompokkan rincian barang berdasarkan id_transaksi agar modal tinggal membaca array
                    while ($item = mysqli_fetch_assoc($hasilDetail)) {
                        $idTrx = (int) $item['id_transaksi'];
                        $detail_per_transaksi[$idTrx][] = $item;
                    }
                }

                mysqli_stmt_close($stmtDetail);
            }
        }
    } else {
        $query_gagal = true;
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    $query_gagal = true;
}

// Penanda apakah pengguna sedang memakai filter pencarian atau tanggal
$filter_aktif = ($search !== '' || $date !== 'all');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <!-- Agar ukuran tampilan menyesuaikan layar HP, tablet, dan laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riwayat Transaksi - Aplikasi Kantin</title>

    <!-- Bootstrap 5.3.3 untuk tata letak grid, tabel, tombol, dropdown, dan modal -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6.5.2 untuk ikon navigasi dan tombol detail -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <!-- CSS proyek sendiri; ?v=2 memaksa browser mengambil versi terbaru (bukan cache lama) -->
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

    <!-- SIDEBAR NAVIGASI (bersih tanpa badge, seragam dengan halaman lainnya) -->
    <aside class="sidebar">
        <nav class="nav flex-column" id="sidebarMenu">

            <a class="nav-link d-flex justify-content-between align-items-center" href="dashboard.php">
                <div><i class="fa-solid fa-house"></i><span>Dashboard</span></div>
            </a>

            <!-- Menu operasional: disembunyikan dari Pemilik, tampil untuk selain 'pemilik' (Kasir/Admin) -->
            <?php if ($role !== 'pemilik'): ?>
            <a class="nav-link d-flex justify-content-between align-items-center" href="kategori.php">
                <div><i class="fa-solid fa-tags"></i><span>Kategori</span></div>
            </a>

            <a class="nav-link d-flex justify-content-between align-items-center" href="produk.php">
                <div><i class="fa-solid fa-layer-group"></i><span>Produk</span></div>
            </a>

            <a class="nav-link d-flex justify-content-between align-items-center" href="kasir.php">
                <div><i class="fa-solid fa-bag-shopping"></i><span>Kasir/Penjualan</span></div>
            </a>
            <?php endif; ?>

            <!-- Class 'active' menandai bahwa halaman Riwayat sedang dibuka -->
            <a class="nav-link active d-flex justify-content-between align-items-center" href="riwayat.php">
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

        <h1 class="page-title">Riwayat Transaksi</h1>
        <p class="breadcrumb-text">Menu &gt; Riwayat Transaksi</p>

        <section class="history-panel">

            <!-- HEADER PANEL & FORM FILTER -->
            <div class="row align-items-center g-3">

                <div class="col-lg-4">
                    <h2 class="panel-heading">Daftar Transaksi</h2>
                </div>

                <div class="col-lg-8">
                    <!-- method="GET" agar parameter filter tampil di URL dan bisa dibaca lewat $_GET -->
                    <form action="riwayat.php"
                          method="GET"
                          class="d-flex flex-wrap gap-2 justify-content-lg-end filter-area">

                        <input type="search"
                               name="search"
                               class="form-control filter-input"
                               style="max-width:340px"
                               placeholder="Cari No. Transaksi (TRX-1) atau Produk..."
                               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">

                        <select name="date"
                                class="form-select filter-input"
                                style="width:165px">
                            <option value="all" <?= ($date === 'all') ? 'selected' : ''; ?>>
                                Semua Tanggal
                            </option>
                            <option value="today" <?= ($date === 'today') ? 'selected' : ''; ?>>
                                Hari ini
                            </option>
                            <option value="week" <?= ($date === 'week') ? 'selected' : ''; ?>>
                                7 hari terakhir
                            </option>
                            <option value="month" <?= ($date === 'month') ? 'selected' : ''; ?>>
                                Bulan ini
                            </option>
                            <option value="last_month" <?= ($date === 'last_month') ? 'selected' : ''; ?>>
                                Bulan lalu
                            </option>
                        </select>

                        <button type="submit" class="btn filter-button">
                            Filter
                        </button>

                        <!-- Tombol Reset hanya muncul saat pengguna sedang menerapkan pencarian atau filter tanggal -->
                        <?php if ($filter_aktif): ?>
                            <a href="riwayat.php"
                               class="btn btn-outline-secondary d-flex align-items-center"
                               style="min-height:46px;border-radius:10px"
                               title="Reset Filter">
                                Reset
                            </a>
                        <?php endif; ?>

                    </form>
                </div>

            </div>

            <!-- TABEL DAFTAR TRANSAKSI -->
            <div class="table-responsive mt-3">
                <table class="table history-table mb-0 align-middle text-center">

                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>No Transaksi</th>
                            <th>Tanggal transaksi</th>
                            <th>Total</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($query_gagal): ?>
                        <!-- Tampil jika tabel transaksi belum tersedia atau query bermasalah -->
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">
                                Data transaksi belum dapat dimuat.
                            </td>
                        </tr>
                    <?php elseif (count($daftar_transaksi) > 0): ?>
                        <?php foreach ($daftar_transaksi as $index => $trx):
                            $no      = $index + 1;
                            $id      = (int) $trx['id_transaksi'];
                            $idModal = "modalDetail" . $id;
                            // Cegah error strtotime(null) pada PHP 8.1+ bila kolom tanggal kosong
                            $ts      = !empty($trx['tanggal']) ? strtotime($trx['tanggal']) : false;
                            $tanggal = ($ts !== false) ? date('d/m/Y, H.i', $ts) : '-';
                        ?>
                            <tr>
                                <td><?= $no; ?></td>
                                <td>TRX-<?= $id; ?></td>
                                <td><?= htmlspecialchars($tanggal, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>Rp. <?= number_format((float) $trx['total'], 0, ',', '.'); ?></td>
                                <td>
                                    <!-- Membuka modal detail milik transaksi ini sesuai ID uniknya -->
                                    <button type="button"
                                            class="btn btn-sm btn-info text-white fw-semibold"
                                            data-bs-toggle="modal"
                                            data-bs-target="#<?= $idModal; ?>">
                                        <i class="fa-solid fa-eye me-1"></i>
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Membedakan antara database masih kosong dengan hasil filter tidak ditemukan -->
                        <tr>
                            <td colspan="5" class="text-center py-3">
                                <?= $filter_aktif ? 'Transaksi tidak ditemukan untuk filter ini.' : 'Belum ada transaksi.'; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>

                </table>
            </div>

        </section>

    </main>

</div>

<!-- MODAL DETAIL TRANSAKSI (diletakkan di luar <table> agar struktur HTML valid) -->
<?php if (!$query_gagal && count($daftar_transaksi) > 0): ?>
    <?php foreach ($daftar_transaksi as $trx):
        $id           = (int) $trx['id_transaksi'];
        $idModal      = "modalDetail" . $id;
        $ts           = !empty($trx['tanggal']) ? strtotime($trx['tanggal']) : false;
        $tanggal      = ($ts !== false) ? date('d/m/Y, H.i', $ts) : '-';
        // Ambil daftar item dari array yang sudah dikelompokkan (tanpa query ulang ke database)
        $detail_items = $detail_per_transaksi[$id] ?? [];
    ?>

    <div class="modal fade"
         id="<?= $idModal; ?>"
         tabindex="-1"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content"
                 style="background-color:#ebf0ec;
                        border:1px solid #a3b8b0;
                        border-radius:12px;">

                <div class="modal-body p-4">

                    <h4 class="mb-1" style="color:#212529">
                        Detail Transaksi: TRX-<?= $id; ?>
                    </h4>

                    <p class="mb-3" style="color:#212529;font-size:16px">
                        Tgl: <?= htmlspecialchars($tanggal, ENT_QUOTES, 'UTF-8'); ?>
                    </p>

                    <h5 class="fw-bold mb-2">Detail item</h5>

                    <div class="table-responsive">
                        <table class="table table-bordered mb-0 align-middle"
                               style="border-color:#9baea7">
                            <thead>
                                <tr>
                                    <th style="background-color:#8c9c97;color:white;font-weight:normal">
                                        Nama Produk
                                    </th>
                                    <th class="text-center"
                                        style="background-color:#8c9c97;color:white;font-weight:normal;width:20%">
                                        Qty
                                    </th>
                                    <th style="background-color:#8c9c97;color:white;font-weight:normal">
                                        Total
                                    </th>
                                </tr>
                            </thead>

                            <tbody style="background-color:#f8f9fa">
                            <?php if (count($detail_items) > 0): ?>
                                <?php foreach ($detail_items as $item): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="text-center"><?= (int) $item['qty']; ?></td>
                                        <td>Rp. <?= number_format((float) $item['subtotal'], 0, ',', '.'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <!-- Pesan pengaman jika nota tidak memiliki baris rincian barang -->
                                <tr>
                                    <td colspan="3" class="text-center text-muted">
                                        Detail item tidak tersedia.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-end mt-4 mb-4">
                        <h4 class="fw-bold m-0" style="color:#000">
                            Total Bayar:
                            Rp. <?= number_format((float) $trx['total'], 0, ',', '.'); ?>
                        </h4>
                    </div>

                    <div class="text-start mt-2">
                        <button type="button"
                                class="btn fw-semibold"
                                data-bs-dismiss="modal"
                                style="background-color:#9cbced;
                                       color:#1a1a1a;
                                       border-radius:8px;
                                       padding:6px 16px;">
                            <i class="fa-solid fa-arrow-left me-1"></i>
                            Kembali
                        </button>
                    </div>

                </div>

            </div>
        </div>

    </div>

    <?php endforeach; ?>
<?php endif; ?>

<!-- JavaScript Bootstrap (wajib untuk dropdown profil dan modal detail transaksi) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>