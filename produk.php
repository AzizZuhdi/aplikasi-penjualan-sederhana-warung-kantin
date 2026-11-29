<?php
include 'cek_login.php';
include 'koneksi.php';

// Ambil semua kategori dari database untuk dropdown
$daftar_kategori = [];
$q_kat = mysqli_query($koneksi, "SELECT * FROM kategori");
if ($q_kat) {
    while ($k = mysqli_fetch_assoc($q_kat)) {
        $daftar_kategori[] = $k['nama_kategori'];
    }
}

// Ambil semua data produk dari database
$q_produk = mysqli_query($koneksi, "SELECT * FROM produk");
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

          <form action="tambah_produk.php" method="POST" id="productForm">
            <div class="row g-3">
              <div class="col-md-3">
                <label for="productName" class="form-label fw-bold">
                  Nama Produk
                </label>
                <input
                  type="text"
                  class="form-control"
                  id="productName"
                  name="nama_produk"
                  placeholder="Cth: Nasi Goreng"
                  required
                />
              </div>

              <div class="col-md-3">
                <label for="productCategory" class="form-label fw-bold">
                  Kategori
                </label>
                <select
                  class="form-select"
                  id="productCategory"
                  name="kategori"
                  required
                >
                  <option value="">Pilih...</option>
                  <?php foreach ($daftar_kategori as $kat): ?>
                    <option value="<?= htmlspecialchars($kat); ?>">
                      <?= htmlspecialchars($kat); ?>
                    </option>
                  <?php endforeach; ?>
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
                  name="kode_produk"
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
                  name="harga"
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
                  name="stok"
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

              <button type="submit" name="simpan" class="btn btn-primary">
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
              <?php foreach ($daftar_kategori as $kat): ?>
                <option value="<?= htmlspecialchars($kat); ?>">
                  <?= htmlspecialchars($kat); ?>
                </option>
              <?php endforeach; ?>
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
                <?php
                $no = 1;
                if ($q_produk && mysqli_num_rows($q_produk) > 0):
                    while ($row = mysqli_fetch_assoc($q_produk)):
                        $id    = $row['id_produk'];
                        $kode  = $row['kode_produk'];
                        $nama  = $row['nama_produk'];
                        $kat   = $row['kategori'];
                        $harga = $row['harga'];
                        $stok  = $row['stok'];
                ?>
                  <tr data-kategori="<?= htmlspecialchars($kat); ?>">
                    <td><?= $no; ?></td>
                    <td><?= htmlspecialchars($nama); ?></td>
                    <td><?= htmlspecialchars($kat); ?></td>
                    <td><?= htmlspecialchars($kode); ?></td>
                    <td>Rp<?= number_format($harga, 0, ',', '.'); ?></td>
                    <td><?= $stok; ?></td>
                    <td class="text-center">
                      <button
                        type="button"
                        class="btn btn-warning btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#editProduk<?= $id; ?>"
                      >
                        <i class="fa-solid fa-pen-to-square"></i> Edit
                      </button>

                      <a
                        href="hapus_produk.php?id=<?= $id; ?>"
                        class="btn btn-danger btn-sm"
                        onclick="return confirm('Yakin ingin menghapus produk <?= htmlspecialchars($nama); ?>?');"
                      >
                        <i class="fa-solid fa-trash"></i> Hapus
                      </a>
                    </td>
                  </tr>

                  <!-- MODAL EDIT PRODUK -->
                  <div class="modal fade" id="editProduk<?= $id; ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                      <div class="modal-content text-start">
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
                          <form action="edit_produk.php" method="POST">
                            <input type="hidden" name="id_produk" value="<?= $id; ?>" />

                            <div class="mb-3">
                              <label class="form-label">Nama Produk</label>
                              <input
                                type="text"
                                name="nama_produk"
                                class="form-control"
                                value="<?= htmlspecialchars($nama); ?>"
                                required
                              />
                            </div>

                            <div class="mb-3">
                              <label class="form-label">Kategori</label>
                              <select name="kategori" class="form-select" required>
                                <?php foreach ($daftar_kategori as $opt_kat): ?>
                                  <option
                                    value="<?= htmlspecialchars($opt_kat); ?>"
                                    <?= ($opt_kat === $kat) ? 'selected' : ''; ?>
                                  >
                                    <?= htmlspecialchars($opt_kat); ?>
                                  </option>
                                <?php endforeach; ?>
                              </select>
                            </div>

                            <div class="mb-3">
                              <label class="form-label">Kode Produk</label>
                              <input
                                type="text"
                                name="kode_produk"
                                class="form-control"
                                value="<?= htmlspecialchars($kode); ?>"
                                required
                              />
                            </div>

                            <div class="mb-3">
                              <label class="form-label">Harga</label>
                              <input
                                type="number"
                                name="harga"
                                class="form-control"
                                value="<?= $harga; ?>"
                                min="0"
                                required
                              />
                            </div>

                            <div class="mb-3">
                              <label class="form-label">Stok</label>
                              <input
                                type="number"
                                name="stok"
                                class="form-control"
                                value="<?= $stok; ?>"
                                min="0"
                                required
                              />
                            </div>

                            <div class="text-end">
                              <button
                                type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal"
                              >
                                Batal
                              </button>

                              <button type="submit" name="update" class="btn btn-primary">
                                <i class="fa-solid fa-floppy-disk"></i>
                                Simpan Perubahan
                              </button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php
                        $no++;
                    endwhile;
                else:
                ?>
                  <tr>
                    <td colspan="7" class="text-center text-muted py-3">
                      Belum ada data produk.
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Filter Pencarian & Kategori -->
    <script>
      const searchInput = document.getElementById('productSearch');
      const categoryFilter = document.getElementById('categoryFilter');
      const tableRows = document.querySelectorAll('#productTableBody tr[data-kategori]');

      function filterProduk() {
        const keyword = searchInput.value.toLowerCase();
        const selectedKat = categoryFilter.value;

        tableRows.forEach(row => {
          const namaProduk = row.cells[1].textContent.toLowerCase();
          const kodeProduk = row.cells[3].textContent.toLowerCase();
          const katProduk = row.getAttribute('data-kategori');

          const cocokNama = namaProduk.includes(keyword) || kodeProduk.includes(keyword);
          const cocokKat = selectedKat === '' || katProduk === selectedKat;

          row.style.display = (cocokNama && cocokKat) ? '' : 'none';
        });
      }

      searchInput.addEventListener('input', filterProduk);
      categoryFilter.addEventListener('change', filterProduk);
    </script>

    <?php if (isset($_GET['status'])): ?>
      <script>
        <?php if ($_GET['status'] === 'sukses'): ?>
          Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'Produk baru berhasil ditambahkan.',
            showConfirmButton: false,
            timer: 2000
          });
        <?php elseif ($_GET['status'] === 'diubah'): ?>
          Swal.fire({
            icon: 'success',
            title: 'Diperbarui!',
            text: 'Data produk berhasil diubah.',
            showConfirmButton: false,
            timer: 2000
          });
        <?php elseif ($_GET['status'] === 'dihapus'): ?>
          Swal.fire({
            icon: 'success',
            title: 'Dihapus!',
            text: 'Produk berhasil dihapus.',
            showConfirmButton: false,
            timer: 2000
          });
        <?php elseif ($_GET['status'] === 'kosong'): ?>
          Swal.fire({
            icon: 'warning',
            title: 'Peringatan!',
            text: 'Semua kolom wajib diisi.'
          });
        <?php elseif ($_GET['status'] === 'kode_ada'): ?>
          Swal.fire({
            icon: 'error',
            title: 'Kode Produk Sudah Ada!',
            text: 'Gunakan kode produk lain yang belum terdaftar.'
          });
        <?php elseif ($_GET['status'] === 'nama_ada'): ?>
          Swal.fire({
            icon: 'error',
            title: 'Nama Produk Sudah Ada!',
            text: 'Produk dengan nama tersebut sudah terdaftar. Gunakan menu Edit untuk mengubah stoknya.'
          });
        <?php endif; ?>

        window.history.replaceState(null, null, window.location.pathname);
      </script>
    <?php endif; ?>
  </body>
</html>