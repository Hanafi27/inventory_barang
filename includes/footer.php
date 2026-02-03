            </div> <!-- .content -->
        </div> <!-- .main-content -->
    </div> <!-- .wrapper -->

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Sidebar toggle for mobile
        $(document).ready(function() {
            $('#sidebarCollapse').on('click', function() {
                $('.sidebar').toggleClass('active');
            });
            
            // Auto expand laporan submenu if current page is in laporan section
            const currentPath = window.location.pathname;
            if (currentPath.includes('/dashboard/monthly_report.php') || currentPath.includes('/dashboard/category_report.php')) {
                const laporanSubmenu = document.getElementById('laporanSubmenu');
                if (laporanSubmenu) {
                    laporanSubmenu.classList.add('show');
                }
            }
        });
    </script>
</body>
</html> 