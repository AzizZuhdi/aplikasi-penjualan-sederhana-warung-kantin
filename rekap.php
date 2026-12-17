<?php
include 'cek_login.php';
include 'koneksi.php';

if ($_SESSION['role'] !== 'pemilik') {
    header("Location: dashboard.php");
    exit;
}

$queryKategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

$startDate = isset($_GET['startDate']) ? $_GET['startDate'] : '';
$endDate   = isset($_GET['endDate']) ? $_GET['endDate'] : '';
$kategori  = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';

$where = ["1=1"];
if (!empty($startDate)) {
    $start_safe = mysqli_real_escape_string($koneksi, $startDate);
    $where[] = "DATE(t.tanggal) >= '$start_safe'";
}
if (!empty($endDate)) {
    $end_safe = mysqli_real_escape_string($koneksi, $endDate);
    $where[] = "DATE(t.tanggal) <= '$end_safe'";
}
if (!empty($kategori)) {
    $kat_safe = mysqli_real_escape_string($koneksi, $kategori);
    $where[] = "LOWER(TRIM(p.kategori)) = LOWER(TRIM('$kat_safe'))";
}
$whereSQL = implode(" AND ", $where);

$sqlTabel = "
    SELECT 
        DATE(t.tanggal) AS tanggal,
        dt.nama_produk,
        SUM(dt.qty) AS total_jumlah,
        SUM(dt.subtotal) AS total_pendapatan
    FROM detail_transaksi dt
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    LEFT JOIN produk p ON LOWER(TRIM(dt.kode_produk)) = LOWER(TRIM(p.kode_produk))
    WHERE $whereSQL
    GROUP BY DATE(t.tanggal), dt.kode_produk, dt.nama_produk
    ORDER BY tanggal DESC, total_jumlah DESC
";
$resultTabel = mysqli_query($koneksi, $sqlTabel);

$dataPenjualan = [];
if ($resultTabel) {
    while ($row = mysqli_fetch_assoc($resultTabel)) {
        $dataPenjualan[] = [
            'tanggal' => date('d-m-Y', strtotime($row['tanggal'])),
            'nama'    => $row['nama_produk'],
            'jumlah'  => (int)$row['total_jumlah'],
            'total'   => (int)$row['total_pendapatan']
        ];
    }
}

$sqlGrafik = "
    SELECT 
        dt.nama_produk,
        SUM(dt.qty) AS total_terjual
    FROM detail_transaksi dt
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    LEFT JOIN produk p ON LOWER(TRIM(dt.kode_produk)) = LOWER(TRIM(p.kode_produk))
    WHERE $whereSQL
    GROUP BY dt.kode_produk, dt.nama_produk
    ORDER BY total_terjual DESC
    LIMIT 10
";
$resultGrafik = mysqli_query($koneksi, $sqlGrafik);

$chartLabels = [];
$chartValues = [];
if ($resultGrafik) {
    while ($row = mysqli_fetch_assoc($resultGrafik)) {
        $chartLabels[] = $row['nama_produk'];
        $chartValues[] = (int)$row['total_terjual'];
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Rekap Penjualan - Aplikasi Kantin</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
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
            <span class="d-block fw-bold" style="font-size: 14px; line-height: 1">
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

        <ul class="dropdown-menu dropdown-menu-end shadow mt-2" aria-labelledby="userDropdown">
          <li>
            <a class="dropdown-item text-danger fw-bold" href="logout.php">
              <i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Logout
            </a>
          </li>
        </ul>
      </div>
    </nav>

    <div class="page-layout">
      <aside class="sidebar">
        <nav class="nav flex-column" id="sidebarMenu">
          <a class="nav-link d-flex justify-content-between align-items-center" href="dashboard.php">
            <div><i class="fa-solid fa-house"></i><span>Dashboard</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em">Kasir/Admin</span>
          </a>

          <?php if ($_SESSION['role'] === 'admin'): ?>
          <a class="nav-link d-flex justify-content-between align-items-center" href="kategori.php">
            <div><i class="fa-solid fa-tags"></i><span>Kategori</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em">Kasir/Admin</span>
          </a>
          <?php endif; ?>

          <?php if ($_SESSION['role'] === 'admin'): ?>
          <a class="nav-link d-flex justify-content-between align-items-center" href="produk.php">
            <div><i class="fa-solid fa-layer-group"></i><span>Produk</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em">Kasir/Admin</span>
          </a>
          <?php endif; ?>

          <?php if ($_SESSION['role'] === 'admin'): ?>
          <a class="nav-link d-flex justify-content-between align-items-center" href="kasir.php">
            <div><i class="fa-solid fa-bag-shopping"></i><span>Kasir/Penjualan</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em">Kasir/Admin</span>
          </a>
          <?php endif; ?>

          <a class="nav-link d-flex justify-content-between align-items-center" href="riwayat.php">
            <div><i class="fa-regular fa-clock"></i><span>Riwayat</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em">Kasir/Admin</span>
          </a>

          <a class="nav-link d-flex justify-content-between align-items-center" href="laporan.php">
            <div><i class="fa-solid fa-book"></i><span>Laporan</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em">Kasir/Admin</span>
          </a>

          <?php if ($_SESSION['role'] === 'pemilik'): ?>
          <a class="nav-link active menu-pemilik d-flex justify-content-between align-items-center" href="rekap.php">
            <div><i class="fa-solid fa-chart-pie"></i><span>Rekap Penjualan</span></div>
            <span class="badge bg-primary ms-2" style="font-size: 0.65em">Pemilik</span>
          </a>
          <?php endif; ?>
        </nav>
      </aside>

      <main class="main-content">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
          <div>
            <h1 class="page-title text-warning mb-0">
              <i class="fa-solid fa-crown me-2"></i>Rekap Penjualan (Pemilik)
            </h1>
            <p class="breadcrumb-text mb-0">Menu &gt; Rekap Keuangan</p>
          </div>
          <div class="d-flex gap-2">
            <button type="button" id="btnExportPdf" class="btn btn-danger fw-bold">
              <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
            </button>
            <button type="button" id="btnExportExcel" class="btn btn-success fw-bold">
              <i class="fa-solid fa-file-excel me-1"></i> Export Excel
            </button>
          </div>
        </div>

        <div class="card shadow-sm border-0 mb-4 mt-3">
          <div class="card-body bg-light rounded">
            <form method="GET" action="rekap.php" class="row g-3 align-items-end">
              <div class="col-md-3">
                <label for="startDate" class="form-label fw-bold">Periode Mulai</label>
                <input
                  type="date"
                  class="form-control"
                  id="startDate"
                  name="startDate"
                  value="<?= htmlspecialchars($startDate); ?>"
                />
              </div>
              <div class="col-md-3">
                <label for="endDate" class="form-label fw-bold">Periode Selesai</label>
                <input
                  type="date"
                  class="form-control"
                  id="endDate"
                  name="endDate"
                  value="<?= htmlspecialchars($endDate); ?>"
                />
              </div>
              <div class="col-md-3">
                <label for="kategoriRekap" class="form-label fw-bold">Kategori</label>
                <select class="form-select" id="kategoriRekap" name="kategori">
                  <option value="">Semua Kategori</option>
                  <?php if ($queryKategori): ?>
                    <?php while ($kat = mysqli_fetch_assoc($queryKategori)): ?>
                      <option 
                        value="<?= htmlspecialchars($kat['nama_kategori']); ?>"
                        <?= (strcasecmp($kategori, trim($kat['nama_kategori'])) === 0) ? 'selected' : ''; ?>
                      >
                        <?= htmlspecialchars($kat['nama_kategori']); ?>
                      </option>
                    <?php endwhile; ?>
                  <?php endif; ?>
                </select>
              </div>
              <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100 fw-bold">
                  <i class="fa-solid fa-filter me-1"></i> Tampilkan
                </button>
                <a href="rekap.php" class="btn btn-outline-secondary" title="Reset Filter">
                  <i class="fa-solid fa-rotate-left"></i>
                </a>
              </div>
            </form>
          </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
          <div class="card-header bg-white fw-bold">Grafik Produk Terlaris</div>
          <div class="card-body">
            <canvas id="rekapChart" style="max-height: 300px"></canvas>
          </div>
        </div>

        <div class="card shadow-sm border-0">
          <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-bold">Daftar Semua Produk Terjual</span>
            <input
              type="search"
              id="rekapSearchInput"
              class="form-control form-control-sm"
              style="max-width: 260px"
              placeholder="Cari produk atau tanggal..."
            />
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table id="tabelRekap" class="table table-bordered table-striped m-0 align-middle">
                <thead class="table-dark">
                  <tr>
                    <th class="text-center">No</th>
                    <th>Tanggal</th>
                    <th>Nama Produk</th>
                    <th class="text-center">Jumlah Terjual</th>
                    <th>Total Pendapatan</th>
                  </tr>
                </thead>
                <tbody id="rekapTableBody"></tbody>
                <?php if (!empty($dataPenjualan)): ?>
                <tfoot class="table-light fw-bold">
                  <tr>
                    <td colspan="3" class="text-end">Total Keseluruhan:</td>
                    <td class="text-center">
                      <?= array_sum(array_column($dataPenjualan, 'jumlah')); ?>
                    </td>
                    <td class="text-success">
                      Rp <?= number_format(array_sum(array_column($dataPenjualan, 'total')), 0, ',', '.'); ?>
                    </td>
                  </tr>
                </tfoot>
                <?php endif; ?>
              </table>
            </div>
          </div>
        </div>
      </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        const chartLabels = <?= json_encode($chartLabels); ?>;
        const chartValues = <?= json_encode($chartValues); ?>;
        const dataPenjualan = <?= json_encode($dataPenjualan); ?>;
        const filterStart = <?= json_encode($startDate); ?>;
        const filterEnd = <?= json_encode($endDate); ?>;
        const filterKategori = <?= json_encode($kategori); ?>;

        const ctx = document.getElementById("rekapChart").getContext("2d");
        new Chart(ctx, {
          type: "bar",
          data: {
            labels: chartLabels,
            datasets: [
              {
                label: "Jumlah Terjual",
                data: chartValues,
                backgroundColor: [
                  "rgba(54, 162, 235, 0.7)",
                  "rgba(255, 99, 132, 0.7)",
                  "rgba(255, 206, 86, 0.7)",
                  "rgba(75, 192, 192, 0.7)",
                  "rgba(153, 102, 255, 0.7)"
                ],
                borderColor: [
                  "rgba(54, 162, 235, 1)",
                  "rgba(255, 99, 132, 1)",
                  "rgba(255, 206, 86, 1)",
                  "rgba(75, 192, 192, 1)",
                  "rgba(153, 102, 255, 1)"
                ],
                borderWidth: 1,
              },
            ],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
              y: {
                beginAtZero: true,
                ticks: { precision: 0 }
              },
            },
          },
        });

        const formatRupiah = (angka) => {
          return new Intl.NumberFormat("id-ID", {
            style: "currency",
            currency: "IDR",
            minimumFractionDigits: 0,
          }).format(angka);
        };

        const rekapTableBody = document.getElementById("rekapTableBody");
        if (dataPenjualan.length === 0) {
          rekapTableBody.innerHTML = `
            <tr>
              <td colspan="5" class="text-center text-muted py-4">
                <i class="fa-solid fa-folder-open fs-3 mb-2 d-block"></i>
                Tidak ada data penjualan pada periode ini.
              </td>
            </tr>
          `;
        } else {
          dataPenjualan.forEach((item, index) => {
            const row = document.createElement("tr");
            row.className = "rekap-row";
            row.innerHTML = `
              <td class="text-center">${index + 1}</td>
              <td>${item.tanggal}</td>
              <td>${item.nama}</td>
              <td class="text-center">${item.jumlah}</td>
              <td class="fw-bold text-success">${formatRupiah(item.total)}</td>
            `;
            rekapTableBody.appendChild(row);
          });
        }

        const rekapSearchInput = document.getElementById("rekapSearchInput");
        if (rekapSearchInput) {
          rekapSearchInput.addEventListener("input", function () {
            const keyword = this.value.toLowerCase();
            const rows = document.querySelectorAll("#rekapTableBody tr.rekap-row");
            rows.forEach((row) => {
              const tanggal = row.cells[1].textContent.toLowerCase();
              const nama = row.cells[2].textContent.toLowerCase();
              row.style.display = (tanggal.includes(keyword) || nama.includes(keyword)) ? "" : "none";
            });
          });
        }

        document.getElementById("btnExportPdf").addEventListener("click", function () {
          if (dataPenjualan.length === 0) {
            alert("Tidak ada data untuk di-export ke PDF.");
            return;
          }

          const { jsPDF } = window.jspdf;
          const doc = new jsPDF("p", "mm", "a4");

          doc.setFontSize(15);
          doc.setFont("helvetica", "bold");
          doc.text("REKAPITULASI PENJUALAN WARUNG / KANTIN", 14, 18);

          doc.setFontSize(10);
          doc.setFont("helvetica", "normal");
          const teksPeriode = (filterStart || filterEnd)
            ? `Periode: ${filterStart || 'Awal'} s/d ${filterEnd || 'Sekarang'}`
            : "Periode: Semua Tanggal";
          const teksKategori = filterKategori ? `Kategori: ${filterKategori}` : "Kategori: Semua Kategori";

          doc.text(teksPeriode, 14, 25);
          doc.text(teksKategori, 14, 30);

          const rows = dataPenjualan.map((item, idx) => [
            idx + 1,
            item.tanggal,
            item.nama,
            item.jumlah,
            formatRupiah(item.total)
          ]);

          const totalQty = dataPenjualan.reduce((sum, item) => sum + item.jumlah, 0);
          const totalRp = dataPenjualan.reduce((sum, item) => sum + item.total, 0);

          doc.autoTable({
            startY: 36,
            head: [["No", "Tanggal", "Nama Produk", "Jumlah Terjual", "Total Pendapatan"]],
            body: rows,
            foot: [["", "", "Total Keseluruhan", totalQty, formatRupiah(totalRp)]],
            theme: "grid",
            headStyles: { fillColor: [33, 37, 41], textColor: 255, halign: "center" },
            footStyles: { fillColor: [240, 240, 240], textColor: 0, fontStyle: "bold" },
            columnStyles: {
              0: { halign: "center", cellWidth: 14 },
              1: { halign: "center", cellWidth: 30 },
              3: { halign: "center", cellWidth: 32 },
              4: { halign: "right", cellWidth: 42 }
            }
          });

          doc.save("Rekap_Penjualan_Kantin.pdf");
        });

        document.getElementById("btnExportExcel").addEventListener("click", function () {
          if (dataPenjualan.length === 0) {
            alert("Tidak ada data untuk di-export ke Excel.");
            return;
          }

          const excelRows = dataPenjualan.map((item, idx) => ({
            "No": idx + 1,
            "Tanggal": item.tanggal,
            "Nama Produk": item.nama,
            "Jumlah Terjual": item.jumlah,
            "Total Pendapatan (Rp)": item.total
          }));

          const totalQty = dataPenjualan.reduce((sum, item) => sum + item.jumlah, 0);
          const totalRp = dataPenjualan.reduce((sum, item) => sum + item.total, 0);

          excelRows.push({
            "No": "",
            "Tanggal": "",
            "Nama Produk": "TOTAL KESELURUHAN",
            "Jumlah Terjual": totalQty,
            "Total Pendapatan (Rp)": totalRp
          });

          const worksheet = XLSX.utils.json_to_sheet(excelRows);
          worksheet["!cols"] = [
            { wch: 6 },
            { wch: 15 },
            { wch: 30 },
            { wch: 18 },
            { wch: 24 }
          ];

          const workbook = XLSX.utils.book_new();
          XLSX.utils.book_append_sheet(workbook, worksheet, "Rekap Penjualan");
          XLSX.writeFile(workbook, "Rekap_Penjualan_Kantin.xlsx");
        });
      });
    </script>
  </body>
</html>