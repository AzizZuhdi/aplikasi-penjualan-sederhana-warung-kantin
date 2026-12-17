<?php
// Memastikan pengguna sudah login sebelum membuka halaman ini
include 'cek_login.php';
// Menghubungkan halaman dengan database MySQL ($koneksi)
include 'koneksi.php';

// Menyimpan role pengguna dengan fallback string kosong agar aman jika key session belum ada
$role = $_SESSION['role'] ?? '';

// Proteksi akses halaman: akun 'pemilik' tidak boleh membuka halaman manajemen produk
if ($role === 'pemilik') {
    header("Location: dashboard.php");
    exit; // Hentikan eksekusi kode di bawahnya setelah redirect
}

// Menyiapkan array penampung daftar kategori (dipakai di form tambah, filter, dan modal edit)
$daftar_kategori = [];
try {
    // Mengecek terlebih dahulu apakah tabel 'kategori' tersedia di database
    $cek_kat = mysqli_query($koneksi, "SHOW TABLES LIKE 'kategori'");
    if ($cek_kat && mysqli_num_rows($cek_kat) > 0) {
        $q_kat = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
        if ($q_kat) {
            while ($k = mysqli_fetch_assoc($q_kat)) {
                $daftar_kategori[] = $k['nama_kategori'];
            }
        }
    }
} catch (Throwable $e) {
    $daftar_kategori = [];
}

// Menampung seluruh data produk ke array agar bisa dipakai ulang untuk tabel dan modal edit
$daftar_produk = [];
// Penanda untuk membedakan query gagal / tabel belum ada dengan tabel kosong
$query_gagal = false;

try {
    $cek_produk = mysqli_query($koneksi, "SHOW TABLES LIKE 'produk'");
    if ($cek_produk && mysqli_num_rows($cek_produk) > 0) {
        // Mengambil seluruh produk diurutkan berdasarkan nama secara alfabet (A-Z)
        $q_produk = mysqli_query($koneksi, "SELECT * FROM produk ORDER BY nama_produk ASC");
        if ($q_produk) {
            while ($row = mysqli_fetch_assoc($q_produk)) {
                $daftar_produk[] = $row;
            }
        } else {
            $query_gagal = true;
        }
    } else {
        $query_gagal = true;
    }
} catch (Throwable $e) {
    $query_gagal = true;
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <!-- Agar ukuran tampilan menyesuaikan layar HP, tablet, dan laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Produk - Aplikasi Kantin</title>

    <!-- Bootstrap 5.3.3 untuk tata letak grid, form, tombol, tabel, dan modal -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <!-- Font Awesome 6.5.2 untuk ikon navigasi dan tombol aksi -->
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

      <!-- Dropdown profil user; ms-auto mendorong posisinya ke pojok kanan -->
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
            <!-- Menampilkan nama role sesuai isi session -->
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

    <!-- LAYOUT UTAMA: Sidebar di kiri, Konten Utama di kanan -->
    <div class="page-layout">
      <!-- SIDEBAR NAVIGASI (tanpa badge, seragam dengan dashboard.php dan kategori.php) -->
      <aside class="sidebar">
        <nav class="nav flex-column" id="sidebarMenu">
          <a
            class="nav-link d-flex justify-content-between align-items-center"
            href="dashboard.php"
          >
            <div><i class="fa-solid fa-house"></i><span>Dashboard</span></div>
          </a>

          <!-- Menu operasional: hanya ditampilkan jika role bukan 'pemilik' -->
          <?php if ($role !== 'pemilik'): ?>
          <a
            class="nav-link d-flex justify-content-between align-items-center"
            href="kategori.php"
          >
            <div><i class="fa-solid fa-tags"></i><span>Kategori</span></div>
          </a>

          <!-- Class 'active' menandai bahwa halaman Produk sedang dibuka -->
          <a
            class="nav-link active d-flex justify-content-between align-items-center"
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
              <i class="fa-solid fa-bag-shopping"></i
              ><span>Kasir/Penjualan</span>
            </div>
          </a>
          <?php endif; ?>

          <a
            class="nav-link d-flex justify-content-between align-items-center"
            href="riwayat.php"
          >
            <div><i class="fa-regular fa-clock"></i><span>Riwayat</span></div>
          </a>

          <a
            class="nav-link d-flex justify-content-between align-items-center"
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
        <h1 class="page-title">Produk</h1>
        <p class="breadcrumb-text">Menu &gt; Produk</p>

        <!-- PANEL 1: FORM TAMBAH PRODUK BARU -->
        <section class="product-panel mb-4" style="min-height: auto">
          <div class="panel-heading mb-3">Tambah Produk Baru</div>

          <!-- Mengirim data input via metode POST ke tambah_produk.php -->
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
                <!-- Pilihan dropdown diambil dari array $daftar_kategori -->
                <select
                  class="form-select"
                  id="productCategory"
                  name="kategori"
                  required
                >
                  <option value="">Pilih...</option>
                  <?php foreach ($daftar_kategori as $kat): ?>
                    <option value="<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8'); ?>">
                      <?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8'); ?>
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

        <!-- PANEL 2: TABEL DAFTAR PRODUK & FILTER -->
        <section class="product-panel">
          <div class="panel-heading">Daftar Produk</div>

          <!-- Toolbar pencarian teks & filter dropdown kategori (diproses di JS tanpa reload) -->
          <div class="toolbar">
            <input
              type="search"
              id="productSearch"
              class="form-control"
              placeholder="Cari kode atau nama produk..."
            />

            <select id="categoryFilter" class="form-select">
              <option value="">Semua Kategori</option>
              <?php foreach ($daftar_kategori as $kat): ?>
                <option value="<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8'); ?>">
                  <?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8'); ?>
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
                <?php if ($query_gagal): ?>
                  <!-- Tampil jika tabel produk belum tersedia atau query bermasalah -->
                  <tr>
                    <td colspan="7" class="text-center text-muted py-3">
                      Data produk belum dapat dimuat.
                    </td>
                  </tr>
                <?php elseif (count($daftar_produk) > 0): ?>
                  <?php foreach ($daftar_produk as $index => $row):
                    $no    = $index + 1;
                    // Cast ke (int) untuk memastikan ID, harga, dan stok selalu bertipe angka bulat
                    $id    = (int) $row['id_produk'];
                    $kode  = $row['kode_produk'];
                    $nama  = $row['nama_produk'];
                    $kat   = $row['kategori'];
                    $harga = (int) $row['harga'];
                    $stok  = (int) $row['stok'];
                  ?>
                    <!-- Atribut data-kategori dipakai JS untuk memfilter baris berdasarkan kategori -->
                    <tr data-kategori="<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8'); ?>">
                      <td><?= $no; ?></td>
                      <!-- htmlspecialchars mencegah karakter khusus HTML memicu XSS atau merusak tabel -->
                      <td><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8'); ?></td>
                      <!-- number_format mengubah angka ke format ribuan Indonesia (contoh: 15.000) -->
                      <td>Rp <?= number_format($harga, 0, ',', '.'); ?></td>
                      <td><?= $stok; ?></td>
                      <td class="text-center">
                        <!-- Tombol pembuka modal edit sesuai ID produknya -->
                        <button
                          type="button"
                          class="btn btn-warning btn-sm"
                          data-bs-toggle="modal"
                          data-bs-target="#editProduk<?= $id; ?>"
                        >
                          <i class="fa-solid fa-pen-to-square"></i> Edit
                        </button>

                        <!-- data-nama dipakai JS untuk konfirmasi hapus (aman terhadap tanda kutip tunggal) -->
                        <a
                          href="hapus_produk.php?id=<?= $id; ?>"
                          class="btn btn-danger btn-sm btn-hapus-produk"
                          data-nama="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                        >
                          <i class="fa-solid fa-trash"></i> Hapus
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  <!-- Baris tersembunyi; ditampilkan JS ketika hasil pencarian/filter tidak ada yang cocok -->
                  <tr id="noSearchResult" class="d-none">
                    <td colspan="7" class="text-center text-muted py-3">
                      Produk tidak ditemukan.
                    </td>
                  </tr>
                <?php else: ?>
                  <!-- Tampil jika query berhasil tapi belum ada data produk di database -->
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

    <!-- MODAL EDIT PRODUK (diletakkan di luar <table> agar struktur HTML valid) -->
    <?php if (!$query_gagal && count($daftar_produk) > 0): ?>
      <?php foreach ($daftar_produk as $row):
        $id    = (int) $row['id_produk'];
        $kode  = $row['kode_produk'];
        $nama  = $row['nama_produk'];
        $kat   = $row['kategori'];
        $harga = (int) $row['harga'];
        $stok  = (int) $row['stok'];
      ?>
        <div class="modal fade" id="editProduk<?= $id; ?>" tabindex="-1" aria-hidden="true">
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
                  aria-label="Tutup"
                ></button>
              </div>

              <div class="modal-body">
                <!-- Mengirim perubahan data produk ke edit_produk.php berdasarkan id_produk -->
                <form action="edit_produk.php" method="POST">
                  <input type="hidden" name="id_produk" value="<?= $id; ?>" />

                  <div class="mb-3">
                    <label class="form-label">Nama Produk</label>
                    <input
                      type="text"
                      name="nama_produk"
                      class="form-control"
                      value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                      required
                    />
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-select" required>
                      <?php
                      // Melacak apakah kategori produk saat ini masih ada di tabel kategori
                      $kat_ditemukan = false;
                      foreach ($daftar_kategori as $opt_kat):
                        $is_selected = (strcasecmp(trim($opt_kat), trim($kat)) === 0);
                        if ($is_selected) {
                          $kat_ditemukan = true;
                        }
                      ?>
                        <option
                          value="<?= htmlspecialchars($opt_kat, ENT_QUOTES, 'UTF-8'); ?>"
                          <?= $is_selected ? 'selected' : ''; ?>
                        >
                          <?= htmlspecialchars($opt_kat, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                      <?php endforeach; ?>

                      <!-- Jika kategori lama produk sudah dihapus/berubah nama, tetap tampilkan agar tidak tertimpa diam-diam -->
                      <?php if (!$kat_ditemukan): ?>
                        <?php if (trim($kat) !== ''): ?>
                          <option value="<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8'); ?>" selected>
                            <?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8'); ?> (lama)
                          </option>
                        <?php else: ?>
                          <option value="" selected>Pilih...</option>
                        <?php endif; ?>
                      <?php endif; ?>
                    </select>
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Kode Produk</label>
                    <input
                      type="text"
                      name="kode_produk"
                      class="form-control"
                      value="<?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8'); ?>"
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
      <?php endforeach; ?>
    <?php endif; ?>

    <!-- JavaScript Bootstrap untuk dropdown profil dan modal edit -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Library SweetAlert2 untuk pop-up notifikasi sukses/peringatan/error -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
      // ===== 1. PENCARIAN CEPAT & FILTER KATEGORI =====
      const searchInput = document.getElementById('productSearch');
      const categoryFilter = document.getElementById('categoryFilter');
      const tableRows = document.querySelectorAll('#productTableBody tr[data-kategori]');
      const noSearchResult = document.getElementById('noSearchResult');

      function filterProduk() {
        // Ubah ke huruf kecil dan rapikan spasi agar pencarian lebih akurat
        const keyword = searchInput.value.toLowerCase().trim();
        const selectedKat = categoryFilter.value.toLowerCase().trim();
        let jumlahTampil = 0;

        tableRows.forEach((row) => {
          // cells[1] adalah kolom Nama Produk, cells[3] adalah kolom Kode
          const namaProduk = row.cells[1].textContent.toLowerCase();
          const kodeProduk = row.cells[3].textContent.toLowerCase();
          const katProduk = (row.getAttribute('data-kategori') || '').toLowerCase().trim();

          const cocokNama = namaProduk.includes(keyword) || kodeProduk.includes(keyword);
          const cocokKat = selectedKat === '' || katProduk === selectedKat;
          const tampil = cocokNama && cocokKat;

          row.style.display = tampil ? '' : 'none';
          if (tampil) jumlahTampil++;
        });

        // Tampilkan pesan kosong jika tidak ada produk yang cocok dengan filter/pencarian
        if (noSearchResult) {
          noSearchResult.classList.toggle('d-none', jumlahTampil > 0);
        }
      }

      // Aktifkan listener hanya bila elemen kontrol dan baris data tersedia
      if (searchInput && categoryFilter && tableRows.length > 0) {
        searchInput.addEventListener('input', filterProduk);
        categoryFilter.addEventListener('change', filterProduk);
      }

      // ===== 2. KONFIRMASI HAPUS PRODUK (aman terhadap karakter kutip) =====
      const deleteButtons = document.querySelectorAll('.btn-hapus-produk');
      deleteButtons.forEach((btn) => {
        btn.addEventListener('click', function (e) {
          const nama = this.dataset.nama || '';
          // Jika user klik "Batal", gagalkan navigasi ke hapus_produk.php
          if (!confirm(`Yakin ingin menghapus produk "${nama}"?`)) {
            e.preventDefault();
          }
        });
      });
    </script>

    <!-- ===== 3. NOTIFIKASI SWEETALERT2 BERDASARKAN PARAMETER ?status= DI URL ===== -->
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

        // Menghapus parameter ?status=... dari address bar agar pop-up tidak muncul lagi saat refresh
        window.history.replaceState(null, null, window.location.pathname);
      </script>
    <?php endif; ?>
  </body>
</html>