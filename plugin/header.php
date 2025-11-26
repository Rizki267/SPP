<?php
session_start();
if (!isset($_SESSION['id_petugas']) && !isset($_SESSION['id_siswa'])) {
    header('Location: login.php');
    exit();
}

// Include koneksi database di header
require_once 'koneksi.php';

// Ambil data user dari session
$id_user = $_SESSION['id_petugas'] ?? $_SESSION['id_siswa'];
$hak_akses = $_SESSION['level'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard!</title>
    
    <link rel="stylesheet" href="assets/css/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/dataTables.bootstrap5.min.css">

    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8f5e9 100%);
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(180deg, #2e7d32 0%, #1b5e20 100%);
            box-shadow: 4px 0 20px rgba(46, 125, 50, 0.15);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1050;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 3px;
        }

        .sidebar-heading {
            padding: 25px 20px;
            background: rgba(255, 255, 255, 0.1);
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
        }

        .sidebar-heading h4 {
            color: #ffffff;
            font-size: 1.3rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }

        .sidebar-heading i {
            font-size: 1.5rem;
            color: #81c784;
        }

        .sidebar-menu {
            padding: 20px 10px;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.85);
            padding: 14px 20px;
            margin: 6px 0;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-size: 15px;
            font-weight: 500;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 14px;
            position: relative;
            overflow: hidden;
        }

        .nav-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: #81c784;
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #ffffff;
            transform: translateX(8px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .nav-link:hover::before {
            transform: scaleY(1);
        }

        .nav-link.active {
            background: linear-gradient(135deg, #66bb6a 0%, #4caf50 100%);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }

        .nav-link.active::before {
            transform: scaleY(1);
            background: #ffffff;
        }

        .nav-link i {
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        /* Main Content Wrapper */
        #page-content-wrapper {
            margin-left: 260px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            width: calc(100% - 260px);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Navbar Styles */
        .navbar {
            background: #ffffff !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            padding: 16px 24px;
            position: sticky;
            top: 0;
            z-index: 1040;
            backdrop-filter: blur(10px);
        }

        #menu-toggle {
            background: linear-gradient(135deg, #66bb6a 0%, #4caf50 100%);
            border: none;
            border-radius: 10px;
            padding: 10px 18px;
            color: white;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
        }

        #menu-toggle:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }

        #menu-toggle i {
            transition: transform 0.3s ease;
        }

        #menu-toggle:hover i {
            transform: rotate(90deg);
        }

        .navbar-text {
            font-weight: 500;
            color: #2e7d32;
            padding: 8px 16px;
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border-radius: 25px;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 10px rgba(46, 125, 50, 0.15);
        }

        .navbar-text i {
            font-size: 1.1rem;
            color: #4caf50;
        }

        /* Content Area */
        .content {
            padding: 30px;
            flex: 1;
        }

        /* Sidebar Toggle States */
        .sidebar.toggled {
            margin-left: -260px;
        }

        #page-content-wrapper.toggled {
            margin-left: 0;
            width: 100%;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -260px;
            }
            
            .sidebar.show {
                margin-left: 0;
            }
            
            #page-content-wrapper {
                margin-left: 0;
                width: 100%;
            }
            
            .content {
                padding: 20px 15px;
            }

            .navbar {
                padding: 12px 16px;
            }

            .sidebar-heading h4 {
                font-size: 1.1rem;
            }

            .nav-link {
                padding: 12px 16px;
                font-size: 14px;
            }
        }

        /* Overlay for mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1040;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.show {
            display: block;
        }

        /* Card Styles */
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }

        .card-header {
            background: linear-gradient(135deg, #66bb6a 0%, #4caf50 100%);
            color: white;
            border-radius: 16px 16px 0 0 !important;
            padding: 18px 24px;
            border: none;
        }

        .card-header h6 {
            margin: 0;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #66bb6a 0%, #4caf50 100%);
            border: none;
            border-radius: 10px;
            padding: 10px 24px;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }

        .table th {
            background-color: #e8f5e9;
            font-weight: 600;
            color: #2e7d32;
            border-bottom: 2px solid #4caf50;
        }

        /* Scroll to Top Button */
        .scroll-to-top {
            position: fixed;
            right: 20px;
            bottom: 20px;
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #66bb6a 0%, #4caf50 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.4);
            transition: all 0.3s ease;
            opacity: 0;
            visibility: hidden;
        }

        .scroll-to-top.show {
            opacity: 1;
            visibility: visible;
        }

        .scroll-to-top:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 25px rgba(76, 175, 80, 0.5);
        }
    </style>
</head>
<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-heading">
            <h4>
                <i class="bi bi-cash-coin"></i>
                E-SPP
            </h4>
        </div>
       <div class="sidebar-menu">
    <?php if ($_SESSION['level'] == 'admin' || $_SESSION['level'] == 'petugas'): ?>
    <a href="dashboard.php" 
       class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
    </a>
    <?php endif; ?>

    <?php if ($hak_akses == 'siswa'): ?>
    <a href="dashboard_siswa.php" 
       class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard_siswa.php' ? 'active' : ''; ?>">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
    </a>
    <?php endif; ?>

    <?php if ($hak_akses == 'admin'): ?>
    <a href="siswa.php" 
        class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'siswa.php' ? 'active' : ''; ?>">
        <i class="bi bi-people-fill"></i>
        <span>Data Siswa</span>
    </a>
    <?php endif; ?>

    <?php if ($hak_akses == 'admin'): ?>
    <a href="kelas.php" 
        class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'kelas.php' ? 'active' : ''; ?>">
        <i class="bi bi-building-fill"></i>
        <span>Data Kelas</span>
    </a>
    <?php endif; ?>

    <?php if ($hak_akses == 'admin'): ?>
    <a href="spp.php" 
        class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'spp.php' ? 'active' : ''; ?>">
        <i class="bi bi-receipt"></i>
        <span>Data SPP</span>
    </a>
    <?php endif; ?>

    <?php if ($hak_akses == 'admin'): ?>
<a href="petugas.php" 
   class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'petugas.php' ? 'active' : ''; ?>">
    <i class="bi bi-person-badge-fill"></i>
    <span>Data Petugas</span>
</a>
<?php endif; ?>

<?php if ($_SESSION['level'] == 'admin' || $_SESSION['level'] == 'petugas'): ?>
    <a href="pembayaran.php" 
       class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'pembayaran.php' ? 'active' : ''; ?>">
        <i class="bi bi-cash-stack"></i>
        <span>Pembayaran SPP</span>
    </a>
<?php endif; ?>

<?php if ($_SESSION['level'] == 'siswa'): ?>
    <a href="history_pembayaran.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'history_pembayaran.php' ? 'active' : ''; ?>">
        <i class="bi bi-clock-history"></i>
        <span>History Pembayaran</span>
    </a>
<?php endif; ?>

<?php if ($_SESSION['level'] == 'admin' || $_SESSION['level'] == 'petugas'): ?>
    <a href="history.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'history.php' ? 'active' : ''; ?>">
                <i class="bi bi-clock-history"></i>
                <span>History Pembayaran</span>
    </a>
    <?php endif; ?>

 <?php if ($hak_akses == 'admin'): ?>
    <a href="laporan.php" 
       class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : ''; ?>">
        <i class="bi bi-bar-chart-fill"></i>
        <span>Laporan</span>
    </a>
    <?php endif; ?>

    <a href="javascript:void(0)" class="nav-link" onclick="swalLogout()">
        <i class="bi bi-box-arrow-right"></i>
        <span>Logout</span>
    </a>
</div>
    </div>

    <!-- Page Content -->
    <div id="page-content-wrapper">
        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white">
            <div class="container-fluid">
                <button class="btn" id="menu-toggle">
                    <i class="bi bi-list"></i>
                </button>
                <div class="navbar-nav ms-auto">
                    <span class="navbar-text">
                        <?php 
                        $nama_user = "";

                        if (isset($_SESSION['nama_petugas'])) {
                            $nama_user = $_SESSION['nama_petugas']; 
                        } elseif (isset($_SESSION['nama_siswa'])) {
                            $nama_user = $_SESSION['nama_siswa'];
                        }
                        ?>
                        <i class="bi bi-person-circle"></i>
                        Welcome, <?= htmlspecialchars($nama_user); ?>
                        <?php if ($hak_akses == 'admin'): ?>
                            <span class="badge bg-success ms-2">Admin</span>
                        <?php elseif ($hak_akses == 'petugas'): ?>
                            <span class="badge bg-primary ms-2">Petugas</span>
                        <?php else: ?>
                            <span class="badge bg-warning ms-2">Siswa</span>
                        <?php endif; ?>


                    </span>
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="content">

        <script src="assets/js/sweetalert2.all.min.js"></script>
        <script>
function swalLogout() {
    Swal.fire({
        title: 'Konfirmasi Logout',
        text: "Apakah Anda yakin ingin logout?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Logout!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'logout.php';
        }
    })
}
</script>