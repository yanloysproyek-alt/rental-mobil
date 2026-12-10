<?php
session_start();
include '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (isset($_POST['proses_kembali'])) {
    $id_booking  = mysqli_real_escape_string($koneksi, $_POST['id_booking']);
    $id_mobil    = mysqli_real_escape_string($koneksi, $_POST['id_mobil']);
    $harga_awal  = (int) $_POST['harga_awal'];
    $denda       = (int) $_POST['denda'];
    $total_akhir = $harga_awal + $denda;

    $q1 = mysqli_query($koneksi, "UPDATE booking SET total_biaya = '$total_akhir' WHERE id_booking = '$id_booking'");
    $q2 = mysqli_query($koneksi, "UPDATE mobil SET status_mobil = 'Tersedia' WHERE id_mobil = '$id_mobil'");

    if ($q1 && $q2) {
        header("Location: kelola-transaksi.php?status=berhasil");
        exit();
    }
}

$query_transaksi = mysqli_query($koneksi, "
    SELECT booking.*, pelanggan.nama AS nama_penyewa, mobil.merk_mobil, mobil.plat_nomor, mobil.harga_sewa, mobil.status_mobil 
    FROM booking 
    JOIN pelanggan ON booking.id_pelanggan = pelanggan.id_pelanggan 
    JOIN mobil ON booking.id_mobil = mobil.id_mobil 
    WHERE booking.status_transaksi = 'Telah Dikonfirmasi'
    ORDER BY booking.id_booking DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Transaksi & Denda - Giga Garage</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <style>
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', Arial, sans-serif; }
        body {
            background-color: #09090b;
            background-image: radial-gradient(circle at top right, rgba(250, 204, 21, 0.14), transparent 45%),
                              radial-gradient(circle at bottom left, rgba(234, 179, 8, 0.1), transparent 45%);
            padding: 25px 15px; margin: 0; color: #111827;
        }
        .container {
            max-width: 1180px; margin: 0 auto; background: #ffffff;
            border-radius: 16px; overflow: hidden;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.65);
            border-top: 6px solid #facc15;
        }
        .top-bar {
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

        .content-body { padding: 26px 28px; }
        .alert-sukses {
            background: #dcfce7; color: #166534; padding: 13px 16px;
            border-radius: 8px; font-weight: 800; margin-bottom: 18px;
            border: 1px solid #86efac; font-size: 13.5px;
        }
        .info-aturan {
            background: #fefce8; color: #854d0e; padding: 13px 16px;
            border-radius: 8px; font-size: 13px; margin-bottom: 20px;
            border-left: 5px solid #facc15; border-top: 1px solid #fde047;
            border-right: 1px solid #fde047; border-bottom: 1px solid #fde047;
        }
        
        .table-wrap { overflow-x: auto; border-radius: 10px; border: 1.5px solid #e5e7eb; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        th, td { border-bottom: 1px solid #e5e7eb; border-right: 1px solid #e5e7eb; padding: 12px 10px; vertical-align: middle; }
        th {
            background: #111827; color: #facc15; font-weight: 800;
            text-transform: uppercase; font-size: 11.5px; letter-spacing: 0.5px; text-align: left;
        }
        tr:nth-child(even) { background: #f9fafb; }
        tr:hover { background: #fefce8; }
        
        .plat-badge { background: #fef08a; color: #111827; padding: 2px 6px; border-radius: 4px; font-weight: 800; font-size: 11px; }
        .badge { padding: 4px 8px; border-radius: 5px; font-size: 11.5px; font-weight: 800; display: inline-block; }
        .badge-telat { background: #fee2e2; color: #b91c1c; }
        .badge-aman { background: #dcfce7; color: #15803d; }
        .badge-selesai { background: #e5e7eb; color: #374151; }
        
        .input-denda {
            width: 135px; padding: 7px 9px; border: 1.5px solid #9ca3af;
            border-radius: 6px; font-weight: 800; color: #b91c1c; font-size: 13px; background: #ffffff;
        }
        .input-denda:focus { outline: none; border-color: #eab308; box-shadow: 0 0 0 3px rgba(250, 204, 21, 0.25); }
        
        .btn-simpan {
            background: linear-gradient(135deg, #22c55e, #16a34a); color: #ffffff;
            border: none; padding: 10px 14px; border-radius: 6px; font-weight: 800;
            cursor: pointer; font-size: 12.5px; width: 100%;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.3); transition: 0.2s;
        }
        .btn-simpan:hover { background: #15803d; transform: translateY(-1px); }
        .total-highlight { font-size: 15px; font-weight: 800; color: #111827; }
    </style>
</head>
<body>
<div class="container">
    <div class="top-bar">
        <div>
            <h2 class="brand-logo">GIGA <span>GARAGE</span></h2>
            <div class="sub-header">Kelola Transaksi, Pengembalian Armada & Perhitungan Denda</div>
        </div>
        <a href="admin.php" class="btn-back">← Kembali ke Dashboard Admin</a>
    </div>

    <div class="content-body">
        <div class="info-aturan">
            <b>Ketentuan Denda Otomatis:</b> Jika pengembalian melewati jadwal (terlambat <b>1 jam hingga 24 jam</b>), sistem otomatis mengenakan denda sebesar <b>Rp 200.000</b> (berlaku kelipatan per 24 jam) dan menjumlahkannya langsung dengan total harga rental.
        </div>

        <?php if (isset($_GET['status']) && $_GET['status'] == 'berhasil') : ?>
            <div class="alert-sukses">✅ Transaksi berhasil diselesaikan! Total pembayaran akhir & denda telah tersimpan, dan mobil kembali TERSEDIA.</div>
        <?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Booking</th>
                        <th>Penyewa & Armada</th>
                        <th>Jadwal Sewa</th>
                        <th>Harga Rental Awal</th>
                        <th>Status Keterlambatan & Denda</th>
                        <th>Total Harus Dibayar</th>
                        <th>Aksi Penyelesaian</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $waktu_sekarang = time();
                while ($row = mysqli_fetch_assoc($query_transaksi)) : 
                    $tgl1 = new DateTime($row['tanggal_pengambilan']);
                    $tgl2 = new DateTime($row['tanggal_pengembalian']);
                    $hari = $tgl1->diff($tgl2)->days;
                    if ($hari <= 0) { $hari = 1; }
                    $harga_rental_murni = $hari * $row['harga_sewa'];

                    $masih_disewa = ($row['status_mobil'] == 'Sedang Disewa');
                    $jam_terlambat = 0;
                    $denda_otomatis = 0;

                    if ($masih_disewa) {
                        $jadwal_kembali = strtotime($row['tanggal_pengembalian'] . ' ' . ($row['jam_pengembalian'] ?: '00:00:00'));
                        $selisih_detik = $waktu_sekarang - $jadwal_kembali;

                        if ($selisih_detik > 0) {
                            $jam_terlambat = ceil($selisih_detik / 3600);
                            $blok_24_jam = ceil($jam_terlambat / 24);
                            $denda_otomatis = $blok_24_jam * 200000;
                        }
                        $total_harus_dibayar = $row['total_biaya'] + $denda_otomatis;
                    } else {
                        $denda_tersimpan = max(0, $row['total_biaya'] - $harga_rental_murni);
                        $total_harus_dibayar = $row['total_biaya'];
                    }
                ?>
                    <tr>
                        <td><span style="background:#111827; color:#facc15; padding:3px 7px; border-radius:4px; font-weight:800; font-size:12px;">#RM-<?php echo $row['id_booking']; ?></span></td>
                        <td>
                            <b><?php echo htmlspecialchars($row['nama_penyewa']); ?></b><br>
                            <small><?php echo $row['merk_mobil']; ?> <span class="plat-badge"><?php echo $row['plat_nomor']; ?></span></small>
                        </td>
                        <td>
                            <small>
                                <b>Ambil:</b> <?php echo $row['tanggal_pengambilan']; ?> (<?php echo $row['jam_pengambilan']; ?>)<br>
                                <b>Kembali:</b> <?php echo $row['tanggal_pengembalian']; ?> (<?php echo $row['jam_pengembalian']; ?>)
                            </small>
                        </td>
                        <td>
                            <b>Rp <?php echo number_format($harga_rental_murni, 0, ',', '.'); ?></b><br>
                            <small style="color:#6b7280;">(<?php echo $hari; ?> hari)</small>
                        </td>

                        <?php if ($masih_disewa) : ?>
                        <form method="POST" action="">
                            <td>
                                <?php if ($jam_terlambat > 0) : ?>
                                    <span class="badge badge-telat">⚠️ Terlambat <?php echo $jam_terlambat; ?> Jam</span><br>
                                <?php else : ?>
                                    <span class="badge badge-aman">⏱️ Tepat Waktu</span><br>
                                <?php endif; ?>
                                
                                <input type="hidden" name="id_booking" value="<?php echo $row['id_booking']; ?>">
                                <input type="hidden" name="id_mobil" value="<?php echo $row['id_mobil']; ?>">
                                <input type="hidden" id="harga_awal_<?php echo $row['id_booking']; ?>" name="harga_awal" value="<?php echo $row['total_biaya']; ?>">
                                
                                <div style="margin-top:6px;">
                                    <small style="font-weight:bold;">Denda (Rp):</small><br>
                                    <input type="number" id="denda_<?php echo $row['id_booking']; ?>" name="denda" class="input-denda" value="<?php echo $denda_otomatis; ?>" min="0" oninput="updateTotal(<?php echo $row['id_booking']; ?>)">
                                </div>
                            </td>
                            <td>
                                <span class="total-highlight" id="total_teks_<?php echo $row['id_booking']; ?>">
                                    Rp <?php echo number_format($total_harus_dibayar, 0, ',', '.'); ?>
                                </span>
                            </td>
                            <td>
                                <button type="submit" name="proses_kembali" class="btn-simpan" onclick="return confirm('Simpan total tagihan ini dan selesaikan penyewaan mobil?')">
                                    ✔️ Selesai Sewa
                                </button>
                            </td>
                        </form>
                        <?php else : ?>
                            <td>
                                <span class="badge badge-selesai">Sudah Dikembalikan</span><br>
                                <small>Denda: <b style="color:#b91c1c;">Rp <?php echo number_format($denda_tersimpan, 0, ',', '.'); ?></b></small>
                            </td>
                            <td>
                                <span class="total-highlight" style="color:#16a34a;">
                                    Rp <?php echo number_format($total_harus_dibayar, 0, ',', '.'); ?>
                                </span>
                            </td>
                            <td>
                                <small style="color:#6b7280; font-style:italic;">Transaksi Selesai</small>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function updateTotal(id) {
    var hargaAwal = parseInt(document.getElementById('harga_awal_' + id).value) || 0;
    var denda = parseInt(document.getElementById('denda_' + id).value) || 0;
    var totalAkhir = hargaAwal + denda;
    document.getElementById('total_teks_' + id).innerText = 'Rp ' + totalAkhir.toLocaleString('id-ID');
}
</script>
</body>
</html>
