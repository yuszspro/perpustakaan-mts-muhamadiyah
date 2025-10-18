<?php
session_start();
include "../config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// --- LOGIKA FILTER BARU ---
$peminjaman_id = isset($_GET['peminjaman_id']) ? (int)$_GET['peminjaman_id'] : 0;
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$filter_bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : date('n');
$filter_tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');

$show_filter_form = true; // Defaultnya tampilkan form filter

if ($peminjaman_id > 0) {
    // Jika ada ID spesifik, abaikan filter lain
    $stmt = $conn->prepare("
        SELECT p.*, b.judul 
        FROM peminjaman p
        LEFT JOIN buku b ON p.buku_id = b.id
        WHERE p.id = ?
    ");
    $stmt->bind_param("i", $peminjaman_id);
    $stmt->execute();
    $riwayat = $stmt->get_result();
    $show_filter_form = false; // Sembunyikan form filter jika ID spesifik
} else {
    // Jika tidak ada ID, gunakan filter biasa
    $query = "
        SELECT p.*, b.judul 
        FROM peminjaman p
        LEFT JOIN buku b ON p.buku_id = b.id
        WHERE MONTH(p.tanggal_pinjam) = ? 
        AND YEAR(p.tanggal_pinjam) = ?
    ";
    $params = [$filter_bulan, $filter_tahun];
    $types = "ii";

    if($keyword !== ''){
        $query .= " AND (p.user_name LIKE ? OR p.user_nis LIKE ? OR b.judul LIKE ?)";
        $like_keyword = "%$keyword%";
        $params[] = $like_keyword;
        $params[] = $like_keyword;
        $params[] = $like_keyword;
        $types .= "sss";
    }

    $query .= " ORDER BY p.tanggal_pinjam DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $riwayat = $stmt->get_result();
}

$denda_per_hari = 1000;
$total_denda_bulan = 0;
$today = new DateTime();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Peminjaman - E-Perpus</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-yellow-50 min-h-screen flex">

<aside class="bg-yellow-100 w-64 fixed top-0 left-0 h-full p-6 flex flex-col">
    <div class="flex items-center mb-6">
        <img src="../images/aeter.png" class="h-12 w-12 mr-2" alt="Logo">
        <span class="text-xl font-bold text-yellow-800">E-Perpus Admin</span>
    </div>
    <nav class="flex flex-col space-y-2 mt-4">
        <a href="dashboard.php" class="text-yellow-800 font-medium px-3 py-2 rounded hover:bg-yellow-200">Dashboard</a>
        <a href="buku.php" class="text-yellow-800 font-medium px-3 py-2 rounded hover:bg-yellow-200">Daftar Buku</a>
        <a href="peminjaman.php" class="text-yellow-800 font-medium px-3 py-2 rounded hover:bg-yellow-200">Data Peminjaman</a>
        <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded mt-auto text-center">Logout</a>
    </nav>
</aside>

<main class="flex-grow ml-64 flex flex-col h-screen">
    <div class="flex justify-between items-center p-6 pb-0">
        <h1 class="text-2xl font-bold text-yellow-800">Riwayat Peminjaman</h1>
        <a href="dashboard.php" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded shadow">← Kembali ke Dashboard</a>
    </div>

    <form method="GET" class="flex flex-col md:flex-row md:items-center justify-between bg-white m-6 mt-4 p-4 rounded-lg shadow gap-4">
        <div class="flex items-center gap-2">
            <input 
                type="text" 
                name="keyword" 
                value="<?= htmlspecialchars($keyword) ?>" 
                placeholder="Cari nama, NIS, atau judul buku..." 
                class="border border-yellow-300 rounded px-3 py-2 w-64 focus:ring-2 focus:ring-yellow-400 focus:outline-none"
            >
            <select name="bulan" class="border border-yellow-300 rounded px-3 py-2 focus:ring-2 focus:ring-yellow-400 focus:outline-none">
                <?php 
                for($m=1; $m<=12; $m++):
                    $selected = ($filter_bulan == $m) ? 'selected' : '';
                    echo "<option value='$m' $selected>".date('F', mktime(0,0,0,$m,1))."</option>";
                endfor;
                ?>
            </select>

            <select name="tahun" class="border border-yellow-300 rounded px-3 py-2 focus:ring-2 focus:ring-yellow-400 focus:outline-none">
                <?php 
                $tahun_sekarang = date('Y');
                for($t=$tahun_sekarang-3; $t<=$tahun_sekarang+3; $t++):
                    $selected = ($filter_tahun == $t) ? 'selected' : '';
                    echo "<option value='$t' $selected>$t</option>";
                endfor;
                ?>
            </select>

            <button type="submit" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded">Filter</button>
        </div>
        <a href="?" class="text-yellow-700 hover:underline">Reset Filter</a>
    </form>

    <div class="flex-grow overflow-auto mx-6 bg-white rounded-lg shadow">
        <table class="w-full min-w-max">
            <thead class="bg-yellow-200 text-yellow-800 sticky top-0">
                <tr>
                    <th class="p-2 text-left">Nama Siswa</th>
                    <th class="p-2 text-left">NIS</th>
                    <th class="p-2 text-left">Judul Buku</th>
                    <th class="p-2 text-center">Tanggal Pinjam</th>
                    <th class="p-2 text-center">Tanggal Kembali</th>
                    <th class="p-2 text-center">Status Pengembalian</th>
                    <th class="p-2 text-center">Status Denda</th>
                    <th class="p-2 text-center">Denda (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <?php if($riwayat->num_rows == 0): ?>
                    <tr>
                        <td colspan="8" class="text-center p-4 text-gray-500">Belum ada data peminjaman.</td>
                    </tr>
                <?php else: ?>
                    <?php while($r = $riwayat->fetch_assoc()): ?>
                        <?php
$tanggal_pinjam = $r['tanggal_pinjam'];
$tanggal_kembali = $r['tanggal_kembali'];
$status = $r['status'];
$denda = 0;
$status_pengembalian = $r['status_pengembalian'] ?? 'Belum Dikembalikan';
$status_denda = $r['status_denda'] ?? 'Tidak Ada';

if ($tanggal_pinjam) {
    $tgl_pinjam = new DateTime($tanggal_pinjam);
    $batas_waktu = (clone $tgl_pinjam)->modify('+7 days');

    if ($status == 'Dipinjam') {
        $tgl_selesai = new DateTime();
        if ($tgl_selesai > $batas_waktu) {
            $selisih = $batas_waktu->diff($tgl_selesai)->days;
            $denda = $selisih * $denda_per_hari;
            $status_pengembalian = "Belum Dikembalikan";
            $status_denda = "Ada Denda";
        } else {
            $status_pengembalian = "Belum Dikembalikan";
            $status_denda = "Tidak Ada";
        }
    } elseif ($status == 'Kembali') {
        $tgl_kembali = new DateTime($tanggal_kembali);
        if ($tgl_kembali > $batas_waktu) {
            $selisih = $batas_waktu->diff($tgl_kembali)->days;
            $denda = $selisih * $denda_per_hari;
            $status_pengembalian = "Terlambat";
            $status_denda = "Ada Denda";
        } else {
            $status_pengembalian = "Tepat Waktu";
            $status_denda = "Tidak Ada";
        }
    }
}

// Rekomendasi: Hapus blok 'UPDATE' ini jika tidak diperlukan
// Menjalankan UPDATE di dalam loop SELECT bisa memperlambat halaman
$conn->query("
    UPDATE peminjaman 
    SET status_pengembalian='$status_pengembalian',
        status_denda='$status_denda',
        total_denda='$denda'
    WHERE id='{$r['id']}'
");

$total_denda_bulan += $denda;
?>
                        <tr class="border-b hover:bg-yellow-50">
                            <td class="p-2"><?= htmlspecialchars($r['user_name']); ?></td>
                            <td class="p-2"><?= htmlspecialchars($r['user_nis']); ?></td>
                            <td class="p-2"><?= htmlspecialchars($r['judul']); ?></td>
                            <td class="p-2 text-center"><?= htmlspecialchars($tanggal_pinjam); ?></td>
                            <td class="p-2 text-center">
                                <?php 
                                if ($status_pengembalian == 'Belum Dikembalikan') {
                                    echo '<span class="text-red-500 font-semibold">Belum Dikembalikan</span>';
                                } else {
                                    echo htmlspecialchars($tanggal_kembali); 
                                }
                                ?>
                            </td>
                            <td class="p-2 text-center">
                                <?php
                                    if ($status_pengembalian == "Terlambat") {
                                        echo '<span class="text-red-600 font-semibold">Terlambat</span>';
                                    } elseif ($status_pengembalian == "Belum Dikembalikan") {
                                        echo '<span class="text-orange-600 font-semibold">Belum Dikembalikan</span>';
                                    } else {
                                        echo '<span class="text-green-600">Tepat Waktu</span>';
                                    }
                                ?>
                            </td>
                            <td class="p-2 text-center">
                                <?= $status_denda == "Ada Denda"
                                    ? '<span class="text-red-600 font-semibold">Ada Denda</span>'
                                    : '<span class="text-green-600">Tidak Ada</span>'; ?>
                            </td>
                            <td class="p-2 text-center">
                                <?= $denda > 0 ? number_format($denda, 0, ',', '.') : '-' ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bg-white m-6 mt-4 p-4 rounded-lg shadow flex justify-between items-center">
        <?php
            $prev_month = $filter_bulan - 1;
            $next_month = $filter_bulan + 1;
            $prev_year = $filter_tahun;
            $next_year = $filter_tahun;

            if ($prev_month < 1) { $prev_month = 12; $prev_year--; }
            if ($next_month > 12) { $next_month = 1; $next_year++; }

            // Siapkan parameter query untuk navigasi, agar keyword tidak hilang
            $nav_params = [];
            if ($keyword !== '') {
                $nav_params['keyword'] = $keyword;
            }
        ?>
        <div class="flex items-center gap-4">
            <?php
                // Link "Sebelumnya"
                $prev_params = array_merge($nav_params, ['bulan' => $prev_month, 'tahun' => $prev_year]);
                echo '<a href="?'.http_build_query($prev_params).'" class="text-yellow-800 font-semibold hover:text-yellow-600">&lt; Sebelumnya</a>';
            ?>
            <span class="text-yellow-800 font-bold text-lg"><?= date('F Y', mktime(0,0,0,$filter_bulan,1,$filter_tahun)) ?></span>
            <?php
                // Link "Berikutnya"
                $next_params = array_merge($nav_params, ['bulan' => $next_month, 'tahun' => $next_year]);
                echo '<a href="?'.http_build_query($next_params).'" class="text-yellow-800 font-semibold hover:text-yellow-600">Berikutnya &gt;</a>';
            ?>
        </div>
        <div class="text-yellow-800 font-bold text-lg">
            Total Denda Bulan Ini: Rp <?= number_format($total_denda_bulan, 0, ',', '.') ?>
        </div>
    </div>
</main>
</body>
</html>