<?php
include 'cek_login.php';
include 'koneksi.php';

// Mengambil data dari tabel kategori (tanpa ORDER BY id_kategori)
$query = mysqli_query($koneksi, "SELECT * FROM kategori");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori - Aplikasi Kantin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <nav class="navbar navbar-expand navbar-dark topbar">
        <a href="dashboard.php" class="brand">
            <i class="fa-solid fa-store"></i>
            Aplikasi Penjualan Sederhana Warung/Kantin
        </a>

        <form class="search-form" action="#" method="GET">
            <input type="search" class="form-control" name="q" placeholder="Cari transaksi, produk, atau lainnya" aria-label="Cari">
            <button type="submit" class="btn">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
        </form>

        <div class="admin-dropdown dropdown">
            <button class="btn btn-link text-white text-decoration-none d-flex align-items-center gap-2 dropdown-toggle shadow-none"
                type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-circle-user fs-4"></i>
                <div class="text-start d-none d-sm-block">
                    <span class="d-block fw-bold" style="font-size: 14px; line-height: 1;">
                        <?= ($_SESSION['role'] === 'pemilik') ? 'Pemilik' : 'Kasir/Admin'; ?>
                    </span>
                    <span class="badge <?= ($_SESSION['role'] === 'pemilik') ? 'bg-warning text-dark' : 'bg-info text-dark'; ?> mt-1" style="font-size: 10px;">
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
                    <span class="badge bg-secondary ms-2" style="font-size: 0.65em;">Kasir/Admin</span>
                </a>

                <a class="nav-link active d-flex justify-content-between align-items-center" href="kategori.php">
                    <div><i class="fa-solid fa-tags"></i><span>Kategori</span></div>
                    <span class="badge bg-secondary ms-2" style="font-size: 0.65em;">Kasir/Admin</span>
                </a>

                <a class="nav-link d-flex justify-content-between align-items-center" href="produk.php">
                    <div><i class="fa-solid fa-layer-group"></i><span>Produk</span></div>
                    <span class="badge bg-secondary ms-2" style="font-size: 0.65em;">Kasir/Admin</span>
                </a>

                <a class="nav-link d-flex justify-content-between align-items-center" href="kasir.php">
                    <div><i class="fa-solid fa-bag-shopping"></i><span>Kasir/Penjualan</span></div>
                    <span class="badge bg-secondary ms-2" style="font-size: 0.65em;">Kasir/Admin</span>
                </a>

                <a class="nav-link d-flex justify-content-between align-items-center" href="riwayat.php">
                    <div><i class="fa-regular fa-clock"></i><span>Riwayat</span></div>
                    <span class="badge bg-secondary ms-2" style="font-size: 0.65em;">Kasir/Admin</span>
                </a>

                <a class="nav-link d-flex justify-content-between align-items-center" href="laporan.php">
                    <div><i class="fa-solid fa-book"></i><span>Laporan</span></div>
                    <span class="badge bg-secondary ms-2" style="font-size: 0.65em;">Kasir/Admin</span>
                </a>

                <?php if ($_SESSION['role'] === 'pemilik'): ?>
                    <a class="nav-link menu-pemilik d-flex justify-content-between align-items-center" href="rekap.php">
                        <div><i class="fa-solid fa-chart-pie"></i><span>Rekap Penjualan</span></div>
                        <span class="badge bg-primary ms-2" style="font-size: 0.65em;">Pemilik</span>
                    </a>
                <?php endif; ?>

                <a class="nav-link mt-4" href="logout.php">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i><span>Logout</span>
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <section id="ringkasan">
                <h1 class="page-title">Manajemen Kategori</h1>
                <p class="breadcrumb-text">Menu > Kategori</p>
            </section>

            <div class="row g-4">
                <!-- Form Tambah Kategori -->
                <div class="col-md-5">
                    <div class="category-card">
                        <h2 class="card-box-title">Tambah Kategori Baru</h2>
                        <form action="tambah_ktg.php" method="POST">
                            <div class="mb-3">
                                <label for="categoryName" class="form-label-custom">Nama Kategori:</label>
                                <input type="text" class="form-control input-custom" id="categoryName" name="nama_kategori"
                                    placeholder="Masukkan nama kategori" required>
                                <small class="text-muted mt-1 d-block" style="font-size: 12px;">Masukkan nama kategori</small>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" name="simpan" class="btn btn-primary flex-grow-1">Simpan Kategori</button>
                                <button type="reset" class="btn btn-secondary">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tabel Daftar Kategori -->
                <div class="col-md-7">
                    <div class="category-card">
                        <h2 class="card-box-title">Daftar Kategori Produk</h2>

                        <div class="position-relative mb-3">
                            <input type="text" class="form-control table-search-input"
                                placeholder="Search... (Pencarian dimatikan)" disabled>
                            <i class="fa-solid fa-magnifying-glass position-absolute end-0 top-50 translate-middle-y me-3 text-muted"></i>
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
                                <tbody>
                                    <?php
                                    $no = 1;
                                    if ($query && mysqli_num_rows($query) > 0) {
                                        while ($row = mysqli_fetch_assoc($query)) {
                                            $nama = $row['nama_kategori'];
                                    ?>
                                        <tr>
                                            <td><?= $no; ?></td>
                                            <td><?= htmlspecialchars($nama); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-warning btn-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editKategori<?= $no; ?>">
                                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                                </button>
                                                <a href="hapus_ktg.php?nama=<?= urlencode($nama); ?>"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Yakin ingin menghapus kategori <?= htmlspecialchars($nama); ?>?');">
                                                    <i class="fa-solid fa-trash"></i> Hapus
                                                </a>
                                            </td>
                                        </tr>

                                        <!-- Modal Edit Kategori -->
                                        <div class="modal fade" id="editKategori<?= $no; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content text-start">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">
                                                            <i class="fa-solid fa-pen-to-square"></i> Edit Kategori
                                                        </h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <form action="edit_ktg.php" method="POST">
                                                            <input type="hidden" name="nama_lama" value="<?= htmlspecialchars($nama); ?>">
                                                            <div class="mb-3">
                                                                <label class="form-label">Nama Kategori</label>
                                                                <input type="text" name="nama_baru" class="form-control"
                                                                    value="<?= htmlspecialchars($nama); ?>" required>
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
                                    <?php
                                            $no++;
                                        }
                                    } else {
                                    ?>
                                        <tr>
                                            <td colspan="3" class="text-muted py-3">Belum ada data kategori.</td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

            window.history.replaceState(null, null, window.location.pathname);
        </script>
    <?php endif; ?>
</body>

</html>