<?php
include 'cek_login.php';
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Produk - Aplikasi Kantin</title>

    <!-- Bootstrap -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <!-- Font Awesome -->
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    />
    <!-- Style css -->
    <link rel="stylesheet" href="style.css" />
  </head>

  <body>
    <!-- HEADER / NAVBAR -->
    <nav class="navbar navbar-expand navbar-dark topbar">
      <a href="dashboard.php" class="brand">
        <i class="fa-solid fa-store"></i>
        Aplikasi Penjualan Sederhana Warung/Kantin
      </a>

      <!-- PENCARIAN -->
      <form class="search-form" id="globalSearch">
        <input
          type="search"
          class="form-control"
          id="globalSearchInput"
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

    <!-- LAYOUT UTAMA -->
    <div class="page-layout">
      <!-- SIDEBAR -->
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
            class="nav-link active d-flex justify-content-between align-items-center"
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

          <a class="nav-link mt-4" href="logout.php">
            <i class="fa-solid fa-arrow-right-from-bracket"></i
            ><span>Logout</span>
          </a>
        </nav>
      </aside>

      <!-- KONTEN PRODUK -->
      <main class="main-content">
        <h1 class="page-title">Produk</h1>
        <p class="breadcrumb-text">Menu > Produk</p>

        <!-- FORM TAMBAH PRODUK -->
        <section class="product-panel mb-4" style="min-height: auto">
          <div class="panel-heading mb-3">Tambah Produk Baru</div>

          <form id="productForm">
            <div class="row g-3">
              <div class="col-md-3">
                <label for="productName" class="form-label fw-bold">
                  Nama Produk
                </label>
                <input
                  type="text"
                  class="form-control"
                  id="productName"
                  placeholder="Cth: Nasi Goreng"
                  required
                />
              </div>

              <div class="col-md-3">
                <label for="productCategory" class="form-label fw-bold">
                  Kategori
                </label>
                <select class="form-select" id="productCategory" required>
                  <option value="">Pilih...</option>
                  <option value="Makanan">Makanan</option>
                  <option value="Minuman">Minuman</option>
                </select>
              </div>

              <div class="col-md-2">
                <label for="productCode" class="form-label fw-bold">
                  Kode
                </label>
                <input
                  type="text"
                  class="form-control"
                  id="productCode"
                  placeholder="Cth: MKN-01"
                  required
                />
              </div>

              <div class="col-md-2">
                <label for="productPrice" class="form-label fw-bold">
                  Harga
                </label>
                <input
                  type="number"
                  class="form-control"
                  id="productPrice"
                  placeholder="Rp"
                  min="0"
                  required
                />
              </div>

              <div class="col-md-2">
                <label for="productStock" class="form-label fw-bold">
                  Stok
                </label>
                <input
                  type="number"
                  class="form-control"
                  id="productStock"
                  placeholder="Jumlah"
                  min="0"
                  required
                />
              </div>
            </div>

            <div class="mt-3 text-end">
              <button type="reset" class="btn btn-secondary">
                <i class="fa-solid fa-rotate-left"></i> Reset
              </button>

              <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i>
                Simpan Data
              </button>
            </div>
          </form>
        </section>

        <!-- TABEL DAFTAR PRODUK -->
        <section class="product-panel">
          <div class="panel-heading">Daftar Produk</div>

          <div class="toolbar">
            <input
              type="search"
              id="productSearch"
              class="form-control"
              placeholder="🔍 Cari nama produk..."
            />

            <select id="categoryFilter" class="form-select">
              <option value="">Semua Kategori</option>
              <option value="Makanan">Makanan</option>
              <option value="Minuman">Minuman</option>
            </select>
          </div>

          <div class="table-responsive">
            <table class="table table-bordered product-table align-middle">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Nama Produk</th>
                  <th>Kategori</th>
                  <th>Kode</th>
                  <th>Harga</th>
                  <th>Stok</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody id="productTableBody">
                <tr>
                  <td>1</td>
                  <td>Donat Coklat</td>
                  <td>Makanan</td>
                  <td>MRN10</td>
                  <td>Rp5.000</td>
                  <td>6</td>
                  <td class="text-center">
                    <button
                      type="button"
                      class="btn btn-warning btn-sm"
                      data-bs-toggle="modal"
                      data-bs-target="#editProduk"
                    >
                      <i class="fa-solid fa-pen-to-square"></i> Edit
                    </button>

                    <button type="button" class="btn btn-danger btn-sm">
                      <i class="fa-solid fa-trash"></i> Hapus
                    </button>
                  </td>
                </tr>

                <tr>
                  <td>2</td>
                  <td>Es Teh Manis</td>
                  <td>Minuman</td>
                  <td>MNM09</td>
                  <td>Rp10.000</td>
                  <td>2</td>
                  <td class="text-center">
                    <button
                      type="button"
                      class="btn btn-warning btn-sm"
                      data-bs-toggle="modal"
                      data-bs-target="#editProduk"
                    >
                      <i class="fa-solid fa-pen-to-square"></i> Edit
                    </button>

                    <button type="button" class="btn btn-danger btn-sm">
                      <i class="fa-solid fa-trash"></i> Hapus
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>

    <!-- MODAL EDIT PRODUK -->
    <div class="modal fade" id="editProduk" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">
              <i class="fa-solid fa-pen-to-square"></i>
              Edit Produk
            </h5>

            <button
              type="button"
              class="btn-close"
              data-bs-dismiss="modal"
            ></button>
          </div>

          <div class="modal-body">
            <form>
              <div class="mb-3">
                <label class="form-label">Nama Produk</label>
                <input type="text" class="form-control" value="Donat" />
              </div>

              <div class="mb-3">
                <label class="form-label">Kategori</label>
                <select class="form-select">
                  <option>Makanan</option>
                  <option>Minuman</option>
                </select>
              </div>

              <div class="mb-3">
                <label class="form-label">Kode Produk</label>
                <input type="text" class="form-control" value="MRN10" />
              </div>

              <div class="mb-3">
                <label class="form-label">Harga</label>
                <input type="number" class="form-control" value="5000" />
              </div>

              <div class="mb-3">
                <label class="form-label">Stok</label>
                <input type="number" class="form-control" value="6" />
              </div>

              <div class="text-end">
                <button
                  type="button"
                  class="btn btn-secondary"
                  data-bs-dismiss="modal"
                >
                  Batal
                </button>

                <button type="button" class="btn btn-primary">
                  <i class="fa-solid fa-floppy-disk"></i>
                  Simpan Perubahan
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>