<?php
/**
 * Vendor (gym owner) registration: creates pending vendor + gym listing.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Vendor Registration';
$active_nav = 'login';
$link_prefix = '';

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

require __DIR__ . '/header.php';
?>

<section class="auth-section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="auth-card">
                    <h2 class="mb-2">List your <span style="color:var(--main-color);">gym</span></h2>
                    <p class="small mb-4" style="color:rgba(255,255,255,0.5);">Submit your details. A Super Admin must approve your account before the gym appears on the public directory.</p>

                    <?php if ($flash !== ''): ?>
                        <div class="alert alert-info"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>

                    <form action="process_vendor_register.php" method="post" enctype="multipart/form-data" class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Your full name</label>
                            <input type="text" name="full_name" class="form-control" required maxlength="150">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Business email</label>
                            <input type="email" name="email" class="form-control" required maxlength="255">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" maxlength="40">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Gym name</label>
                            <input type="text" name="gym_name" class="form-control" required maxlength="200">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Tagline (optional)</label>
                            <input type="text" name="tagline" class="form-control" maxlength="255">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control" maxlength="255">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Gym phone (optional)</label>
                            <input type="text" name="gym_phone" class="form-control" maxlength="40">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Number of trainers</label>
                            <input type="number" name="number_of_trainers" class="form-control" min="0" value="0">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Gym cover image</label>
                            <input type="file" name="gym_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                            <div class="form-text" style="color:rgba(255,255,255,0.45);">Choose a file (JPG, PNG, WebP, GIF — max 2MB), or use a link below.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Or cover image URL (optional)</label>
                            <input type="url" name="image_url" class="form-control" maxlength="500" placeholder="https://...">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn-main">Submit for approval</button>
                            <a href="login.php" class="btn btn-link text-secondary ms-2">Back to login</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
