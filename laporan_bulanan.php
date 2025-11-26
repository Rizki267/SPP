<?php
include "plugin/header.php";

$id_kelas = intval($_GET['kelas']);

$q = $conn->prepare("SELECT * FROM kelas WHERE id_kelas = ?");
$q->bind_param("i", $id_kelas);
$q->execute();
$kelas = $q->get_result()->fetch_assoc();

$bulanList = [
    "Januari","Februari","Maret","April","Mei","Juni",
    "Juli","Agustus","September","Oktober","November","Desember"
];
?>

<div class="container mt-4">
    <div class="card shadow">
        <div class="card-header">
            <h5>Pilih Bulan Laporan - <?= htmlspecialchars($kelas['nama_kelas']) ?></h5>
        </div>
        <div class="card-body">
            <form action="laporan_perbulan.php" method="GET" target="_blank">
                <input type="hidden" name="kelas" value="<?= $id_kelas ?>">

                <div class="form-group">
                    <label><strong>Pilih Bulan</strong></label>
                    <select name="bulan" class="form-control" required>
                        <?php foreach ($bulanList as $b): ?>
                            <option value="<?= $b ?>"><?= $b ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="btn btn-primary mt-3">
                    <i class="bi bi-printer"></i> Cetak Laporan
                </button>
            </form>
        </div>
    </div>
</div>

<?php include "plugin/footer.php"; ?>
