<?php
/**
 * Public gym profile: trainers + membership plans for ?gym_id=
 */
declare(strict_types=1);

require_once __DIR__ . '/db_connection.php';

$gymId = isset($_GET['gym_id']) ? (int)$_GET['gym_id'] : 0;
$gym = null;
$trainers = [];
$plans = [];

if ($gymId > 0) {
    try {
        $pdo = get_pdo();
        $stmt = $pdo->prepare("
            SELECT g.*, v.approval_status
            FROM gyms g
            INNER JOIN vendors v ON v.id = g.vendor_id
            WHERE g.id = ? AND v.approval_status = 'approved' AND g.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$gymId]);
        $gym = $stmt->fetch();

        if ($gym) {
            $t = $pdo->prepare('SELECT * FROM trainers WHERE gym_id = ? ORDER BY full_name');
            $t->execute([$gymId]);
            $trainers = $t->fetchAll();

            $p = $pdo->prepare("SELECT * FROM membership_plans WHERE gym_id = ? AND is_active = 1 ORDER BY price ASC");
            $p->execute([$gymId]);
            $plans = $p->fetchAll();
        }
    } catch (Throwable $e) {
        $gym = null;
    }
}

$page_title = $gym ? htmlspecialchars($gym['name'], ENT_QUOTES, 'UTF-8') . ' — Gym Profile' : 'Gym Not Found';
$active_nav = 'home';
$link_prefix = '';

require __DIR__ . '/header.php';
?>

<section class="page-hero" data-text="GYM">
    <div class="container text-center">
        <?php if (!$gym): ?>
            <h1 class="section-title mt-5">Gym <span>not found</span></h1>
            <p class="mt-3"><a href="index.php" class="btn-main">Back to directory</a></p>
        <?php else: ?>
            <p class="section-label">Gym profile</p>
            <h1 class="section-title mt-2"><?php echo htmlspecialchars($gym['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <?php if (!empty($gym['tagline'])): ?>
                <p class="mt-2" style="color:rgba(255,255,255,0.55);"><?php echo htmlspecialchars($gym['tagline'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php if ($gym): ?>
<section class="about-section">
    <div class="container">
        <div class="row g-5 align-items-start">
            <div class="col-lg-5">
                <?php
                $heroImg = trim((string)($gym['image_url'] ?? ''));
                if ($heroImg === '') {
                    $heroImg = img_resolve('', 'about.jpg') ?? img_href('', 'about.jpg');
                }
                $heroFallback = htmlspecialchars(img_href('', 'about.jpg'), ENT_QUOTES, 'UTF-8');
                ?>
                <img src="<?php echo htmlspecialchars($heroImg, ENT_QUOTES, 'UTF-8'); ?>" class="img-fluid rounded-4" alt="" onerror="this.onerror=null;this.src='<?php echo $heroFallback; ?>'">
            </div>
            <div class="col-lg-7 about-text">
                <h2 class="section-title mb-3">About <span>this gym</span></h2>
                <p style="color:rgba(255,255,255,0.6);white-space:pre-wrap;"><?php echo htmlspecialchars((string)$gym['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                <ul class="list-unstyled mt-3" style="color:rgba(255,255,255,0.65);">
                    <?php if (!empty($gym['address'])): ?><li><i class="bi bi-geo-alt me-2 text-success"></i><?php echo htmlspecialchars($gym['address'], ENT_QUOTES, 'UTF-8'); ?></li><?php endif; ?>
                    <?php if (!empty($gym['city'])): ?><li><i class="bi bi-building me-2 text-success"></i><?php echo htmlspecialchars($gym['city'], ENT_QUOTES, 'UTF-8'); ?></li><?php endif; ?>
                    <?php if (!empty($gym['phone'])): ?><li><i class="bi bi-telephone me-2 text-success"></i><?php echo htmlspecialchars($gym['phone'], ENT_QUOTES, 'UTF-8'); ?></li><?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="trainers-section">
    <div class="container">
        <div class="text-center mb-5">
            <p class="section-label">Coaching team</p>
            <h2 class="section-title">Trainers</h2>
        </div>
        <?php if (empty($trainers)): ?>
            <p class="text-center" style="color:rgba(255,255,255,0.5);">This gym has not published trainers yet.</p>
        <?php else: ?>
            <div class="row g-4 justify-content-center">
                <?php foreach ($trainers as $tr): ?>
                    <div class="col-sm-6 col-lg-4">
                        <div class="trainer-card h-100">
                            <?php $ph = trim((string)($tr['photo_url'] ?? '')); ?>
                            <?php if ($ph !== ''): ?>
                                <img src="<?php echo htmlspecialchars($ph, ENT_QUOTES, 'UTF-8'); ?>" alt="" onerror="this.style.display='none'">
                            <?php else: ?>
                                <div class="bg-secondary d-flex align-items-center justify-content-center" style="height:220px;"><i class="bi bi-person-badge display-4 text-dark"></i></div>
                            <?php endif; ?>
                            <div class="trainer-info">
                                <h4><?php echo htmlspecialchars($tr['full_name'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                <?php if (!empty($tr['specialty'])): ?><p class="role"><?php echo htmlspecialchars($tr['specialty'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
                                <?php if (!empty($tr['bio'])): ?><p class="small" style="color:rgba(255,255,255,0.45);"><?php echo htmlspecialchars($tr['bio'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="services-section">
    <div class="container">
        <div class="text-center mb-5">
            <p class="section-label">Membership</p>
            <h2 class="section-title">Plans <span>&amp; pricing</span></h2>
        </div>
        <?php if (empty($plans)): ?>
            <p class="text-center" style="color:rgba(255,255,255,0.5);">No active plans yet. Check back soon.</p>
        <?php else: ?>
            <div class="row g-4 justify-content-center">
                <?php foreach ($plans as $pl): ?>
                    <div class="col-md-4">
                        <div class="service-card p-4 h-100 text-center d-flex flex-column">
                            <h4><?php echo htmlspecialchars($pl['name'], ENT_QUOTES, 'UTF-8'); ?></h4>
                            <p class="display-6 text-success mb-0"><?php echo number_format((float)$pl['price'], 2); ?></p>
                            <p class="small plan-duration mb-3"><?php echo (int)$pl['duration_months']; ?> month(s)</p>
                            <p class="small flex-grow-1" style="color:rgba(255,255,255,0.55);"><?php echo htmlspecialchars((string)$pl['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <a class="btn-main mt-3" href="member_register.php?gym_id=<?php echo (int)$gym['id']; ?>&plan_id=<?php echo (int)$pl['id']; ?>">Join this plan</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
