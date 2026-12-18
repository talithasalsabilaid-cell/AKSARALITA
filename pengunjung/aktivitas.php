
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

// Mengambil ID pengunjung yang sedang login
$user_id = $_SESSION['id'];

// Membuat token keamanan
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

// Fungsi untuk mengamankan output
function aman($data) {
    return htmlspecialchars($data ?? "", ENT_QUOTES, "UTF-8");
}

// Daftar kategori aktivitas
$kategori = [
    "Bahasa Inggris",
    "Bahasa Arab",
    "Bahasa Mandarin",
    "Perkuliahan",
    "Keterampilan",
    "Pengetahuan Umum",
    "Lainnya"
];

// Daftar status aktivitas
$status_list = [
    "Belum selesai",
    "Sedang berlangsung",
    "Selesai"
];

// Variabel pesan
$pesan = "";

// Memproses formulir
if (isset($_POST['simpan']) || isset($_POST['update']) || isset($_POST['hapus'])) {

    // Memeriksa token keamanan
    if (!isset($_POST['token']) || !hash_equals($_SESSION['token'], $_POST['token'])) {
        die("Permintaan tidak valid.");
    }

    // Menghapus aktivitas
    if (isset($_POST['hapus'])) {

        $id = (int) $_POST['id'];

        $query = mysqli_prepare($conn, "DELETE FROM aktivitas_belajar WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($query, "ii", $id, $user_id);
        mysqli_stmt_execute($query);

        header("Location: aktivitas.php?pesan=hapus");
        exit;
    }

    // Mengambil data formulir
    $nama_aktivitas = trim($_POST['nama_aktivitas']);
    $kategori_aktivitas = $_POST['kategori'];
    $materi = trim($_POST['materi']);
    $target = trim($_POST['target']);
    $catatan = trim($_POST['catatan']);
    $progres = (int) $_POST['progres'];
    $status = $_POST['status'];

    // Memeriksa data formulir
    if (
        $nama_aktivitas == "" ||
        !in_array($kategori_aktivitas, $kategori) ||
        !in_array($status, $status_list) ||
        $progres < 0 ||
        $progres > 100
    ) {
        $pesan = "Mohon periksa kembali data aktivitas.";
    } else {

        // Menyimpan aktivitas baru
        if (isset($_POST['simpan'])) {

            $query = mysqli_prepare($conn, "INSERT INTO aktivitas_belajar
                (user_id, nama_aktivitas, kategori, materi, target, catatan, progres, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

            mysqli_stmt_bind_param(
                $query,
                "isssssis",
                $user_id,
                $nama_aktivitas,
                $kategori_aktivitas,
                $materi,
                $target,
                $catatan,
                $progres,
                $status
            );

            mysqli_stmt_execute($query);

            header("Location: aktivitas.php?pesan=tambah");
            exit;
        }

        // Memperbarui aktivitas
        if (isset($_POST['update'])) {

            $id = (int) $_POST['id'];

            $query = mysqli_prepare($conn, "UPDATE aktivitas_belajar
                SET nama_aktivitas = ?, kategori = ?, materi = ?,
                    target = ?, catatan = ?, progres = ?, status = ?
                WHERE id = ? AND user_id = ?");

            mysqli_stmt_bind_param(
                $query,
                "sssssissi",
                $nama_aktivitas,
                $kategori_aktivitas,
                $materi,
                $target,
                $catatan,
                $progres,
                $status,
                $id,
                $user_id
            );

            mysqli_stmt_execute($query);

            header("Location: aktivitas.php?pesan=update");
            exit;
        }
    }
}

// Menampilkan pesan
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] == "tambah") {
        $pesan = "Aktivitas berhasil ditambahkan.";
    } elseif ($_GET['pesan'] == "update") {
        $pesan = "Aktivitas berhasil diperbarui.";
    } elseif ($_GET['pesan'] == "hapus") {
        $pesan = "Aktivitas berhasil dihapus.";
    }
}

// Data awal formulir
$data_edit = [
    "id" => "",
    "nama_aktivitas" => "",
    "kategori" => "",
    "materi" => "",
    "target" => "",
    "catatan" => "",
    "progres" => 0,
    "status" => "Belum selesai"
];

// Mengambil data aktivitas yang akan diedit
$mode_edit = false;

if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];

    $query = mysqli_prepare($conn, "SELECT * FROM aktivitas_belajar WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($query, "ii", $id_edit, $user_id);
    mysqli_stmt_execute($query);

    $hasil_edit = mysqli_stmt_get_result($query);

    if (mysqli_num_rows($hasil_edit) > 0) {
        $data_edit = mysqli_fetch_assoc($hasil_edit);
        $mode_edit = true;
    }
}

// Mengambil daftar aktivitas milik pengunjung
$query = mysqli_prepare($conn, "SELECT * FROM aktivitas_belajar WHERE user_id = ? ORDER BY tanggal DESC");
mysqli_stmt_bind_param($query, "i", $user_id);
mysqli_stmt_execute($query);

$hasil_aktivitas = mysqli_stmt_get_result($query);

// Menghitung jumlah aktivitas
$total_aktivitas = mysqli_num_rows($hasil_aktivitas);

// Mengambil ulang hasil agar dapat ditampilkan
mysqli_stmt_close($query);

$query = mysqli_prepare($conn, "SELECT * FROM aktivitas_belajar WHERE user_id = ? ORDER BY tanggal DESC");
mysqli_stmt_bind_param($query, "i", $user_id);
mysqli_stmt_execute($query);

$hasil_aktivitas = mysqli_stmt_get_result($query);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Aktivitas Belajar | AKSARALITA</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lora:wght@400;500;600;700&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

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
            font-size: 14px;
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

        .info-card {
            background: #fff;
            padding: 22px 25px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(73, 58, 54, 0.06);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 18px;
            border: 1px solid #eee5df;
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

        .card {
            background: #fff;
            border-radius: 13px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(73, 58, 54, 0.06);
            border: 1px solid #eee5df;
        }

        .card-title {
            font-family: 'Lora', serif;
            color: #805e5c;
            font-size: 19px;
            font-weight: 600;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            color: #a77d7d;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            font-size: 13px;
            font-weight: 700;
            color: #66534c;
            margin-bottom: 8px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #e6d9d1;
            border-radius: 8px;
            outline: none;
            font-family: 'Nunito Sans', sans-serif;
            font-size: 13px;
            color: #55443f;
            background: #fffdfb;
            transition: 0.3s;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #a77d7d;
            box-shadow: 0 0 0 3px rgba(167, 125, 125, 0.10);
        }

        textarea {
            resize: vertical;
            min-height: 85px;
        }

        .form-buttons {
            display: flex;
            gap: 10px;
            margin-top: 22px;
            flex-wrap: wrap;
        }

        .btn {
            border: none;
            padding: 11px 19px;
            border-radius: 8px;
            font-family: 'Nunito Sans', sans-serif;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.3s;
        }

        .btn-primary {
            background: #a77d7d;
            color: white;
        }

        .btn-primary:hover {
            background: #8f6868;
        }

        .btn-secondary {
            background: #eee6e1;
            color: #66534c;
        }

        .btn-secondary:hover {
            background: #e2d5ce;
        }

        .btn-edit {
            background: #eee6e1;
            color: #805e5c;
        }

        .btn-edit:hover {
            background: #e2d5ce;
        }

        .btn-delete {
            background: #f7e9e6;
            color: #a65f59;
        }

        .btn-delete:hover {
            background: #f0d8d3;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert-success {
            background: #edf4ed;
            color: #557455;
            border: 1px solid #d9e8d9;
        }

        .alert-error {
            background: #f9e9e6;
            color: #a65f59;
            border: 1px solid #efd4ce;
        }

        .activity-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #f3e7e3;
            color: #805e5c;
            min-width: 28px;
            height: 28px;
            padding: 0 8px;
            border-radius: 20px;
            font-size: 12px;
            margin-left: 5px;
        }

        .activity-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .activity-item {
            border: 1px solid #eee5df;
            border-radius: 11px;
            padding: 20px;
            background: #fffdfb;
        }

        .activity-item h3 {
            font-family: 'Lora', serif;
            color: #493a36;
            font-size: 17px;
            margin-bottom: 8px;
        }

        .activity-category {
            display: inline-block;
            background: #f3e7e3;
            color: #805e5c;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            margin-bottom: 13px;
        }

        .activity-detail {
            font-size: 13px;
            color: #806f67;
            line-height: 1.7;
            margin-bottom: 5px;
            overflow-wrap: anywhere;
        }

        .activity-detail strong {
            color: #66534c;
        }

        .progress-area {
            margin-top: 15px;
        }

        .progress-info {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #806f67;
            margin-bottom: 7px;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #eee6e1;
            border-radius: 20px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: #a77d7d;
            border-radius: 20px;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            margin-top: 12px;
        }

        .status-selesai {
            background: #e8f1e8;
            color: #557455;
        }

        .status-berjalan {
            background: #f8efdf;
            color: #9a7743;
        }

        .status-belum {
            background: #f3e7e3;
            color: #805e5c;
        }

        .activity-actions {
            display: flex;
            gap: 8px;
            margin-top: 17px;
            padding-top: 14px;
            border-top: 1px solid #eee5df;
        }

        .activity-actions .btn {
            padding: 8px 13px;
            font-size: 12px;
        }

        .empty-state {
            text-align: center;
            padding: 45px 20px;
            color: #99847b;
        }

        .empty-state i {
            font-size: 38px;
            color: #c7aaa5;
            margin-bottom: 15px;
        }

        .empty-state h3 {
            font-family: 'Lora', serif;
            color: #805e5c;
            font-size: 18px;
            margin-bottom: 8px;
        }

        .empty-state p {
            font-size: 13px;
        }

        .tanggal {
            color: #a18e84;
            font-size: 11px;
            margin-top: 12px;
        }

        @media (max-width: 700px) {
            .container {
                width: 94%;
                padding: 25px 0;
            }

            .header h1 {
                font-size: 31px;
            }

            .form-grid,
            .activity-list {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 19px;
            }

            .info-card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <!-- Header halaman -->
    <div class="header">
        <div>
            <h1>Aktivitas Belajar</h1>
            <p>Catat dan pantau perjalanan belajar kamu di AKSARALITA.</p>
        </div>

        <a href="index.php" class="btn-kembali">
            <i class="fas fa-arrow-left"></i>
            Kembali ke Dashboard
        </a>
    </div>

    <!-- Informasi halaman -->
    <div class="info-card">
        <div class="info-icon">
            <i class="fas fa-book-open"></i>
        </div>

        <div>
            <h3>Ruang Perjalanan Belajar</h3>
            <p>Tambahkan kegiatan, tuliskan target, dan perbarui perkembangan belajarmu.</p>
        </div>
    </div>

    <!-- Pesan -->
    <?php if ($pesan != "") : ?>
        <div class="alert <?php echo (isset($_GET['pesan'])) ? 'alert-success' : 'alert-error'; ?>">
            <i class="fas fa-info-circle"></i>
            <?php echo aman($pesan); ?>
        </div>
    <?php endif; ?>

    <!-- Form aktivitas -->
    <div class="card">

        <h2 class="card-title">
            <i class="fas fa-<?php echo $mode_edit ? 'pen-to-square' : 'plus-circle'; ?>"></i>
            <?php echo $mode_edit ? 'Edit Aktivitas' : 'Tambah Aktivitas'; ?>
        </h2>

        <form method="POST" action="">

            <input type="hidden" name="token" value="<?php echo aman($_SESSION['token']); ?>">

            <?php if ($mode_edit) : ?>
                <input type="hidden" name="id" value="<?php echo aman($data_edit['id']); ?>">
            <?php endif; ?>

            <div class="form-grid">

                <div class="form-group full">
                    <label>Nama Aktivitas</label>
                    <input
                        type="text"
                        name="nama_aktivitas"
                        placeholder="Contoh: Belajar Bahasa Inggris"
                        value="<?php echo aman($data_edit['nama_aktivitas']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori" required>
                        <option value="">Pilih kategori</option>

                        <?php foreach ($kategori as $item) : ?>
                            <option
                                value="<?php echo aman($item); ?>"
                                <?php echo ($data_edit['kategori'] == $item) ? 'selected' : ''; ?>
                            >
                                <?php echo aman($item); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Materi yang Dipelajari</label>
                    <input
                        type="text"
                        name="materi"
                        placeholder="Contoh: Simple Present Tense"
                        value="<?php echo aman($data_edit['materi']); ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Target Belajar</label>
                    <input
                        type="text"
                        name="target"
                        placeholder="Contoh: Memahami 3 materi"
                        value="<?php echo aman($data_edit['target']); ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Progres (%)</label>
                    <input
                        type="number"
                        name="progres"
                        min="0"
                        max="100"
                        value="<?php echo aman($data_edit['progres']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <?php foreach ($status_list as $item) : ?>
                            <option
                                value="<?php echo aman($item); ?>"
                                <?php echo ($data_edit['status'] == $item) ? 'selected' : ''; ?>
                            >
                                <?php echo aman($item); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full">
                    <label>Catatan Belajar</label>
                    <textarea
                        name="catatan"
                        placeholder="Tuliskan catatan atau hal yang ingin diingat..."
                    ><?php echo aman($data_edit['catatan']); ?></textarea>
                </div>

            </div>

            <div class="form-buttons">

                <?php if ($mode_edit) : ?>

                    <button type="submit" name="update" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Perbarui Aktivitas
                    </button>

                    <a href="aktivitas.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Batal
                    </a>

                <?php else : ?>

                    <button type="submit" name="simpan" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Simpan Aktivitas
                    </button>

                <?php endif; ?>

            </div>

        </form>

    </div>

    <!-- Daftar aktivitas -->
    <div class="card">

        <h2 class="card-title">
            <i class="fas fa-list-check"></i>
            Daftar Aktivitas Belajar

            <span class="activity-count">
                <?php echo $total_aktivitas; ?>
            </span>
        </h2>

        <?php if ($total_aktivitas > 0) : ?>

            <div class="activity-list">

                <?php while ($aktivitas = mysqli_fetch_assoc($hasil_aktivitas)) : ?>

                    <div class="activity-item">

                        <span class="activity-category">
                            <?php echo aman($aktivitas['kategori']); ?>
                        </span>

                        <h3><?php echo aman($aktivitas['nama_aktivitas']); ?></h3>

                        <div class="activity-detail">
                            <strong>Materi:</strong>
                            <?php echo aman($aktivitas['materi'] ?: '-'); ?>
                        </div>

                        <div class="activity-detail">
                            <strong>Target:</strong>
                            <?php echo aman($aktivitas['target'] ?: '-'); ?>
                        </div>

                        <div class="activity-detail">
                            <strong>Catatan:</strong>
                            <?php echo aman($aktivitas['catatan'] ?: '-'); ?>
                        </div>

                        <div class="progress-area">

                            <div class="progress-info">
                                <span>Progres Belajar</span>
                                <strong><?php echo (int) $aktivitas['progres']; ?>%</strong>
                            </div>

                            <div class="progress-bar">
                                <div
                                    class="progress-fill"
                                    style="width: <?php echo max(0, min(100, (int) $aktivitas['progres'])); ?>%;"
                                ></div>
                            </div>

                        </div>

                        <?php
                        $class_status = "status-belum";

                        if ($aktivitas['status'] == "Selesai") {
                            $class_status = "status-selesai";
                        } elseif ($aktivitas['status'] == "Sedang berlangsung") {
                            $class_status = "status-berjalan";
                        }
                        ?>

                        <span class="status <?php echo $class_status; ?>">
                            <?php echo aman($aktivitas['status']); ?>
                        </span>

                        <div class="tanggal">
                            <i class="far fa-calendar-alt"></i>
                            <?php echo aman($aktivitas['tanggal']); ?>
                        </div>

                        <div class="activity-actions">

                            <a
                                href="aktivitas.php?edit=<?php echo (int) $aktivitas['id']; ?>"
                                class="btn btn-edit"
                            >
                                <i class="fas fa-edit"></i>
                                Edit
                            </a>

                            <form method="POST" action="" onsubmit="return confirm('Yakin ingin menghapus aktivitas ini?');">

                                <input type="hidden" name="token" value="<?php echo aman($_SESSION['token']); ?>">

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?php echo (int) $aktivitas['id']; ?>"
                                >

                                <button type="submit" name="hapus" class="btn btn-delete">
                                    <i class="fas fa-trash"></i>
                                    Hapus
                                </button>

                            </form>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else : ?>

            <div class="empty-state">
                <i class="fas fa-book-open"></i>
                <h3>Belum Ada Aktivitas Belajar</h3>
                <p>Yuk, tambahkan aktivitas pertamamu melalui formulir di atas.</p>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
