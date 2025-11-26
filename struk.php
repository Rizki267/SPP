<?php
require 'vendor/autoload.php';
require 'plugin/koneksi.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Ambil parameter - PERBAIKAN: bulan langsung sebagai array
$nisn = $_GET['nisn'];
$bulan_dibayar = $_GET['bulan']; // Sudah array, tidak perlu explode
$total = intval($_GET['total']);
$tgl_bayar = $_GET['tgl_bayar'];
$id_spp = intval($_GET['id_spp']);

// Pastikan $bulan_dibayar adalah array
if (!is_array($bulan_dibayar)) {
    // Jika dikirim sebagai string, convert ke array
    $bulan_dibayar = explode(',', $bulan_dibayar);
}

// Ambil data siswa
$q = $conn->query("SELECT s.nama, s.nisn, k.nama_kelas, sp.nominal, sp.tahun
                   FROM siswa s
                   JOIN kelas k ON s.id_kelas = k.id_kelas
                   JOIN spp sp ON s.id_spp = sp.id_spp
                   WHERE s.nisn = '$nisn'");
$siswa = $q->fetch_assoc();

// Ambil petugas dari session
session_start();
$id_petugas = $_SESSION['id_petugas'];
$petugas_q = $conn->query("SELECT nama_petugas FROM petugas WHERE id_petugas = $id_petugas");
$petugas = $petugas_q->fetch_assoc();
$nama_petugas = $petugas['nama_petugas'];

// Format tanggal
$tanggal_cetak = date('d/m/Y H:i:s');

// Siapkan HTML struk
$html = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        body { 
            font-family: 'Courier New', monospace; 
            font-size: 10px; 
            margin: 0;
            padding: 5mm;
        }
        .header { 
            text-align: center; 
            margin-bottom: 8px;
            border-bottom: 1px dashed #000;
            padding-bottom: 8px;
        }
        .title { 
            font-size: 14px; 
            font-weight: bold; 
            margin-bottom: 3px;
        }
        .subtitle {
            font-size: 10px;
            margin-bottom: 5px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
        }
        .info-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        .info-table .label {
            width: 35%;
            font-weight: bold;
        }
        .payment-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
            border: 1px solid #000;
        }
        .payment-table th,
        .payment-table td {
            border: 1px solid #000;
            padding: 3px;
            text-align: left;
        }
        .payment-table th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }
        .total-row {
            font-weight: bold;
            background-color: #f8f8f8;
        }
        .footer {
            text-align: center;
            margin-top: 15px;
            border-top: 1px dashed #000;
            padding-top: 8px;
            font-size: 8px;
        }
        .separator {
            border-top: 1px dashed #000;
            margin: 8px 0;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
    </style>
</head>
<body>

<div class='header'>
    <div class='title'>BUKTI PEMBAYARAN SPP</div>
    <div class='subtitle'>SEKOLAH MENENGAH PERTAMA</div>
    <div style='font-size: 9px;'>Jl. Pendidikan No. 123, Kota Pendidikan</div>
</div>

<table class='info-table'>
    <tr>
        <td class='label'>Nama Siswa</td>
        <td>: " . htmlspecialchars($siswa['nama']) . "</td>
    </tr>
    <tr>
        <td class='label'>NISN</td>
        <td>: " . htmlspecialchars($siswa['nisn']) . "</td>
    </tr>
    <tr>
        <td class='label'>Kelas</td>
        <td>: " . htmlspecialchars($siswa['nama_kelas']) . "</td>
    </tr>
    <tr>
        <td class='label'>Tahun SPP</td>
        <td>: " . htmlspecialchars($siswa['tahun']) . "</td>
    </tr>
    <tr>
        <td class='label'>Tanggal Bayar</td>
        <td>: " . date('d/m/Y', strtotime($tgl_bayar)) . "</td>
    </tr>
    <tr>
        <td class='label'>Petugas</td>
        <td>: " . htmlspecialchars($nama_petugas) . "</td>
    </tr>
</table>

<div class='separator'></div>

<div class='text-center text-bold' style='margin-bottom: 5px;'>RINCIAN PEMBAYARAN</div>

<table class='payment-table'>
    <tr>
        <th width='5%'>No</th>
        <th width='60%'>Bulan</th>
        <th width='35%' class='text-right'>Nominal</th>
    </tr>";

$nomor = 1;
foreach ($bulan_dibayar as $bulan) {
    $html .= "
    <tr>
        <td class='text-center'>" . $nomor++ . "</td>
        <td>" . htmlspecialchars(trim($bulan)) . "</td>
        <td class='text-right'>Rp " . number_format($siswa['nominal'], 0, ',', '.') . "</td>
    </tr>";
}

$html .= "
    <tr class='total-row'>
        <td colspan='2' class='text-right'><strong>TOTAL</strong></td>
        <td class='text-right'><strong>Rp " . number_format($total, 0, ',', '.') . "</strong></td>
    </tr>
</table>

<div style='margin-top: 10px;'>
    <div><strong>Terbilang:</strong> \"" . terbilang($total) . " Rupiah\"</div>
</div>

<div class='footer'>
    <div style='text-align: right'>Dicetak pada: " . $tanggal_cetak . "</div>
    <div style='margin-top: 15px; text-align: right;'>
    <div>Petugas Tata Usaha</div>
    <br>
    <br>
    <br>
    <br>
    <br>
    <div style='margin-top: 20px;'>" . htmlspecialchars($nama_petugas) . "</div>
</div>
    <div style='margin-top: 10px; font-style: italic;'>
        Bukti pembayaran ini sah dan diterbitkan secara sistem
    </div>
</div>

</body>
</html>";

// Fungsi terbilang
function terbilang($x) {
    $angka = ["", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas"];
    
    if ($x < 12)
        return " " . $angka[$x];
    elseif ($x < 20)
        return terbilang($x - 10) . " belas";
    elseif ($x < 100)
        return terbilang($x / 10) . " puluh" . terbilang($x % 10);
    elseif ($x < 200)
        return " seratus" . terbilang($x - 100);
    elseif ($x < 1000)
        return terbilang($x / 100) . " ratus" . terbilang($x % 100);
    elseif ($x < 2000)
        return " seribu" . terbilang($x - 1000);
    elseif ($x < 1000000)
        return terbilang($x / 1000) . " ribu" . terbilang($x % 1000);
    elseif ($x < 1000000000)
        return terbilang($x / 1000000) . " juta" . terbilang($x % 1000000);
}

// Generate PDF
$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('isHtml5ParserEnabled', true);
$options->set('isPhpEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A5', 'portrait');
$dompdf->render();

// Output PDF
$dompdf->stream("Bukti_Pembayaran_SPP_" . $siswa['nisn'] . "_" . date('Ymd_His') . ".pdf", [
    "Attachment" => false
]);
?>