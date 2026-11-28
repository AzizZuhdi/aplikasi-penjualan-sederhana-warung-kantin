<?php
include 'cek_login.php';
include 'koneksi.php';

if (isset($_GET['id'])) {
    $id_produk = (int) $_GET['id'];

    $stmt = mysqli_prepare($koneksi, "DELETE FROM produk WHERE id_produk = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_produk);
    mysqli_stmt_execute($stmt);

    header("Location: produk.php?status=dihapus");
    exit;
}

header("Location: produk.php");
exit;