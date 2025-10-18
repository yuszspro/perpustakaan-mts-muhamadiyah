<?php
session_start();
include "../config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// Ambil ID kategori
$id = $_GET['id'] ?? 0;

if($id){
    $stmt = $conn->prepare("DELETE FROM kategori WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// Kembali ke halaman kategori
header("Location: kategori.php");
exit;
?>
