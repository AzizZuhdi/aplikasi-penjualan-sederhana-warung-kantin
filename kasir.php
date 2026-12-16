<?php
include 'cek_login.php';
include 'koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Fungsi notifikasi
function pesanKasir($tipe, $pesan) {
    $_SESSION['pesan_kasir'] = [
        'tipe' => $tipe,
        'pesan' => $pesan
    ];

    header("Location: kasir.php");
    exit;
}

// Batal transaksi
if (isset($_POST['batal'])) {
    $_SESSION['keranjang'] = [];
    pesanKasir('info', 'Keranjang berhasil dikosongkan.');
}

// Tambah produk
if (isset($_POST['tambah'])) {

    $nama = trim($_POST['produk'] ?? '');
    $qty = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT);

    if ($nama === '') {
        pesanKasir('warning', 'Silakan pilih produk terlebih dahulu.');
    }

    if ($qty === false || $qty < 1) {
        pesanKasir('warning', 'Jumlah produk harus lebih dari 0.');
    }

    try {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT kode_produk, nama_produk, harga, stok
             FROM produk
             WHERE LOWER(TRIM(nama_produk)) = LOWER(?)
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "s", $nama);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        $produk = mysqli_fetch_assoc($hasil);

        mysqli_stmt_close($stmt);

        if (!$produk) {
            pesanKasir('error', 'Produk tidak ditemukan.');
        }

        $kode = $produk['kode_produk'];

        $qtyKeranjang = $_SESSION['keranjang'][$kode]['qty'] ?? 0;

        if ($produk['stok'] <= 0) {
            pesanKasir('warning', 'Stok produk sedang habis.');
        }

        if (($qtyKeranjang + $qty) > $produk['stok']) {
            pesanKasir(
                'warning',
                'Stok tidak mencukupi. Stok tersedia: ' . $produk['stok']
            );
        }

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

        pesanKasir('success', 'Produk berhasil ditambahkan ke keranjang.');

    } catch (Throwable $e) {
        error_log($e->getMessage());
        pesanKasir('error', 'Gagal menambahkan produk. Silakan coba lagi.');
    }
}

// Simpan transaksi
if (isset($_POST['simpan'])) {

    $total = 0;

    foreach ($_SESSION['keranjang'] as $item) {
        $total += $item['harga'] * $item['qty'];
    }

    $bayar = filter_var($_POST['bayar'] ?? null, FILTER_VALIDATE_INT);

    if (empty($_SESSION['keranjang'])) {
        pesanKasir('warning', 'Keranjang masih kosong.');
    }

    if ($bayar === false || $bayar < 0) {
        pesanKasir('warning', 'Masukkan jumlah pembayaran yang valid.');
    }

    if ($bayar < $total) {
        pesanKasir('warning', 'Uang pembayaran kurang dari total belanja.');
    }

    $transaksiDimulai = false;

    try {

        mysqli_begin_transaction($koneksi);
        $transaksiDimulai = true;

        // Simpan transaksi utama
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO transaksi (total) VALUES (?)"
        );

        mysqli_stmt_bind_param($stmt, "d", $total);
        mysqli_stmt_execute($stmt);

        $id_transaksi = mysqli_insert_id($koneksi);

        mysqli_stmt_close($stmt);

        foreach ($_SESSION['keranjang'] as $item) {

            $kode = $item['kode'];
            $nama = $item['nama'];
            $harga = $item['harga'];
            $qty = $item['qty'];

            $subtotal = $harga * $qty;

            // Kurangi stok jika masih mencukupi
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

            if (mysqli_stmt_affected_rows($stmtStok) !== 1) {
                mysqli_stmt_close($stmtStok);
                throw new Exception('Stok produk ' . $nama . ' tidak mencukupi.');
            }

            mysqli_stmt_close($stmtStok);

            // Simpan detail transaksi
            $stmtDetail = mysqli_prepare(
                $koneksi,
                "INSERT INTO detail_transaksi
                (id_transaksi, kode_produk, nama_produk, harga, qty, subtotal)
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
            mysqli_stmt_close($stmtDetail);
        }

        // Semua proses berhasil
        mysqli_commit($koneksi);
        $transaksiDimulai = false;

        $kembalian = $bayar - $total;

        $_SESSION['keranjang'] = [];

        pesanKasir(
            'success',
            'Transaksi berhasil disimpan! Kembalian: Rp ' .
            number_format($kembalian, 0, ',', '.')
        );

    } catch (Throwable $e) {

        if ($transaksiDimulai) {
            mysqli_rollback($koneksi);
        }

        error_log($e->getMessage());

        pesanKasir(
            'error',
            'Transaksi gagal disimpan. Periksa kembali data dan stok produk.'
        );
    }
}

// Ambil notifikasi
$pesanKasir = $_SESSION['pesan_kasir'] ?? null;
unset($_SESSION['pesan_kasir']);

// Menyesuaikan pesan dari file edit dan hapus keranjang
if (is_string($pesanKasir)) {
    $tipePesan = 'success';

    if (stripos($pesanKasir, 'tidak ditemukan') !== false ||
        stripos($pesanKasir, 'melebihi') !== false ||
        stripos($pesanKasir, 'harus lebih') !== false) {
        $tipePesan = 'warning';
    }

    $pesanKasir = [
        'tipe' => $tipePesan,
        'pesan' => $pesanKasir
    ];
}

// Ambil data produk
$queryProduk = mysqli_query(
    $koneksi,
    "SELECT * FROM produk ORDER BY nama_produk ASC"
);

$daftarProdukTampil = [];
$daftarHarga = [];

while ($p = mysqli_fetch_assoc($queryProduk)) {

    $namaAsli = trim($p['nama_produk']);

    $daftarProdukTampil[] = $namaAsli;

    $daftarHarga[mb_strtolower($namaAsli)] = (float) $p['harga'];
}

// Hitung total keranjang
$total = 0;

foreach ($_SESSION['keranjang'] as $item) {
    $total += $item['harga'] * $item['qty'];
}
?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Kasir / Penjualan - Aplikasi Kantin</title>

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

    <div class="admin-dropdown dropdown ms-auto">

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

            <a class="nav-link active d-flex justify-content-between align-items-center"
                href="kasir.php">
                <div>
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span>Kasir/Penjualan</span>
                </div>
                <span class="badge bg-secondary ms-2" style="font-size:.65em">Kasir/Admin</span>
            </a>

            <a class="nav-link d-flex justify-content-between align-items-center"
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

                    <span class="badge bg-primary ms-2" style="font-size:.65em">
                        Pemilik
                    </span>

                </a>

            <?php endif; ?>

        </nav>

    </aside>

    <main class="main-content">

        <h1 class="page-title">Kasir / Penjualan</h1>

        <p class="breadcrumb-text">Menu &gt; Kasir / Penjualan</p>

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

                                    <?php foreach ($daftarProdukTampil as $namaProduk): ?>

                                        <option value="<?= htmlspecialchars($namaProduk); ?>"></option>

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
                                    ?>

                                    <?php if (!empty($_SESSION['keranjang'])): ?>

                                        <?php foreach ($_SESSION['keranjang'] as $item): ?>

                                            <?php
                                            $subtotal = $item['harga'] * $item['qty'];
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

                                                <td>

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

                                <button type="submit"
                                    name="batal"
                                    class="btn btn-secondary">

                                    Batal

                                </button>

                                <button type="submit"
                                    name="simpan"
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

<!-- MODAL EDIT KERANJANG -->

<div class="modal fade" id="modalEdit" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header bg-warning">

                <h5 class="modal-title">
                    <i class="fa-solid fa-pen"></i>
                    Edit Jumlah Produk
                </h5>

                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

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

<!-- JAVASCRIPT -->

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

// Data harga produk
const hargaProduk = <?= json_encode($daftarHarga); ?>;

const produk = document.getElementById("productSearch");
const qty = document.getElementById("quantity");
const subtotal = document.getElementById("subtotalProduk");

// Hitung subtotal
function hitungSubtotal() {

    const nama = produk.value.trim().toLowerCase();

    const harga = hargaProduk[nama] || 0;

    const jumlah = parseInt(qty.value) || 0;

    const total = harga * jumlah;

    subtotal.textContent = "Rp. " + total.toLocaleString("id-ID");
}

produk.addEventListener("input", hitungSubtotal);

qty.addEventListener("input", hitungSubtotal);


// Hitung kembalian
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


// Modal edit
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

<!-- NOTIFIKASI SWEETALERT -->

<?php if ($pesanKasir): ?>

<script>

Swal.fire({

    icon: <?= json_encode($pesanKasir['tipe']); ?>,

    title: <?= json_encode(
        $pesanKasir['tipe'] === 'success' ? 'Berhasil!' :
        ($pesanKasir['tipe'] === 'warning' ? 'Perhatian!' :
        ($pesanKasir['tipe'] === 'info' ? 'Informasi' : 'Gagal!'))
    ); ?>,

    text: <?= json_encode($pesanKasir['pesan']); ?>,

    confirmButtonColor: '#1470f9'

});

</script>

<?php endif; ?>

</body>
</html>