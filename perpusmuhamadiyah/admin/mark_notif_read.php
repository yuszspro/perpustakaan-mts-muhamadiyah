<?php
session_start();
include "../config.php";

// Pastikan admin sudah login
if(isset($_SESSION['admin'])){
    $today = date('Y-m-d');
    
    // Tandai semua siswa yang 'saat ini' terlambat sebagai sudah dilihat
    $conn->query("
        UPDATE peminjaman 
        SET notif_seen = 1 
        WHERE status = 'Dipinjam' 
        AND DATE_ADD(tanggal_pinjam, INTERVAL 7 DAY) < '$today'
        AND notif_seen = 0
    ");
    
    // Kirim response OK (opsional)
    header('Content-Type: application/json');
    echo json_encode(["status" => "success"]);
} else {
    // Kirim response error
    header("HTTP/1.1 403 Forbidden");
    header('Content-Type: application/json');
    echo json_encode(["status" => "error", "message" => "Akses ditolak"]);
}
?>