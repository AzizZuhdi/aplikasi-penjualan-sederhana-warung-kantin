<?php
// Memastikan pengguna sudah login sebelum membuka halaman rekap
include 'cek_login.php';
// Menghubungkan halaman dengan database MySQL ($koneksi)
include 'koneksi.php';

// Mengatur zona waktu PHP ke Waktu Indonesia Barat (WIB) agar sinkron dengan halaman lainnya
date_default_timezone_set('Asia/Jakarta');

// Menyimpan role pengguna dengan fallback string kosong agar aman jika key session belum ada
$role = $_SESSION['role'] ?? '';

// Proteksi akses halaman: halaman Rekap Penjualan hanya boleh dibuka oleh akun 'pemilik'
if ($role !== 'pemilik') {
    header("Location: dashboard.php");
    exit; // Hentikan eksekusi kode di bawahnya setelah redirect
}

// Fungsi bantu untuk memastikan input tanggal benar-benar berformat kalender valid (YYYY-MM-DD)
function validasiTanggal($tanggal)
{
    $tanggal = trim((string) $tanggal);
    if ($tanggal === '') {
        return '';
    }

    // Tanda '!' mereset komponen jam ke 00:00:00; perbandingan ulang menolak tanggal mustahil (mis. 2026-02-31)
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
    return ($dt && $dt->format('Y-m-d') === $tanggal) ? $tanggal : '';
}

// Menangkap parameter filter dari URL (?startDate=...&endDate=...&kategori=...)
$startDate = validasiTanggal($_GET['startDate'] ?? '');
$endDate   = validasiTanggal($_GET['endDate'] ?? '');
$kategori  = trim($_GET['kategori'] ?? '');

// Jika tanggal mulai lebih besar dari tanggal selesai, tukar otomatis dan beri peringatan
$peringatan_filter = '';
if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    $temp              = $startDate;
    $startDate         = $endDate;
    $endDate           = $temp;
    $peringatan_filter = 'Periode mulai lebih besar dari periode selesai, rentang tanggal otomatis ditukar.';
}

// Nilai awal penampung data agar tampilan tetap aman walau tabel kosong atau query bermasalah
$daftar_kategori = [];
$dataPenjualan   = [];
$chartLabels     = [];
$chartValues     = [];
$query_gagal     = false;

try {
    // ===== 1. AMBIL DAFTAR KATEGORI UNTUK DROPDOWN FILTER =====
    $cek_kat = mysqli_query($koneksi, "SHOW TABLES LIKE 'kategori'");
    if ($cek_kat && mysqli_num_rows($cek_kat) > 0) {
        $queryKategori = mysqli_query($koneksi, "SELECT nama_kategori FROM kategori ORDER BY nama_kategori ASC");
        if ($queryKategori) {
            while ($kat = mysqli_fetch_assoc($queryKategori)) {
                if (trim($kat['nama_kategori'] ?? '') !== '') {
                    $daftar_kategori[] = $kat['nama_kategori'];
                }
            }
        }
    }

    // ===== 2. CEK KETERSEDIAAN TABEL UTAMA REKAP =====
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
        $where  = [];
        $types  = '';
        $params = [];

        if ($startDate !== '') {
            $where[]  = "DATE(t.tanggal) >= ?";
            $types   .= 's';
            $params[] = $startDate;
        }

        if ($endDate !== '') {
            $where[]  = "DATE(t.tanggal) <= ?";
            $types   .= 's';
            $params[] = $endDate;
        }

        if ($kategori !== '') {
            $where[]  = "LOWER(TRIM(p.kategori)) = LOWER(TRIM(?))";
            $types   .= 's';
            $params[] = $kategori;
        }

        $whereSQL = (count($where) > 0) ? "WHERE " . implode(" AND ", $where) : "";

        // ===== 3. QUERY TABEL RINCIAN PENJUALAN HARIAN PER PRODUK =====
        // LEFT JOIN produk menjaga transaksi lama tetap tampil meski data produk aslinya sudah dihapus
        $sqlTabel = "
            SELECT
                DATE(t.tanggal) AS tanggal,
                dt.nama_produk,
                COALESCE(SUM(dt.qty), 0) AS total_jumlah,
                COALESCE(SUM(dt.subtotal), 0) AS total_pendapatan
            FROM detail_transaksi dt
            JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
            LEFT JOIN produk p ON LOWER(TRIM(dt.kode_produk)) = LOWER(TRIM(p.kode_produk))
            $whereSQL
            GROUP BY DATE(t.tanggal), dt.kode_produk, dt.nama_produk
            ORDER BY tanggal DESC, total_jumlah DESC
        ";

        $stmtTabel = mysqli_prepare($koneksi, $sqlTabel);
        if ($stmtTabel) {
            // Bind parameter hanya jika ada filter aktif
            if (!empty($params)) {
                mysqli_stmt_bind_param($stmtTabel, $types, ...$params);
            }

            mysqli_stmt_execute($stmtTabel);
            $resultTabel = mysqli_stmt_get_result($stmtTabel);

            if ($resultTabel) {
                while ($row = mysqli_fetch_assoc($resultTabel)) {
                    $ts = !empty($row['tanggal']) ? strtotime($row['tanggal']) : false;
                    $dataPenjualan[] = [
                        'tanggal' => ($ts !== false) ? date('d-m-Y', $ts) : '-',
                        'nama'    => (string) $row['nama_produk'],
                        'jumlah'  => (int) $row['total_jumlah'],
                        'total'   => (float) $row['total_pendapatan']
                    ];
                }
            } else {
                $query_gagal = true;
            }
            mysqli_stmt_close($stmtTabel);
        } else {
            $query_gagal = true;
        }

        // ===== 4. QUERY GRAFIK 10 PRODUK TERLARIS =====
        $sqlGrafik = "
            SELECT
                dt.nama_produk,
                COALESCE(SUM(dt.qty), 0) AS total_terjual
            FROM detail_transaksi dt
            JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
            LEFT JOIN produk p ON LOWER(TRIM(dt.kode_produk)) = LOWER(TRIM(p.kode_produk))
            $whereSQL
            GROUP BY dt.kode_produk, dt.nama_produk
            ORDER BY total_terjual DESC
            LIMIT 10
        ";

        $stmtGrafik = mysqli_prepare($koneksi, $sqlGrafik);
        if ($stmtGrafik) {
            if (!empty($params)) {
                mysqli_stmt_bind_param($stmtGrafik, $types, ...$params);
            }

            mysqli_stmt_execute($stmtGrafik);
            $resultGrafik = mysqli_stmt_get_result($stmtGrafik);

            if ($resultGrafik) {
                while ($row = mysqli_fetch_assoc($resultGrafik)) {
                    $chartLabels[] = (string) $row['nama_produk'];
                    $chartValues[] = (int) $row['total_terjual'];
                }
            } else {
                $query_gagal = true;
            }
            mysqli_stmt_close($stmtGrafik);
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

// Menghitung total keseluruhan untuk footer tabel (tfoot)
$totalQtyKeseluruhan = array_sum(array_column($dataPenjualan, 'jumlah'));
$totalRpKeseluruhan  = array_sum(array_column($dataPenjualan, 'total'));
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <!-- Agar ukuran tampilan menyesuaikan layar HP, tablet, dan laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Rekap Penjualan - Aplikasi Kantin</title>

    <!-- Bootstrap 5.3.3 untuk tata letak grid, kartu, form, tombol, dropdown, dan tabel -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <!-- Font Awesome 6.5.2 untuk ikon navigasi, judul, filter, dan tombol export -->
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    />
    <!-- CSS proyek sendiri; ?v=2 memaksa browser mengambil versi terbaru (bukan cache lama) -->
    <link rel="stylesheet" href="style.css?v=2" />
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

        <ul class="dropdown-menu dropdown-menu-end shadow mt-2" aria-labelledby="userDropdown">
          <li>
            <a class="dropdown-item text-danger fw-bold" href="logout.php">
              <i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Logout
            </a>
          </li>
        </ul>
      </div>
    </nav>

    <!-- LAYOUT UTAMA: Sidebar di kiri, Konten Utama di kanan -->
    <div class="page-layout">
      <!-- SIDEBAR NAVIGASI (bersih tanpa badge, seragam dengan seluruh halaman lainnya) -->
      <aside class="sidebar">
        <nav class="nav flex-column" id="sidebarMenu">
          <a class="nav-link d-flex justify-content-between align-items-center" href="dashboard.php">
            <div><i class="fa-solid fa-house"></i><span>Dashboard</span></div>
          </a>

          <!-- Menu operasional: tetap dibungkus syarat agar struktur sidebar konsisten di semua halaman -->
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

          <a class="nav-link d-flex justify-content-between align-items-center" href="riwayat.php">
            <div><i class="fa-regular fa-clock"></i><span>Riwayat</span></div>
          </a>

          <a class="nav-link d-flex justify-content-between align-items-center" href="laporan.php">
            <div><i class="fa-solid fa-book"></i><span>Laporan</span></div>
          </a>

          <!-- Menu Rekap Penjualan: khusus untuk 'pemilik' dengan class 'active' -->
          <?php if ($role === 'pemilik'): ?>
          <a class="nav-link active menu-pemilik d-flex justify-content-between align-items-center" href="rekap.php">
            <div><i class="fa-solid fa-chart-pie"></i><span>Rekap Penjualan</span></div>
          </a>
          <?php endif; ?>
        </nav>
      </aside>

      <!-- KONTEN UTAMA -->
      <main class="main-content">
        <!-- Header halaman dan tombol export PDF / Excel -->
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

        <?php if ($peringatan_filter !== ''): ?>
          <!-- Peringatan ringan apabila urutan tanggal filter terbalik -->
          <div class="alert alert-warning mt-3 mb-0" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i>
            <?= htmlspecialchars($peringatan_filter, ENT_QUOTES, 'UTF-8'); ?>
          </div>
        <?php endif; ?>

        <!-- KARTU FILTER RENTANG TANGGAL & KATEGORI -->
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
                  value="<?= htmlspecialchars($startDate, ENT_QUOTES, 'UTF-8'); ?>"
                />
              </div>
              <div class="col-md-3">
                <label for="endDate" class="form-label fw-bold">Periode Selesai</label>
                <input
                  type="date"
                  class="form-control"
                  id="endDate"
                  name="endDate"
                  value="<?= htmlspecialchars($endDate, ENT_QUOTES, 'UTF-8'); ?>"
                />
              </div>
              <div class="col-md-3">
                <label for="kategoriRekap" class="form-label fw-bold">Kategori</label>
                <select class="form-select" id="kategoriRekap" name="kategori">
                  <option value="">Semua Kategori</option>
                  <?php foreach ($daftar_kategori as $namaKat): ?>
                    <option
                      value="<?= htmlspecialchars($namaKat, ENT_QUOTES, 'UTF-8'); ?>"
                      <?= (strcasecmp($kategori, trim($namaKat)) === 0) ? 'selected' : ''; ?>
                    >
                      <?= htmlspecialchars($namaKat, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                  <?php endforeach; ?>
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

        <!-- KARTU GRAFIK 10 PRODUK TERLARIS -->
        <div class="card shadow-sm border-0 mb-4">
          <div class="card-header bg-white fw-bold">Grafik Produk Terlaris (Top 10)</div>
          <div class="card-body">
            <?php if ($query_gagal): ?>
              <p class="text-center text-muted mb-0 py-4">Grafik belum dapat dimuat.</p>
            <?php elseif (count($chartLabels) === 0): ?>
              <p class="text-center text-muted mb-0 py-4">Belum ada data produk terjual untuk ditampilkan pada grafik.</p>
            <?php else: ?>
              <!-- Pembungkus tinggi tetap wajib bagi Chart.js dengan opsi maintainAspectRatio: false -->
              <div style="position: relative; height: 300px">
                <canvas id="rekapChart"></canvas>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- KARTU TABEL DAFTAR SEMUA PRODUK TERJUAL -->
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-bold">Daftar Semua Produk Terjual</span>
            <!-- Kotak pencarian cepat sisi klien (tanpa reload halaman) -->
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
                <!-- Isi baris diisi aman oleh JavaScript menggunakan textContent -->
                <tbody id="rekapTableBody"></tbody>
                <?php if (!$query_gagal && !empty($dataPenjualan)): ?>
                <tfoot class="table-light fw-bold">
                  <tr>
                    <td colspan="3" class="text-end">Total Keseluruhan:</td>
                    <td class="text-center"><?= $totalQtyKeseluruhan; ?></td>
                    <td class="text-success">
                      Rp <?= number_format($totalRpKeseluruhan, 0, ',', '.'); ?>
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

    <!-- Library JavaScript diletakkan di akhir body agar halaman lebih cepat tampil -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

    <script>
      document.addEventListener("DOMContentLoaded", function () {
        // JSON_HEX_TAG mengamankan karakter '<' dan '>' agar tidak merusak blok <script>
        const chartLabels    = <?= json_encode($chartLabels, JSON_HEX_TAG); ?>;
        const chartValues    = <?= json_encode($chartValues, JSON_HEX_TAG); ?>;
        const dataPenjualan  = <?= json_encode($dataPenjualan, JSON_HEX_TAG); ?>;
        const filterStart    = <?= json_encode($startDate, JSON_HEX_TAG); ?>;
        const filterEnd      = <?= json_encode($endDate, JSON_HEX_TAG); ?>;
        const filterKategori = <?= json_encode($kategori, JSON_HEX_TAG); ?>;
        const queryGagal     = <?= json_encode($query_gagal, JSON_HEX_TAG); ?>;

        // ===== 1. FORMATTER RUPIAH (spasi biasa, aman untuk tampilan tabel maupun jsPDF) =====
        const formatRupiah = (angka) => {
          return "Rp " + new Intl.NumberFormat("id-ID", {
            maximumFractionDigits: 0,
          }).format(Number(angka) || 0);
        };

        // ===== 2. RENDER GRAFIK BATANG (TOP 10 PRODUK TERLARIS) =====
        const canvasChart = document.getElementById("rekapChart");
        if (canvasChart && chartLabels.length > 0 && typeof Chart !== "undefined") {
          const ctx = canvasChart.getContext("2d");
          new Chart(ctx, {
            type: "bar",
            data: {
              labels: chartLabels,
              datasets: [
                {
                  label: "Jumlah Terjual",
                  data: chartValues,
                  // 10 warna berbeda sesuai query LIMIT 10
                  backgroundColor: [
                    "rgba(54, 162, 235, 0.7)",
                    "rgba(255, 99, 132, 0.7)",
                    "rgba(255, 206, 86, 0.7)",
                    "rgba(75, 192, 192, 0.7)",
                    "rgba(153, 102, 255, 0.7)",
                    "rgba(255, 159, 64, 0.7)",
                    "rgba(40, 167, 69, 0.7)",
                    "rgba(23, 162, 184, 0.7)",
                    "rgba(220, 53, 69, 0.7)",
                    "rgba(108, 117, 125, 0.7)",
                  ],
                  borderColor: [
                    "rgba(54, 162, 235, 1)",
                    "rgba(255, 99, 132, 1)",
                    "rgba(255, 206, 86, 1)",
                    "rgba(75, 192, 192, 1)",
                    "rgba(153, 102, 255, 1)",
                    "rgba(255, 159, 64, 1)",
                    "rgba(40, 167, 69, 1)",
                    "rgba(23, 162, 184, 1)",
                    "rgba(220, 53, 69, 1)",
                    "rgba(108, 117, 125, 1)",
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
                  ticks: { precision: 0 }, // Pastikan angka sumbu Y selalu bulat
                },
              },
            },
          });
        }

        // ===== 3. RENDER ISI TABEL SECARA AMAN (bebas DOM XSS via createElement + textContent) =====
        const rekapTableBody = document.getElementById("rekapTableBody");

        function buatBarisPesan(teks, tampilkanIkon = false) {
          const tr = document.createElement("tr");
          const td = document.createElement("td");
          td.colSpan = 5;
          td.className = "text-center text-muted py-4";

          if (tampilkanIkon) {
            const ikon = document.createElement("i");
            ikon.className = "fa-solid fa-folder-open fs-3 mb-2 d-block";
            td.appendChild(ikon);
          }

          td.appendChild(document.createTextNode(teks));
          tr.appendChild(td);
          return tr;
        }

        let noSearchResult = null;

        if (queryGagal) {
          rekapTableBody.appendChild(buatBarisPesan("Data rekap penjualan belum dapat dimuat."));
        } else if (dataPenjualan.length === 0) {
          rekapTableBody.appendChild(buatBarisPesan("Tidak ada data penjualan pada periode ini.", true));
        } else {
          dataPenjualan.forEach((item, index) => {
            const row = document.createElement("tr");
            row.className = "rekap-row";

            const tdNo = document.createElement("td");
            tdNo.className = "text-center";
            tdNo.textContent = String(index + 1);

            const tdTanggal = document.createElement("td");
            tdTanggal.textContent = item.tanggal;

            const tdNama = document.createElement("td");
            tdNama.textContent = item.nama;

            const tdJumlah = document.createElement("td");
            tdJumlah.className = "text-center";
            tdJumlah.textContent = String(item.jumlah);

            const tdTotal = document.createElement("td");
            tdTotal.className = "fw-bold text-success";
            tdTotal.textContent = formatRupiah(item.total);

            row.append(tdNo, tdTanggal, tdNama, tdJumlah, tdTotal);
            rekapTableBody.appendChild(row);
          });

          // Baris tersembunyi; ditampilkan jika live search tidak menemukan kecocokan
          noSearchResult = buatBarisPesan("Data tidak ditemukan untuk kata kunci tersebut.");
          noSearchResult.id = "noSearchResult";
          noSearchResult.className = "d-none";
          rekapTableBody.appendChild(noSearchResult);
        }

        // ===== 4. PENCARIAN CEPAT (LIVE SEARCH) =====
        const rekapSearchInput = document.getElementById("rekapSearchInput");
        if (rekapSearchInput && !queryGagal && dataPenjualan.length > 0) {
          rekapSearchInput.addEventListener("input", function () {
            const keyword = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll("#rekapTableBody tr.rekap-row");
            let jumlahTampil = 0;

            rows.forEach((row) => {
              const tanggal = row.cells[1].textContent.toLowerCase();
              const nama = row.cells[2].textContent.toLowerCase();
              const cocok = tanggal.includes(keyword) || nama.includes(keyword);

              row.style.display = cocok ? "" : "none";
              if (cocok) jumlahTampil++;
            });

            if (noSearchResult) {
              noSearchResult.classList.toggle("d-none", jumlahTampil > 0);
            }
          });
        }

        // ===== 5. PENAMAAN FILE EXPORT (dinamis jika periode filter aktif) =====
        const suffixPeriode = (filterStart || filterEnd)
          ? `_${filterStart || "Awal"}_sd_${filterEnd || "Sekarang"}`
          : "";

        // ===== 6. EXPORT PDF (jsPDF + AutoTable) =====
        document.getElementById("btnExportPdf").addEventListener("click", function () {
          if (queryGagal || dataPenjualan.length === 0) {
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
            ? `Periode: ${filterStart || "Awal"} s/d ${filterEnd || "Sekarang"}`
            : "Periode: Semua Tanggal";
          const teksKategori = filterKategori
            ? `Kategori: ${filterKategori}`
            : "Kategori: Semua Kategori";

          doc.text(teksPeriode, 14, 25);
          doc.text(teksKategori, 14, 30);

          const rows = dataPenjualan.map((item, idx) => [
            idx + 1,
            item.tanggal,
            item.nama,
            item.jumlah,
            formatRupiah(item.total),
          ]);

          const totalQty = dataPenjualan.reduce((sum, item) => sum + item.jumlah, 0);
          const totalRp  = dataPenjualan.reduce((sum, item) => sum + item.total, 0);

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
              4: { halign: "right", cellWidth: 42 },
            },
          });

          doc.save(`Rekap_Penjualan_Kantin${suffixPeriode}.pdf`);
        });

        // ===== 7. EXPORT EXCEL (.xlsx via SheetJS) =====
        document.getElementById("btnExportExcel").addEventListener("click", function () {
          if (queryGagal || dataPenjualan.length === 0) {
            alert("Tidak ada data untuk di-export ke Excel.");
            return;
          }

          const excelRows = dataPenjualan.map((item, idx) => ({
            "No": idx + 1,
            "Tanggal": item.tanggal,
            "Nama Produk": item.nama,
            "Jumlah Terjual": item.jumlah,
            "Total Pendapatan (Rp)": item.total,
          }));

          const totalQty = dataPenjualan.reduce((sum, item) => sum + item.jumlah, 0);
          const totalRp  = dataPenjualan.reduce((sum, item) => sum + item.total, 0);

          excelRows.push({
            "No": "",
            "Tanggal": "",
            "Nama Produk": "TOTAL KESELURUHAN",
            "Jumlah Terjual": totalQty,
            "Total Pendapatan (Rp)": totalRp,
          });

          const worksheet = XLSX.utils.json_to_sheet(excelRows);
          worksheet["!cols"] = [
            { wch: 6 },
            { wch: 15 },
            { wch: 30 },
            { wch: 18 },
            { wch: 24 },
          ];

          const workbook = XLSX.utils.book_new();
          XLSX.utils.book_append_sheet(workbook, worksheet, "Rekap Penjualan");
          XLSX.writeFile(workbook, `Rekap_Penjualan_Kantin${suffixPeriode}.xlsx`);
        });
      });
    </script>
  </body>
</html>