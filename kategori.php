<?php
// Memastikan pengguna sudah login sebelum mengakses halaman ini
include 'cek_login.php';
// Menghubungkan halaman dengan database MySQL ($koneksi)
include 'koneksi.php';

// Menyimpan role dari session dengan fallback string kosong agar aman jika key belum ada
$role = $_SESSION['role'] ?? '';

// Proteksi akses halaman: akun 'pemilik' tidak boleh membuka halaman manajemen kategori
if ($role === 'pemilik') {
    header("Location: dashboard.php");
    exit; // Hentikan eksekusi kode di bawahnya setelah redirect
}

// Menampung seluruh baris kategori dalam array agar bisa dipakai ulang untuk tabel dan modal
$daftar_kategori = [];
// Penanda apakah terjadi error atau tabel belum tersedia (berbeda dengan kondisi tabel kosong)
$query_gagal = false;

try {
    // Mengecek apakah tabel 'kategori' sudah ada di database
    $cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'kategori'");

    if ($cek_tabel && mysqli_num_rows($cek_tabel) > 0) {
        // Mengambil seluruh data kategori diurutkan berdasarkan nama secara alfabet (A-Z)
        $query = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

        if ($query) {
            while ($row = mysqli_fetch_assoc($query)) {
                $daftar_kategori[] = $row;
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
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <!-- Agar ukuran tampilan menyesuaikan layar HP, tablet, dan laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori - Aplikasi Kantin</title>

    <!-- Bootstrap 5.3.3 untuk tata letak grid, kartu, tabel, form, dan modal -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6.5.2 untuk ikon navigasi, tombol edit, dan hapus -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <!-- CSS proyek sendiri; ?v=2 memaksa browser mengambil versi terbaru, bukan cache lama -->
    <link rel="stylesheet" href="style.css?v=2">
</head>

<body>

    <!-- TOPBAR / NAVBAR ATAS -->
    <nav class="navbar navbar-expand navbar-dark topbar">
        <a href="dashboard.php" class="brand">
            <i class="fa-solid fa-store"></i>
            Aplikasi Penjualan Sederhana Warung/Kantin
        </a>

        <!-- Dropdown profil pengguna; class ms-auto mendorong posisinya ke paling kanan -->
        <div class="admin-dropdown dropdown ms-auto">
            <button
                class="btn btn-link text-white text-decoration-none d-flex align-items-center gap-2 dropdown-toggle shadow-none"
                type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-circle-user fs-4"></i>
                <div class="text-start d-none d-sm-block">
                    <!-- Menampilkan label role berdasarkan session -->
                    <span class="d-block fw-bold" style="font-size: 14px; line-height: 1;">
                        <?= ($role === 'pemilik') ? 'Pemilik' : 'Kasir/Admin'; ?>
                    </span>
                    <span class="badge <?= ($role === 'pemilik') ? 'bg-warning text-dark' : 'bg-info text-dark'; ?> mt-1" style="font-size: 10px;">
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
        <!-- SIDEBAR NAVIGASI (bersih tanpa badge, seragam dengan dashboard.php) -->
        <aside class="sidebar">
            <nav class="nav flex-column" id="sidebarMenu">
                <a class="nav-link d-flex justify-content-between align-items-center" href="dashboard.php">
                    <div><i class="fa-solid fa-house"></i><span>Dashboard</span></div>
                </a>

                <!-- Menu operasional: hanya ditampilkan jika role bukan 'pemilik' -->
                <?php if ($role !== 'pemilik'): ?>
                <!-- Class 'active' menandai bahwa halaman Kategori sedang dibuka -->
                <a class="nav-link active d-flex justify-content-between align-items-center" href="kategori.php">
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

                <!-- Menu Rekap Penjualan: khusus untuk 'pemilik' -->
                <?php if ($role === 'pemilik'): ?>
                <a class="nav-link menu-pemilik d-flex justify-content-between align-items-center" href="rekap.php">
                    <div><i class="fa-solid fa-chart-pie"></i><span>Rekap Penjualan</span></div>
                </a>
                <?php endif; ?>
            </nav>
        </aside>

        <!-- KONTEN UTAMA -->
        <main class="main-content">
            <section id="ringkasan">
                <h1 class="page-title">Manajemen Kategori</h1>
                <p class="breadcrumb-text">Menu &gt; Kategori</p>
            </section>

            <div class="row g-4">
                <!-- KOLOM KIRI: FORM TAMBAH KATEGORI BARU -->
                <div class="col-md-5">
                    <div class="category-card">
                        <h2 class="card-box-title">Tambah Kategori Baru</h2>
                        <!-- Data form dikirim lewat metode POST ke file proses tambah_ktg.php -->
                        <form action="tambah_ktg.php" method="POST">
                            <div class="mb-3">
                                <label for="categoryName" class="form-label-custom">Nama Kategori:</label>
                                <input type="text" class="form-control input-custom" id="categoryName" name="nama_kategori"
                                    placeholder="Masukkan nama kategori" required>
                                <small class="text-muted mt-1 d-block" style="font-size: 12px;">Contoh: Makanan, Minuman, Snack</small>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" name="simpan" class="btn btn-primary flex-grow-1">Simpan Kategori</button>
                                <button type="reset" class="btn btn-secondary">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- KOLOM KANAN: TABEL DAFTAR KATEGORI -->
                <div class="col-md-7">
                    <div class="category-card">
                        <h2 class="card-box-title mb-3">Daftar Kategori Produk</h2>

                        <!-- Kotak pencarian cepat (live search) tanpa reload halaman -->
                        <div class="mb-3">
                            <input type="search" id="categorySearchInput" class="form-control"
                                placeholder="Cari nama kategori...">
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered custom-category-table align-middle text-center m-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 15%;">NO</th>
                                        <th>NAMA KATEGORI</th>
                                        <th style="width: 30%;">AKSI</th>
                                    </tr>
                                </thead>
                                <tbody id="categoryTableBody">
                                    <?php if ($query_gagal): ?>
                                        <!-- Tampil jika tabel kategori belum tersedia atau query bermasalah -->
                                        <tr>
                                            <td colspan="3" class="text-muted py-3">Data kategori belum dapat dimuat.</td>
                                        </tr>
                                    <?php elseif (count($daftar_kategori) > 0): ?>
                                        <?php foreach ($daftar_kategori as $index => $row):
                                            $no = $index + 1;
                                            $nama = $row['nama_kategori'];
                                        ?>
                                            <!-- Class category-row menjadi penanda baris yang difilter oleh live search JS -->
                                            <tr class="category-row">
                                                <td><?= $no; ?></td>
                                                <!-- htmlspecialchars mencegah karakter khusus HTML memicu XSS atau merusak tabel -->
                                                <td><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td>
                                                    <!-- Tombol pembuka modal edit sesuai nomor urut ID modalnya -->
                                                    <button type="button" class="btn btn-warning btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editKategori<?= $no; ?>">
                                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                                    </button>
                                                    <!-- urlencode mengamankan spasi/simbol di URL; data-nama dipakai JS untuk konfirmasi hapus -->
                                                    <a href="hapus_ktg.php?nama=<?= urlencode($nama); ?>"
                                                        class="btn btn-danger btn-sm btn-hapus-kategori"
                                                        data-nama="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <i class="fa-solid fa-trash"></i> Hapus
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <!-- Baris tersembunyi; muncul lewat JS jika hasil pencarian kosong -->
                                        <tr id="noSearchResult" class="d-none">
                                            <td colspan="3" class="text-muted py-3">Kategori tidak ditemukan.</td>
                                        </tr>
                                    <?php else: ?>
                                        <!-- Tampil jika query berhasil tapi memang belum ada data kategori -->
                                        <tr>
                                            <td colspan="3" class="text-muted py-3">Belum ada data kategori.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODAL EDIT KATEGORI (diletakkan di luar <table> agar struktur HTML valid) -->
            <?php if (!$query_gagal && count($daftar_kategori) > 0): ?>
                <?php foreach ($daftar_kategori as $index => $row):
                    $no = $index + 1;
                    $nama = $row['nama_kategori'];
                ?>
                    <div class="modal fade" id="editKategori<?= $no; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content text-start">
                                <div class="modal-header">
                                    <h5 class="modal-title">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit Kategori
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <!-- Form mengirim nama lama (hidden) dan nama baru ke edit_ktg.php -->
                                    <form action="edit_ktg.php" method="POST">
                                        <input type="hidden" name="nama_lama" value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Kategori</label>
                                            <input type="text" name="nama_baru" class="form-control"
                                                value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>" required>
                                        </div>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>

    <!-- JavaScript Bootstrap untuk dropdown profil dan modal edit -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Library SweetAlert2 untuk pop-up notifikasi sukses/peringatan -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // ===== 1. PENCARIAN CEPAT (LIVE SEARCH) TABEL KATEGORI =====
        const categorySearchInput = document.getElementById('categorySearchInput');
        const categoryRows = document.querySelectorAll('#categoryTableBody tr.category-row');
        const noSearchResult = document.getElementById('noSearchResult');

        if (categorySearchInput && categoryRows.length > 0) {
            categorySearchInput.addEventListener('input', function () {
                const keyword = this.value.toLowerCase().trim();
                let jumlahTampil = 0;

                categoryRows.forEach((row) => {
                    // cells[1] adalah kolom NAMA KATEGORI
                    const namaKategori = row.cells[1].textContent.toLowerCase();
                    const cocok = namaKategori.includes(keyword);

                    row.style.display = cocok ? '' : 'none';
                    if (cocok) jumlahTampil++;
                });

                // Tampilkan pesan kosong jika tidak ada baris yang cocok dengan kata kunci
                if (noSearchResult) {
                    noSearchResult.classList.toggle('d-none', jumlahTampil > 0);
                }
            });
        }

        // ===== 2. KONFIRMASI HAPUS KATEGORI (aman terhadap karakter kutip) =====
        const deleteButtons = document.querySelectorAll('.btn-hapus-kategori');
        deleteButtons.forEach((btn) => {
            btn.addEventListener('click', function (e) {
                const nama = this.dataset.nama || '';
                // Jika user menekan "Batal", batalkan perpindahan ke hapus_ktg.php
                if (!confirm(`Yakin ingin menghapus kategori "${nama}"?`)) {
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
                    text: 'Kategori baru berhasil ditambahkan.',
                    showConfirmButton: false,
                    timer: 2000
                });
            <?php elseif ($_GET['status'] === 'diubah'): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Diperbarui!',
                    text: 'Nama kategori berhasil diubah.',
                    showConfirmButton: false,
                    timer: 2000
                });
            <?php elseif ($_GET['status'] === 'dihapus'): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Dihapus!',
                    text: 'Kategori berhasil dihapus.',
                    showConfirmButton: false,
                    timer: 2000
                });
            <?php elseif ($_GET['status'] === 'kosong'): ?>
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan!',
                    text: 'Nama kategori tidak boleh kosong.'
                });
            <?php endif; ?>

            // Menghapus parameter ?status=... dari address bar agar pop-up tidak muncul ulang saat halaman di-refresh
            window.history.replaceState(null, null, window.location.pathname);
        </script>
    <?php endif; ?>
</body>

</html>