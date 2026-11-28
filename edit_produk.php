<?php
include 'cek_login.php';
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_produk   = (int) $_POST['id_produk'];
    $kode_produk = trim($_POST['kode_produk']);
    $nama_produk = trim($_POST['nama_produk']);
    $kategori    = trim($_POST['kategori']);
    $harga       = (int) $_POST['harga'];
    $stok        = (int) $_POST['stok'];

    if ($kode_produk === '' || $nama_produk === '' || $kategori === '') {
        header("Location: produk.php?status=kosong");
        exit;
    }

    $stmt = mysqli_prepare($koneksi, "UPDATE produk SET kode_produk = ?, nama_produk = ?, kategori = ?, harga = ?, stok = ? WHERE id_produk = ?");
    mysqli_stmt_bind_param($stmt, "sssiii", $kode_produk, $nama_produk, $kategori, $harga, $stok, $id_produk);
    mysqli_stmt_execute($stmt);

    header("Location: produk.php?status=diubah");
    exit;
}