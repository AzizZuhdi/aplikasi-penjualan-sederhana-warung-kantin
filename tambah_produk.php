<?php
include 'cek_login.php';
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_produk = trim($_POST['kode_produk']);
    $nama_produk = trim($_POST['nama_produk']);
    $kategori    = trim($_POST['kategori']);
    $harga       = (int) $_POST['harga'];
    $stok        = (int) $_POST['stok'];

    if ($kode_produk === '' || $nama_produk === '' || $kategori === '') {
        header("Location: produk.php?status=kosong");
        exit;
    }

    $stmt = mysqli_prepare($koneksi, "INSERT INTO produk (kode_produk, nama_produk, kategori, harga, stok) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssii", $kode_produk, $nama_produk, $kategori, $harga, $stok);
    mysqli_stmt_execute($stmt);

    header("Location: produk.php?status=sukses");
    exit;
}