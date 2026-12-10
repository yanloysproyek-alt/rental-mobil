<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$pesan = "";

// ==========================================
// LOGIKA BARU: PROSES HAPUS MOBIL DARI SISTEM
// ==========================================
if (isset($_GET['hapus_mobil'])) {
    $id_mobil_hapus = mysqli_real_escape_string($koneksi, $_GET['hapus_mobil']);
    
    // 1. Ambil nama file foto mobil terlebih dahulu dari database sebelum dihapus
    $cek_foto = mysqli_query($koneksi, "SELECT foto_mobil FROM mobil WHERE id_mobil = '$id_mobil_hapus'");
    $foto = mysqli_fetch_assoc($cek_foto);
    
    if ($foto) {
        // 2. Hapus file gambar fisik mobil dari dalam folder assets agar hemat penyimpanan
        @unlink("../assets/" . $foto['foto_mobil']);
    }
    
    // 3. Eksekusi perintah hapus mobil dari database MySQL
    $query_hapus = mysqli_query($koneksi, "DELETE FROM mobil WHERE id_mobil = '$id_mobil_hapus'");
    
    if ($query_hapus) {
        header("Location: mobil-kelola.php?status=terhapus");
        exit();
    }
}

// Menampilkan pesan pemberitahuan sukses jika data berhasil diolah
if (isset($_GET['status']) && $_GET['status'] == 'terhapus') {
    $pesan = "<div class='alert-sukses'>✅ Mobil berhasil dihapus! Otomatis hilang dari menu booking pelanggan.</div>";
}

if (isset($_POST['tambah_mobil'])) {
    $merk = mysqli_real_escape_string($koneksi, $_POST['merk']);
    $plat = mysqli_real_escape_string($koneksi, $_POST['plat']);
    $harga = mysqli_real_escape_string($koneksi, $_POST['harga']);

    $target_dir = "../assets/";
    $foto_nama = time() . "_mobil_" . $_FILES["foto_mobil"]["name"];
    
    if(move_uploaded_file($_FILES["foto_mobil"]["tmp_name"], $target_dir . $foto_nama)) {
        $query_tambah = mysqli_query($koneksi, "INSERT INTO mobil (merk_mobil, plat_nomor, harga_sewa, foto_mobil, status_mobil) VALUES ('$merk', '$plat', '$harga', '$foto_nama', 'Tersedia')");
        if ($query_tambah) {
            $pesan = "<div class='alert-sukses'>✅ Mobil baru berhasil ditambahkan ke katalog sewa!</div>";
        }
    }
}

$ambil_mobil = mysqli_query($koneksi, "SELECT * FROM mobil");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Mobil - Giga Garage</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <style>
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', Arial, sans-serif; }
        body {
            background-color: #09090b;
            background-image: radial-gradient(circle at top right, rgba(250, 204, 21, 0.14), transparent 45%),
                              radial-gradient(circle at bottom left, rgba(234, 179, 8, 0.1), transparent 45%);
            padding: 25px 15px; margin: 0; color: #111827;
        }
        .box {
            max-width: 980px; margin: 0 auto; background: #ffffff;
            border-radius: 16px; overflow: hidden;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.65);
            border-top: 6px solid #facc15;
        }
        .header-bar {
            background: #09090b; padding: 20px 28px;
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 3px solid #facc15; flex-wrap: wrap; gap: 12px;
        }
        .brand-logo {
            font-family: 'Racing Sans One', cursive, sans-serif;
            font-size: 28px; color: #ffffff; letter-spacing: 1.5px; margin: 0;
        }
        .brand-logo span { background: #facc15; color: #09090b; padding: 2px 9px; border-radius: 5px; }
        .sub-header { font-size: 12.5px; color: #9ca3af; margin-top: 3px; }
        
        .btn-back {
            background: #1f2937; color: #facc15; padding: 9px 16px;
            text-decoration: none; border-radius: 7px; font-weight: 800;
            font-size: 12.5px; border: 1.5px solid #facc15; transition: 0.2s;
        }
        .btn-back:hover { background: #facc15; color: #09090b; }

        .content-body { padding: 28px; }
        .form-card {
            background: #f9fafb; padding: 22px; margin-bottom: 26px;
            border-radius: 12px; border: 2px solid #111827; border-top: 5px solid #facc15;
        }
        .form-card h3 { margin-top: 0; margin-bottom: 14px; color: #111827; font-size: 16px; font-weight: 800; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        input {
            width: 100%; padding: 10px 12px; margin-bottom: 10px;
            border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 13.5px; background: #ffffff;
        }
        input:focus { outline: none; border-color: #eab308; box-shadow: 0 0 0 3px rgba(250, 204, 21, 0.25); }
        input[type="file"] { padding: 7px; background: #ffffff; }
        
        .btn-simpan {
            padding: 13px; background: linear-gradient(135deg, #22c55e, #16a34a);
            color: #ffffff; border: none; width: 100%; font-weight: 800;
            cursor: pointer; border-radius: 7px; font-size: 14px; letter-spacing: 0.5px;
            box-shadow: 0 5px 15px rgba(22, 163, 74, 0.35); transition: 0.2s;
        }
        .btn-simpan:hover { background: #15803d; transform: translateY(-1px); }

        .section-title { color: #111827; border-left: 5px solid #facc15; padding-left: 12px; font-size: 18px; font-weight: 800; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; border-radius: 8px; overflow: hidden; }
        th, td { border: 1px solid #e5e7eb; padding: 11px 12px; text-align: left; vertical-align: middle; }
        th { background: #111827; color: #facc15; font-weight: 800; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; }
        tr:nth-child(even) { background: #f9fafb; }
        tr:hover { background: #fefce8; }
        
        .alert-sukses { background: #dcfce7; color: #166534; padding: 12px 15px; margin-bottom: 18px; font-weight: 800; border-radius: 8px; border: 1px solid #86efac; font-size: 13.5px; }
        .plat-badge { background: #fef08a; color: #111827; padding: 3px 8px; border-radius: 4px; font-weight: 800; font-size: 12px; }
        .status-badge { padding: 4px 9px; border-radius: 5px; font-weight: 800; font-size: 11.5px; display: inline-block; }
        .st-ready { background: #dcfce7; color: #166534; }
        .st-rent { background: #fef08a; color: #854d0e; }
        
        .btn-hapus {
            color: #ffffff; text-decoration: none; font-weight: 800;
            padding: 6px 11px; border-radius: 5px; background: #dc2626;
            font-size: 12px; display: inline-block; transition: 0.2s;
        }
        .btn-hapus:hover { background: #b91c1c; }
        @media (max-width: 650px) { .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="box">
    <div class="header-bar">
        <div>
            <h2 class="brand-logo">GIGA <span>GARAGE</span></h2>
            <div class="sub-header">Manajemen Stok & Katalog Armada Mobil</div>
        </div>
        <a href="admin.php" class="btn-back">← Kembali ke Dashboard</a>
    </div>

    <div class="content-body">
        <?php echo $pesan; ?>

        <form method="POST" action="" enctype="multipart/form-data" class="form-card">
            <h3>➕ Tambah Mobil Baru ke Katalog</h3>
            <div class="form-grid">
                <input type="text" name="merk" placeholder="Merk Mobil (Contoh: Toyota Avanza)" required>
                <input type="text" name="plat" placeholder="Plat Nomor (Contoh: AB 1234 CD)" required>
                <input type="number" name="harga" placeholder="Harga Sewa / Hari (Rupiah)" required>
                <input type="file" name="foto_mobil" accept="image/*" required>
            </div>
            <button type="submit" name="tambah_mobil" class="btn-simpan">SIMPAN MOBIL BARU</button>
        </form>
        <h3 class="section-title">🚘 Daftar Armada Saat Ini</h3>
        <table>
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Merk</th>
                    <th>Plat Nomor</th>
                    <th>Harga Sewa</th>
                    <th>Status</th>
                    <th>Aksi Sistem</th>
                </tr>
            </thead>
            <tbody>
                <?php while($m = mysqli_fetch_assoc($ambil_mobil)): ?>
                <tr>
                    <td><img src="../assets/<?php echo $m['foto_mobil']; ?>" width="75" style="border-radius: 6px; border: 1.5px solid #facc15;"></td>
                    <td><b><?php echo htmlspecialchars($m['merk_mobil']); ?></b></td>
                    <td><span class="plat-badge"><?php echo htmlspecialchars($m['plat_nomor']); ?></span></td>
                    <td><b style="color:#16a34a;">Rp <?php echo number_format($m['harga_sewa'],0,',','.'); ?></b> <small>/ hari</small></td>
                    <td>
                        <?php $is_tersedia = ($m['status_mobil'] == 'Tersedia'); ?>
                        <span class="status-badge <?php echo $is_tersedia ? 'st-ready' : 'st-rent'; ?>">
                            <?php echo $m['status_mobil']; ?>
                        </span>
                    </td>
                    <td>
                        <a href="mobil-kelola.php?hapus_mobil=<?php echo $m['id_mobil']; ?>" class="btn-hapus" onclick="return confirm('Hapus mobil <?php echo $m['merk_mobil']; ?> dari katalog dan seluruh sistem?')">🗑️ Hapus Mobil</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
