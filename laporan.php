<?php
// Memastikan pengguna sudah login sebelum membuka halaman laporan
include 'cek_login.php';
// Menghubungkan halaman dengan database MySQL ($koneksi)
include 'koneksi.php';

// Mengatur zona waktu PHP ke Waktu Indonesia Barat (WIB) agar default bulan & tahun akurat
date_default_timezone_set('Asia/Jakarta');

// Menyimpan role pengguna dengan fallback string kosong agar aman jika key session belum ada
// Halaman Laporan dapat diakses oleh Pemilik maupun Kasir/Admin (tanpa redirect)
$role = $_SESSION['role'] ?? '';

// Menangkap parameter filter dari URL (?bulan=...&tahun=...&kategori=...)
// Jika belum dipilih, gunakan bulan & tahun saat ini
$bulan         = (int) ($_GET['bulan'] ?? date('n'));
$tahun         = (int) ($_GET['tahun'] ?? date('Y'));
$pilihKategori = trim($_GET['kategori'] ?? '');

// Validasi batas nilai bulan (1-12) dan tahun (2000-2100) agar query tanggal selalu valid
if ($bulan < 1 || $bulan > 12) {
    $bulan = (int) date('n');
}

if ($tahun < 2000 || $tahun > 2100) {
    $tahun = (int) date('Y');
}

// Daftar nama bulan Indonesia untuk pilihan dropdown filter, judul PDF, dan nama file export
$namaBulan = [
    1  => 'Januari',
    2  => 'Februari',
    3  => 'Maret',
    4  => 'April',
    5  => 'Mei',
    6  => 'Juni',
    7  => 'Juli',
    8  => 'Agustus',
    9  => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

// Menghitung tanggal awal bulan (tanggal 01) dan akhir bulan ('t' otomatis menyesuaikan 28/29/30/31 hari)
$mulai   = sprintf('%04d-%02d-01', $tahun, $bulan);
$selesai = date('Y-m-t', strtotime($mulai));

// Nilai awal penampung data agar tampilan tetap aman walau tabel kosong atau terjadi error
$daftar_kategori       = [];
$daftar_produk_terjual = [];
$ringkasan             = [
    'omzet'           => 0,
    'total_produk'    => 0,
    'total_transaksi' => 0
];
$query_gagal = false;

try {
    // ===== 1. AMBIL DAFTAR KATEGORI UNTUK DROPDOWN FILTER =====
    $cek_kat = mysqli_query($koneksi, "SHOW TABLES LIKE 'kategori'");
    if ($cek_kat && mysqli_num_rows($cek_kat) > 0) {
        $queryKategori = mysqli_query($koneksi, "
            SELECT nama_kategori FROM kategori
            WHERE nama_kategori IS NOT NULL AND nama_kategori != ''
            ORDER BY nama_kategori ASC
        ");

        if ($queryKategori) {
            while ($kat = mysqli_fetch_assoc($queryKategori)) {
                $daftar_kategori[] = $kat['nama_kategori'];
            }
        }
    }

    // ===== 2. CEK KETERSEDIAAN TABEL UTAMA LAPORAN =====
    $cek_trx    = mysqli_query($koneksi, "SHOW TABLES LIKE 'transaksi'");
    $cek_detail = mysqli_query($koneksi, "SHOW TABLES LIKE 'detail_transaksi'");
    $cek_produk = mysqli_query($koneksi, "SHOW TABLES LIKE 'produk'");

    $tabel_siap = (
        $cek_trx && mysqli_num_rows($cek_trx) > 0 &&
        $cek_detail && mysqli_num_rows($cek_detail) > 0 &&
        $cek_produk && mysqli_num_rows($cek_produk) > 0
    );

    if ($tabel_siap) {
        // Menyusun kondisi WHERE & parameter Prepared Statement secara dinamis
        $where  = ["DATE(t.tanggal) BETWEEN ? AND ?"];
        $types  = 'ss';
        $params = [$mulai, $selesai];

        // Jika kategori dipilih, cocokkan tanpa peduli huruf besar/kecil maupun spasi berlebih
        if ($pilihKategori !== '') {
            $where[]  = "LOWER(TRIM(p.kategori)) = LOWER(TRIM(?))";
            $types   .= 's';
            $params[] = $pilihKategori;
        }

        $whereSQL = "WHERE " . implode(" AND ", $where);

        // ===== 3. QUERY KARTU RINGKASAN (Omzet, Total Item Terjual, Total Nota) =====
        // LEFT JOIN produk dipakai agar transaksi lama tetap terhitung walau produk aslinya sudah dihapus
        // COUNT(DISTINCT t.id_transaksi) mencegah 1 nota yang berisi banyak barang terhitung berulang kali
        $sqlRingkasan = "
            SELECT
                COALESCE(SUM(d.subtotal), 0) AS omzet,
                COALESCE(SUM(d.qty), 0) AS total_produk,
                COUNT(DISTINCT t.id_transaksi) AS total_transaksi
            FROM transaksi t
            JOIN detail_transaksi d
                ON t.id_transaksi = d.id_transaksi
            LEFT JOIN produk p
                ON LOWER(TRIM(d.kode_produk)) = LOWER(TRIM(p.kode_produk))
            $whereSQL
        ";

        $stmtRingkasan = mysqli_prepare($koneksi, $sqlRingkasan);
        if ($stmtRingkasan) {
            mysqli_stmt_bind_param($stmtRingkasan, $types, ...$params);
            mysqli_stmt_execute($stmtRingkasan);
            $hasilRingkasan = mysqli_stmt_get_result($stmtRingkasan);

            if ($hasilRingkasan && $dataRingkasan = mysqli_fetch_assoc($hasilRingkasan)) {
                $ringkasan = [
                    'omzet'           => (float) ($dataRingkasan['omzet'] ?? 0),
                    'total_produk'    => (int) ($dataRingkasan['total_produk'] ?? 0),
                    'total_transaksi' => (int) ($dataRingkasan['total_transaksi'] ?? 0)
                ];
            } else {
                $query_gagal = true;
            }
            mysqli_stmt_close($stmtRingkasan);
        } else {
            $query_gagal = true;
        }

        // ===== 4. QUERY TABEL DAFTAR PRODUK TERJUAL =====
        // GROUP BY menggabungkan produk yang sama agar qty & total harganya dijumlahkan (SUM)
        $sqlProdukTerjual = "
            SELECT
                d.kode_produk,
                d.nama_produk,
                p.kategori,
                SUM(d.qty) AS qty_terjual,
                SUM(d.subtotal) AS total_harga
            FROM transaksi t
            JOIN detail_transaksi d
                ON t.id_transaksi = d.id_transaksi
            LEFT JOIN produk p
                ON LOWER(TRIM(d.kode_produk)) = LOWER(TRIM(p.kode_produk))
            $whereSQL
            GROUP BY d.kode_produk, d.nama_produk, p.kategori
            ORDER BY d.nama_produk ASC
        ";

        $stmtProduk = mysqli_prepare($koneksi, $sqlProdukTerjual);
        if ($stmtProduk) {
            mysqli_stmt_bind_param($stmtProduk, $types, ...$params);
            mysqli_stmt_execute($stmtProduk);
            $hasilProduk = mysqli_stmt_get_result($stmtProduk);

            if ($hasilProduk) {
                while ($row = mysqli_fetch_assoc($hasilProduk)) {
                    $daftar_produk_terjual[] = $row;
                }
            } else {
                $query_gagal = true;
            }
            mysqli_stmt_close($stmtProduk);
        } else {
            $query_gagal = true;
        }
    } else {
        $query_gagal = true;
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    $query_gagal = true;
}

// ===== 5. PROSES EXPORT EXCEL (.xls berbasis tabel HTML) =====
// Dijalankan sebelum tag <!doctype html> agar isi file download tidak tercampur HTML halaman utama
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $namaFile = "Laporan_Penjualan_" . $namaBulan[$bulan] . "_" . $tahun . ".xls";
    header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$namaFile\"");
    header("Cache-Control: no-store");

    echo "<!doctype html><html lang='id'><head><meta charset='UTF-8'></head><body>";
    echo "<h3>Laporan Penjualan Warung/Kantin</h3>";
    echo "<p>Periode: " . htmlspecialchars($namaBulan[$bulan] . " " . $tahun, ENT_QUOTES, 'UTF-8')
        . ($pilihKategori !== '' ? " | Kategori: " . htmlspecialchars($pilihKategori, ENT_QUOTES, 'UTF-8') : "")
        . "</p>";
    echo "<table border='1' cellpadding='6' cellspacing='0'>
            <thead>
                <tr style='background-color:#e9ecef;font-weight:bold;'>
                    <th>No</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Qty Terjual</th>
                    <th>Total (Rp)</th>
                </tr>
            </thead>
            <tbody>";

    $noEx     = 1;
    $totQtyEx = 0;
    $totHrgEx = 0;

    if ($query_gagal) {
        echo "<tr><td colspan='5'>Data laporan belum dapat dimuat.</td></tr>";
    } elseif (count($daftar_produk_terjual) > 0) {
        foreach ($daftar_produk_terjual as $rowEx) {
            $qtyEx    = (int) $rowEx['qty_terjual'];
            $hrgEx    = (float) $rowEx['total_harga'];
            $katEx    = ($rowEx['kategori'] !== null && $rowEx['kategori'] !== '') ? $rowEx['kategori'] : '-';
            $totQtyEx += $qtyEx;
            $totHrgEx += $hrgEx;

            echo "<tr>
                    <td>" . $noEx++ . "</td>
                    <td>" . htmlspecialchars($rowEx['nama_produk'], ENT_QUOTES, 'UTF-8') . "</td>
                    <td>" . htmlspecialchars($katEx, ENT_QUOTES, 'UTF-8') . "</td>
                    <td>" . $qtyEx . "</td>
                    <td>" . $hrgEx . "</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='5'>Belum ada produk terjual.</td></tr>";
    }

    echo "  </tbody>
            <tfoot>
                <tr style='font-weight:bold;'>
                    <td colspan='3'>Total</td>
                    <td>$totQtyEx</td>
                    <td>$totHrgEx</td>
                </tr>
            </tfoot>
          </table></body></html>";
    exit; // Hentikan proses agar HTML halaman web di bawah tidak ikut masuk ke file Excel
}

// Menyusun parameter URL bersih untuk tombol Export Excel sesuai filter aktif saat ini
$excelParams = [
    'bulan'    => $bulan,
    'tahun'    => $tahun,
    'kategori' => $pilihKategori,
    'export'   => 'excel'
];
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <!-- Agar ukuran tampilan menyesuaikan layar HP, tablet, dan laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Laporan Penjualan - Aplikasi Kantin</title>

    <!-- Bootstrap 5.3.3 untuk tata letak grid, form, tombol, dropdown, dan tabel -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <!-- Font Awesome 6.5.2 untuk ikon navigasi, kartu ringkasan, dan tombol export -->
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    />
    <!-- CSS proyek sendiri; ?v=2 memaksa browser memuat versi terbaru (bukan cache lama) -->
    <link rel="stylesheet" href="style.css?v=2" />
  </head>

  <body>
    <!-- TOPBAR / NAVBAR ATAS -->
    <nav class="navbar navbar-expand navbar-dark topbar">
      <a href="dashboard.php" class="brand">
        <i class="fa-solid fa-store"></i>
        Aplikasi Penjualan Sederhana Warung/Kantin
      </a>

      <!-- Dropdown profil pengguna; ms-auto mendorong posisinya ke pojok kanan -->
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
            <span
              class="d-block fw-bold"
              style="font-size: 14px; line-height: 1"
            >
              <?= ($role === 'pemilik') ? 'Pemilik' : 'Kasir/Admin'; ?>
            </span>
            <span
              class="badge <?= ($role === 'pemilik') ? 'bg-warning text-dark' : 'bg-info text-dark'; ?> mt-1"
              style="font-size: 10px"
            >
              Status
            </span>
          </div>
        </button>

        <ul
          class="dropdown-menu dropdown-menu-end shadow mt-2"
          aria-labelledby="userDropdown"
        >
          <li>
            <a class="dropdown-item text-danger fw-bold" href="logout.php">
              <i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Logout
            </a>
          </li>
        </ul>
      </div>
    </nav>

    <!-- LAYOUT UTAMA: Sidebar di kiri, Konten Utama di kanan (tanpa class flex Bootstrap agar sinkron dengan style.css) -->
    <div class="page-layout">
      <!-- SIDEBAR NAVIGASI (bersih tanpa badge, seragam dengan halaman lainnya) -->
      <aside class="sidebar">
        <nav class="nav flex-column" id="sidebarMenu">
          <a
            class="nav-link d-flex justify-content-between align-items-center"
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
            <div>
              <i class="fa-solid fa-layer-group"></i><span>Produk</span>
            </div>
          </a>

          <a
            class="nav-link d-flex justify-content-between align-items-center"
            href="kasir.php"
          >
            <div>
              <i class="fa-solid fa-bag-shopping"></i><span>Kasir/Penjualan</span>
            </div>
          </a>
          <?php endif; ?>

          <a
            class="nav-link d-flex justify-content-between align-items-center"
            href="riwayat.php"
          >
            <div><i class="fa-regular fa-clock"></i><span>Riwayat</span></div>
          </a>

          <!-- Class 'active' menandai bahwa halaman Laporan sedang dibuka -->
          <a
            class="nav-link active d-flex justify-content-between align-items-center"
            href="laporan.php"
          >
            <div><i class="fa-solid fa-book"></i><span>Laporan</span></div>
          </a>

          <!-- Menu Rekap Penjualan: khusus untuk 'pemilik' -->
          <?php if ($role === 'pemilik'): ?>
          <a
            class="nav-link menu-pemilik d-flex justify-content-between align-items-center"
            href="rekap.php"
          >
            <div>
              <i class="fa-solid fa-chart-pie"></i><span>Rekap Penjualan</span>
            </div>
          </a>
          <?php endif; ?>
        </nav>
      </aside>

      <!-- KONTEN UTAMA -->
      <main class="main-content">
        <h1 class="page-title">Laporan Penjualan</h1>
        <p class="breadcrumb-text">Menu &gt; Laporan Penjualan</p>

        <!-- KOTAK FILTER PERIODE BULAN, TAHUN, & KATEGORI -->
        <div class="report-box filter-box">
          <div class="box-legend">Filter</div>

          <!-- method="GET" agar pilihan filter terlihat di URL dan bisa diteruskan ke tombol Export Excel -->
          <form method="GET" action="laporan.php">
            <div class="row g-3 align-items-end">
              <div class="col-md-3">
                <label class="form-label fw-bold" for="filterBulan">Bulan</label>
                <select name="bulan" id="filterBulan" class="form-select">
                  <?php foreach ($namaBulan as $nomor => $nama): ?>
                    <option
                      value="<?= $nomor; ?>"
                      <?= ($bulan === $nomor) ? 'selected' : ''; ?>
                    >
                      <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-3">
                <label class="form-label fw-bold" for="filterTahun">Tahun</label>
                <input
                  type="number"
                  name="tahun"
                  id="filterTahun"
                  class="form-control"
                  value="<?= $tahun; ?>"
                  min="2000"
                  max="2100"
                  placeholder="Contoh: 2026"
                  required
                />
              </div>

              <div class="col-md-4">
                <label class="form-label fw-bold" for="productCategory">Kategori</label>
                <select class="form-select" id="productCategory" name="kategori">
                  <option value="">Semua Kategori</option>
                  <?php foreach ($daftar_kategori as $namaKat): ?>
                    <!-- strcasecmp mencocokkan nama kategori tanpa peduli huruf besar/kecil -->
                    <option
                      value="<?= htmlspecialchars($namaKat, ENT_QUOTES, 'UTF-8'); ?>"
                      <?= (strcasecmp($pilihKategori, trim($namaKat)) === 0) ? 'selected' : ''; ?>
                    >
                      <?= htmlspecialchars($namaKat, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-2">
                <button type="submit" class="btn btn-filter w-100">
                  Tampilkan
                </button>
              </div>
            </div>
          </form>
        </div>

        <!-- BARIS 3 KARTU RINGKASAN BULANAN -->
        <div class="report-summary-grid">
          <div class="report-card">
            <div class="rc-icon"><i class="fa-solid fa-dollar-sign"></i></div>
            <div class="rc-text">
              <p>Total Omzet</p>
              <h4>Rp. <?= number_format($ringkasan['omzet'], 0, ',', '.'); ?></h4>
            </div>
          </div>

          <div class="report-card">
            <div class="rc-icon"><i class="fa-regular fa-file-lines"></i></div>
            <div class="rc-text">
              <p>Total Produk</p>
              <h4><?= $ringkasan['total_produk']; ?> Item</h4>
            </div>
          </div>

          <div class="report-card">
            <div class="rc-icon"><i class="fa-solid fa-file-invoice"></i></div>
            <div class="rc-text">
              <p>Total Transaksi</p>
              <h4><?= $ringkasan['total_transaksi']; ?> Transaksi</h4>
            </div>
          </div>
        </div>

        <!-- KOTAK TABEL DAFTAR PRODUK TERJUAL & TOMBOL EXPORT -->
        <div class="report-box table-box">
          <div class="box-legend">Daftar produk terjual</div>

          <div class="table-responsive mt-2 px-2">
            <table class="table custom-table align-middle" id="tabelLaporan">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Nama produk</th>
                  <th>Kategori</th>
                  <th>Qty terjual</th>
                  <th>Total (Rp)</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $no              = 1;
                $totalQtyTabel   = 0;
                $totalHargaTabel = 0;
                ?>

                <?php if ($query_gagal): ?>
                  <!-- Tampil jika salah satu tabel laporan belum tersedia atau query gagal -->
                  <tr>
                    <td colspan="5" class="text-center text-muted py-3">
                      Data laporan belum dapat dimuat.
                    </td>
                  </tr>
                <?php elseif (count($daftar_produk_terjual) > 0): ?>
                  <?php foreach ($daftar_produk_terjual as $produkTerjual):
                    $qtyItem          = (int) $produkTerjual['qty_terjual'];
                    $hargaItem        = (float) $produkTerjual['total_harga'];
                    $kategoriItem     = ($produkTerjual['kategori'] !== null && $produkTerjual['kategori'] !== '') ? $produkTerjual['kategori'] : '-';
                    $totalQtyTabel   += $qtyItem;
                    $totalHargaTabel += $hargaItem;
                  ?>
                    <tr>
                      <td><?= $no++; ?>.</td>
                      <td><?= htmlspecialchars($produkTerjual['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?= htmlspecialchars($kategoriItem, ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?= $qtyItem; ?></td>
                      <td>Rp. <?= number_format($hargaItem, 0, ',', '.'); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="5" class="text-center py-3">
                      Belum ada produk terjual.
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
              <tfoot>
                <tr class="fw-bold">
                  <td colspan="3" class="text-center">Total</td>
                  <td class="text-center"><?= $totalQtyTabel; ?></td>
                  <td class="text-center">
                    Rp. <?= number_format($totalHargaTabel, 0, ',', '.'); ?>
                  </td>
                </tr>
              </tfoot>
            </table>

            <!-- Tombol export PDF (diproses JavaScript) dan Excel (diproses PHP di bagian atas) -->
            <div class="d-flex gap-2 mt-3">
              <button type="button" id="btnExportPdf" class="btn btn-danger fw-bold">
                <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
              </button>
              <a
                href="?<?= htmlspecialchars(http_build_query($excelParams), ENT_QUOTES, 'UTF-8'); ?>"
                class="btn btn-success fw-bold"
              >
                <i class="fa-solid fa-file-excel me-1"></i> Export Excel
              </a>
            </div>
          </div>
        </div>
      </main>
    </div>

    <!-- JavaScript Bootstrap untuk dropdown profil -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jsPDF & plugin AutoTable untuk membuat file PDF langsung dari tabel HTML #tabelLaporan -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>

    <script>
      // Mengirim data periode, kategori, nama file, dan jumlah baris dari PHP ke JS secara aman
      const periodePdf  = <?= json_encode($namaBulan[$bulan] . ' ' . $tahun, JSON_HEX_TAG); ?>;
      const kategoriPdf = <?= json_encode($pilihKategori, JSON_HEX_TAG); ?>;
      const namaFilePdf = <?= json_encode('Laporan_Penjualan_' . $namaBulan[$bulan] . '_' . $tahun . '.pdf', JSON_HEX_TAG); ?>;
      const jumlahData  = <?= count($daftar_produk_terjual); ?>;

      // ===== EXPORT PDF =====
      document.getElementById('btnExportPdf').addEventListener('click', function () {
        // Cegah pembuatan file PDF kosong saat belum ada data terjual
        if (jumlahData === 0) {
          alert('Tidak ada data untuk di-export ke PDF.');
          return;
        }

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();

        // Tulis judul dan informasi periode di bagian atas dokumen PDF
        doc.setFontSize(14);
        doc.text('Laporan Penjualan Warung/Kantin', 14, 15);
        doc.setFontSize(10);
        doc.text('Periode: ' + periodePdf, 14, 22);

        // Jika filter kategori aktif, cetak baris tambahan dan geser posisi awal tabel ke bawah
        let startY = 28;
        if (kategoriPdf !== '') {
          doc.text('Kategori: ' + kategoriPdf, 14, 28);
          startY = 34;
        }

        // Ambil isi tabel #tabelLaporan langsung menjadi tabel PDF bergaya grid
        doc.autoTable({
          html: '#tabelLaporan',
          startY: startY,
          theme: 'grid',
          headStyles: { fillColor: [44, 62, 80] },
          footStyles: { fillColor: [233, 236, 239], textColor: [0, 0, 0] }
        });

        doc.save(namaFilePdf);
      });
    </script>
  </body>
</html>