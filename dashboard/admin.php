<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}


if (isset($_GET['hapus_booking'])) {
    $id_hapus = mysqli_real_escape_string($koneksi, $_GET['hapus_booking']);
    
    // 1. Cari tahu ID Mobil dan berkas gambar dari data booking yang mau dihapus
    $cek_data = mysqli_query($koneksi, "SELECT id_mobil, foto_ktp, bukti_transfer FROM booking WHERE id_booking = '$id_hapus'");
    $data_transaksi = mysqli_fetch_assoc($cek_data);
    
    if ($data_transaksi) {
        $id_mobil_kembali = $data_transaksi['id_mobil'];
        
        // 2. KEMBALIKAN STATUS MOBIL MENJADI 'Tersedia' AGAR MUNCUL LAGI DI MENU BOOKING
        mysqli_query($koneksi, "UPDATE mobil SET status_mobil = 'Tersedia' WHERE id_mobil = '$id_mobil_kembali'");
        
        // 3. Hapus file fisik gambar KTP & Bukti Transfer di folder uploads laptop
        @unlink("../uploads/" . $data_transaksi['foto_ktp']);
        @unlink("../uploads/" . $data_transaksi['bukti_transfer']);
    }

    // 4. Baru eksekusi hapus data booking dari database
    mysqli_query($koneksi, "DELETE FROM booking WHERE id_booking = '$id_hapus'");
    header("Location: admin.php?pesan=terhapus");
    exit();
}

$hitung = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM booking WHERE status_transaksi = 'Menunggu Konfirmasi'"));
$jumlah_baru = $hitung['total'];

$query_booking = mysqli_query($koneksi, "SELECT booking.*, pelanggan.nama AS nama_penyewa, mobil.merk_mobil, mobil.plat_nomor FROM booking JOIN pelanggan ON booking.id_pelanggan = pelanggan.id_pelanggan JOIN mobil ON booking.id_mobil = mobil.id_mobil ORDER BY booking.id_booking DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - Giga Garage</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <style>
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', Arial, sans-serif; }
        body {
            background-color: #09090b;
            background-image: radial-gradient(circle at top right, rgba(250, 204, 21, 0.14), transparent 45%),
                              radial-gradient(circle at bottom left, rgba(234, 179, 8, 0.1), transparent 45%);
            padding: 25px 15px; margin: 0; color: #111827;
        }
        .wrapper {
            max-width: 1200px; margin: 0 auto; background: #ffffff;
            border-radius: 16px; overflow: hidden;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.65);
            border-top: 6px solid #facc15;
        }
        .header-bar {
            background: #09090b; padding: 20px 28px;
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 3px solid #facc15; flex-wrap: wrap; gap: 14px;
        }
        .brand-logo {
            font-family: 'Racing Sans One', cursive, sans-serif;
            font-size: 28px; color: #ffffff; letter-spacing: 1.5px; margin: 0;
        }
        .brand-logo span { background: #facc15; color: #09090b; padding: 2px 9px; border-radius: 5px; }
        .sub-header { font-size: 12.5px; color: #9ca3af; margin-top: 3px; }

        .nav-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .nav-btn {
            padding: 9px 15px; text-decoration: none; border-radius: 7px;
            font-weight: 800; font-size: 12.5px; transition: 0.2s; display: inline-block;
        }
        .nav-kuning { background: #facc15; color: #09090b; }
        .nav-kuning:hover { background: #eab308; transform: translateY(-1px); }
        .nav-hitam { background: #1f2937; color: #facc15; border: 1.5px solid #facc15; }
        .nav-hitam:hover { background: #facc15; color: #09090b; }
        .nav-hijau { background: #16a34a; color: #ffffff; }
        .nav-hijau:hover { background: #15803d; transform: translateY(-1px); }
        .nav-merah { background: #dc2626; color: #ffffff; }
        .nav-merah:hover { background: #b91c1c; }

        .content-body { padding: 26px 28px; }
        .notif {
            background: #fefce8; color: #854d0e; padding: 13px 16px; margin-bottom: 18px;
            font-weight: 800; border-radius: 8px; border-left: 5px solid #facc15;
            border-top: 1px solid #fde047; border-right: 1px solid #fde047; border-bottom: 1px solid #fde047;
            font-size: 13.5px;
        }
        .alert-sukses {
            background: #dcfce7; color: #166534; padding: 13px 16px; margin-bottom: 18px;
            font-weight: 800; border-radius: 8px; border: 1px solid #86efac; font-size: 13.5px;
        }

        .table-wrap { overflow-x: auto; border-radius: 10px; border: 1.5px solid #e5e7eb; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border-bottom: 1px solid #e5e7eb; border-right: 1px solid #e5e7eb; padding: 11px 10px; vertical-align: middle; }
        th {
            background: #111827; color: #facc15; font-weight: 800;
            text-transform: uppercase; font-size: 11.5px; letter-spacing: 0.5px; text-align: left;
        }
        tr:nth-child(even) { background: #f9fafb; }
        tr:hover { background: #fefce8; }

        .btn {
            padding: 6px 11px; text-decoration: none; color: white; border-radius: 5px;
            font-weight: 800; font-size: 11.5px; display: inline-block; text-align: center;
            border: none; cursor: pointer; transition: 0.2s;
        }
        .btn-setuju { background: #16a34a; color: #ffffff; margin-bottom: 4px; width: 100%; }
        .btn-setuju:hover { background: #15803d; }
        .btn-tolak { background: #dc2626; color: #ffffff; width: 100%; }
        .btn-tolak:hover { background: #b91c1c; }
        .btn-hapus { background: #111827; color: #facc15; margin-top: 5px; width: 100%; border: 1px solid #374151; }
        .btn-hapus:hover { background: #dc2626; color: #ffffff; border-color: #dc2626; }

        .img-zoom { width: 58px; height: 42px; object-fit: cover; border-radius: 5px; border: 1.5px solid #cbd5e1; transition: 0.2s; }
        .img-zoom:hover { transform: scale(1.08); border-color: #facc15; }
        .plat-badge { background: #fef08a; color: #111827; padding: 2px 6px; border-radius: 4px; font-weight: 800; font-size: 11px; display: inline-block; margin-top: 3px; }
        .status-pill { padding: 4px 8px; border-radius: 5px; font-weight: 800; font-size: 11.5px; display: inline-block; }
        .st-wait { background: #fef08a; color: #854d0e; }
        .st-ok { background: #dcfce7; color: #166534; }
        .st-no { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header-bar">
        <div>
            <h2 class="brand-logo">GIGA <span>GARAGE</span></h2>
            <div class="sub-header">Panel Kendali Operasional & Validasi Admin</div>
        </div>
        <div class="nav-actions">
            <a href="kelola-transaksi.php" class="nav-btn nav-kuning">💳 Kelola Transaksi</a>
            <a href="mobil-kelola.php" class="nav-btn nav-hitam">🚗 Kelola Mobil</a>
            <a href="../export-booking-excel.php" class="nav-btn nav-hijau">📥 Laporan Excel</a>
            <a href="../logout.php" class="nav-btn nav-merah">Keluar</a>
        </div>
    </div>

    <div class="content-body">
        <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'terhapus'): ?>
            <div class="alert-sukses">✅ Data transaksi berhasil dihapus, armada otomatis kembali berstatus TERSEDIA!</div>
        <?php endif; ?>

        <?php if ($jumlah_baru > 0): ?><div class="notif">🔔 Pemberitahuan: Ada <?php echo $jumlah_baru; ?> data booking baru belum divalidasi!</div><?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th><th>Penyewa</th><th>Identitas</th><th>Mobil</th><th>Jadwal Sewa</th><th>Total</th><th>KTP</th><th>Bukti TF</th><th>Status</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $n=1; while($row = mysqli_fetch_assoc($query_booking)): ?>
                    <tr>
                        <td style="text-align:center; font-weight:bold;"><?php echo $n++; ?></td>
                        <td><b><?php echo htmlspecialchars($row['nama_penyewa']); ?></b><br><small style="color:#4b5563;"><?php echo $row['no_telp_pesanan']; ?></small></td>
                        <td><small><b>NIK:</b> <?php echo $row['nik_booking']; ?><br><?php echo $row['alamat_lengkap']; ?></small></td>
                        <td><b><?php echo $row['merk_mobil']; ?></b><br><span class="plat-badge"><?php echo $row['plat_nomor']; ?></span></td>
                        <td><small><b>A:</b> <?php echo $row['tanggal_pengambilan']; ?><br><b>K:</b> <?php echo $row['tanggal_pengembalian']; ?></small></td>
                        <td><b style="color:#16a34a;">Rp <?php echo number_format($row['total_biaya'],0,',','.'); ?></b></td>
                        <td style="text-align:center;"><a href="../uploads/<?php echo $row['foto_ktp']; ?>" target="_blank"><img src="../uploads/<?php echo $row['foto_ktp']; ?>" class="img-zoom"></a></td>
                        <td style="text-align:center;"><a href="../uploads/<?php echo $row['bukti_transfer']; ?>" target="_blank"><img src="../uploads/<?php echo $row['bukti_transfer']; ?>" class="img-zoom"></a></td>
                        <td>
                            <?php 
                                $st = $row['status_transaksi'];
                                $cls = ($st == 'Telah Dikonfirmasi') ? 'st-ok' : (($st == 'Ditolak') ? 'st-no' : 'st-wait');
                            ?>
                            <span class="status-pill <?php echo $cls; ?>"><?php echo $st; ?></span>
                        </td>
                        <td style="min-width: 95px;">
                            <?php if($row['status_transaksi'] == 'Menunggu Konfirmasi'): ?>
                                <form method="POST" action="verifikasi.php">
                                    <input type="hidden" name="id_booking" value="<?php echo $row['id_booking']; ?>">
                                    <input type="hidden" name="id_mobil" value="<?php echo $row['id_mobil']; ?>">
                                    <button type="submit" name="aksi" value="setuju" class="btn btn-setuju">✔️ Setuju</button>
                                    <button type="submit" name="aksi" value="tolak" class="btn btn-tolak">❌ Tolak</button>
                                </form>
                            <?php else: ?>
                                <div style="text-align:center; color:#6b7280; font-style:italic; font-size:12px;">Selesai</div>
                            <?php endif; ?>
                            
                            <a href="admin.php?hapus_booking=<?php echo $row['id_booking']; ?>" class="btn btn-hapus" onclick="return confirm('Hapus seluruh riwayat transaksi pelanggan ini?')">🗑️ Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
