<?php
/**
 * Reusable footer. Expects $link_prefix if included from subfolder (same as header).
 */
declare(strict_types=1);
if (!isset($link_prefix)) {
    $link_prefix = '';
}
?>
<footer class="footer mt-auto">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <p class="footer-brand mb-3">Multi<span>Vendor</span> Gyms</p>
                <p class="footer-text mb-4">Browse gyms, compare trainers and membership plans, and join the facility that fits your goals.</p>
                <div class="d-flex gap-2">
                    <a href="#" class="social-btn" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="social-btn" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="social-btn" aria-label="X"><i class="bi bi-twitter-x"></i></a>
                </div>
            </div>
            <div class="col-sm-6 col-lg-2">
                <h5>Navigate</h5>
                <a href="<?php echo htmlspecialchars($link_prefix . 'index.php', ENT_QUOTES, 'UTF-8'); ?>" class="footer-link">Home</a>
                <a href="<?php echo htmlspecialchars($link_prefix . 'services.php', ENT_QUOTES, 'UTF-8'); ?>" class="footer-link">Services</a>
                <a href="<?php echo htmlspecialchars($link_prefix . 'about_us.php', ENT_QUOTES, 'UTF-8'); ?>" class="footer-link">About Us</a>
                <a href="<?php echo htmlspecialchars($link_prefix . 'vendor_register.php', ENT_QUOTES, 'UTF-8'); ?>" class="footer-link">Become a Vendor</a>
                <a href="<?php echo htmlspecialchars($link_prefix . 'index.php#contact', ENT_QUOTES, 'UTF-8'); ?>" class="footer-link">Contact</a>
            </div>
            <div class="col-sm-6 col-lg-3">
                <h5>For partners</h5>
                <p class="footer-text mb-1">Gym owners can register, get approved by the platform admin, and manage members and trainers.</p>
            </div>
            <div class="col-lg-3">
                <h5>Portal links</h5>
                <a href="<?php echo htmlspecialchars($link_prefix . 'login.php', ENT_QUOTES, 'UTF-8'); ?>" class="footer-link d-block">Member / Vendor / Admin Login</a>
            </div>
        </div>
        <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <p class="footer-text mb-0">&copy; <?php echo date('Y'); ?> University Project — Multi-Vendor Gym System.</p>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
