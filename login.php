<?php
session_start();
include 'koneksi.php';
$error = "";

if (isset($_POST['login'])) {
    $input_user = mysqli_real_escape_string($koneksi, $_POST['username_email']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);

    // 1. CEK DULU KE TABEL USERS (Admin / Owner)
    $query_users = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$input_user' AND password='$password'");
    
    if (mysqli_num_rows($query_users) > 0) {
        $data_user = mysqli_fetch_assoc($query_users);
        
        // Simpan data ke session internal
        $_SESSION['id_user'] = $data_user['id_user'];
        $_SESSION['nama']    = $data_user['nama'];
        $_SESSION['role']    = $data_user['role'];

        // Alihkan sesuai level/role
        if ($data_user['role'] == 'admin') {
            header("Location: dashboard/admin.php");
        } else if ($data_user['role'] == 'owner') {
            header("Location: dashboard/pemilik.php");
        }
        exit();
    } 
    
    // 2. JIKA TIDAK ADA DI TABEL USERS, CEK KE TABEL PELANGGAN
    $query_pelanggan = mysqli_query($koneksi, "SELECT * FROM pelanggan WHERE email='$input_user' AND password='$password'");
    
    if (mysqli_num_rows($query_pelanggan) > 0) {
        $data_pelanggan = mysqli_fetch_assoc($query_pelanggan);
        
        // Simpan data ke session pelanggan
        $_SESSION['id_pelanggan'] = $data_pelanggan['id_pelanggan'];
        $_SESSION['nama']         = $data_pelanggan['nama'];
        $_SESSION['role']         = 'pelanggan';

        // Langsung lempar ke menu booking
        header("Location: booking.php");
        exit();
    }

    $error = "<div style='background:#fee2e2; color:#b91c1c; padding:10px; border-radius:6px; text-align:center; margin-bottom:15px; font-size:13px; font-weight:bold; border:1px solid #fecaca;'>Username/Email atau Password salah!</div>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - Giga Garage</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', Arial, sans-serif; }
        
        /* BACKGROUND GIF MOBIL2 DARI FOLDER UPLOADS */
        body {
            background-color: #000000;
            background-image: linear-gradient(to right, rgba(0, 0, 0, 0.78) 0%, rgba(0, 0, 0, 0.35) 60%, rgba(0, 0, 0, 0.65) 100%), url('uploads/mobil2.gif');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            color: #ffffff;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        /* Header Atas */
        .navbar {
            position: relative; z-index: 10; max-width: 1150px; margin: 0 auto;
            padding: 25px 30px; display: flex; justify-content: space-between; align-items: center;
        }
        .logo-brand {
            font-family: 'Racing Sans One', cursive, sans-serif;
            font-size: 32px; color: #facc15; text-decoration: none; letter-spacing: 2px;
            text-shadow: 0 4px 12px rgba(0,0,0,0.8);
        }
        .btn-daftar-atas {
            background: #facc15; color: #111827; padding: 10px 20px; text-decoration: none;
            border-radius: 6px; font-size: 13px; font-weight: 800; letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(250, 204, 21, 0.35); transition: 0.2s;
        }
        .btn-daftar-atas:hover { background: #eab308; transform: translateY(-2px); }

        /* Kontainer Utama Kiri & Kanan */
        .main-container {
            position: relative; z-index: 5; max-width: 1150px; margin: 10px auto 0;
            padding: 15px 30px 50px; display: flex; align-items: center; justify-content: space-between; gap: 40px;
        }

        /* Kotak Login di Kiri */
        .login-box {
            background: rgba(255, 255, 255, 0.96); padding: 38px 34px; border-radius: 12px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.65); width: 100%; max-width: 410px;
            border-top: 6px solid #facc15; color: #111827;
        }
        .badge-judul {
            display: inline-block; background: #fef08a; color: #111827; font-size: 11px;
            font-weight: 800; padding: 4px 10px; border-radius: 4px; margin-bottom: 10px;
        }
        h2 { color: #111827; font-size: 22px; line-height: 1.35; margin-bottom: 8px; font-weight: 800; }
        .sub-text { color: #4b5563; font-size: 13px; margin-bottom: 22px; line-height: 1.4; }
        
        label { display: block; font-size: 11px; font-weight: 800; color: #111827; margin-bottom: 6px; letter-spacing: 0.5px; }
        input {
            width: 100%; padding: 12px; margin-bottom: 16px; border: 1.5px solid #d1d5db;
            border-radius: 6px; font-size: 13.5px; background: #f9fafb; color: #111827;
        }
        input:focus { outline: none; border-color: #eab308; background: #ffffff; }
        
        button {
            width: 100%; padding: 14px; background: #facc15; color: #111827; border: none;
            border-radius: 6px; cursor: pointer; font-weight: 800; font-size: 14px;
            box-shadow: 0 6px 15px rgba(234, 179, 8, 0.35); transition: 0.2s;
        }
        button:hover { background: #111827; color: #facc15; }
        
        .link { text-align: center; margin-top: 18px; font-size: 13.5px; color: #4b5563; }
        .link a { color: #111827; font-weight: 800; text-decoration: underline; text-decoration-color: #facc15; text-decoration-thickness: 2.5px; }

        /* Judul Besar Giga Garage di Sisi Kanan */
        .hero-text-right {
            flex: 1; text-align: right;
        }
        .hero-text-right h1 {
            font-family: 'Racing Sans One', cursive, sans-serif;
            font-size: 64px;
            color: #facc15;
            letter-spacing: 3px;
            line-height: 1;
            text-shadow: 0 8px 25px rgba(0, 0, 0, 0.9);
        }
        .hero-text-right p {
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 4px;
            color: #e5e7eb;
            margin-top: 8px;
            text-shadow: 0 4px 12px rgba(0, 0, 0, 0.9);
        }

        @media (max-width: 850px) {
            .main-container { flex-direction: column-reverse; }
            .hero-text-right { text-align: center; margin-bottom: 10px; }
            .hero-text-right h1 { font-size: 44px; }
        }
    </style>
</head>
<body>

<div class="navbar">
    <a href="login.php" class="logo-brand">GIGA GARAGE</a>
    <a href="registrasi.php" class="btn-daftar-atas">DAFTAR AKUN</a>
</div>

<div class="main-container">
    <div class="login-box">
        <div class="badge-judul">GIGA GARAGE RENT CAR</div>
        <h2>Selamat Datang Di Pemesanan Rental Mobil Giga Garage</h2>
        <p class="sub-text">Silahkan Login atau Daftar Akun.</p>
        
        <?php echo $error; ?>
        
        <form method="POST" action="">
            <label>USERNAME / EMAIL</label>
            <input type="text" name="username_email" placeholder="Username" required>
            
            <label>PASSWORD</label>
            <input type="password" name="password" placeholder="Password" required>
            
            <button type="submit" name="login">MASUK</button>
        </form>
        
        <div class="link">Pelanggan baru? <a href="registrasi.php">Daftar Akun</a></div>
    </div>

    <div class="hero-text-right">
        <h1>GIGA GARAGE</h1>
        <p>PREMIUM CAR RENTAL</p>
    </div>
</div>

</body>
</html>
