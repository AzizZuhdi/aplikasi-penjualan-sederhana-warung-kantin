<?php
include 'cek_login.php';
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Kasir / Penjualan</title>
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
            class="nav-link active d-flex justify-content-between align-items-center"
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

          <a class="nav-link mt-4" href="logout.php">
            <i class="fa-solid fa-arrow-right-from-bracket"></i
            ><span>Logout</span>
          </a>
        </nav>
      </aside>

      <main class="main-content">
        <h1 class="page-title">Kasir / Penjualan</h1>
        <p class="breadcrumb-text">Menu &gt; Kasir / Penjualan</p>

        <div class="cashier-panel">
          <div class="row g-4">
            <div class="col-lg-5">
              <div class="input-panel">
                <h3>
                  <i class="fa-solid fa-circle-dollar-to-slot me-2"></i> Cari
                  &amp; Input produk
                </h3>

                <form action="kasir.php" method="GET">
                  <div class="input-card">
                    <h4>Tambah ke keranjang</h4>

                    <label class="form-label" for="productSearch"
                      >Cari produk</label
                    >
                    <input
                      type="search"
                      class="form-control"
                      name="produk"
                      list="productOptions"
                      placeholder="Cari nama atau kode produk..."
                      required
                    />

                    <datalist id="productOptions">
                      <option value="Mie Goreng Spesial"></option>
                      <option value="Es Teh Manis"></option>
                    </datalist>

                    <label class="form-label mt-3" for="quantity"
                      >Jumlah (qty)</label
                    >
                    <div class="d-flex align-items-center gap-2">
                      <input
                        type="number"
                        class="form-control quantity-input"
                        name="qty"
                        min="1"
                        value="1"
                        required
                      />
                    </div>
                  </div>

                  <div class="subtotal-text">Subtotal: <span>Rp. 0</span></div>

                  <button type="submit" class="add-cart-button">
                    <i class="fa-solid fa-plus me-2"></i> Tambah ke keranjang
                  </button>
                </form>
              </div>
            </div>

            <div class="col-lg-7">
              <div class="cart-panel">
                <h2 class="cart-title">
                  Keranjang Belanja (<span>0</span> Item)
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
                      <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                          Keranjang masih kosong
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>

                <div class="cart-summary">
                  Total Belanja<br />
                  Total: <span>Rp. 0</span>
                </div>

                <form action="kasir.php" method="GET">
                  <div class="payment-row">
                    <label for="payment">Bayar (Rp):</label>
                    <input
                      type="number"
                      class="form-control"
                      name="bayar"
                      min="0"
                      placeholder="Masukkan bayar"
                      required
                    />
                  </div>

                  <div class="mt-2 text-end">
                    Kembalian: <strong>Rp. 0</strong>
                  </div>

                  <div class="cart-actions">
                    <button type="reset" class="btn btn-secondary">
                      Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                      <i class="fa-solid fa-floppy-disk me-1"></i> Simpan
                      transaksi
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>
    <script src="kasir.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>