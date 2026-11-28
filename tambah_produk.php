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

    // 1. Cek apakah kode_produk sudah ada
    $cek_kode = mysqli_prepare($koneksi, "SELECT id_produk FROM produk WHERE kode_produk = ?");
    mysqli_stmt_bind_param($cek_kode, "s", $kode_produk);
    mysqli_stmt_execute($cek_kode);
    mysqli_stmt_store_result($cek_kode);

    if (mysqli_stmt_num_rows($cek_kode) > 0) {
        header("Location: produk.php?status=kode_ada");
        exit;
    }

    // 2. Cek apakah nama_produk sudah ada
    $cek_nama = mysqli_prepare($koneksi, "SELECT id_produk FROM produk WHERE nama_produk = ?");
    mysqli_stmt_bind_param($cek_nama, "s", $nama_produk);
    mysqli_stmt_execute($cek_nama);
    mysqli_stmt_store_result($cek_nama);

    if (mysqli_stmt_num_rows($cek_nama) > 0) {
        header("Location: produk.php?status=nama_ada");
        exit;
    }

    // 3. Simpan jika kode dan nama belum pernah dipakai
    $stmt = mysqli_prepare($koneksi, "INSERT INTO produk (kode_produk, nama_produk, kategori, harga, stok) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssii", $kode_produk, $nama_produk, $kategori, $harga, $stok);
    mysqli_stmt_execute($stmt);

    header("Location: produk.php?status=sukses");
    exit;
}