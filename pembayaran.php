<?php
include "plugin/header.php";

$stop = false;

// Handle form tambah data pembayaran
if (isset($_POST['tambah'])) {
    $id_petugas = $_SESSION['id_petugas'];
    $nisn = $conn->real_escape_string($_POST['nisn'] ?? '');
    $tgl_bayar = $conn->real_escape_string($_POST['tgl_bayar'] ?? '');
    $bulan_dibayar = $_POST['bulan_dibayar'] ?? [];
    $tahun_dibayar = $conn->real_escape_string($_POST['tahun_dibayar'] ?? '');
    $id_spp = intval($_POST['id_spp'] ?? 0);
    $jumlah_bayar_per_bulan = intval(str_replace(['.', ','], '', $_POST['jumlah_bayar_per_bulan'] ?? 0));

    if (!empty($nisn) && !empty($tgl_bayar) && !empty($bulan_dibayar) && !empty($tahun_dibayar) && $id_spp > 0 && $jumlah_bayar_per_bulan > 0) {
        
        $success_count = 0;
        $error_messages = [];

        foreach ($bulan_dibayar as $bulan) {
            // Cek apakah pembayaran untuk bulan dan tahun ini sudah ada
            $check_sql = "SELECT COUNT(*) as total FROM pembayaran WHERE nisn = ? AND bulan_dibayar = ? AND tahun_dibayar = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("sss", $nisn, $bulan, $tahun_dibayar);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $row = $check_result->fetch_assoc();
            $check_stmt->close();

            if ($row['total'] > 0) {
                $error_messages[] = "Pembayaran untuk bulan $bulan $tahun_dibayar sudah dilakukan";
            } else {
                $sql = "INSERT INTO pembayaran (id_petugas, nisn, tgl_bayar, bulan_dibayar, tahun_dibayar, id_spp, jumlah_bayar) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);

                if ($stmt) {
                    $stmt->bind_param("issssii", $id_petugas, $nisn, $tgl_bayar, $bulan, $tahun_dibayar, $id_spp, $jumlah_bayar_per_bulan);

                    if ($stmt->execute()) {
                        $success_count++;
                    } else {
                        $error_messages[] = "Gagal menyimpan pembayaran untuk bulan $bulan: " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }

        // Jika ada error satu saja → STOP, JANGAN CETAK STRUK
        if (!empty($error_messages)) {
            foreach ($error_messages as $error) {
                echo '<div class="alert alert-warning alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>' . $error . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
            }
            $stop = true; // HANYA hentikan proses insert, bukan halaman
        }

        // Jika semua bulan berhasil disimpan → cetak struk
        if (!$stop && $success_count === count($bulan_dibayar)) {
            $bulan_query = http_build_query(['bulan' => $bulan_dibayar]);
            $total = $jumlah_bayar_per_bulan * count($bulan_dibayar);

            echo "<script>
                    window.location.href = 'struk.php?nisn={$nisn}&{$bulan_query}&total={$total}&tgl_bayar={$tgl_bayar}&id_spp={$id_spp}';
                  </script>";
            exit;
        }
    } else {
        echo '<div class="alert alert-danger">Semua field wajib harus diisi</div>';
    }
}

// Handle pencarian dan filter
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$tahun_filter = date('Y');
$kelas_filter = isset($_GET['kelas']) ? intval($_GET['kelas']) : '';

// Data untuk tabel - URUTAN BULAN (Juli sampai Juni)
$bulan_list = ['Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni'];
$current_year = date('Y');

// Query data siswa dengan filter
$siswa_sql = "SELECT s.nisn, s.nama, k.nama_kelas, k.id_kelas, s.id_spp
              FROM siswa s 
              JOIN kelas k ON s.id_kelas = k.id_kelas 
              WHERE 1=1";

$where_conditions = [];
$params = [];
$types = "";

if (!empty($search)) {
    $where_conditions[] = "(s.nama LIKE ? OR s.nisn LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

if (!empty($kelas_filter)) {
    $where_conditions[] = "k.id_kelas = ?";
    $params[] = $kelas_filter;
    $types .= "i";
}

if (!empty($where_conditions)) {
    $siswa_sql .= " AND " . implode(" AND ", $where_conditions);
}

$siswa_sql .= " ORDER BY k.nama_kelas, s.nama";

// Execute query siswa
if (!empty($params)) {
    $siswa_stmt = $conn->prepare($siswa_sql);
    $siswa_stmt->bind_param($types, ...$params);
    $siswa_stmt->execute();
    $siswa_q = $siswa_stmt->get_result();
} else {
    $siswa_q = $conn->query($siswa_sql);
}

// mengambil semua data pembayaran untuk tahun yang dipilih
$pembayaran_sql = "SELECT nisn, bulan_dibayar FROM pembayaran WHERE tahun_dibayar = ?";
$pembayaran_stmt = $conn->prepare($pembayaran_sql);
$pembayaran_stmt->bind_param("s", $tahun_filter);
$pembayaran_stmt->execute();
$pembayaran_result = $pembayaran_stmt->get_result();

// Buat mapping pembayaran per siswa
$pembayaran_map = [];
while ($p = $pembayaran_result->fetch_assoc()) {
    if (!isset($pembayaran_map[$p['nisn']])) {
        $pembayaran_map[$p['nisn']] = [];
    }
    $pembayaran_map[$p['nisn']][] = $p['bulan_dibayar'];
}
$pembayaran_stmt->close();

// Ambil semua data pembayaran untuk JavaScript
$all_payments_sql = "SELECT nisn, tahun_dibayar, bulan_dibayar FROM pembayaran";
$all_payments_result = $conn->query($all_payments_sql);
$all_payments = [];

while ($row = $all_payments_result->fetch_assoc()) {
    $key = $row['nisn'] . '_' . $row['tahun_dibayar'];
    if (!isset($all_payments[$key])) {
        $all_payments[$key] = [];
    }
    $all_payments[$key][] = $row['bulan_dibayar'];
}
?>

<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h5 class="m-0 font-weight-bold">
                <i class="fas fa-cash-register me-2"></i>Status Pembayaran SPP
            </h5>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#tambahPembayaranModal">
                <i class="fas fa-plus me-2"></i>Input Pembayaran
            </button>
        </div>
        <div class="card-body">
            <!-- Form Pencarian dan Filter -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <form method="GET" action="pembayaran.php" class="row g-3">
                        <div class="col-md-4">
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Cari nama siswa atau NISN..." value="<?= htmlspecialchars($search) ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="kelas">
                                <option value="">Pilih Kelas</option>
                                <?php
                                $kelas_result = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas");
                                while($kelas = $kelas_result->fetch_assoc()) {
                                    echo '<option value="' . $kelas['id_kelas'] . '"' . ($kelas_filter == $kelas['id_kelas'] ? ' selected' : '') . '>' . htmlspecialchars($kelas['nama_kelas']) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-outline-primary w-100">
                                <i class="fas fa-filter me-1"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Status Pembayaran -->
            <div class="table-responsive">
                <table class="table table-bordered table-striped text-center">
                    <thead class="table-dark">
                        <tr>
                            <th rowspan="2" width="4%">No</th>
                            <th rowspan="2" width="15%">Nama Siswa</th>
                            <th rowspan="2" width="10%">NISN</th>
                            <th rowspan="2" width="8%">Kelas</th>
                            <th colspan="12">Status Pembayaran <?= date('Y') ?></th>
                        </tr>
                        <tr>
                            <?php foreach ($bulan_list as $b): ?>
                                <th width="4%"><?= substr($b, 0, 3) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php 
                        $no = 1; 
                        if ($siswa_q && $siswa_q->num_rows > 0) {
                            while ($s = $siswa_q->fetch_assoc()): 
                                $nisn = $s['nisn'];
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td class="text-start"><?= htmlspecialchars($s['nama']) ?></td>
                            <td><?= $nisn ?></td>
                            <td><?= htmlspecialchars($s['nama_kelas']) ?></td>

                            <?php foreach ($bulan_list as $b): 
                                $paid = (
                                    isset($pembayaran_map[$nisn]) &&
                                    in_array($b, $pembayaran_map[$nisn])
                                );
                            ?>

                            <td>
                                <?php if ($paid): ?>
                                    <span class="text-success fw-bold" title="Sudah Bayar - <?= $b ?> <?= $tahun_filter ?>">✔</span>
                                <?php else: ?>
                                    <span class="text-danger fw-bold" title="Belum Bayar - <?= $b ?> <?= $tahun_filter ?>">✖</span>
                                <?php endif; ?>
                            </td>

                            <?php endforeach; ?>
                        </tr>
                        <?php 
                            endwhile; 
                        } else {
                        ?>
                        <tr>
                            <td colspan="16" class="text-center py-4">
                                <i class="fas fa-users fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">Tidak ada data siswa</p>
                                <?php if (!empty($search) || !empty($kelas_filter)): ?>
                                <small class="text-muted">Coba ubah filter pencarian</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="row mt-3">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body py-2">
                            <div class="d-flex gap-4 flex-wrap">
                                <div class="d-flex align-items-center">
                                    <span class="text-success fw-bold me-2">✔</span>
                                    <small>Sudah Bayar</small>
                                </div>
                                <div class="d-flex align-items-center">
                                    <span class="text-danger fw-bold me-2">✖</span>
                                    <small>Belum Bayar</small>
                                </div>
                                <div class="d-flex align-items-center">
                                    <small class="text-muted"><i>Urutan bulan: Tahun Ajaran (Juli - Juni)</i></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Pembayaran -->
<div class="modal fade" id="tambahPembayaranModal" tabindex="-1" aria-labelledby="tambahPembayaranModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tambahPembayaranModalLabel">
                    <i class="fas fa-money-bill me-2"></i>Input Pembayaran SPP
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="pembayaran.php" method="post" id="pembayaranForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="filter_kelas" class="form-label">Pilih Kelas</label>
                            <select class="form-select" id="filter_kelas" onchange="filterSiswaByKelas()">
                                <option value="">Semua Kelas</option>
                                <?php
                                $kelas_result = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas");
                                while ($k = $kelas_result->fetch_assoc()) {
                                    echo '<option value="'.$k['id_kelas'].'">'.$k['nama_kelas'].'</option>';
                                }
                                ?>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="nisn" class="form-label">Siswa <span class="text-danger">*</span></label>
                            <select class="form-select" id="nisn" name="nisn" required onchange="getSiswaInfo(this.value)">
                                <option value="">Pilih Siswa</option>
                                <?php
                                $siswa_result = $conn->query("SELECT s.nisn, s.nama, k.nama_kelas, s.id_kelas, s.id_spp, sp.tahun, sp.nominal 
                                FROM siswa s 
                                JOIN kelas k ON s.id_kelas = k.id_kelas 
                                JOIN spp sp ON s.id_spp = sp.id_spp 
                                ORDER BY s.nama");
                                while($siswa = $siswa_result->fetch_assoc()) {
                                echo '<option value="'.$siswa['nisn'].'"
                                data-spp="'.$siswa['id_spp'].'"
                                data-nominal="'.$siswa['nominal'].'"
                                data-kelas="'.$siswa['id_kelas'].'">'.
                                htmlspecialchars($siswa['nama']).' - '.
                                htmlspecialchars($siswa['nama_kelas']).
                                ' (NISN: '.$siswa['nisn'].')'.
                                '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="id_spp" class="form-label">Tahun SPP <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_spp" name="id_spp" required onchange="updateJumlahBayar()">
                                <option value="">Pilih Tahun SPP</option>
                                <?php
                                $spp_result = $conn->query("SELECT * FROM spp ORDER BY tahun DESC");
                                while($spp = $spp_result->fetch_assoc()) {
                                    echo '<option value="' . $spp['id_spp'] . '" data-nominal="' . $spp['nominal'] . '">Tahun ' . $spp['tahun'] . ' - Rp ' . number_format($spp['nominal'], 0, ',', '.') . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="tgl_bayar" class="form-label">Tanggal Bayar <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="tgl_bayar" name="tgl_bayar" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="tahun_dibayar" class="form-label">Tahun Dibayar <span class="text-danger">*</span></label>
                            <select class="form-select" id="tahun_dibayar" name="tahun_dibayar" required onchange="checkPaidMonths()">
                                <option value="">Pilih Tahun</option>
                                <?php
                                $current_year = date('Y');
                                for ($i = $current_year - 2; $i <= $current_year + 1; $i++) {
                                    echo "<option value='$i'" . ($i == $current_year ? ' selected' : '') . ">$i</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="jumlah_bayar_per_bulan" class="form-label">Jumlah Bayar per Bulan <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" class="form-control" id="jumlah_bayar_per_bulan" name="jumlah_bayar_per_bulan" required readonly>
                            </div>
                            <small class="text-muted" id="nominal_info">Nominal akan terisi otomatis</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Bulan Dibayar <span class="text-danger">*</span></label>
                            <div class="alert alert-warning" id="paid_months_alert" style="display: none;">
                                <i class="fas fa-info-circle me-2"></i>
                                <span id="paid_months_text"></span>
                            </div>
                            <div class="row" id="months_container">
                                <?php
                                // UBAH URUTAN BULAN DI MODAL JUGA (Juli sampai Juni)
                                $bulan_list_modal = ['Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni'];
                                foreach ($bulan_list_modal as $index => $bulan) {
                                    echo '<div class="col-md-3 mb-2">
                                            <div class="form-check">
                                                <input class="form-check-input bulan-checkbox" type="checkbox" name="bulan_dibayar[]" value="' . $bulan . '" id="bulan' . ($index + 1) . '">
                                                <label class="form-check-label" for="bulan' . ($index + 1) . '">
                                                    ' . $bulan . '
                                                </label>
                                            </div>
                                          </div>';
                                }
                                ?>
                            </div>
                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAvailableMonths()">Pilih Semua yang Tersedia</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearAllMonths()">Hapus Semua</button>
                                <span class="text-muted ms-2" id="selected_months_count">0 bulan terpilih</span>
                            </div>
                        </div>
                    </div>

                    <!-- Info Total Pembayaran -->
                    <div class="alert alert-info">
                        <i class="fas fa-calculator me-2"></i>
                        <strong>Total yang harus dibayar: <span id="total_pembayaran">Rp 0</span></strong>
                        <br>
                        <small id="detail_pembayaran">0 bulan × Rp 0</small>
                    </div>

                    <!-- Info Siswa -->
                    <div class="alert alert-warning" id="siswa_info" style="display: none;">
                        <i class="fas fa-info-circle me-2"></i>
                        <span id="info_text"></span>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Format currency
function formatCurrency(number) {
    return new Intl.NumberFormat('id-ID').format(number);
}

// Data pembayaran dari PHP
const allPayments = <?= json_encode($all_payments) ?>;

// Get siswa info when selected
function getSiswaInfo(nisn) {
    const siswaInfo = document.getElementById('siswa_info');
    const infoText = document.getElementById('info_text');
    const sppSelect = document.getElementById('id_spp');

    if (nisn) {
        const selectedOption = document.querySelector(`#nisn option[value="${nisn}"]`);
        if (selectedOption) {
            const sppId = selectedOption.getAttribute('data-spp');
            const nominal = selectedOption.getAttribute('data-nominal');

            // Set tahun SPP otomatis & kunci supaya tidak bisa diganti
            sppSelect.value = sppId;
            sppSelect.setAttribute('data-locked', 'true');
            sppSelect.style.pointerEvents = "none";
            sppSelect.style.backgroundColor = "#e9ecef";

            sppSelect.dispatchEvent(new Event('change'));

            // Tampilkan info siswa
            siswaInfo.style.display = 'block';
            infoText.textContent = `Siswa terpilih: ${selectedOption.textContent}`;

            // Cek bulan yang sudah dibayar
            checkPaidMonths();
        }
    } else {
        // Reset jika siswa tidak dipilih
        siswaInfo.style.display = 'none';
        sppSelect.value = "";
        sppSelect.removeAttribute('disabled');
        sppSelect.style.pointerEvents = "auto";
        sppSelect.style.backgroundColor = "";
        
        // Reset bulan
        resetMonthCheckboxes();
    }

    updateTotalPembayaran();
}

// Cek bulan yang sudah dibayar
function checkPaidMonths() {
    const nisn = document.getElementById('nisn').value;
    const tahun = document.getElementById('tahun_dibayar').value;
    
    if (!nisn || !tahun) {
        resetMonthCheckboxes();
        return;
    }

    const key = nisn + '_' + tahun;
    const paidMonths = allPayments[key] || [];
    
    updateMonthCheckboxes(paidMonths);
}

// Update status checkbox bulan
function updateMonthCheckboxes(paidMonths) {
    const checkboxes = document.querySelectorAll('.bulan-checkbox');
    const paidAlert = document.getElementById('paid_months_alert');
    const paidText = document.getElementById('paid_months_text');
    
    let availableCount = 0;
    let paidCount = 0;

    checkboxes.forEach(checkbox => {
        const bulan = checkbox.value;
        
        if (paidMonths.includes(bulan)) {
            // Bulan sudah dibayar - nonaktifkan
            checkbox.checked = false;
            checkbox.disabled = true;
            checkbox.parentElement.classList.add('text-muted');
            checkbox.nextElementSibling.classList.add('text-muted');
            paidCount++;
        } else {
            // Bulan belum dibayar - aktifkan
            checkbox.disabled = false;
            checkbox.parentElement.classList.remove('text-muted');
            checkbox.nextElementSibling.classList.remove('text-muted');
            availableCount++;
        }
    });

    // Update alert info
    if (paidCount > 0) {
        paidAlert.style.display = 'block';
        paidText.textContent = `${paidCount} bulan sudah dibayar. Hanya ${availableCount} bulan tersedia untuk pembayaran.`;
    } else {
        paidAlert.style.display = 'none';
    }

    updateTotalPembayaran();
}

// Reset semua checkbox bulan
function resetMonthCheckboxes() {
    const checkboxes = document.querySelectorAll('.bulan-checkbox');
    const paidAlert = document.getElementById('paid_months_alert');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
        checkbox.disabled = false;
        checkbox.parentElement.classList.remove('text-muted');
        checkbox.nextElementSibling.classList.remove('text-muted');
    });
    
    paidAlert.style.display = 'none';
    updateTotalPembayaran();
}

// Update jumlah bayar berdasarkan SPP
function updateJumlahBayar() {
    const sppSelect = document.getElementById('id_spp');
    const selectedOption = sppSelect.options[sppSelect.selectedIndex];
    const nominal = selectedOption.getAttribute('data-nominal');
    const jumlahInput = document.getElementById('jumlah_bayar_per_bulan');
    const nominalInfo = document.getElementById('nominal_info');
    
    if (nominal && selectedOption.value) {
        jumlahInput.value = formatCurrency(nominal);
        nominalInfo.textContent = `Nominal SPP: Rp ${formatCurrency(nominal)}`;
        updateTotalPembayaran();
    } else {
        jumlahInput.value = '';
        nominalInfo.textContent = 'Nominal akan terisi otomatis';
        updateTotalPembayaran();
    }
}

// Update total pembayaran berdasarkan bulan yang dipilih
function updateTotalPembayaran() {
    const selectedMonths = document.querySelectorAll('.bulan-checkbox:checked').length;
    const jumlahPerBulan = document.getElementById('jumlah_bayar_per_bulan').value.replace(/\D/g, '');
    const totalElement = document.getElementById('total_pembayaran');
    const detailElement = document.getElementById('detail_pembayaran');
    const countElement = document.getElementById('selected_months_count');
    
    if (selectedMonths > 0 && jumlahPerBulan) {
        const total = selectedMonths * parseInt(jumlahPerBulan);
        totalElement.textContent = `Rp ${formatCurrency(total)}`;
        detailElement.textContent = `${selectedMonths} bulan × Rp ${formatCurrency(jumlahPerBulan)}`;
        countElement.textContent = `${selectedMonths} bulan terpilih`;
    } else {
        totalElement.textContent = 'Rp 0';
        detailElement.textContent = '0 bulan × Rp 0';
        countElement.textContent = '0 bulan terpilih';
    }
}

// Filter siswa berdasarkan kelas
function filterSiswaByKelas() {
    const kelas = document.getElementById('filter_kelas').value;
    const siswaSelect = document.getElementById('nisn');

    // Reset pilihan siswa
    siswaSelect.value = "";
    resetMonthCheckboxes();

    // Loop semua option siswa
    const options = siswaSelect.querySelectorAll("option");

    options.forEach(opt => {
        if (opt.value === "") return; // Skip "Pilih Siswa"

        const kelasSiswa = opt.getAttribute("data-kelas");

        if (!kelas || kelas === kelasSiswa) {
            opt.style.display = "";
        } else {
            opt.style.display = "none";
        }
    });
}

// Pilih semua bulan yang tersedia (belum dibayar)
function selectAvailableMonths() {
    const checkboxes = document.querySelectorAll('.bulan-checkbox:not(:disabled)');
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
    updateTotalPembayaran();
}

// Hapus semua pilihan bulan
function clearAllMonths() {
    const checkboxes = document.querySelectorAll('.bulan-checkbox:not(:disabled)');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
    updateTotalPembayaran();
}

// Update total when month checkboxes change
document.addEventListener('DOMContentLoaded', function() {
    const monthCheckboxes = document.querySelectorAll('.bulan-checkbox');
    monthCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateTotalPembayaran);
    });
    
    // Set today's date as default
    document.getElementById('tgl_bayar').valueAsDate = new Date();
    
    // Initialize form
    updateJumlahBayar();
    updateTotalPembayaran();
});

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('pembayaranForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const selectedMonths = document.querySelectorAll('.bulan-checkbox:checked').length;
            const jumlahPerBulan = document.getElementById('jumlah_bayar_per_bulan').value.replace(/\D/g, '');
            
            if (selectedMonths === 0) {
                e.preventDefault();
                alert('Pilih minimal satu bulan untuk pembayaran!');
                return false;
            }
            
            if (!jumlahPerBulan || parseInt(jumlahPerBulan) === 0) {
                e.preventDefault();
                alert('Jumlah bayar harus diisi dan lebih dari 0!');
                return false;
            }
            
            // Format the amount before submission (remove formatting)
            document.getElementById('jumlah_bayar_per_bulan').value = jumlahPerBulan;
        });
    }
});

// Reset form ketika modal ditutup
document.getElementById('tambahPembayaranModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('pembayaranForm').reset();
    document.getElementById('filter_kelas').value = "";
    document.getElementById('nisn').value = "";
    document.getElementById('id_spp').value = "";
    document.getElementById('id_spp').removeAttribute('disabled');
    document.getElementById('id_spp').style.pointerEvents = "auto";
    document.getElementById('id_spp').style.backgroundColor = "";
    document.getElementById('siswa_info').style.display = 'none';
    document.getElementById('paid_months_alert').style.display = 'none';
    resetMonthCheckboxes();
    updateJumlahBayar();
});
</script>

<style>
.table th {
    vertical-align: middle;
    font-weight: 600;
}
.table td {
    vertical-align: middle;
}
.table-dark {
    background-color: #2c3e50;
}
.text-success {
    color: #28a745 !important;
}
.text-danger {
    color: #dc3545 !important;
}
.form-check-input:checked {
    background-color: #198754;
    border-color: #198754;
}
.form-check-input:disabled {
    background-color: #e9ecef;
    border-color: #6c757d;
}
.form-check-label.text-muted {
    color: #6c757d !important;
    text-decoration: line-through;
}
</style>

<?php
include "plugin/footer.php";
?>