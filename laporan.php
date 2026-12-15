<?php
include 'cek_login.php';
include 'koneksi.php';

$queryKategori = mysqli_query($koneksi, "
    SELECT nama_kategori FROM kategori
    WHERE nama_kategori IS NOT NULL AND nama_kategori != ''
    ORDER BY nama_kategori ASC
");

$bulan = (int) ($_GET['bulan'] ?? date('n'));
$tahun = (int) ($_GET['tahun'] ?? date('Y'));
$pilihKategori = trim($_GET['kategori'] ?? '');

if ($bulan < 1 || $bulan > 12) {
    $bulan = (int) date('n');
}

if ($tahun < 2000 || $tahun > 2100) {
    $tahun = (int) date('Y');
}

$namaBulan = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

$mulai = sprintf('%04d-%02d-01', $tahun, $bulan);
$selesai = date('Y-m-t', strtotime($mulai));

$where = [];
$where[] = "DATE(t.tanggal) BETWEEN '$mulai' AND '$selesai'";

if ($pilihKategori !== '') {
    $kategoriAman = mysqli_real_escape_string($koneksi, $pilihKategori);
    $where[] = "LOWER(TRIM(p.kategori)) = LOWER(TRIM('$kategoriAman'))";
}

$whereSQL = "WHERE " . implode(" AND ", $where);

$queryRingkasan = mysqli_query($koneksi, "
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
");

$ringkasan = mysqli_fetch_assoc($queryRingkasan);

$queryProdukTerjual = mysqli_query($koneksi, "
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
");

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $namaFile = "Laporan_Penjualan_" . $namaBulan[$bulan] . "_" . $tahun . ".xls";
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=\"$namaFile\"");

    echo "<h3>Laporan Penjualan Warung/Kantin</h3>";
    echo "<p>Periode: " . $namaBulan[$bulan] . " " . $tahun . ($pilihKategori !== '' ? " | Kategori: " . htmlspecialchars($pilihKategori) : "") . "</p>";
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

    $noEx = 1;
    $totQtyEx = 0;
    $totHrgEx = 0;

    if ($queryProdukTerjual && mysqli_num_rows($queryProdukTerjual) > 0) {
        while ($rowEx = mysqli_fetch_assoc($queryProdukTerjual)) {
            $totQtyEx += $rowEx['qty_terjual'];
            $totHrgEx += $rowEx['total_harga'];
            echo "<tr>
                    <td>" . $noEx++ . "</td>
                    <td>" . htmlspecialchars($rowEx['nama_produk']) . "</td>
                    <td>" . htmlspecialchars($rowEx['kategori'] ?? '-') . "</td>
                    <td>" . $rowEx['qty_terjual'] . "</td>
                    <td>" . $rowEx['total_harga'] . "</td>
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
          </table>";
    exit;
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Laporan Penjualan - Aplikasi Kantin</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    />
    <link rel="stylesheet" href="style.css" />
  </head>

  <body>
    <nav class="navbar navbar-expand navbar-dark topbar">
      <a href="dashboard.php" class="brand">
        <i class="fa-solid fa-store"></i>
        Aplikasi Penjualan Sederhana Warung/Kantin
      </a>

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
              <?= ($_SESSION['role'] === 'pemilik') ? 'Pemilik' : 'Kasir/Admin'; ?>
            </span>
            <span
              class="badge <?= ($_SESSION['role'] === 'pemilik') ? 'bg-warning text-dark' : 'bg-info text-dark'; ?> mt-1"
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

    <div class="page-layout d-flex flex-column flex-md-row">
      <aside class="sidebar">
        <nav class="nav flex-column" id="sidebarMenu">
          <a
            class="nav-link d-flex justify-content-between align-items-center"
            href="dashboard.php"
          >
            <div><i class="fa-solid fa-house"></i><span>Dashboard</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em"
              >Kasir/Admin</span
            >
          </a>

          <a
            class="nav-link d-flex justify-content-between align-items-center"
            href="kategori.php"
          >
            <div><i class="fa-solid fa-tags"></i><span>Kategori</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em"
              >Kasir/Admin</span
            >
          </a>

          <a
            class="nav-link d-flex justify-content-between align-items-center"
            href="produk.php"
          >
            <div>
              <i class="fa-solid fa-layer-group"></i><span>Produk</span>
            </div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em"
              >Kasir/Admin</span
            >
          </a>

          <a
            class="nav-link d-flex justify-content-between align-items-center"
            href="kasir.php"
          >
            <div>
              <i class="fa-solid fa-bag-shopping"></i
              ><span>Kasir/Penjualan</span>
            </div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em"
              >Kasir/Admin</span
            >
          </a>

          <a
            class="nav-link d-flex justify-content-between align-items-center"
            href="riwayat.php"
          >
            <div><i class="fa-regular fa-clock"></i><span>Riwayat</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em"
              >Kasir/Admin</span
            >
          </a>

          <a
            class="nav-link active d-flex justify-content-between align-items-center"
            href="laporan.php"
          >
            <div><i class="fa-solid fa-book"></i><span>Laporan</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em"
              >Kasir/Admin</span
            >
          </a>

          <?php if ($_SESSION['role'] === 'pemilik'): ?>
          <a
            class="nav-link menu-pemilik d-flex justify-content-between align-items-center"
            href="rekap.php"
          >
            <div>
              <i class="fa-solid fa-chart-pie"></i><span>Rekap Penjualan</span>
            </div>
            <span class="badge bg-primary ms-2" style="font-size: 0.65em"
              >Pemilik</span
            >
          </a>
          <?php endif; ?>
        </nav>
      </aside>

      <main class="main-content">
        <h1 class="page-title">Laporan Penjualan</h1>
        <p class="breadcrumb-text">Menu &gt; Laporan Penjualan</p>

        <div class="report-box filter-box">
          <div class="box-legend">Filter</div>

          <form method="GET" action="laporan.php">
            <div class="row g-3 align-items-end">
              <div class="col-md-3">
                <label class="form-label fw-bold">Bulan</label>
                <select name="bulan" class="form-select">
                  <?php foreach ($namaBulan as $nomor => $nama): ?>
                    <option value="<?= $nomor; ?>"
                      <?= ($bulan == $nomor) ? 'selected' : ''; ?>>
                      <?= $nama; ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-3">
                <label class="form-label fw-bold">Tahun</label>
                <input
                  type="number"
                  name="tahun"
                  class="form-control"
                  value="<?= $tahun; ?>"
                  min="2000"
                  max="2100"
                  placeholder="Contoh: 2026"
                  required
                />
              </div>

              <div class="col-md-4">
                <label class="form-label fw-bold">Kategori</label>
                <select class="form-select" id="productCategory" name="kategori">
                  <option value="">Semua Kategori</option>
                  <?php if ($queryKategori): ?>
                    <?php while ($kategori = mysqli_fetch_assoc($queryKategori)): ?>
                      <option
                        value="<?= htmlspecialchars($kategori['nama_kategori']); ?>"
                        <?= (strcasecmp($pilihKategori, trim($kategori['nama_kategori'])) === 0) ? 'selected' : ''; ?>
                      >
                        <?= htmlspecialchars($kategori['nama_kategori']); ?>
                      </option>
                    <?php endwhile; ?>
                  <?php endif; ?>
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
                $no = 1;
                $totalQtyTabel = 0;
                $totalHargaTabel = 0;

                if ($queryProdukTerjual && mysqli_num_rows($queryProdukTerjual) > 0):
                    while ($produkTerjual = mysqli_fetch_assoc($queryProdukTerjual)):
                        $totalQtyTabel += $produkTerjual['qty_terjual'];
                        $totalHargaTabel += $produkTerjual['total_harga'];
                ?>
                  <tr>
                    <td><?= $no++; ?>.</td>
                    <td><?= htmlspecialchars($produkTerjual['nama_produk']); ?></td>
                    <td><?= htmlspecialchars($produkTerjual['kategori'] ?? '-'); ?></td>
                    <td><?= $produkTerjual['qty_terjual']; ?></td>
                    <td>Rp. <?= number_format($produkTerjual['total_harga'], 0, ',', '.'); ?></td>
                  </tr>
                <?php
                    endwhile;
                else:
                ?>
                  <tr>
                    <td colspan="5" class="text-center">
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

            <div class="d-flex gap-2 mt-3">
              <button type="button" id="btnExportPdf" class="btn btn-danger fw-bold">
                <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
              </button>
              <a
                href="?<?= http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>"
                class="btn btn-success fw-bold"
              >
                <i class="fa-solid fa-file-excel me-1"></i> Export Excel
              </a>
            </div>
          </div>
        </div>
      </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>

    <script>
      document.getElementById('btnExportPdf').addEventListener('click', function () {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();

        doc.setFontSize(14);
        doc.text('Laporan Penjualan Warung/Kantin', 14, 15);
        doc.setFontSize(10);
        doc.text('Periode: <?= $namaBulan[$bulan] . " " . $tahun; ?>', 14, 22);

        doc.autoTable({
          html: '#tabelLaporan',
          startY: 28,
          theme: 'grid',
          headStyles: { fillColor: [44, 62, 80] },
          footStyles: { fillColor: [233, 236, 239], textColor: [0, 0, 0] }
        });

        doc.save('Laporan_Penjualan_<?= $namaBulan[$bulan] . "_" . $tahun; ?>.pdf');
      });
    </script>
  </body>
</html>