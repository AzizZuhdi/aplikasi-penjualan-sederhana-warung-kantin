<?php
include 'cek_login.php';
include 'koneksi.php';

// Menyiapkan keranjang
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$pesan = "";

// Proses batal / kosongkan keranjang
if (isset($_POST['batal'])) {
    $_SESSION['keranjang'] = [];
    header("Location: kasir.php");
    exit;
}

// PROSES TAMBAH PRODUK
if (isset($_POST['tambah'])) {

    $nama = trim($_POST['produk'] ?? '');
    $qty = (int) ($_POST['qty'] ?? 0);

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT kode_produk, nama_produk, harga, stok
         FROM produk
         WHERE LOWER(TRIM(nama_produk)) = LOWER(?)"
    );

    mysqli_stmt_bind_param($stmt, "s", $nama);
    mysqli_stmt_execute($stmt);

    mysqli_stmt_bind_result(
        $stmt,
        $kode_db,
        $nama_db,
        $harga_db,
        $stok_db
    );

    if (mysqli_stmt_fetch($stmt)) {
        $produk = [
            'kode_produk' => $kode_db,
            'nama_produk' => $nama_db,
            'harga' => $harga_db,
            'stok' => $stok_db
        ];
    } else {
        $produk = null;
    }

    mysqli_stmt_close($stmt);

    if ($produk) {

        $kode = $produk['kode_produk'];

        $qtyKeranjang = isset($_SESSION['keranjang'][$kode])
            ? $_SESSION['keranjang'][$kode]['qty']
            : 0;

        if ($qty <= 0) {
            $pesan = "Jumlah tidak valid.";

        } elseif (($qtyKeranjang + $qty) > $produk['stok']) {
            $pesan = "Stok tidak mencukupi.";

        } else {

            if (isset($_SESSION['keranjang'][$kode])) {

                $_SESSION['keranjang'][$kode]['qty'] += $qty;

            } else {

                $_SESSION['keranjang'][$kode] = [
                    'kode' => $produk['kode_produk'],
                    'nama' => $produk['nama_produk'],
                    'harga' => $produk['harga'],
                    'qty' => $qty
                ];
            }

            $pesan = "Produk berhasil ditambahkan.";
        }

    } else {
        $pesan = "Produk tidak ditemukan. Periksa nama produk.";
    }
}

// PROSES SIMPAN TRANSAKSI
if (isset($_POST['simpan'])) {

    $total = 0;

    foreach ($_SESSION['keranjang'] as $item) {
        $total += $item['harga'] * $item['qty'];
    }

    $bayar = (int) ($_POST['bayar'] ?? 0);

    if (empty($_SESSION['keranjang'])) {

        $pesan = "Keranjang masih kosong.";

    } elseif ($bayar < $total) {

        $pesan = "Uang pembayaran kurang.";

    } else {

        mysqli_begin_transaction($koneksi);

        try {

            // Simpan transaksi utama
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO transaksi (total) VALUES (?)"
            );

            mysqli_stmt_bind_param($stmt, "d", $total);
            mysqli_stmt_execute($stmt);

            $id_transaksi = mysqli_insert_id($koneksi);

            // Simpan detail dan kurangi stok
            foreach ($_SESSION['keranjang'] as $item) {

                $kode = $item['kode'];
                $nama = $item['nama'];
                $harga = $item['harga'];
                $qty = $item['qty'];

                $subtotal = $harga * $qty;

                // Kurangi stok
                $stmtStok = mysqli_prepare(
                    $koneksi,
                    "UPDATE produk
                     SET stok = stok - ?
                     WHERE kode_produk = ? AND stok >= ?"
                );

                mysqli_stmt_bind_param(
                    $stmtStok,
                    "isi",
                    $qty,
                    $kode,
                    $qty
                );

                mysqli_stmt_execute($stmtStok);

                if (mysqli_stmt_affected_rows($stmtStok) != 1) {
                    throw new Exception("Stok produk tidak mencukupi.");
                }

                // Simpan detail transaksi
                $stmtDetail = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO detail_transaksi
                    (id_transaksi, kode_produk, nama_produk,
                     harga, qty, subtotal)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmtDetail,
                    "issdid",
                    $id_transaksi,
                    $kode,
                    $nama,
                    $harga,
                    $qty,
                    $subtotal
                );

                mysqli_stmt_execute($stmtDetail);
            }

            mysqli_commit($koneksi);

            $kembalian = $bayar - $total;

            $_SESSION['keranjang'] = [];

            $pesan = "Transaksi berhasil disimpan. Kembalian: Rp " .
                number_format($kembalian, 0, ',', '.');

        } catch (Exception $e) {

            mysqli_rollback($koneksi);

            $pesan = "Transaksi gagal: " . $e->getMessage();
        }
    }
}

// AMBIL DATA PRODUK
$queryProduk = mysqli_query($koneksi, "SELECT * FROM produk");

$daftarHarga = [];

while ($p = mysqli_fetch_assoc($queryProduk)) {
    $daftarHarga[mb_strtolower(trim($p['nama_produk']))] =
        (float) $p['harga'];
}
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riwayat Transaksi - Aplikasi Kantin</title>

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
        <input type="search" class="form-control"
               name="q"
               placeholder="Cari transaksi, produk, atau lainnya">
        <button type="submit" class="btn">
            <i class="fa-solid fa-magnifying-glass"></i>
        </button>
    </form>

    <div class="admin-dropdown dropdown">
        <button class="btn btn-link text-white text-decoration-none d-flex align-items-center gap-2 dropdown-toggle shadow-none"
                type="button"
                id="userDropdown"
                data-bs-toggle="dropdown"
                aria-expanded="false">

            <i class="fa-solid fa-circle-user fs-4"></i>

            <div class="text-start d-none d-sm-block">
                <span class="d-block fw-bold" style="font-size:14px;line-height:1">
                    <?= ($_SESSION['role'] === 'pemilik') ? 'Pemilik' : 'Kasir/Admin'; ?>
                </span>

                <span class="badge <?= ($_SESSION['role'] === 'pemilik') ? 'bg-warning text-dark' : 'bg-info text-dark'; ?> mt-1"
                      style="font-size:10px">
                    Status
                </span>
            </div>
        </button>

        <ul class="dropdown-menu dropdown-menu-end shadow mt-2"
            aria-labelledby="userDropdown">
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

            <a class="nav-link d-flex justify-content-between align-items-center"
               href="dashboard.php">
                <div><i class="fa-solid fa-house"></i><span>Dashboard</span></div>
                <span class="badge bg-secondary ms-2" style="font-size:.65em">Kasir/Admin</span>
            </a>

            <a class="nav-link d-flex justify-content-between align-items-center"
               href="kategori.php">
                <div><i class="fa-solid fa-tags"></i><span>Kategori</span></div>
                <span class="badge bg-secondary ms-2" style="font-size:.65em">Kasir/Admin</span>
            </a>

            <a class="nav-link d-flex justify-content-between align-items-center"
               href="produk.php">
                <div><i class="fa-solid fa-layer-group"></i><span>Produk</span></div>
                <span class="badge bg-secondary ms-2" style="font-size:.65em">Kasir/Admin</span>
            </a>

            <a class="nav-link d-flex justify-content-between align-items-center"
               href="kasir.php">
                <div>
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span>Kasir/Penjualan</span>
                </div>
                <span class="badge bg-secondary ms-2" style="font-size:.65em">Kasir/Admin</span>
            </a>

            <a class="nav-link active d-flex justify-content-between align-items-center"
               href="riwayat.php">
                <div>
                    <i class="fa-regular fa-clock"></i>
                    <span>Riwayat</span>
                </div>
                <span class="badge bg-secondary ms-2" style="font-size:.65em">Kasir/Admin</span>
            </a>

            <a class="nav-link d-flex justify-content-between align-items-center"
               href="laporan.php">
                <div><i class="fa-solid fa-book"></i><span>Laporan</span></div>
                <span class="badge bg-secondary ms-2" style="font-size:.65em">Kasir/Admin</span>
            </a>

            <?php if ($_SESSION['role'] === 'pemilik'): ?>
            <a class="nav-link menu-pemilik d-flex justify-content-between align-items-center"
               href="rekap.php">
                <div>
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Rekap Penjualan</span>
                </div>
                <span class="badge bg-primary ms-2" style="font-size:.65em">Pemilik</span>
            </a>
            <?php endif; ?>

            <a class="nav-link mt-4" href="logout.php">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                <span>Logout</span>
            </a>

        </nav>
    </aside>

    <main class="main-content">

        <h1 class="page-title">Kasir / Penjualan</h1>
        <p class="breadcrumb-text">Menu &gt; Kasir / Penjualan</p>

        <?php if (!empty($pesan)): ?>
            <div class="alert alert-info">
                <?= htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <div class="cashier-panel">

            <div class="row g-4">

                <!-- INPUT PRODUK -->
                <div class="col-lg-5">

                    <div class="input-panel">

                        <h3>
                            <i class="fa-solid fa-circle-dollar-to-slot me-2"></i>
                            Cari &amp; Input produk
                        </h3>

                        <form action="kasir.php" method="POST">

                            <div class="input-card">

                                <h4>Tambah ke keranjang</h4>

                                <label class="form-label" for="productSearch">
                                    Cari produk
                                </label>

                                <input
                                    type="search"
                                    class="form-control"
                                    name="produk"
                                    id="productSearch"
                                    list="productOptions"
                                    placeholder="Cari nama produk..."
                                    required
                                >

                                <datalist id="productOptions">
                                    <?php foreach ($daftarHarga as $nama => $harga): ?>
                                        <option value="<?= htmlspecialchars($nama); ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>

                                <label class="form-label mt-3" for="quantity">
                                    Jumlah (qty)
                                </label>

                                <input
                                    type="number"
                                    class="form-control quantity-input"
                                    name="qty"
                                    id="quantity"
                                    min="1"
                                    value="1"
                                    required
                                >

                            </div>

                            <div class="subtotal-text">
                                Subtotal:
                                <span id="subtotalProduk">Rp. 0</span>
                            </div>

                            <button type="submit" name="tambah" class="add-cart-button">
                                <i class="fa-solid fa-plus me-2"></i>
                                Tambah ke keranjang
                            </button>

                        </form>

                    </div>

                </div>

                <!-- KERANJANG -->
                <div class="col-lg-7">

                    <div class="cart-panel">

                        <h2 class="cart-title">
                            Keranjang Belanja
                            (<?= count($_SESSION['keranjang']); ?> Item)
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

                                <?php
                                $no = 1;
                                $total = 0;
                                ?>

                                <?php if (!empty($_SESSION['keranjang'])): ?>

                                    <?php foreach ($_SESSION['keranjang'] as $item): ?>

                                        <?php
                                        $subtotal = $item['harga'] * $item['qty'];
                                        $total += $subtotal;
                                        ?>

                                        <tr>
                                            <td><?= $no++; ?></td>

                                            <td>
                                                <?= htmlspecialchars($item['nama']); ?>
                                            </td>

                                            <td>
                                                Rp <?= number_format($item['harga'], 0, ',', '.'); ?>
                                            </td>

                                            <td><?= $item['qty']; ?></td>

                                            <td>
                                                Rp <?= number_format($subtotal, 0, ',', '.'); ?>
                                            </td>

                                            <!-- TOMBOL AKSI -->
                                            <td>

                                                <!-- TOMBOL EDIT -->
                                                <button type="button"
                                                    class="btn btn-warning btn-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalEdit"
                                                    data-kode="<?= htmlspecialchars($item['kode']); ?>"
                                                    data-nama="<?= htmlspecialchars($item['nama']); ?>"
                                                    data-qty="<?= $item['qty']; ?>">

                                                    <i class="fa-solid fa-pen"></i>
                                                    Edit
                                                </button>

                                                <!-- TOMBOL HAPUS -->
                                                <form action="hapus_keranjang.php"
                                                    method="POST"
                                                    style="display:inline;"
                                                    onsubmit="return confirm('Yakin ingin menghapus produk ini dari keranjang?');">

                                                    <input type="hidden"
                                                        name="kode"
                                                        value="<?= htmlspecialchars($item['kode']); ?>">

                                                    <button type="submit"
                                                        class="btn btn-danger btn-sm">

                                                        <i class="fa-solid fa-trash"></i>
                                                        Hapus
                                                    </button>

                                                </form>

                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            Keranjang masih kosong
                                        </td>
                                    </tr>

                                <?php endif; ?>

                                </tbody>

                            </table>

                        </div>

                        <div class="cart-summary">
                            Total Belanja<br>
                            Total:
                            <span id="totalBelanja">
                                Rp. <?= number_format($total, 0, ',', '.'); ?>
                            </span>
                        </div>

                        <!-- PEMBAYARAN -->
                        <form action="kasir.php" method="POST">

                            <div class="payment-row">

                                <label for="payment">Bayar (Rp):</label>

                                <input
                                    type="number"
                                    class="form-control"
                                    name="bayar"
                                    id="payment"
                                    min="0"
                                    placeholder="Masukkan bayar"
                                    required
                                >

                            </div>

                            <div class="mt-3 text-end">
                                Kembalian:
                                <strong id="change">Rp. 0</strong>
                            </div>

                            <div class="cart-actions">

                                <button type="submit" name="batal"
                                    class="btn btn-secondary">
                                    Batal
                                </button>

                                <button type="submit" name="simpan"
                                    class="btn btn-primary">
                                    <i class="fa-solid fa-floppy-disk me-1"></i>
                                    Simpan transaksi
                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </main>

</div>

<!-- MODAL EDIT QTY -->
<div class="modal fade" id="modalEdit" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header bg-warning">
                <h5 class="modal-title">
                    <i class="fa-solid fa-pen"></i>
                    Edit Jumlah Produk
                </h5>

                <button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>

            <form action="edit_keranjang.php" method="POST">

                <div class="modal-body">

                    <input type="hidden" name="kode" id="editKode">

                    <div class="mb-3">
                        <label class="form-label">Nama Produk</label>

                        <input type="text"
                            class="form-control"
                            id="editNama"
                            readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jumlah (Qty)</label>

                        <input type="number"
                            name="qty"
                            id="editQty"
                            class="form-control"
                            min="1"
                            required>
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit"
                        name="simpan"
                        class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>
const hargaProduk = <?= json_encode($daftarHarga); ?>;

const produk = document.getElementById("productSearch");
const qty = document.getElementById("quantity");
const subtotal = document.getElementById("subtotalProduk");

function hitungSubtotal() {

    const nama = produk.value.trim().toLowerCase();

    const harga = hargaProduk[nama] || 0;

    const jumlah = parseInt(qty.value) || 0;

    const total = harga * jumlah;

    subtotal.textContent = "Rp. " +
        total.toLocaleString("id-ID");
}

produk.addEventListener("input", hitungSubtotal);
qty.addEventListener("input", hitungSubtotal);

const payment = document.getElementById("payment");
const change = document.getElementById("change");

const totalBelanja = <?= (int) $total; ?>;

function hitungKembalian() {

    const bayar = Number(payment.value) || 0;

    const kembali = bayar - totalBelanja;

    change.textContent = "Rp. " +
        Math.max(0, kembali).toLocaleString("id-ID");
}

payment.addEventListener("input", hitungKembalian);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- MENGISI DATA KE MODAL EDIT -->
<script>
const modalEdit = document.getElementById('modalEdit');

modalEdit.addEventListener('show.bs.modal', function (event) {

    const tombol = event.relatedTarget;

    const kode = tombol.getAttribute('data-kode');
    const nama = tombol.getAttribute('data-nama');
    const qty = tombol.getAttribute('data-qty');

    document.getElementById('editKode').value = kode;
    document.getElementById('editNama').value = nama;
    document.getElementById('editQty').value = qty;

});
</script>

</body>
</html>