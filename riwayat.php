<?php
include 'cek_login.php';
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Riwayat Transaksi - Aplikasi Kantin</title>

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

      <form class="search-form" action="#" method="GET">
        <input
          type="search"
          class="form-control"
          name="q"
          placeholder="Cari transaksi, produk, atau lainnya"
          aria-label="Cari"
        />
        <button type="submit" class="btn">
          <i class="fa-solid fa-magnifying-glass"></i>
        </button>
      </form>

      <div class="admin-dropdown dropdown">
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
            class="nav-link active d-flex justify-content-between align-items-center"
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

          <a class="nav-link mt-4" href="logout.php">
            <i class="fa-solid fa-arrow-right-from-bracket"></i
            ><span>Logout</span>
          </a>
        </nav>
      </aside>

      <main class="main-content">
        <h1 class="page-title">Riwayat Transaksi</h1>
        <p class="breadcrumb-text">Menu &gt; Riwayat Transaksi</p>

        <section class="history-panel">
          <div class="row align-items-center g-3">
            <div class="col-lg-5">
              <h2 class="panel-heading">Daftar Transaksi</h2>
            </div>

            <div class="col-lg-7">
              <form
                action="riwayat.php"
                method="GET"
                class="d-flex flex-wrap gap-2 justify-content-lg-end filter-area"
              >
                <input
                  type="search"
                  name="search"
                  class="form-control filter-input"
                  style="max-width: 320px"
                  placeholder="🔍 Cari transaksi"
                />
                <select
                  name="date"
                  class="form-select filter-input"
                  style="width: 155px"
                >
                  <option value="all">Tanggal</option>
                  <option value="today">Hari ini</option>
                  <option value="week">7 hari terakhir</option>
                  <option value="month">Bulan ini</option>
                </select>
                <button type="submit" class="btn filter-button">Filter</button>
              </form>
            </div>
          </div>

          <!-- TABEL DAFTAR TRANSAKSI DENGAN DUMMY DATA -->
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
                <tr>
                  <td>1</td>
                  <td>TRX-1792603250486</td>
                  <td>22/10/2026, 00.20</td>
                  <td>Rp. 35.000</td>
                  <td>
                    <button
                      type="button"
                      class="btn btn-sm btn-info text-white fw-semibold"
                      data-bs-toggle="modal"
                      data-bs-target="#modalDetail"
                    >
                      <i class="fa-solid fa-eye me-1"></i> Detail
                    </button>
                  </td>
                </tr>
                <tr>
                  <td>2</td>
                  <td>TRX-1792603250487</td>
                  <td>22/10/2026, 08.15</td>
                  <td>Rp. 35.000</td>
                  <td>
                    <button
                      type="button"
                      class="btn btn-sm btn-info text-white fw-semibold"
                      data-bs-toggle="modal"
                      data-bs-target="#modalDetail"
                    >
                      <i class="fa-solid fa-eye me-1"></i> Detail
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>

    <!-- MODAL DETAIL TRANSAKSI DENGAN DUMMY DATA BEBERAPA ITEM -->
    <div
      class="modal fade"
      id="modalDetail"
      tabindex="-1"
      aria-labelledby="modalDetailLabel"
      aria-hidden="true"
    >
      <div class="modal-dialog modal-dialog-centered">
        <div
          class="modal-content"
          style="
            background-color: #ebf0ec;
            border: 1px solid #a3b8b0;
            border-radius: 12px;
          "
        >
          <div class="modal-body p-4">
            <h4 class="mb-1" style="color: #212529">
              Detail Transaksi: TRX-1792603250486
            </h4>

            <p class="mb-3" style="color: #212529; font-size: 16px">
              Tgl: 22/10/2026, 00.20
            </p>

            <h5 class="fw-bold mb-2">Detail item</h5>

            <div class="table-responsive">
              <table
                class="table table-bordered mb-0 align-middle"
                style="border-color: #9baea7"
              >
                <thead>
                  <tr>
                    <th
                      style="
                        background-color: #8c9c97;
                        color: white;
                        font-weight: normal;
                        border-color: #9baea7;
                      "
                    >
                      Nama Produk
                    </th>
                    <th
                      class="text-center"
                      style="
                        background-color: #8c9c97;
                        color: white;
                        font-weight: normal;
                        border-color: #9baea7;
                        width: 20%;
                      "
                    >
                      Qty
                    </th>
                    <th
                      style="
                        background-color: #8c9c97;
                        color: white;
                        font-weight: normal;
                        border-color: #9baea7;
                      "
                    >
                      Total
                    </th>
                  </tr>
                </thead>
                <tbody style="background-color: #f8f9fa">
                  <tr>
                    <td>Donat Cokelat</td>
                    <td class="text-center">3</td>
                    <td>Rp. 15.000</td>
                  </tr>
                  <tr>
                    <td>Es Teh Manis</td>
                    <td class="text-center">2</td>
                    <td>Rp. 20.000</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="text-end mt-4 mb-4">
              <h4 class="fw-bold m-0" style="color: #000">
                Total Bayar: Rp. 35.000
              </h4>
            </div>

            <div class="text-start mt-2">
              <button
                type="button"
                class="btn fw-semibold"
                data-bs-dismiss="modal"
                style="
                  background-color: #9cbced;
                  color: #1a1a1a;
                  border-radius: 8px;
                  padding: 6px 16px;
                "
              >
                <i class="fa-solid fa-arrow-left mt-1 me-1"></i> Kembali
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>