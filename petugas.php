<?php
include "plugin/header.php";

$query = "SELECT * FROM petugas";
$result = $conn->query($query);
// Cek apakah user adalah admin
if ($_SESSION['level'] != 'admin') {
    header('Location: dashboard.php');
    exit();
}

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id_petugas = isset($_GET['id']) ? intval($_GET['id']) : 0;

// FORM HANDLING
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Tambah Petugas
    if (isset($_POST['add_petugas'])) {
        $nama = $conn->real_escape_string($_POST['nama_petugas']);
        $username = $conn->real_escape_string($_POST['username']);
        $password = md5($_POST['password']);
        $level = $conn->real_escape_string($_POST['level']);

        // Cek username
        $check = $conn->query("SELECT * FROM petugas WHERE username = '$username'");
        if ($check->num_rows > 0) {
            $error = "Username sudah digunakan!";
        } else {
            $sql = "INSERT INTO petugas (username, password, nama_petugas, level)
                    VALUES ('$username', '$password', '$nama', '$level')";

            if ($conn->query($sql)) {
                $success = "Petugas berhasil ditambahkan!";
            } else {
                $error = "Gagal menambah petugas: " . $conn->error;
            }
        }
    }

    // Edit Petugas
    elseif (isset($_POST['edit_petugas'])) {
        $id = intval($_POST['id_petugas']);
        $nama = $conn->real_escape_string($_POST['nama_petugas']);
        $username = $conn->real_escape_string($_POST['username']);
        $level = $conn->real_escape_string($_POST['level']);

        $sql = "UPDATE petugas SET
                nama_petugas = '$nama',
                username     = '$username',
                level        = '$level'
                WHERE id_petugas = $id";

        if ($conn->query($sql)) {
            $success = "Petugas berhasil diupdate!";
        } else {
            $error = "Gagal update: " . $conn->error;
        }
    }

    // Delete Petugas
    elseif (isset($_POST['delete_petugas'])) {
        $id = intval($_POST['id_petugas']);

        if ($id == $_SESSION['id_petugas']) {
            $error = "Tidak bisa menghapus akun sendiri!";
        } else {
            $sql = "DELETE FROM petugas WHERE id_petugas = $id";

            if ($conn->query($sql)) {
                $success = "Petugas berhasil dihapus!";
            } else {
                $error = "Gagal hapus petugas: " . $conn->error;
            }
        }
    }

    // Reset Password
    elseif (isset($_POST['reset_password'])) {
        $id = intval($_POST['id_petugas']);
        $newpass = md5("123456");

        $sql = "UPDATE petugas SET password = '$newpass' WHERE id_petugas = $id";

        if ($conn->query($sql)) {
            $success = "Password berhasil direset menjadi '123456'!";
        } else {
            $error = "Gagal reset password: " . $conn->error;
        }
    }
}

// Get all petugas
$sql = "SELECT * FROM petugas ORDER BY nama_petugas";
$result = $conn->query($sql);
?>

<div class="container-fluid">
    
    <!-- Alert -->
    <?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i><?= $success ?>
        <button class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle me-2"></i><?= $error ?>
        <button class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="bi bi-person-gear me-2"></i>Pengaturan Petugas
        </h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPetugasModal">
            <i class="bi bi-person-plus me-2"></i>Tambah Petugas
        </button>
    </div>

    <!-- Statistik -->
    <div class="row mb-4">

        <!-- Total Petugas -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Petugas</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $result->num_rows ?></div>
                </div>
            </div>
        </div>

        <!-- Admin -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Admin</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                        <?= $conn->query("SELECT COUNT(*) as c FROM petugas WHERE level='admin'")->fetch_assoc()['c'] ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Petugas -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Petugas</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                        <?= $conn->query("SELECT COUNT(*) as c FROM petugas WHERE level='petugas'")->fetch_assoc()['c'] ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- User Aktif -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Petugas Aktif</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                        <?= $_SESSION['nama_petugas'] ?>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- TABLE -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold"><i class="bi bi-table me-2"></i>Daftar Petugas</h6>
        </div>
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable">
                    <thead class="table-primary">
                        <tr>
                            <th>No</th>
                            <th>Nama Petugas</th>
                            <th>Username</th>
                            <th>Level</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php 
                        $no = 1;
                        $result->data_seek(0);
                        while ($p = $result->fetch_assoc()):
                            $is_me = ($p['id_petugas'] == $_SESSION['id_petugas']);
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($p['nama_petugas']) ?>
                                <?php if ($is_me): ?><span class="badge bg-info">Anda</span><?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($p['username']) ?></td>
                            <td>
                                <span class="badge <?= $p['level']=='admin'?'bg-danger':'bg-secondary' ?>">
                                    <?= strtoupper($p['level']) ?>
                                </span>
                            </td>
                            <td><span class="badge bg-success">Aktif</span></td>
                            <td>
                                <div class="btn-group btn-group-sm">

                                    <!-- Edit -->
                                    <button class="btn btn-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editPetugasModal"
                                        onclick="setEditPetugas(
                                            <?= $p['id_petugas'] ?>,
                                            '<?= addslashes($p['nama_petugas']) ?>',
                                            '<?= addslashes($p['username']) ?>',
                                            '<?= $p['level'] ?>'
                                        )">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <?php if (!$is_me): ?>

                                    <!-- Reset Password -->
                                    <button class="btn btn-info"
                                            onclick="resetPassword(<?= $p['id_petugas'] ?>, '<?= addslashes($p['nama_petugas']) ?>')">
                                        <i class="bi bi-key"></i>
                                    </button>

                                    <!-- Delete -->
                                    <button class="btn btn-danger"
                                            onclick="deletePetugas(<?= $p['id_petugas'] ?>, '<?= addslashes($p['nama_petugas']) ?>')">
                                        <i class="bi bi-trash"></i>
                                    </button>

                                    <?php else: ?>

                                    <button class="btn btn-secondary" disabled><i class="bi bi-key"></i></button>
                                    <button class="btn btn-secondary" disabled><i class="bi bi-trash"></i></button>

                                    <?php endif; ?>

                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>

                </table>
            </div>

        </div>
    </div>

</div>

<!-- ADD Modal -->
<div class="modal fade" id="addPetugasModal">
    <div class="modal-dialog">
        <div class="modal-content">

            <form method="POST">

                <div class="modal-header bg-primary text-white">
                    <h5><i class="bi bi-person-plus me-2"></i>Tambah Petugas</h5>
                    <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label>Nama Petugas</label>
                        <input type="text" name="nama_petugas" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Level</label>
                        <select name="level" class="form-select" required>
                            <option value="petugas">Petugas</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                </div>

                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary" name="add_petugas">Simpan</button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- EDIT Modal -->
<div class="modal fade" id="editPetugasModal">
    <div class="modal-dialog">
        <div class="modal-content">

            <form method="POST">

                <input type="hidden" name="id_petugas" id="edit_id_petugas">

                <div class="modal-header bg-warning text-white">
                    <h5><i class="bi bi-pencil me-2"></i>Edit Petugas</h5>
                    <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label>Nama Petugas</label>
                        <input type="text" name="nama_petugas" id="edit_nama_petugas" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Username</label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Level</label>
                        <select name="level" id="edit_level" class="form-select" required>
                            <option value="petugas">Petugas</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                </div>

                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-warning" name="edit_petugas">Update</button>
                </div>

            </form>

        </div>
    </div>
</div>

<script>
function setEditPetugas(id, nama, username, level) {
    document.getElementById('edit_id_petugas').value = id;
    document.getElementById('edit_nama_petugas').value = nama;
    document.getElementById('edit_username').value = username;
    document.getElementById('edit_level').value = level;
}

function resetPassword(id, nama) {
    if (confirm(`Reset password petugas "${nama}" menjadi '123456'?`)) {
        let f = document.createElement('form');
        f.method = 'POST';

        f.innerHTML = `
            <input type="hidden" name="id_petugas" value="${id}">
            <input type="hidden" name="reset_password" value="1">
        `;

        document.body.appendChild(f);
        f.submit();
    }
}

function deletePetugas(id, nama) {
    Swal.fire({
        title: "Hapus Petugas?",
        html: `Yakin ingin menghapus <b>${nama}</b>?`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        cancelButtonColor: "#6c757d",
        confirmButtonText: "Ya, hapus!",
        cancelButtonText: "Batal"
    }).then((result) => {
        if (result.isConfirmed) {

            // Buat form otomatis untuk submit ke PHP
            let f = document.createElement('form');
            f.method = 'POST';

            f.innerHTML = `
                <input type="hidden" name="id_petugas" value="${id}">
                <input type="hidden" name="delete_petugas" value="1">
            `;

            document.body.appendChild(f);
            f.submit();
        }
    });
}


$(function(){
    $('#dataTable').DataTable({
        language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json" },
        responsive: true,
        pageLength: 10
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php include "plugin/footer.php"; ?>
