<?php
/**
 * Home: lists all approved, active gyms (multi-tenant directory).
 */
declare(strict_types=1);

require_once __DIR__ . '/db_connection.php';

$page_title = 'Browse Gyms — Multi-Vendor Gym Platform';
$active_nav = 'home';
$link_prefix = '';
$dbError = null;

try {
    $pdo = get_pdo();
    $gymStmt = $pdo->query("
        SELECT g.id, g.name, g.tagline, g.city, g.image_url, g.description
        FROM gyms g
        INNER JOIN vendors v ON v.id = g.vendor_id
        WHERE v.approval_status = 'approved' AND g.is_active = 1
        ORDER BY g.name ASC
    ");
    $gyms = $gymStmt->fetchAll();
} catch (Throwable $e) {
    $gyms = [];
    $dbError = 'Unable to load gyms. Import database.sql and check db_connection.php settings.';
}

require __DIR__ . '/header.php';

$gymCardFallback = img_resolve('', 'about.jpg')
    ?? img_resolve('', 'image1.jpg')
    ?? img_resolve('', 'gym-default.jpg');
?>

<section class="hero" id="home">
    <div class="container">
        <div class="row align-items-center min-vh-100">
            <div class="col-lg-6 order-2 order-lg-1 py-5">
                <p class="hero-eyebrow fade-up">Multi-Vendor Gym Network</p>
                <h1 class="hero-title fade-up delay-1">
                    Find Your<br>
                    <span>Perfect</span>
                    Gym
                </h1>
                <p class="hero-sub mt-4 mb-5 fade-up delay-2">
                    Explore independent gyms on one platform. View trainers, membership plans, and register at the location that fits you.
                </p>
                <div class="d-flex flex-wrap gap-3 fade-up delay-3">
                    <a href="#gyms" class="btn-main">Browse Gyms</a>
                    <a href="vendor_register.php" class="btn-outline-main">List Your Gym</a>
                </div>
            </div>
            <div class="col-lg-6 order-1 order-lg-2 text-center">
                <div class="hero-img-wrap fade-up delay-2">
                    <?php
                    $heroSrc = img_resolve('', 'heroImage.png')
                        ?? img_resolve('', 'hero.jpg')
                        ?? img_resolve('', 'hero.webp');
                    ?>
                    <?php if ($heroSrc !== null): ?>
                        <img src="<?php echo htmlspecialchars($heroSrc, ENT_QUOTES, 'UTF-8'); ?>" alt="Fitness">
                    <?php else: ?>
                        <div class="rounded-4 bg-dark p-5 text-secondary">Add <code class="text-secondary">images/heroImage.png</code> (or hero.jpg) for hero artwork</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="services-section" id="gyms">
    <div class="container">
        <div class="text-center mb-5">
            <p class="section-label">Directory</p>
            <h2 class="section-title">Registered <span>Gyms</span></h2>
            <?php if (!empty($dbError)): ?>
                <p class="text-warning mt-2"><?php echo htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        </div>

        <?php if (empty($gyms)): ?>
            <div class="alert alert-secondary border-0 bg-opacity-25 text-center">
                No approved gyms yet. Vendors can <a href="vendor_register.php">sign up</a>; the Super Admin must approve each listing before it appears here.
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($gyms as $g): ?>
                    <div class="col-sm-6 col-lg-4">
                        <div class="service-card h-100 d-flex flex-column">
                            <?php
                            $img = trim((string)($g['image_url'] ?? ''));
                            if ($img === '') {
                                $img = $gymCardFallback ?? img_href('', 'about.jpg');
                            }
                            $cardFallbackJs = htmlspecialchars($gymCardFallback ?? img_href('', 'about.jpg'), ENT_QUOTES, 'UTF-8');
                            ?>
                            <img src="<?php echo htmlspecialchars($img, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="w-100" style="height:200px;object-fit:cover;" onerror="this.onerror=null;this.src='<?php echo $cardFallbackJs; ?>'">
                            <div class="service-card-body flex-grow-1 d-flex flex-column">
                                <h4><?php echo htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                <?php if (!empty($g['tagline'])): ?>
                                    <p class="small text-muted mb-2"><?php echo htmlspecialchars($g['tagline'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($g['city'])): ?>
                                    <p class="mb-2"><i class="bi bi-geo-alt text-success"></i> <?php echo htmlspecialchars($g['city'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endif; ?>
                                <p class="flex-grow-1 small" style="color:rgba(255,255,255,0.55);">
                                    <?php
                                    $desc = (string)($g['description'] ?? '');
                                    if (strlen($desc) > 120) {
                                        $desc = substr($desc, 0, 120) . '…';
                                    }
                                    echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
                                    ?>
                                </p>
                                <a class="btn-outline-main mt-2 align-self-start" href="gym_profile.php?gym_id=<?php echo (int)$g['id']; ?>">View gym</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="contact-section" id="contact">
    <div class="container">
        <div class="text-center mb-5">
            <p class="section-label">Get In Touch</p>
            <h2 class="section-title">Platform <span>Contact</span></h2>
        </div>
        <div class="row g-5 align-items-start justify-content-center">
            <div class="col-lg-8">
                <div class="contact-form-wrap">
                    <p class="mb-4" style="color:rgba(255,255,255,0.55);">For demo purposes this form is front-end only. Reach your gym directly from its profile page.</p>
                    <form action="#" method="post" onsubmit="return false;">
                        <div class="mb-4">
                            <label class="form-label">Your Name</label>
                            <input type="text" class="form-control" name="name" placeholder="Name" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" placeholder="you@example.com" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" name="message" rows="4" placeholder="Message" required></textarea>
                        </div>
                        <button type="submit" class="btn-main w-100">Send (demo)</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
