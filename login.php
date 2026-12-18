
<?php
// Memulai session
session_start();

// Koneksi database
require_once "config.php";

// Menyiapkan pesan
$pesan = "";

// Memeriksa apakah pengguna sudah login
if (isset($_SESSION['id'])) {

    if ($_SESSION['role'] == "admin") {
        header("Location: admin/index.php");
    } else {
        header("Location: pengunjung/index.php");
    }

    exit;
}

// Memproses login
if (isset($_POST['login'])) {

    // Mengambil input
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Mencari akun berdasarkan username
    $query = mysqli_prepare($conn,
        "SELECT id, user, pass, role
         FROM users
         WHERE user = ?
         LIMIT 1"
    );

    if ($query) {

        mysqli_stmt_bind_param($query, "s", $username);
        mysqli_stmt_execute($query);

        $hasil = mysqli_stmt_get_result($query);
        $data = mysqli_fetch_assoc($hasil);

        // Memeriksa password
        $password_benar = false;

        if ($data) {

            // Memeriksa password dengan hash baru
            if (password_verify($password, $data['pass'])) {

                $password_benar = true;

            }
            // Memeriksa password lama MD5
            elseif (hash_equals($data['pass'], md5($password))) {

                $password_benar = true;

                // Mengubah hash MD5 menjadi password_hash
                $password_baru = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $update = mysqli_prepare($conn,
                    "UPDATE users SET pass = ? WHERE id = ?"
                );

                if ($update) {

                    mysqli_stmt_bind_param(
                        $update,
                        "si",
                        $password_baru,
                        $data['id']
                    );

                    mysqli_stmt_execute($update);
                    mysqli_stmt_close($update);
                }
            }
        }

        // Jika password benar
        if ($password_benar) {

            // Memperbarui session
            session_regenerate_id(true);

            $_SESSION['id'] = $data['id'];
            $_SESSION['username'] = $data['user'];
            $_SESSION['role'] = $data['role'];

            // Mencatat aktivitas login
            $aktivitas = "Login";

            $log = mysqli_prepare($conn,
                "INSERT INTO log_login (user_id, aktivitas)
                 VALUES (?, ?)"
            );

            if ($log) {

                mysqli_stmt_bind_param(
                    $log,
                    "is",
                    $data['id'],
                    $aktivitas
                );

                mysqli_stmt_execute($log);
                mysqli_stmt_close($log);
            }

            mysqli_stmt_close($query);

            // Mengarahkan sesuai role
            if ($data['role'] == "admin") {
                header("Location: admin/index.php");
            } else {
                header("Location: pengunjung/index.php");
            }

            exit;

        } else {

            $pesan = "Username atau password salah!";
        }

        mysqli_stmt_close($query);

    } else {

        $pesan = "Terjadi kesalahan saat memproses login.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | AKSARALITA</title>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lora:wght@400;500;600;700&family=Nunito+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/adminlte/css/adminlte.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Nunito Sans', sans-serif;
            background:
                linear-gradient(
                    rgba(70, 49, 39, .35),
                    rgba(70, 49, 39, .48)
                ),
                url('assets/images/login.png') center/cover fixed;
        }

        .login-card {
            width: 100%;
            max-width: 400px;
            padding: 35px;
            background: rgba(255, 250, 242, .94);
            border: 1px solid rgba(255,255,255,.8);
            border-radius: 20px;
            box-shadow: 0 12px 35px rgba(50, 35, 27, .2);
            backdrop-filter: blur(14px);
        }

        .login-title {
            text-align: center;
            font-family: 'Cormorant Garamond', serif;
            font-size: 38px;
            font-weight: 700;
            color: #594238;
            margin-bottom: 5px;
        }

        .login-subtitle {
            text-align: center;
            color: #927D6B;
            margin-bottom: 25px;
        }

        .form-label {
            color: #59483C;
            font-weight: 700;
            margin-bottom: 7px;
        }

        .form-control {
            border: 1px solid #E5D6C5;
            border-radius: 10px;
            padding: 11px 13px;
            background: #FFFCF7;
        }

        .form-control:focus {
            border-color: #A98C75;
            box-shadow: 0 0 0 3px rgba(169, 140, 117, .15);
        }

        .btn-login {
            width: 100%;
            border: none;
            border-radius: 10px;
            padding: 12px;
            margin-top: 12px;
            background: #594238;
            color: white;
            font-weight: 700;
        }

        .btn-login:hover {
            background: #806858;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #927D6B;
        }

        .register-link a {
            color: #594238;
            font-weight: 800;
            text-decoration: none;
        }

        .pesan {
            padding: 10px;
            border-radius: 9px;
            background: #F7E3E0;
            color: #914F49;
            text-align: center;
            margin-bottom: 15px;
            font-size: 13px;
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 45px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #806858;
            cursor: pointer;
        }
    </style>
</head>

<body>

    <div class="login-card">

        <h1 class="login-title">AKSARALITA</h1>

        <p class="login-subtitle">
            Selamat datang kembali.
        </p>

        <?php if ($pesan != "") { ?>
            <div class="pesan">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <form method="POST" action="">

            <div class="mb-3">
                <label class="form-label">Username</label>

                <input
                    type="text"
                    name="username"
                    class="form-control"
                    placeholder="Masukkan username"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>

                <div class="password-wrapper">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Masukkan password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="lihatPassword()"
                    >
                        ◉
                    </button>
                </div>
            </div>

            <button
                type="submit"
                name="login"
                class="btn-login"
            >
                Login
            </button>

        </form>

        <div class="register-link">
            Belum punya akun?
            <a href="register.php">Daftar</a>
        </div>

    </div>

    <script>
        // Menampilkan atau menyembunyikan password
        function lihatPassword() {

            var password = document.getElementById("password");

            if (password.type === "password") {
                password.type = "text";
            } else {
                password.type = "password";
            }
        }
    </script>

</body>
</html>
