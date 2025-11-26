</div>
        <!-- End of Content -->
    </div>
    <!-- End of Page Content Wrapper -->

    <!-- Logout Modal -->
    <div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);">
                <div class="modal-header" style="background: linear-gradient(135deg, #66bb6a 0%, #4caf50 100%); color: white; border-radius: 16px 16px 0 0; border: none; padding: 20px 24px;">
                    <h5 class="modal-title" id="logoutModalLabel" style="font-weight: 600; display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-exclamation-circle" style="font-size: 1.5rem;"></i>
                        Konfirmasi Logout
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="padding: 30px 24px; text-align: center;">
                    <i class="bi bi-question-circle" style="font-size: 4rem; color: #4caf50; margin-bottom: 20px;"></i>
                    <p style="font-size: 1.1rem; color: #333; margin: 0;">Apakah Anda yakin ingin keluar dari sistem?</p>
                </div>
                <div class="modal-footer" style="border: none; padding: 15px 24px 24px; gap: 10px; justify-content: center;">
                    <button type="button" class="btn" data-bs-dismiss="modal" style="background: #e0e0e0; color: #666; border: none; border-radius: 10px; padding: 10px 24px; font-weight: 500; transition: all 0.3s ease;">
                        <i class="bi bi-x-circle me-1"></i> Batal
                    </button>
                    <a href="logout.php" class="btn" style="background: linear-gradient(135deg, #ef5350 0%, #e53935 100%); color: white; border: none; border-radius: 10px; padding: 10px 24px; font-weight: 500; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(239, 83, 80, 0.3); text-decoration: none;">
                        <i class="bi bi-box-arrow-right me-1"></i> Ya, Logout
                    </a>
                     </div> <!-- END modal-footer -->
    </div> <!-- END modal-content -->
</div> <!-- END modal-dialog -->
</div> <!-- END modal -->

        <!-- Scroll to Top Button -->
        <a class="scroll-to-top" href="#page-top" id="scrollTop">
            <i class="bi bi-arrow-up"></i>
        </a>

<!-- Footer -->
<footer style="background: #ffffff; padding: 20px 0; margin-top: 40px; 
    box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.05); border-top: 3px solid #4caf50;">
    <div class="container">
        <div class="text-center" style="color: #666; font-size: 14px; font-weight: 500;">
            <p style="margin: 0; display: flex; align-items: center; justify-content: center; gap: 8px;">
                <i class="bi bi-c-circle" style="color: #4caf50;"></i>
                Copyright E-SPP <?= date('Y') ?>
                <span style="color: #4caf50; margin: 0 5px;">•</span>
                All Rights Reserved
            </p>
        </div>
    </div>
</footer>
</div>

    <!-- jQuery -->
    <script src="assets/js/jquery-3.7.0.min.js"></script>
    
    <!-- Bootstrap Bundle -->
    <script src="assets/js/bootstrap.bundle.min.js"></script>

    <!-- DataTables -->
    <script src="assets/js/jquery.dataTables.min.js"></script>
    <script src="assets/js/dataTables.bootstrap5.min.js"></script>

    <!-- Custom JavaScript -->
    <script>
        // Menu Toggle Functionality
        document.getElementById('menu-toggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const pageContent = document.getElementById('page-content-wrapper');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (window.innerWidth <= 768) {
                // Mobile: Toggle sidebar and overlay
                sidebar.classList.toggle('show');
                overlay.classList.toggle('show');
            } else {
                // Desktop: Toggle sidebar collapse
                sidebar.classList.toggle('toggled');
                pageContent.classList.toggle('toggled');
            }
        });

        // Close sidebar when clicking overlay (mobile)
        document.getElementById('sidebarOverlay').addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('show');
            this.classList.remove('show');
        });

        // Close sidebar when clicking a link on mobile
        if (window.innerWidth <= 768) {
            document.querySelectorAll('.sidebar .nav-link').forEach(link => {
                link.addEventListener('click', function() {
                    document.getElementById('sidebar').classList.remove('show');
                    document.getElementById('sidebarOverlay').classList.remove('show');
                });
            });
        }

        // Scroll to Top Button
        const scrollTopBtn = document.getElementById('scrollTop');
        
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                scrollTopBtn.classList.add('show');
            } else {
                scrollTopBtn.classList.remove('show');
            }
        });

        scrollTopBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // DataTables Initialization
        $(document).ready(function() {
            if ($.fn.DataTable) {
                $('.dataTable').DataTable({
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json'
                    },
                    pageLength: 10,
                    responsive: true
                });
            }
        });

        // Handle window resize
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                if (window.innerWidth > 768) {
                    document.getElementById('sidebar').classList.remove('show');
                    document.getElementById('sidebarOverlay').classList.remove('show');
                }
            }, 250);
        });
    </script>
</body>
</html>