<?php
/**
 * Unified login portal: Member, Vendor, or Super Admin (validated by selected role).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Login — Multi-Vendor Gyms';
$active_nav = 'login';
$link_prefix = '';

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="row justify-content-center align-items-center g-5">
            <div class="col-sm-10 col-md-8 col-lg-6">
                <div class="auth-card">
                    <ul class="nav auth-tabs border-bottom border-0 mb-3" id="authTabs" role="tablist">
                        <li class="nav-item flex-fill text-center" role="presentation">
                            <button class="nav-link w-100 active" id="tab-member" data-bs-toggle="tab" data-bs-target="#pane-member" type="button" role="tab">Member</button>
                        </li>
                        <li class="nav-item flex-fill text-center" role="presentation">
                            <button class="nav-link w-100" id="tab-vendor" data-bs-toggle="tab" data-bs-target="#pane-vendor" type="button" role="tab">Vendor</button>
                        </li>
                        <li class="nav-item flex-fill text-center" role="presentation">
                            <button class="nav-link w-100" id="tab-admin" data-bs-toggle="tab" data-bs-target="#pane-admin" type="button" role="tab">Super Admin</button>
                        </li>
                    </ul>

                    <?php if ($flash !== ''): ?>
                        <div class="alert alert-warning small"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>

                    <div class="tab-content">
                        <div class="tab-pane fade show active auth-body" id="pane-member" role="tabpanel">
                            <h3 class="mb-3">Member <span style="color:var(--main-color);">Login</span></h3>
                            <form action="process_login.php" method="post" autocomplete="on">
                                <input type="hidden" name="login_as" value="member">
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Password</label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                                <button type="submit" class="btn-main w-100">Sign in</button>
                            </form>
                            <p class="text-center mt-3 small" style="color:rgba(255,255,255,0.45);">
                                New member? Browse <a href="index.php#gyms" style="color:var(--main-color);">gyms</a> and register from a plan.
                            </p>
                        </div>

                        <div class="tab-pane fade auth-body" id="pane-vendor" role="tabpanel">
                            <h3 class="mb-3">Vendor <span style="color:var(--main-color);">Login</span></h3>
                            <form action="process_login.php" method="post">
                                <input type="hidden" name="login_as" value="vendor">
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Password</label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                                <button type="submit" class="btn-main w-100">Sign in</button>
                            </form>
                            <p class="text-center mt-3 small">
                                <a href="vendor_register.php" style="color:var(--main-color);">Create a vendor account</a>
                            </p>
                        </div>

                        <div class="tab-pane fade auth-body" id="pane-admin" role="tabpanel">
                            <h3 class="mb-3">Super Admin</h3>
                            <form action="process_login.php" method="post">
                                <input type="hidden" name="login_as" value="super_admin">
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Password</label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                                <button type="submit" class="btn-main w-100">Sign in</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
