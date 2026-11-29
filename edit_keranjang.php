<?php
include 'cek_login.php';
include 'koneksi.php';

$kode = $_POST['kode'] ?? '';
$qty = (int) ($_POST['qty'] ?? 0);

if ($kode === '' || !isset($_SESSION['keranjang'][$kode])) {

    $_SESSION['pesan_kasir'] = "Produk tidak ditemukan.";

} elseif ($qty < 1) {

    $_SESSION['pesan_kasir'] = "Jumlah harus lebih dari 0.";

} else {

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT stok FROM produk WHERE kode_produk = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $kode);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $stok);

    if (mysqli_stmt_fetch($stmt)) {

        if ($qty <= $stok) {

            $_SESSION['keranjang'][$kode]['qty'] = $qty;

            $_SESSION['pesan_kasir'] = "Jumlah produk berhasil diubah.";

        } else {

            $_SESSION['pesan_kasir'] = "Jumlah melebihi stok tersedia.";

        }

    } else {

        $_SESSION['pesan_kasir'] = "Produk tidak ditemukan di database.";

    }

    mysqli_stmt_close($stmt);
}

header("Location: kasir.php");
exit;
?>