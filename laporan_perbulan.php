<?php
require 'vendor/autoload.php';
require 'plugin/koneksi.php';

use Dompdf\Dompdf;

// Parameter
$id_kelas = isset($_GET['kelas']) ? intval($_GET['kelas']) : 0;
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : 'Januari';
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date("Y");

// Ambil data kelas
$qKelas = $conn->prepare("SELECT * FROM kelas WHERE id_kelas = ?");
$qKelas->bind_param("i", $id_kelas);
$qKelas->execute();
$kelas = $qKelas->get_result()->fetch_assoc();

// Ambil siswa berdasarkan kelas
$qSiswa = $conn->prepare("SELECT * FROM siswa WHERE id_kelas = ? ORDER BY nama");
$qSiswa->bind_param("i", $id_kelas);
$qSiswa->execute();
$rSiswa = $qSiswa->get_result();

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan SPP Per Bulan</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: center; }
        th { background: #ddd; }
        .header { text-align: center; margin-bottom: 20px; }
        .lunas { color: green; font-weight: bold; }
        .tunggak { color: red; }
        .total { font-weight: bold; background: #eee; }
    </style>
</head>
<body>

<div class="header">
    <h2>LAPORAN PEMBAYARAN SPP PER BULAN</h2>
    <h3>Kelas: '. htmlspecialchars($kelas["nama_kelas"]) .'</h3>
    <h3>Bulan: '. $bulan .' '. $tahun .'</h3>
</div>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Siswa</th>
            <th>Status</th>
            <th>Jumlah Bayar</th>
            <th>Tanggal Bayar</th>
        </tr>
    </thead>
    <tbody>
';

$no = 1;
$totalKeseluruhan = 0;

// LOOP SISWA
while ($s = $rSiswa->fetch_assoc()) :
    $nisn = $s['nisn'];

    // Cek pembayaran bulan ini
    $qBayar = $conn->prepare("
        SELECT jumlah_bayar, tgl_bayar
        FROM pembayaran
        WHERE nisn = ? AND bulan_dibayar = ? AND tahun_dibayar = ?
        LIMIT 1
    ");
    $qBayar->bind_param("ssi", $nisn, $bulan, $tahun);
    $qBayar->execute();
    $rBayar = $qBayar->get_result();

    $html .= "<tr>";
    $html .= "<td>$no</td>";
    $html .= "<td style='text-align:left;'>". htmlspecialchars($s['nama']) ."</td>";

    if ($rBayar->num_rows > 0) {
        $data = $rBayar->fetch_assoc();
        $jumlah = $data['jumlah_bayar'];
        $tanggal = date("d-m-Y", strtotime($data['tgl_bayar']));

        $totalKeseluruhan += $jumlah;

        $html .= "<td class='lunas'>Lunas</td>";
        $html .= "<td>Rp ". number_format($jumlah,0,',','.') ."</td>";
        $html .= "<td>$tanggal</td>";
    } else {
        $html .= "<td class='tunggak'>Tunggak</td>";
        $html .= "<td>-</td>";
        $html .= "<td>-</td>";
    }

    $html .= "</tr>";
    $no++;

endwhile;

$html .= '
    <tr>
        <td colspan="3" class="total">TOTAL PEMBAYARAN</td>
        <td colspan="2" class="total">Rp '. number_format($totalKeseluruhan, 0, ",", ".") .'</td>
    </tr>
</tbody>
</table>

<br><br>

<div style="width:100%; text-align:right; margin-top:20px;">
    <div>Mengetahui,</div>
    <div>Kepala Sekolah</div>
    <br><br><br><br><br>
    <div style="font-weight:bold;">Djajang Nurjaman</div>
</div>

</body>
</html>
';

// DOMPDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper("A4", "portrait");
$dompdf->render();
$dompdf->stream("laporan_perbulan_kelas.pdf", ["Attachment" => false]);
?>
