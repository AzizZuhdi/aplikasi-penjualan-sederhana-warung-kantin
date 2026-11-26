<?php
include 'koneksi.php';
$nama_kategori = $_POST['nama_kategori'];

$input = mysqli_query($koneksi, "INSERT INTO kategori VALUES('$nama_kategori')") or die(mysqli_error($koneksi));

if($input){
    echo "<script>
        alert('Data Berhasil Disimpan');
        window.location.href = 'kategori.html';
    </script>";
} else {
    echo "<script>
        alert('Gagal Menyimpan Data');
        window.location.href = 'kategori.html';
    </script>";
}
?>
