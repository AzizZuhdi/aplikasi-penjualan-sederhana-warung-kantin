<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lama = $_POST['nama_lama'];
    $nama_baru = trim($_POST['nama_baru']);

    if (!empty($nama_lama) && !empty($nama_baru)) {
        $stmt = mysqli_prepare($koneksi, "UPDATE kategori SET nama_kategori = ? WHERE nama_kategori = ?");
        mysqli_stmt_bind_param($stmt, "ss", $nama_baru, $nama_lama);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: kategori.php?status=diubah");
            exit;
        } else {
            echo "Gagal mengubah kategori: " . mysqli_error($koneksi);
        }
    }
}