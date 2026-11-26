<?php
include 'cek_login.php';

// Kunci halaman khusus untuk Pemilik
if ($_SESSION['role'] !== 'pemilik') {
    header("Location: dashboard.php");
    exit;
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
    <link rel="stylesheet" href="style.css" />
  </head>

  <body>
    <nav class="navbar navbar-expand navbar-dark topbar">
      <a href="dashboard.php" class="brand">
        <i class="fa-solid fa-store"></i>
        Aplikasi Penjualan Sederhana Warung/Kantin
      </a>
      <form class="search-form" id="searchForm">
        <input
          type="search"
          class="form-control"
          id="searchInput"
          placeholder="Cari transaksi, produk, atau lainnya"
          aria-label="Cari produk"
        />

        <button type="submit" class="btn">
          <i class="fa-solid fa-magnifying-glass"></i>
        </button>
      </form>

      <div class="admin-dropdown dropdown">
        <!-- Tombol Profile & Panah Dropdown -->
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

        <!-- Popup Menu Logout -->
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

    <div class="page-layout">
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
            class="nav-link d-flex justify-content-between align-items-center"
            href="laporan.php"
          >
            <div><i class="fa-solid fa-book"></i><span>Laporan</span></div>
            <span class="badge bg-secondary ms-2" style="font-size: 0.65em"
              >Kasir/Admin</span
            >
          </a>

          <?php if ($_SESSION['role'] === 'pemilik'): ?>
          <a
            class="nav-link active menu-pemilik d-flex justify-content-between align-items-center"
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

          <a class="nav-link mt-4" href="logout.php">
            <i class="fa-solid fa-arrow-right-from-bracket"></i
            ><span>Logout</span>
          </a>
        </nav>
      </aside>

      <main class="main-content">
        <h1 class="page-title text-warning">
          <i class="fa-solid fa-crown me-2"></i>Rekap Penjualan (Pemilik)
        </h1>
        <p class="breadcrumb-text">Menu &gt; Rekap Keuangan</p>

        <div class="card shadow-sm border-0 mb-4">
          <div class="card-body bg-light rounded">
            <form id="formFilterRekap" class="row g-3 align-items-end">
              <div class="col-md-3">
                <label for="startDate" class="form-label fw-bold"
                  >Periode Mulai</label
                >
                <input type="date" class="form-control" id="startDate" />
              </div>
              <div class="col-md-3">
                <label for="endDate" class="form-label fw-bold"
                  >Periode Selesai</label
                >
                <input type="date" class="form-control" id="endDate" />
              </div>
              <div class="col-md-3">
                <label for="kategoriRekap" class="form-label fw-bold"
                  >Kategori</label
                >
                <select class="form-select" id="kategoriRekap">
                  <option value="">Semua Kategori</option>
                  <option value="Makanan">Makanan</option>
                  <option value="Minuman">Minuman</option>
                </select>
              </div>
              <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100 fw-bold">
                  <i class="fa-solid fa-filter me-1"></i> Tampilkan
                </button>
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
          <div class="card-header bg-white fw-bold">
            Daftar Semua Produk Terjual
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table
                class="table table-bordered table-striped m-0 align-middle"
              >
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
              </table>
            </div>
          </div>
        </div>
      </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        const ctx = document.getElementById("rekapChart").getContext("2d");
        const chartData = {
          labels: [],
          datasets: [
            {
              label: "Jumlah Terjual",
              data: [],
              backgroundColor: ["rgba(255, 99, 132, 0.6)"],
              borderColor: ["rgba(255, 99, 132, 1)"],
              borderWidth: 1,
            },
          ],
        };

        const chartOptions = {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            y: {
              beginAtZero: true,
            },
          },
          plugins: {},
        };

        new Chart(ctx, {
          type: "bar",
          data: chartData,
          options: chartOptions,
        });

        const rekapTableBody = document.getElementById("rekapTableBody");
        const dataPenjualan = [];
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
          const formatRupiah = (angka) => {
            return new Intl.NumberFormat("id-ID", {
              style: "currency",
              currency: "IDR",
              minimumFractionDigits: 0,
            }).format(angka);
          };

          dataPenjualan.forEach((item, index) => {
            const row = document.createElement("tr");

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

        const formFilter = document.getElementById("formFilterRekap");
        if (formFilter) {
          formFilter.addEventListener("submit", function (e) {
            e.preventDefault();
            alert("Fitur filter sedang mensimulasikan pencarian data...");
          });
        }
      });
    </script>
  </body>
</html>