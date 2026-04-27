<?php
// includes/footer.php
$current_year = date('Y');
?>

        </main> <!-- End of .page-content -->

        <footer class="site-footer">
            <div class="site-footer__inner">
                <span class="site-footer__brand">🌿 SmartCrop</span>
                <span class="site-footer__divider" aria-hidden="true">·</span>
                <span class="site-footer__powered">Powered by AgTech Core</span>
                <span class="site-footer__divider" aria-hidden="true">·</span>
                <span class="site-footer__copy">
                    &copy; <?= $current_year ?> SmartCrop. All rights reserved.
                </span>
            </div>
        </footer>

    </div> <!-- End of .main-content -->
</div> <!-- End of .layout-container -->

<!-- Layout Scripts -->
<script src="<?= $base ?>assets/js/dashboard.js"></script>
<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebarNav');
    if (window.innerWidth > 1024) {
        sidebar.classList.toggle('collapsed');
    } else {
        sidebar.classList.toggle('active');
    }
}
</script>

</body>
</html>