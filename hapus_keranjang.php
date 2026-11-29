<?php
include 'cek_login.php';
include 'koneksi.php';

$kode = $_POST['kode'] ?? '';

if ($kode !== '' && isset($_SESSION['keranjang'][$kode])) {

    unset($_SESSION['keranjang'][$kode]);

    $_SESSION['pesan_kasir'] = "Produk berhasil dihapus dari keranjang.";

} else {

    $_SESSION['pesan_kasir'] = "Produk tidak ditemukan di keranjang.";

}

header("Location: kasir.php");
exit;
?>