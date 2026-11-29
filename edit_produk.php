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

    // 1. Cek duplikat kode_produk selain produk ini sendiri
    $cek_kode = mysqli_prepare($koneksi, "SELECT id_produk FROM produk WHERE kode_produk = ? AND id_produk != ?");
    mysqli_stmt_bind_param($cek_kode, "si", $kode_produk, $id_produk);
    mysqli_stmt_execute($cek_kode);
    mysqli_stmt_store_result($cek_kode);

    if (mysqli_stmt_num_rows($cek_kode) > 0) {
        header("Location: produk.php?status=kode_ada");
        exit;
    }

    // 2. Cek duplikat nama_produk selain produk ini sendiri
    $cek_nama = mysqli_prepare($koneksi, "SELECT id_produk FROM produk WHERE nama_produk = ? AND id_produk != ?");
    mysqli_stmt_bind_param($cek_nama, "si", $nama_produk, $id_produk);
    mysqli_stmt_execute($cek_nama);
    mysqli_stmt_store_result($cek_nama);

    if (mysqli_stmt_num_rows($cek_nama) > 0) {
        header("Location: produk.php?status=nama_ada");
        exit;
    }

    // 3. Update data produk
    $stmt = mysqli_prepare($koneksi, "UPDATE produk SET kode_produk = ?, nama_produk = ?, kategori = ?, harga = ?, stok = ? WHERE id_produk = ?");
    mysqli_stmt_bind_param($stmt, "sssiii", $kode_produk, $nama_produk, $kategori, $harga, $stok, $id_produk);
    mysqli_stmt_execute($stmt);

    header("Location: produk.php?status=diubah");
    exit;
}