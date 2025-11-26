<?php
require 'vendor/autoload.php';
require 'plugin/koneksi.php';

use Dompdf\Dompdf;

$nisn = isset($_GET['nisn']) ? $_GET['nisn'] : '';

// Ambil data siswa
$qSiswa = $conn->prepare("SELECT s.*, k.nama_kelas 
                          FROM siswa s 
                          JOIN kelas k ON s.id_kelas = k.id_kelas 
                          WHERE nisn = ?");
$qSiswa->bind_param("s", $nisn);
$qSiswa->execute();
$siswa = $qSiswa->get_result()->fetch_assoc();

if (!$siswa) {
    die("Data siswa tidak ditemukan.");
}

// Daftar bulan
$bulanList = [
    "Januari","Februari","Maret","April","Mei","Juni",
    "Juli","Agustus","September","Oktober","November","Desember"
];

$html = '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Cetak Pembayaran Siswa</title>
<style>
    body { font-family: Arial, sans-serif; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #000; padding: 6px; text-align: center; }
    th { background: #ddd; }
    .header { text-align:center; margin-bottom: 20px; }
    .total { background:#eee; font-weight:bold; }
</style>
</head>
<body>

<div class="header">
    <h2>LAPORAN PEMBAYARAN SPP SISWA</h2>
    <h3>'. htmlspecialchars($siswa["nama"]) .' (NISN: '.$nisn.')</h3>
    <h4>Kelas: '. htmlspecialchars($siswa["nama_kelas"]).'</h4>
</div>

<table>
    <thead>
        <tr>
            <th>Bulan</th>
            <th>Status</th>
            <th>Jumlah Bayar</th>
            <th>Tanggal Bayar</th>
        </tr>
    </thead>
    <tbody>
';

$totalBayar = 0;

foreach ($bulanList as $bulan) {

    $qBayar = $conn->prepare("
        SELECT jumlah_bayar, tgl_bayar 
        FROM pembayaran 
        WHERE nisn = ? AND bulan_dibayar = ? AND tahun_dibayar = 2025
    ");
    $qBayar->bind_param("ss", $nisn, $bulan);
    $qBayar->execute();
    $bayar = $qBayar->get_result();

    $html .= "<tr>";
    $html .= "<td>$bulan</td>";

    if ($bayar->num_rows > 0) {
        $data = $bayar->fetch_assoc();

        $jumlah = number_format($data['jumlah_bayar'], 0, ',', '.');
        $tanggal = date("d-m-Y", strtotime($data['tgl_bayar']));

        $totalBayar += $data['jumlah_bayar'];

        $html .= "<td style='color:green; font-weight:bold;'>Lunas</td>";
        $html .= "<td>Rp $jumlah</td>";
        $html .= "<td>$tanggal</td>";
    } else {
        $html .= "<td style='color:red;'>Tunggakkan</td>";
        $html .= "<td>-</td>";
        $html .= "<td>-</td>";
    }

    $html .= "</tr>";
}

$html .= '
    <tr>
        <td colspan="2" class="total">Total Bayar</td>
        <td colspan="2" class="total">Rp '. number_format($totalBayar,0,',','.') .'</td>
    </tr>
</tbody>
</table>

<br><br>
<p>Dicetak pada: '.date("d F Y").'</p>

<br>

<div style="width:100%; text-align:right; margin-top:20px;">
    <div>Mengetahui,</div>
    <div>Kepala Sekolah</div>
    <br><br><br><br><br>
    <div style="font-weight:bold;">Djajang Nurjaman</div>
</div>

</body>
</html>
';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper("A4", "portrait");
$dompdf->render();
$dompdf->stream("pembayaran_siswa_$nisn.pdf", ["Attachment" => false]);
?>
