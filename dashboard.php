<?php
include 'cek_login.php';
include 'koneksi.php';

date_default_timezone_set('Asia/Jakarta');

// 1. Ambil Omzet dan Jumlah Transaksi hari ini
$omzet_hari_ini = 0;
$jumlah_transaksi = 0;

try {
    $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'transaksi'");

    if ($cek_tabel && mysqli_num_rows($cek_tabel) > 0) {
        $q_trx = mysqli_query(
            $koneksi,
            "SELECT
                COUNT(*) AS jml,
                COALESCE(SUM(total), 0) AS omzet
             FROM transaksi
             WHERE DATE(tanggal) = CURDATE()"
        );

        if ($q_trx && $data_trx = mysqli_fetch_assoc($q_trx)) {
            $jumlah_transaksi = (int) $data_trx['jml'];
            $omzet_hari_ini = (int) $data_trx['omzet'];
        }
    }
} catch (Throwable $e) {
    $omzet_hari_ini = 0;
    $jumlah_transaksi = 0;
}

// 2. Ambil daftar produk dengan stok rendah (stok <= 5)
$q_stok_rendah = mysqli_query(
    $koneksi,
    "SELECT kode_produk, nama_produk, stok
     FROM produk
     WHERE stok <= 5
     ORDER BY stok ASC, nama_produk ASC"
);
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard Aplikasi Kantin</title>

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

    <form class="search-form" id="searchForm" action="produk.php" method="GET">
        <input
            type="search"
            class="form-control"
            id="searchInput"
            name="q"
            placeholder="Cari transaksi, produk, atau lainnya"
            aria-label="Cari produk"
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

    <div class="page-layout">
      <aside class="sidebar">
        <nav class="nav flex-column" id="sidebarMenu">
          <a
            class="nav-link active d-flex justify-content-between align-items-center"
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
        <section id="ringkasan">
          <h1 class="page-title">Dashboard</h1>
          <p class="breadcrumb-text">Menu &gt; Dashboard</p>
        </section>

        <section class="summary-row">
          <div class="summary-card sales-card">
            <div>
              <p class="summary-label">Omzet hari ini</p>
              <h2 class="summary-value" id="totalOmzet">
                Rp. <?= number_format($omzet_hari_ini, 0, ',', '.'); ?>
              </h2>
            </div>

            <i class="fa-solid fa-box summary-icon"></i>
          </div>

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

        <section class="product-card" id="produk">
          <div class="product-header">
            <i class="fa-solid fa-triangle-exclamation"></i> Stok rendah
          </div>

          <hr class="white-line" />

          <div class="product-body">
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
                  <?php if ($q_stok_rendah && mysqli_num_rows($q_stok_rendah) > 0): ?>
                    <?php
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($q_stok_rendah)):
                    ?>
                      <tr>
                        <td><?= $no++; ?></td>
                        <td><?= htmlspecialchars($row['kode_produk']); ?></td>
                        <td><?= htmlspecialchars($row['nama_produk']); ?></td>
                        <td class="fw-bold text-danger"><?= (int) $row['stok']; ?></td>
                      </tr>
                    <?php endwhile; ?>
                  <?php else: ?>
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
</nav>

<div class="page-layout">

    <aside class="sidebar">
        <nav class="nav flex-column" id="sidebarMenu">

            <a
                class="nav-link active d-flex justify-content-between align-items-center"
                href="dashboard.php"
            >
                <div>
                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>
                </div>
                <span class="badge bg-secondary ms-2" style="font-size: 0.65em">
                    Kasir/Admin
                </span>
            </a>

            <a
                class="nav-link d-flex justify-content-between align-items-center"
                href="kategori.php"
            >
                <div>
                    <i class="fa-solid fa-tags"></i>
                    <span>Kategori</span>
                </div>
                <span class="badge bg-secondary ms-2" style="font-size: 0.65em">
                    Kasir/Admin
                </span>
            </a>

            <a
                class="nav-link d-flex justify-content-between align-items-center"
                href="produk.php"
            >
                <div>
                    <i class="fa-solid fa-layer-group"></i>
                    <span>Produk</span>
                </div>
                <span class="badge bg-secondary ms-2" style="font-size: 0.65em">
                    Kasir/Admin
                </span>
            </a>

            <a
                class="nav-link d-flex justify-content-between align-items-center"
                href="kasir.php"
            >
                <div>
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span>Kasir/Penjualan</span>
                </div>
                <span class="badge bg-secondary ms-2" style="font-size: 0.65em">
                    Kasir/Admin
                </span>
            </a>

            <a
                class="nav-link d-flex justify-content-between align-items-center"
                href="riwayat.php"
            >
                <div>
                    <i class="fa-regular fa-clock"></i>
                    <span>Riwayat</span>
                </div>
                <span class="badge bg-secondary ms-2" style="font-size: 0.65em">
                    Kasir/Admin
                </span>
            </a>

            <a
                class="nav-link d-flex justify-content-between align-items-center"
                href="laporan.php"
            >
                <div>
                    <i class="fa-solid fa-book"></i>
                    <span>Laporan</span>
                </div>
                <span class="badge bg-secondary ms-2" style="font-size: 0.65em">
                    Kasir/Admin
                </span>
            </a>

            <?php if ($_SESSION['role'] === 'pemilik'): ?>
            <a
                class="nav-link menu-pemilik d-flex justify-content-between align-items-center"
                href="rekap.php"
            >
                <div>
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Rekap Penjualan</span>
                </div>
                <span class="badge bg-primary ms-2" style="font-size: 0.65em">
                    Pemilik
                </span>
            </a>
            <?php endif; ?>

            <a class="nav-link mt-4" href="logout.php">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                <span>Logout</span>
            </a>

        </nav>
    </aside>

    <main class="main-content">

        <section id="ringkasan">
            <h1 class="page-title">Dashboard</h1>
            <p class="breadcrumb-text">Menu &gt; Dashboard</p>
        </section>

        <!-- Ringkasan omzet dan transaksi -->
        <section class="summary-row">

            <div class="summary-card sales-card">
                <div>
                    <p class="summary-label">Omzet hari ini</p>

                    <h2 class="summary-value" id="totalOmzet">
                        Rp. <?= number_format($omzet_hari_ini, 0, ',', '.'); ?>
                    </h2>
                </div>

                <i class="fa-solid fa-box summary-icon"></i>
            </div>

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

        <!-- Daftar stok rendah -->
        <section class="product-card" id="produk">

            <div class="product-header">
                <i class="fa-solid fa-triangle-exclamation"></i>
                Stok rendah
            </div>

            <hr class="white-line" />

            <div class="product-body">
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

                            <?php if ($q_stok_rendah && mysqli_num_rows($q_stok_rendah) > 0): ?>

                                <?php
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($q_stok_rendah)):
                                ?>

                                <tr>
                                    <td><?= $no++; ?></td>

                                    <td>
                                        <?= htmlspecialchars($row['kode_produk']); ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['nama_produk']); ?>
                                    </td>

                                    <td class="fw-bold text-danger">
                                        <?= (int) $row['stok']; ?>
                                    </td>
                                </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>