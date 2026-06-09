<?php
declare(strict_types=1);

$page_title = 'Services — Multi-Vendor Gyms';
$active_nav = 'services';
$link_prefix = '';

require __DIR__ . '/header.php';

$serviceCards = [
    ['file' => 'image1.jpg', 'alt' => 'Physical Fitness', 'title' => 'Physical Fitness', 'text' => 'Conditioning, mobility, and general health programs tailored by each gym’s coaching staff.'],
    ['file' => 'image2.jpg', 'alt' => 'Strength', 'title' => 'Strength & hypertrophy', 'text' => 'Progressive lifting plans published by vendors for their members.'],
    ['file' => 'image3.jpg', 'alt' => 'Coaching', 'title' => 'Coached sessions', 'text' => 'Trainer profiles on each gym page highlight specialties and bios.'],
];
?>

<section class="page-hero" data-text="SERVICES">
    <div class="container text-center">
        <p class="section-label">What We Offer</p>
        <h1 class="section-title mt-2">Platform <span>Services</span></h1>
        <p class="mt-3" style="color:rgba(255,255,255,0.5);max-width:500px;margin:1rem auto 0;">
            Typical offerings you will find across partner gyms — each facility sets its own trainers, hours, and membership tiers.
        </p>
    </div>
</section>

<section class="services-section">
    <div class="container">
        <div class="row g-4">
            <?php foreach ($serviceCards as $svc): ?>
                <?php $src = img_resolve('', $svc['file']); ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="service-card h-100">
                        <?php if ($src !== null): ?>
                            <img src="<?php echo htmlspecialchars($src, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($svc['alt'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center bg-dark text-secondary small" style="min-height:200px;border-bottom:1px solid rgba(69,255,202,0.1);">
                                images/<?php echo htmlspecialchars($svc['file'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        <?php endif; ?>
                        <div class="service-card-body">
                            <h4><?php echo htmlspecialchars($svc['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                            <p><?php echo htmlspecialchars($svc['text'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5">
            <a href="index.php#gyms" class="btn-outline-main">Find a gym</a>
        </div>
    </div>
</section>

<section style="background:var(--bg-color);padding:6rem 0;">
    <div class="container">
        <div class="text-center mb-5">
            <p class="section-label">How pricing works</p>
            <h2 class="section-title">Real <span>plans</span> on every profile</h2>
            <p class="mx-auto" style="color:rgba(255,255,255,0.5);max-width:560px;">The numbers below are illustrative. Actual prices are created by each vendor in their dashboard and appear on their public gym page.</p>
        </div>
        <div class="row g-4 justify-content-center">
            <div class="col-md-4">
                <div class="service-card text-center p-4 h-100">
                    <p style="color:rgba(255,255,255,0.5);font-size:0.8rem;letter-spacing:3px;text-transform:uppercase;font-weight:700;">Example</p>
                    <h2 style="font-family:var(--font-display);font-size:3rem;letter-spacing:2px;color:var(--text-color);">Basic</h2>
                    <p class="small text-muted">Vendor-defined duration &amp; perks</p>
                    <a href="index.php#gyms" class="btn-outline-main d-block mt-3">Browse gyms</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="service-card text-center p-4 h-100" style="border-color:var(--main-color);">
                    <p style="color:var(--main-color);font-size:0.8rem;letter-spacing:3px;text-transform:uppercase;font-weight:700;">Popular</p>
                    <h2 style="font-family:var(--font-display);font-size:3rem;letter-spacing:2px;color:var(--main-color);">Plus</h2>
                    <p class="small text-muted">Includes coaching add-ons at many sites</p>
                    <a href="index.php#gyms" class="btn-main d-block mt-3">Browse gyms</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="service-card text-center p-4 h-100">
                    <p style="color:rgba(255,255,255,0.5);font-size:0.8rem;letter-spacing:3px;text-transform:uppercase;font-weight:700;">Elite</p>
                    <h2 style="font-family:var(--font-display);font-size:3rem;letter-spacing:2px;color:var(--text-color);">Pro</h2>
                    <p class="small text-muted">Longer commitments &amp; premium access</p>
                    <a href="index.php#gyms" class="btn-outline-main d-block mt-3">Browse gyms</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
