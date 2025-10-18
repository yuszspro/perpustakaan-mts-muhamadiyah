<?php
include "../config.php";

// Ambil semua kategori untuk dropdown filter
// (Pastikan kolom is_pinned ada di tabel kategori)
$kategori_list = $conn->query("SELECT * FROM kategori ORDER BY id ASC");

// Ambil input search & filter kategori
$search = $_GET['search'] ?? '';
$filter_kategori = $_GET['kategori'] ?? '';

// Logic query buku
if($search || $filter_kategori){
    // Search aktif: gabungkan semua buku
    $query = "SELECT buku.*, kategori.nama AS kategori, kategori.id as kategori_id 
              FROM buku 
              LEFT JOIN kategori ON buku.kategori_id=kategori.id 
              WHERE buku.aktif=1";
    $params = [];
    $types = "";
    if($search){
        $query .= " AND (buku.judul LIKE ? OR buku.penulis LIKE ? OR kategori.nama LIKE ?)";
        $search_like = "%$search%";
        $params[] = $search_like;
        $params[] = $search_like;
        $params[] = $search_like;
        $types .= "sss";
    }
    if($filter_kategori){
        $query .= " AND kategori.id = ?";
        $params[] = $filter_kategori;
        $types .= "i";
    }
    $query .= " ORDER BY buku.judul ASC";

    $stmt = $conn->prepare($query);
    if(!empty($params)){
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $buku_all = $stmt->get_result();
    
} else {
    // --- LOGIKA Tampilan default dengan KATEGORI PIN ---
    
    $pinned_kategori = null;
    $pinned_buku = [];
    $other_buku_per_kategori = [];
    $pinned_id = 0;

    // 1. Coba cari kategori yang di-pin (is_pinned = 1)
    $pinned_q = $conn->query("SELECT * FROM kategori WHERE is_pinned = 1 LIMIT 1");
    
    // 2. JIKA TIDAK ADA PIN, cari kategori dengan ID TERKECIL
    if($pinned_q->num_rows == 0) {
        $pinned_q = $conn->query("SELECT * FROM kategori ORDER BY id ASC LIMIT 1");
    }

    // 3. Set kategori yang di-pin (atau yg ID terkecil)
    if($pinned_q->num_rows > 0) {
        $pinned_kategori = $pinned_q->fetch_assoc();
        $pinned_id = $pinned_kategori['id'];
    }

    // 4. Ambil semua buku dan pisahkan
    $buku_all_result = $conn->query("SELECT buku.*, kategori.nama AS kategori, kategori.id AS kategori_id
        FROM buku 
        LEFT JOIN kategori ON buku.kategori_id=kategori.id 
        WHERE buku.aktif=1
        ORDER BY kategori.id ASC, buku.judul ASC");

    if ($buku_all_result) {
        while($row = $buku_all_result->fetch_assoc()){
            if($row['kategori_id'] == $pinned_id) {
                // Masukkan ke grup 'pinned'
                $pinned_buku[] = $row;
            } else {
                // Masukkan ke grup 'lainnya'
                $other_buku_per_kategori[$row['kategori']][] = $row;
            }
        }
    }
    // --- AKHIR LOGIKA ---
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>E-Perpustakaan Modern</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
/* Carousel */
.carousel-wrapper { position: relative; }
.carousel-container {
    display: flex;
    overflow-x: auto;
    scroll-behavior: smooth;
    gap: 1rem;
    padding-bottom: 0.5rem;
}
.carousel-container::-webkit-scrollbar { display: none; } /* Chrome, Safari */
.carousel-container { scrollbar-width: none; } /* Firefox */
.carousel-container { -ms-overflow-style: none; } /* IE, Edge */

.carousel-button {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(255,255,255,0.9);
    border-radius: 9999px;
    padding: 0.5rem;
    cursor: pointer;
    z-index: 10;
    font-size: 1.5rem;
    font-weight: bold;
    transition: background 0.2s;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.carousel-button:hover { background: rgba(255,255,255,1); }
.carousel-button-left { left: 0px; }
.carousel-button-right { right: 0px; }

/* Popup buku */
#bukuPopup { backdrop-filter: blur(5px); }

/* Tombol X search */
.search-wrapper { position: relative; }
.clear-btn {
    position: absolute;
    right: 10.5rem; /* Sesuaikan posisi agar di dalam input */
    top: 50%;
    transform: translateY(-50%);
    background: #f3f4f6;
    border-radius: 9999px;
    padding: 0.2rem 0.5rem;
    cursor: pointer;
    font-weight: bold;
    display: none;
}
.clear-btn:hover { background: #e5e7eb; }
/* Responsif untuk tombol clear */
@media (max-width: 768px) {
    .clear-btn { right: 5rem; }
}

</style>
</head>
<body class="bg-yellow-50 text-gray-800 font-sans flex flex-col min-h-screen">

<header class="bg-yellow-100 shadow-md sticky top-0 z-50">
    <div class="container mx-auto flex items-center justify-between px-4 py-2">
        <div class="flex items-center space-x-3">
            <div class="p-1 bg-yellow-50 rounded-full shadow-md">
                <img src="../images/aeter.png" alt="Logo" class="h-12 w-12 object-contain">
            </div>
            <span class="text-xl font-bold text-yellow-800 tracking-wide">E-Perpustakaan</span>
        </div>
        <nav class="space-x-6">
            <a href="beranda.php" class="text-yellow-800 hover:text-yellow-600 font-medium">Beranda</a>
            <a href="#" class="text-yellow-800 hover:text-yellow-600 font-medium">Koleksi</a>
            <a href="#" class="text-yellow-800 hover:text-yellow-600 font-medium">Tentang</a>
            <a href="#" class="text-yellow-800 hover:text-yellow-600 font-medium">Kontak</a>
        </nav>
    </div>
</header>

<section class="bg-yellow-50 py-10 shadow-inner sticky top-16 z-40">
    <div class="max-w-5xl mx-auto text-center px-4">
        <h2 class="text-2xl font-semibold text-yellow-800 mb-4">Temukan Buku Disini!!</h2>
        <form action="" method="GET" class="flex flex-col md:flex-row items-center justify-center gap-3 search-wrapper">
            <input 
                type="text" 
                name="search" 
                placeholder="Cari judul, pengarang, atau kategori..." 
                value="<?php echo htmlspecialchars($search); ?>"
                class="w-full md:flex-1 px-5 py-3 border border-yellow-300 rounded-full focus:outline-none focus:ring-2 focus:ring-yellow-400 text-gray-700 shadow-sm"
                id="searchInput"
            >
            <span class="clear-btn" id="clearBtn">&times;</span>
            <select name="kategori" class="w-full md:w-auto px-4 py-3 border border-yellow-300 rounded-full focus:outline-none focus:ring-2 focus:ring-yellow-400 text-gray-700 shadow-sm bg-white">
                <option value="">Semua Kategori</option>
                <?php
                $kategori_list->data_seek(0);
                while($k = $kategori_list->fetch_assoc()): ?>
                    <option value="<?php echo $k['id']; ?>" <?php echo ($filter_kategori==$k['id'])?'selected':''; ?>>
                        <?php echo htmlspecialchars($k['nama']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="w-full md:w-auto bg-yellow-500 hover:bg-yellow-600 text-white px-6 py-3 rounded-full font-medium transition duration-200 shadow-md">
                Cari
            </button>
        </form>
    </div>
</section>

<main class="flex-grow pt-6 pb-12 px-6 max-w-6xl mx-auto space-y-10 w-full">

<?php
// Tampilan 1: Hasil Pencarian
if($search || $filter_kategori):
?>
    <?php if($buku_all->num_rows > 0): ?>
    <h3 class="text-xl font-bold text-yellow-800 mb-4 border-l-4 border-yellow-500 pl-2">Hasil Pencarian</h3>
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <?php while($row = $buku_all->fetch_assoc()): ?>
        <div class="bg-white rounded-lg shadow-lg overflow-hidden flex flex-col cursor-pointer transform hover:scale-105 transition duration-300" 
             onclick="openBukuPopup(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)">
            <div class="h-48 bg-gray-100 flex items-center justify-center overflow-hidden">
                <?php if($row['gambar'] && file_exists("../uploads/".$row['gambar'])): ?>
                    <img src="../uploads/<?php echo $row['gambar']; ?>" alt="<?php echo htmlspecialchars($row['judul']); ?>" class="object-cover h-full w-full transition duration-300 hover:scale-110">
                <?php else: ?>
                    <span class="text-gray-400 text-sm">No Image</span>
                <?php endif; ?>
            </div>
            <div class="p-3 flex flex-col flex-grow">
                <h4 class="text-md font-semibold text-yellow-800 mb-1 truncate" title="<?php echo htmlspecialchars($row['judul']); ?>"><?php echo htmlspecialchars($row['judul']); ?></h4>
                <p class="text-gray-700 text-sm mb-1 truncate">Penulis: <?php echo htmlspecialchars($row['penulis']); ?></p>
                <span class="font-semibold text-center py-1 rounded text-sm mt-auto
                    <?php echo ($row['status']=='Tersedia') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo $row['status']; ?>
                </span>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
        <p class="text-gray-600 italic text-center text-lg">Buku tidak ditemukan.</p>
    <?php endif; ?>

<?php
// Tampilan 2: Default (Kategori Pin + Lainnya)
else:

    // --- TAMPILKAN KATEGORI YANG DI-PIN (ATAU ID TERKECIL) ---
    if($pinned_kategori && !empty($pinned_buku)):
?>
    <div>
        <h3 class="text-2xl font-bold text-yellow-800 mb-4 border-l-4 border-yellow-500 pl-2">
            <?php if($pinned_kategori['is_pinned'] == 1) echo '🌟 '; ?>
            <?php echo htmlspecialchars($pinned_kategori['nama']); ?>
        </h3>
        <div class="carousel-wrapper relative group">
            <button class="carousel-button carousel-button-left opacity-0 group-hover:opacity-100" onclick="scrollCarousel(this.parentElement, -300)">&#10094;</button>
            <div class="carousel-container">
                <?php foreach($pinned_buku as $row): ?>
                <div class="bg-white rounded-lg shadow-lg overflow-hidden flex flex-col min-w-[180px] w-[180px] cursor-pointer transform hover:scale-105 transition duration-300" 
                     onclick="openBukuPopup(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)">
                    <div class="h-48 bg-gray-100 flex items-center justify-center overflow-hidden">
                        <?php if($row['gambar'] && file_exists("../uploads/".$row['gambar'])): ?>
                            <img src="../uploads/<?php echo $row['gambar']; ?>" alt="<?php echo htmlspecialchars($row['judul']); ?>" class="object-cover h-full w-full transition duration-300 hover:scale-110">
                        <?php else: ?>
                            <span class="text-gray-400 text-sm">No Image</span>
                        <?php endif; ?>
                    </div>
                    <div class="p-3 flex flex-col flex-grow">
                        <h4 class="text-md font-semibold text-yellow-800 mb-1 truncate" title="<?php echo htmlspecialchars($row['judul']); ?>"><?php echo htmlspecialchars($row['judul']); ?></h4>
                        <p class="text-gray-700 text-sm mb-1 truncate">Penulis: <?php echo htmlspecialchars($row['penulis']); ?></p>
                        <span class="font-semibold text-center py-1 rounded text-sm mt-auto 
                            <?php echo ($row['status']=='Tersedia') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                            <?php echo $row['status']; ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button class="carousel-button carousel-button-right opacity-0 group-hover:opacity-100" onclick="scrollCarousel(this.parentElement, 300)">&#10095;</button>
        </div>
    </div>
<?php
    endif; // Akhir dari Pinned Kategori

    // --- TAMPILKAN KATEGORI LAINNYA ---
    foreach($other_buku_per_kategori as $kategori_nama => $bukus):
?>
    <div>
        <h3 class="text-xl font-bold text-yellow-800 mb-4 border-l-4 border-yellow-500 pl-2"><?php echo htmlspecialchars($kategori_nama); ?></h3>
        <?php if(count($bukus) > 0): ?>
            <div class="carousel-wrapper relative group">
                <button class="carousel-button carousel-button-left opacity-0 group-hover:opacity-100" onclick="scrollCarousel(this.parentElement, -300)">&#10094;</button>
                <div class="carousel-container">
                    <?php foreach($bukus as $row): ?>
                    <div class="bg-white rounded-lg shadow-lg overflow-hidden flex flex-col min-w-[180px] w-[180px] cursor-pointer transform hover:scale-105 transition duration-300" 
                         onclick="openBukuPopup(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)">
                        <div class="h-48 bg-gray-100 flex items-center justify-center overflow-hidden">
                            <?php if($row['gambar'] && file_exists("../uploads/".$row['gambar'])): ?>
                                <img src="../uploads/<?php echo $row['gambar']; ?>" alt="<?php echo htmlspecialchars($row['judul']); ?>" class="object-cover h-full w-full transition duration-300 hover:scale-110">
                            <?php else: ?>
                                <span class="text-gray-400 text-sm">No Image</span>
                            <?php endif; ?>
                        </div>
                        <div class="p-3 flex flex-col flex-grow">
                            <h4 class="text-md font-semibold text-yellow-800 mb-1 truncate" title="<?php echo htmlspecialchars($row['judul']); ?>"><?php echo htmlspecialchars($row['judul']); ?></h4>
                            <p class="text-gray-700 text-sm mb-1 truncate">Penulis: <?php echo htmlspecialchars($row['penulis']); ?></p>
                            <span class="font-semibold text-center py-1 rounded text-sm mt-auto 
                                <?php echo ($row['status']=='Tersedia') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                <?php echo $row['status']; ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button class="carousel-button carousel-button-right opacity-0 group-hover:opacity-100" onclick="scrollCarousel(this.parentElement, 300)">&#10095;</button>
            </div>
        <?php else: ?>
            <p class="text-gray-600 italic">Buku kategori ini belum tersedia.</p>
        <?php endif; ?>
    </div>
<?php
    endforeach; // Akhir dari Kategori Lainnya
endif; // Akhir dari If-Else Search
?>

</main>

<div id="bukuPopup" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-[100] p-4">
    <div class="bg-yellow-50 rounded-xl shadow-2xl max-w-lg w-full p-6 relative animate-scale-up" onclick="event.stopPropagation()">
        <button onclick="closeBukuPopup()" class="absolute top-3 right-3 text-gray-500 hover:text-gray-700 font-bold text-2xl z-10">&times;</button>
        <div id="bukuPopupContent" class="flex flex-col items-center max-h-[80vh] overflow-y-auto"></div>
    </div>
</div>

<footer class="bg-yellow-600 text-white py-6 text-center mt-auto shadow-inner-top">
    <p>© <?php echo date('Y'); ?> E-Perpustakaan Modern. MTs Muhammadiyah 1 Purbalingga.</p>
</footer>

<script>
function openBukuPopup(buku){
    const gambarSrc = (buku.gambar && buku.gambar !== "") ? `../uploads/${buku.gambar}` : '../images/no-image.png'; // Fallback
    const content = `
        <img src="${gambarSrc}" 
             class="h-64 w-auto mb-4 object-cover rounded-lg shadow-lg" 
             alt="${buku.judul}"
             onerror="this.src='../images/no-image.png';">
        <h3 class="text-2xl font-bold text-yellow-800 mb-2 text-center">${buku.judul}</h3>
        <p class="text-gray-700 mb-1"><strong>Penulis:</strong> ${buku.penulis}</p>
        <p class="text-gray-700 mb-1"><strong>Tahun:</strong> ${buku.tahun}</p>
        <p class="text-gray-700 mb-1"><strong>Kategori:</strong> ${buku.kategori}</p>
        <p class="text-gray-700 mb-1"><strong>Rak:</strong> ${buku.rak}</p>
        <p class="text-gray-700 mb-3"><strong>Status:</strong> <span class="${buku.status=='Tersedia' ? 'text-green-700 font-semibold' : 'text-red-700 font-semibold'}">${buku.status}</span></p>
        <div class="flex justify-center space-x-3 mt-3">
            <button onclick="closeBukuPopup()" class="px-4 py-2 bg-gray-300 rounded-lg hover:bg-gray-400 shadow-sm">Tutup</button>
            ${buku.status=='Tersedia' ? '<button class="px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 shadow-md">Pinjam Buku</button>' : ''}
        </div>
    `;
    document.getElementById('bukuPopupContent').innerHTML = content;
    const popup = document.getElementById('bukuPopup');
    popup.classList.remove('hidden');
    popup.classList.add('flex');
}

function closeBukuPopup(){
    const popup = document.getElementById('bukuPopup');
    popup.classList.add('hidden');
    popup.classList.remove('flex');
}

document.getElementById('bukuPopup').addEventListener('click', function(event) {
    if (event.target === this) {
        closeBKategoriupuPopup();
    }
});

function scrollCarousel(wrapper, amount){
    const container = wrapper.querySelector('.carousel-container');
    container.scrollBy({ left: amount, behavior: 'smooth' });
}

// Tombol X hapus search
const searchInput = document.getElementById('searchInput');
const clearBtn = document.getElementById('clearBtn');
if (searchInput) {
    searchInput.addEventListener('input', ()=>{
        clearBtn.style.display = searchInput.value ? 'block' : 'none';
    });
    clearBtn.addEventListener('click', ()=>{
        searchInput.value = '';
        clearBtn.style.display = 'none';
        searchInput.form.submit();
    });
    // Tampilkan tombol X jika input sudah ada isinya (misal: saat halaman di-load ulang)
    if(searchInput.value) {
        clearBtn.style.display = 'block';
    }
}
</script>
</body>
</html>