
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

// Mengambil ID pengunjung
$user_id = $_SESSION['id'];

// Token keamanan
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

// Fungsi mengamankan output
function aman($data) {
    return htmlspecialchars($data ?? "", ENT_QUOTES, "UTF-8");
}

// Menyiapkan pesan
$pesan = "";

// Memproses formulir
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Memeriksa token keamanan
    if (!isset($_POST['token']) ||
        !hash_equals($_SESSION['token'], $_POST['token'])) {
        die("Permintaan tidak valid.");
    }

    // Menghapus catatan
    if (isset($_POST['hapus'])) {

        $id = (int) $_POST['id'];

        $query = mysqli_prepare($conn,
            "DELETE FROM catatan WHERE id = ? AND user_id = ?"
        );

        mysqli_stmt_bind_param($query, "ii", $id, $user_id);

        if (mysqli_stmt_execute($query)) {
            header("Location: catatan.php?pesan=hapus");
            exit;
        } else {
            $pesan = "Catatan gagal dihapus.";
        }

        mysqli_stmt_close($query);
    }

    // Menyimpan dan memperbarui catatan
    if (isset($_POST['simpan']) || isset($_POST['update'])) {

        $judul = trim($_POST['judul']);
        $isi = trim($_POST['isi']);

        if ($judul == "" || $isi == "") {

            $pesan = "Judul dan isi catatan harus diisi.";

        } else {

            // Menambahkan catatan
            if (isset($_POST['simpan'])) {

                $query = mysqli_prepare($conn,
                    "INSERT INTO catatan (user_id, judul, isi)
                     VALUES (?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $query,
                    "iss",
                    $user_id,
                    $judul,
                    $isi
                );

                if (mysqli_stmt_execute($query)) {
                    header("Location: catatan.php?pesan=tambah");
                    exit;
                } else {
                    $pesan = "Catatan gagal disimpan.";
                }

                mysqli_stmt_close($query);
            }

            // Memperbarui catatan
            if (isset($_POST['update'])) {

                $id = (int) $_POST['id'];

                $query = mysqli_prepare($conn,
                    "UPDATE catatan
                     SET judul = ?, isi = ?
                     WHERE id = ? AND user_id = ?"
                );

                mysqli_stmt_bind_param(
                    $query,
                    "ssii",
                    $judul,
                    $isi,
                    $id,
                    $user_id
                );

                if (mysqli_stmt_execute($query)) {
                    header("Location: catatan.php?pesan=update");
                    exit;
                } else {
                    $pesan = "Catatan gagal diperbarui.";
                }

                mysqli_stmt_close($query);
            }
        }
    }
}

// Menampilkan pesan
if (isset($_GET['pesan'])) {

    if ($_GET['pesan'] == "tambah") {
        $pesan = "Catatan berhasil disimpan.";
    } elseif ($_GET['pesan'] == "update") {
        $pesan = "Catatan berhasil diperbarui.";
    } elseif ($_GET['pesan'] == "hapus") {
        $pesan = "Catatan berhasil dihapus.";
    }
}

// Data awal formulir
$dataEdit = [
    "id" => "",
    "judul" => "",
    "isi" => ""
];

// Mengambil catatan untuk diedit
$modeEdit = false;

if (isset($_GET['edit'])) {

    $idEdit = (int) $_GET['edit'];

    $query = mysqli_prepare($conn,
        "SELECT * FROM catatan
         WHERE id = ? AND user_id = ?"
    );

    mysqli_stmt_bind_param($query, "ii", $idEdit, $user_id);
    mysqli_stmt_execute($query);

    $hasilEdit = mysqli_stmt_get_result($query);

    if (mysqli_num_rows($hasilEdit) > 0) {
        $dataEdit = mysqli_fetch_assoc($hasilEdit);
        $modeEdit = true;
    }

    mysqli_stmt_close($query);
}

// Pencarian catatan
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : "";

if ($cari != "") {

    $kata = "%" . $cari . "%";

    $query = mysqli_prepare($conn,
        "SELECT * FROM catatan
         WHERE user_id = ?
         AND (judul LIKE ? OR isi LIKE ?)
         ORDER BY id DESC"
    );

    mysqli_stmt_bind_param($query, "iss", $user_id, $kata, $kata);

} else {

    $query = mysqli_prepare($conn,
        "SELECT * FROM catatan
         WHERE user_id = ?
         ORDER BY id DESC"
    );

    mysqli_stmt_bind_param($query, "i", $user_id);
}

mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);

// Menghitung jumlah catatan milik pengunjung
$queryJumlah = mysqli_prepare($conn,
    "SELECT COUNT(*) AS total
     FROM catatan
     WHERE user_id = ?"
);

mysqli_stmt_bind_param($queryJumlah, "i", $user_id);
mysqli_stmt_execute($queryJumlah);

$dataJumlah = mysqli_fetch_assoc(
    mysqli_stmt_get_result($queryJumlah)
);

$totalCatatan = $dataJumlah['total'];

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Catatan | AKSARALITA</title>

    <!-- Font AKSARALITA -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lora:wght@400;500;600;700&family=Nunito+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Nunito Sans', sans-serif;
            background: #f8f4f0;
            color: #55443f;
            min-height: 100vh;
        }

        .container {
            width: 92%;
            max-width: 1150px;
            margin: auto;
            padding: 35px 0;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .header h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 38px;
            color: #493a36;
            margin-bottom: 5px;
        }

        .header p {
            color: #99847b;
            font-size: 13px;
        }

        .btn-kembali {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 17px;
            background: #493a36;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 13px;
            transition: 0.3s;
        }

        .btn-kembali:hover {
            background: #68534c;
            color: white;
        }

        /* Informasi */
        .info-card {
            background: white;
            padding: 22px 25px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(70,45,35,.05);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .info-icon {
            width: 52px;
            height: 52px;
            background: #f3e7e3;
            color: #a77d7d;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .info-card h3 {
            font-family: 'Lora', serif;
            color: #805e5c;
            font-size: 16px;
            margin-bottom: 4px;
        }

        .info-card p {
            color: #99847b;
            font-size: 13px;
        }

        /* Statistik dan card */
        .summary,
        .card {
            background: white;
            padding: 25px;
            border-radius: 13px;
            margin-bottom: 22px;
            box-shadow: 0 3px 15px rgba(70,45,35,.05);
        }

        .summary p {
            color: #99847b;
            font-size: 13px;
        }

        .summary h2 {
            font-family: 'Lora', serif;
            color: #805e5c;
            font-size: 28px;
            margin-top: 8px;
        }

        .card h3 {
            font-family: 'Lora', serif;
            font-size: 18px;
            color: #805e5c;
            margin-bottom: 18px;
        }

        /* Form */
        .form-group {
            margin-bottom: 17px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #66534c;
            margin-bottom: 8px;
        }

        input,
        textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #e6d9d1;
            border-radius: 7px;
            font-family: inherit;
            font-size: 13px;
            color: #55443f;
            outline: none;
            background: #fffdfb;
        }

        input:focus,
        textarea:focus {
            border-color: #a77d7d;
        }

        textarea {
            min-height: 150px;
            resize: vertical;
            line-height: 1.7;
        }

        /* Tombol */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border: none;
            padding: 10px 16px;
            background: #a77d7d;
            color: white;
            border-radius: 7px;
            cursor: pointer;
            font-family: inherit;
            font-size: 12px;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn:hover {
            background: #805e5c;
            color: white;
        }

        .btn-delete {
            background: #b96e6e;
        }

        .btn-delete:hover {
            background: #a45656;
        }

        .btn-cancel {
            background: #a89a91;
        }

        .btn-cancel:hover {
            background: #897b73;
        }

        .btn-edit {
            background: #eee6e1;
            color: #805e5c;
        }

        .btn-edit:hover {
            background: #e2d5ce;
            color: #805e5c;
        }

        .form-buttons {
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
        }

        /* Pencarian */
        .search {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search input {
            flex: 1;
            min-width: 0;
        }

        /* Pesan */
        .pesan {
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 18px;
            font-size: 13px;
            background: #e5f2e8;
            color: #426b4b;
        }

        .pesan-error {
            background: #f8e5e5;
            color: #a34d4d;
        }

        /* Daftar catatan */
        .catatan-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .catatan-item {
            border: 1px solid #eee5df;
            border-radius: 11px;
            padding: 20px;
            background: #fffdfb;
        }

        .catatan-item h4 {
            font-family: 'Lora', serif;
            font-size: 17px;
            color: #493a36;
            margin-bottom: 12px;
            overflow-wrap: anywhere;
        }

        .catatan-isi {
            color: #806f67;
            font-size: 13px;
            line-height: 1.8;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .catatan-tanggal {
            font-size: 11px;
            color: #a18e84;
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px solid #eee5df;
        }

        .catatan-actions {
            display: flex;
            gap: 8px;
            margin-top: 14px;
        }

        .empty {
            text-align: center;
            color: #99847b;
            padding: 35px 20px;
            grid-column: 1 / -1;
        }

        .empty i {
            font-size: 38px;
            color: #c7aaa5;
            margin-bottom: 15px;
        }

        .empty h4 {
            font-family: 'Lora', serif;
            font-size: 18px;
            color: #805e5c;
            margin-bottom: 8px;
        }

        .empty p {
            font-size: 13px;
        }

        @media (max-width: 700px) {
            .container {
                width: 94%;
                padding: 25px 0;
            }

            .header h1 {
                font-size: 31px;
            }

            .catatan-list {
                grid-template-columns: 1fr;
            }

            .card,
            .summary {
                padding: 19px;
            }

            .search {
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <!-- Header -->
    <header class="header">

        <div>
            <h1>Catatan Saya</h1>
            <p>Ruang kecil untuk menyimpan ide, cerita, dan hal-hal penting.</p>
        </div>

        <a href="index.php" class="btn-kembali">
            <i class="fas fa-arrow-left"></i>
            Kembali ke Dashboard
        </a>

    </header>

    <!-- Informasi -->
    <section class="info-card">

        <div class="info-icon">
            <i class="fas fa-pen-to-square"></i>
        </div>

        <div>
            <h3>Ruang Catatan Pribadi</h3>
            <p>Tuliskan pemikiran dan simpan hal-hal yang ingin kamu ingat.</p>
        </div>

    </section>

    <!-- Statistik -->
    <section class="summary">

        <p>Total Catatan Tersimpan</p>
        <h2><?php echo $totalCatatan; ?></h2>

    </section>

    <!-- Pesan -->
    <?php if ($pesan != "") { ?>

        <div class="pesan <?php echo (strpos($pesan, 'gagal') !== false || strpos($pesan, 'harus diisi') !== false) ? 'pesan-error' : ''; ?>">
            <i class="fas fa-info-circle"></i>
            <?php echo aman($pesan); ?>
        </div>

    <?php } ?>

    <!-- Form catatan -->
    <section class="card">

        <h3>
            <i class="fas fa-<?php echo $modeEdit ? 'edit' : 'plus-circle'; ?>"></i>
            <?php echo $modeEdit ? 'Edit Catatan' : 'Buat Catatan Baru'; ?>
        </h3>

        <form method="POST" action="">

            <input type="hidden" name="token"
                   value="<?php echo aman($_SESSION['token']); ?>">

            <?php if ($modeEdit) { ?>
                <input type="hidden" name="id"
                       value="<?php echo aman($dataEdit['id']); ?>">
            <?php } ?>

            <div class="form-group">

                <label>Judul Catatan</label>

                <input type="text"
                       name="judul"
                       placeholder="Tuliskan judul catatan..."
                       value="<?php echo aman($dataEdit['judul']); ?>"
                       required>

            </div>

            <div class="form-group">

                <label>Isi Catatan</label>

                <textarea name="isi"
                          placeholder="Tuliskan catatanmu di sini..."
                          required><?php echo aman($dataEdit['isi']); ?></textarea>

            </div>

            <div class="form-buttons">

                <?php if ($modeEdit) { ?>

                    <button type="submit" name="update" class="btn">
                        <i class="fas fa-save"></i>
                        Perbarui Catatan
                    </button>

                    <a href="catatan.php" class="btn btn-cancel">
                        <i class="fas fa-times"></i>
                        Batal
                    </a>

                <?php } else { ?>

                    <button type="submit" name="simpan" class="btn">
                        <i class="fas fa-plus"></i>
                        Simpan Catatan
                    </button>

                <?php } ?>

            </div>

        </form>

    </section>

    <!-- Daftar catatan -->
    <section class="card">

        <h3>
            <i class="fas fa-book-open"></i>
            Daftar Catatan Saya
        </h3>

        <!-- Pencarian -->
        <form method="GET" class="search">

            <input type="text"
                   name="cari"
                   placeholder="Cari judul atau isi catatan..."
                   value="<?php echo aman($cari); ?>">

            <button type="submit" class="btn">
                <i class="fas fa-search"></i>
                Cari
            </button>

            <a href="catatan.php" class="btn btn-cancel">
                Reset
            </a>

        </form>

        <div class="catatan-list">

            <?php if (mysqli_num_rows($hasil) > 0) { ?>

                <?php while ($data = mysqli_fetch_assoc($hasil)) { ?>

                    <article class="catatan-item">

                        <h4>
                            <i class="fas fa-feather-pointed"></i>
                            <?php echo aman($data['judul']); ?>
                        </h4>

                        <div class="catatan-isi"><?php echo aman($data['isi']); ?></div>

                        <div class="catatan-tanggal">
                            <i class="far fa-calendar-alt"></i>

                            <?php
                            if (!empty($data['tanggal'])) {
                                echo aman(date('d-m-Y H:i', strtotime($data['tanggal'])));
                            } else {
                                echo "-";
                            }
                            ?>
                        </div>

                        <div class="catatan-actions">

                            <a href="catatan.php?edit=<?php echo (int) $data['id']; ?>"
                               class="btn btn-edit">
                                <i class="fas fa-edit"></i>
                                Edit
                            </a>

                            <form method="POST"
                                  onsubmit="return confirm('Yakin ingin menghapus catatan ini?');">

                                <input type="hidden" name="token"
                                       value="<?php echo aman($_SESSION['token']); ?>">

                                <input type="hidden" name="id"
                                       value="<?php echo (int) $data['id']; ?>">

                                <button type="submit" name="hapus"
                                        class="btn btn-delete">
                                    <i class="fas fa-trash"></i>
                                    Hapus
                                </button>

                            </form>

                        </div>

                    </article>

                <?php } ?>

            <?php } else { ?>

                <div class="empty">

                    <i class="fas fa-book-open"></i>

                    <h4>Belum Ada Catatan</h4>

                    <p>
                        Catatan yang kamu simpan akan muncul di sini.
                    </p>

                </div>

            <?php } ?>

        </div>

    </section>

</div>

</body>
</html>
