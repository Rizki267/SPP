<?php
require 'vendor/autoload.php';
require 'plugin/koneksi.php';

use Dompdf\Dompdf;

// Ambil parameter kelas
$id_kelas = isset($_GET['kelas']) ? intval($_GET['kelas']) : 0;

// Ambil data kelas
$qKelas = $conn->prepare("SELECT * FROM kelas WHERE id_kelas = ?");
$qKelas->bind_param("i", $id_kelas);
$qKelas->execute();
$kelas = $qKelas->get_result()->fetch_assoc();

// Ambil semua siswa berdasarkan kelas
$qSiswa = $conn->prepare("SELECT * FROM siswa WHERE id_kelas = ? ORDER BY nama");
$qSiswa->bind_param("i", $id_kelas);
$qSiswa->execute();
$rSiswa = $qSiswa->get_result();

// Daftar bulan
$bulanList = [
    "Januari","Februari","Maret","April","Mei","Juni",
    "Juli","Agustus","September","Oktober","November","Desember"
];

// ------------------------
//  HTML START
// ------------------------
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Pembayaran SPP</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #000; padding: 5px; text-align: center; }
        th { background: #ddd; }
        .header { text-align: center; margin-bottom: 20px; }
        .total { font-weight: bold; background: #eee; }
        .small { font-size: 10px; color: #444; }
    </style>
</head>
<body>

<div class="header">
    <h2>LAPORAN PEMBAYARAN SPP</h2>
    <h3>Kelas: '. htmlspecialchars($kelas['nama_kelas']) .'</h3>
</div>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Siswa</th>';

foreach ($bulanList as $b) {
    $html .= "<th>$b</th>";
}

$html .= '
            <th>Total Bayar</th>
        </tr>
    </thead>
    <tbody>
';

$no = 1;
$totalKeseluruhan = 0;

// LOOP SETIAP SISWA
while ($s = $rSiswa->fetch_assoc()) {
    $nisn = $s['nisn'];

    $html .= "<tr>";
    $html .= "<td>$no</td>";
    $html .= "<td style='text-align:left;'>". htmlspecialchars($s['nama']) ."</td>";

    $totalPerSiswa = 0;

    // LOOP 12 BULAN
    foreach ($bulanList as $b) {
        // Cek pembayaran bulan ini
        $qBayar = $conn->prepare("
            SELECT jumlah_bayar 
            FROM pembayaran 
            WHERE nisn = ? AND bulan_dibayar = ? AND tahun_dibayar = 2025
        ");
        $qBayar->bind_param("ss", $nisn, $b);
        $qBayar->execute();
        $rBayar = $qBayar->get_result();

        if ($rBayar->num_rows > 0) {
            $dataBayar = $rBayar->fetch_assoc();
            $paid = $dataBayar['jumlah_bayar'];

            $totalPerSiswa += $paid;

            $html .= "<td style='color:green; font-weight:bold;'>Rp " . number_format($paid, 0, ',', '.') . "</td>";
        } else {
            $html .= "<td style='color:red;'>Tunggakkan</td>";
        }
    }

    // Total per siswa
    $html .= "<td class='total'>Rp " . number_format($totalPerSiswa, 0, ',', '.') . "</td>";
    $html .= "</tr>";

    $totalKeseluruhan += $totalPerSiswa;
    $no++;
}

$html .= '
    </tbody>
</table>

<br><br>

<h3>Total Keseluruhan: Rp '. number_format($totalKeseluruhan, 0, ',', '.') .'</h3>
<p class="small">Dicetak pada: '. date("d F Y") .'</p>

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
$dompdf->setPaper("A4", "landscape");
$dompdf->render();
$dompdf->stream("laporan_pembayaran_kelas.pdf", ["Attachment" => false]);
?>
