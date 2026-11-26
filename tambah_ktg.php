<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kategori = trim($_POST['nama_kategori']);

    if (!empty($nama_kategori)) {
        // Sesuaikan 'kategori' jika nama tabel di database kantin berbeda
        $stmt = mysqli_prepare($koneksi, "INSERT INTO kategori (nama_kategori) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nama_kategori);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: kategori.php?status=sukses");
            exit;
        } else {
            echo "Gagal menyimpan kategori: " . mysqli_error($koneksi);
        }
    } else {
        header("Location: kategori.php?status=kosong");
        exit;
    }
}