<?php
include 'koneksi.php';

if (isset($_GET['nama'])) {
    $nama_kategori = $_GET['nama'];

    $stmt = mysqli_prepare($koneksi, "DELETE FROM kategori WHERE nama_kategori = ?");
    mysqli_stmt_bind_param($stmt, "s", $nama_kategori);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: kategori.php?status=dihapus");
        exit;
    } else {
        echo "Gagal menghapus kategori: " . mysqli_error($koneksi);
    }
}