
<?php
// Memulai session
session_start();

// Koneksi database
require_once "../config.php";

// Memeriksa hak akses pengunjung
if (!isset($_SESSION['id']) || $_SESSION['role'] != "pengunjung") {
    header("Location: ../login.php");
    exit;
}

// Pencarian buku
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : "";

if ($cari != "") {
    $kata = "%" . $cari . "%";

    $query = mysqli_prepare($conn,
        "SELECT * FROM buku
        WHERE judul LIKE ? OR penulis LIKE ? OR kategori LIKE ?
        ORDER BY id DESC"
    );

    mysqli_stmt_bind_param($query, "sss", $kata, $kata, $kata);
} else {
    $query = mysqli_prepare($conn, "SELECT * FROM buku ORDER BY id DESC");
}

mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);

$jumlah = mysqli_query($conn, "SELECT COUNT(*) AS total FROM buku");
$totalBuku = mysqli_fetch_assoc($jumlah)['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Perpustakaan | AKSARALITA</title>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lora:wght@400;500;600;700&family=Nunito+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        * {
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        body {
            font-family:'Nunito Sans',sans-serif;
            background:#f8f4f0;
            color:#55443f;
        }

        .sidebar {
            width:245px;
            height:100vh;
            background:#493a36;
            position:fixed;
            padding:30px 18px;
            color:white;
            overflow-y:auto;
        }

        .brand {
            text-align:center;
            margin-bottom:40px;
        }

        .brand h2 {
            font-family:'Cormorant Garamond',serif;
            font-size:32px;
            letter-spacing:2px;
        }

        .brand p {
            font-size:11px;
            color:#d8c3bb;
            letter-spacing:2px;
        }

        .menu-title {
            font-size:11px;
            color:#c4aaa0;
            margin:22px 12px 10px;
        }

        .sidebar a {
            display:block;
            text-decoration:none;
            color:#f4e9e3;
            padding:12px 14px;
            border-radius:8px;
            margin-bottom:5px;
            font-size:13px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background:#a77d7d;
        }

        .main {
            margin-left:245px;
            padding:30px;
        }

        .header {
            margin-bottom:25px;
        }

        .header h1 {
            font-family:'Cormorant Garamond',serif;
            font-size:38px;
        }

        .header p {
            color:#99847b;
            font-size:13px;
            margin-top:5px;
        }

        .intro {
            background:#fff;
            border-radius:13px;
            padding:22px;
            margin-bottom:25px;
            box-shadow:0 3px 15px rgba(70,45,35,.05);
        }

        .intro p {
            color:#99847b;
            font-size:13px;
        }

        .intro h2 {
            font-family:'Lora',serif;
            color:#805e5c;
            font-size:25px;
            margin-top:7px;
        }

        .search {
            display:flex;
            gap:10px;
            margin-bottom:25px;
        }

        .search input {
            flex:1;
            min-width:0;
            padding:12px 14px;
            border:1px solid #e6d9d1;
            border-radius:8px;
            font-family:inherit;
            outline:none;
        }

        .search input:focus {
            border-color:#a77d7d;
        }

        .btn {
            border:none;
            padding:11px 17px;
            background:#a77d7d;
            color:white;
            border-radius:8px;
            cursor:pointer;
            font-family:inherit;
            text-decoration:none;
            font-size:12px;
        }

        .btn:hover {
            background:#805e5c;
        }

        .book-grid {
            display:grid;
            grid-template-columns:repeat(auto-fill,minmax(190px,1fr));
            gap:22px;
        }

        .book-card {
            background:white;
            border-radius:13px;
            overflow:hidden;
            box-shadow:0 3px 15px rgba(70,45,35,.06);
            transition:.2s;
        }

        .book-card:hover {
            transform:translateY(-4px);
            box-shadow:0 8px 20px rgba(70,45,35,.11);
        }

        .cover {
            width:100%;
            height:245px;
            object-fit:cover;
            display:block;
            background:#f1e7e0;
        }

        .no-cover {
            height:245px;
            display:flex;
            align-items:center;
            justify-content:center;
            flex-direction:column;
            gap:12px;
            color:#a77d7d;
            background:#f1e7e0;
            font-size:13px;
        }

        .no-cover i {
            font-size:42px;
        }

        .book-info {
            padding:17px;
        }

        .category {
            display:inline-block;
            background:#f4e9e3;
            color:#986f6d;
            border-radius:20px;
            padding:5px 10px;
            font-size:10px;
            margin-bottom:10px;
        }

        .book-info h3 {
            font-family:'Lora',serif;
            font-size:16px;
            line-height:1.4;
            margin-bottom:7px;
        }

        .author {
            font-size:12px;
            color:#99847b;
            margin-bottom:12px;
        }

        .description {
            font-size:12px;
            line-height:1.7;
            color:#77645d;
            margin-bottom:15px;
        }

        .book-link {
            display:inline-block;
            text-decoration:none;
            color:#805e5c;
            font-size:12px;
            font-weight:700;
        }

        .book-link:hover {
            color:#a77d7d;
        }

        .empty {
            background:white;
            border-radius:13px;
            padding:45px 20px;
            text-align:center;
            color:#99847b;
            grid-column:1/-1;
        }

        .empty i {
            font-size:35px;
            margin-bottom:12px;
            color:#a77d7d;
        }

        @media(max-width:700px) {
            .sidebar {
                position:relative;
                width:100%;
                height:auto;
            }

            .main {
                margin-left:0;
                padding:18px;
            }

            .book-grid {
                grid-template-columns:repeat(2,minmax(0,1fr));
                gap:13px;
            }

            .cover, .no-cover {
                height:190px;
            }

            .book-info {
                padding:12px;
            }
        }

        @media(max-width:400px) {
            .book-grid {
                grid-template-columns:1fr;
            }

            .cover, .no-cover {
                height:260px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">
        <h2>AKSARALITA</h2>
        <p>LIBRARY & LEARNING SPACE</p>
    </div>

    <p class="menu-title">Menu Utama</p>

    <a href="index.php">
        <i class="fa-solid fa-house" style="width:20px;margin-right:7px;"></i>
        Dashboard
    </a>

    <a href="perpustakaan.php" class="active">
        <i class="fa-solid fa-book-open" style="width:20px;margin-right:7px;"></i>
        Perpustakaan
    </a>

    <p class="menu-title">Akun</p>

    <a href="../logout.php" onclick="return confirm('Yakin ingin keluar?')">
        <i class="fa-solid fa-right-from-bracket" style="width:20px;margin-right:7px;"></i>
        Logout
    </a>
</aside>

<main class="main">

    <header class="header">
        <h1>Perpustakaan</h1>
        <p>Temukan bacaan, jelajahi pengetahuan, dan nikmati waktu membaca.</p>
    </header>

    <section class="intro">
        <p>Koleksi Bacaan AKSARALITA</p>
        <h2><?php echo $totalBuku; ?> Buku Tersedia</h2>
    </section>

    <form method="GET" class="search">
        <input type="text" name="cari"
            placeholder="Cari judul, penulis, atau kategori buku..."
            value="<?php echo htmlspecialchars($cari); ?>">

        <button type="submit" class="btn">
            <i class="fa-solid fa-magnifying-glass"></i> Cari
        </button>

        <a href="perpustakaan.php" class="btn">Reset</a>
    </form>

    <section class="book-grid">

        <?php if (mysqli_num_rows($hasil) > 0) { ?>

            <?php while ($buku = mysqli_fetch_assoc($hasil)) { ?>

                <article class="book-card">

                    <?php if (!empty($buku['cover'])) { ?>
                        <img class="cover"
                            src="../uploads/cover/<?php echo rawurlencode(basename($buku['cover'])); ?>"
                            alt="Cover <?php echo htmlspecialchars($buku['judul']); ?>">
                    <?php } else { ?>
                        <div class="no-cover">
                            <i class="fa-solid fa-book-open"></i>
                            <span>Cover belum tersedia</span>
                        </div>
                    <?php } ?>

                    <div class="book-info">

                        <span class="category">
                            <?php echo htmlspecialchars($buku['kategori'] ?? 'Umum'); ?>
                        </span>

                        <h3><?php echo htmlspecialchars($buku['judul']); ?></h3>

                        <p class="author">
                            <i class="fa-solid fa-pen-nib"></i>
                            <?php echo htmlspecialchars($buku['penulis']); ?>
                        </p>

                        <p class="description">
                            <?php
                            $deskripsi = trim($buku['deskripsi'] ?? '');

                            if ($deskripsi == "") {
                                echo "Belum ada deskripsi untuk buku ini.";
                            } else {
                                echo nl2br(htmlspecialchars($deskripsi));
                            }
                            ?>
                        </p>

                        <?php if (!empty($buku['file_pdf'])) { ?>
                            <a class="book-link"
                                href="../uploads/buku/<?php echo rawurlencode(basename($buku['file_pdf'])); ?>"
                                target="_blank" rel="noopener">
                                <i class="fa-solid fa-file-pdf"></i>
                                Baca PDF
                            </a>
                        <?php } else { ?>
                            <span class="book-link" style="color:#aa9b94;">
                                <i class="fa-solid fa-book"></i>
                                PDF belum tersedia
                            </span>
                        <?php } ?>

                    </div>
                </article>

            <?php } ?>

        <?php } else { ?>

            <div class="empty">
                <i class="fa-solid fa-book-open"></i>
                <p>Buku yang dicari belum ditemukan.</p>
            </div>

        <?php } ?>

    </section>

</main>

</body>
</html>
