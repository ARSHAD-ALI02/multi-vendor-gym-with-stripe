<?php
declare(strict_types=1);

$page_title = 'About Us — Multi-Vendor Gyms';
$active_nav = 'about';
$link_prefix = '';

require __DIR__ . '/header.php';
?>

<section class="page-hero" data-text="ABOUT">
    <div class="container text-center">
        <p class="section-label">Our Story</p>
        <h1 class="section-title mt-2">About <span>Us</span></h1>
        <p class="mt-3" style="color:rgba(255,255,255,0.5);max-width:520px;margin:1rem auto 0;">
            This platform connects independent gyms with members. Each vendor runs their own tenant space — trainers, plans, and revenue — while you browse everything in one place.
        </p>
    </div>
</section>

<section class="about-section">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <div class="about-img-wrap">
                    <?php
                    $aboutSrc = img_resolve('', 'about.jpg') ?? img_resolve('', 'about.png');
                    ?>
                    <?php if ($aboutSrc !== null): ?>
                        <img src="<?php echo htmlspecialchars($aboutSrc, ENT_QUOTES, 'UTF-8'); ?>" alt="About" class="img-fluid">
                    <?php else: ?>
                        <div class="rounded-4 bg-dark p-5 text-center text-secondary">Add <code class="text-secondary">images/about.jpg</code></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-7 about-text">
                <p class="section-label">What Sets Us Apart</p>
                <h2 class="section-title mb-4">Built for <span>multi-vendor</span> fitness</h2>
                <p class="mb-4">Super Admins onboard gym owners safely. Vendors publish real trainers and membership tiers. Members pick a gym, choose a plan, and manage access from a single login experience.</p>
                <p class="mb-5">No storefront or product catalog — only gym operations, memberships, and transparent analytics for administrators.</p>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="feature-item">
                            <div class="feature-icon">🏋️</div>
                            <div>
                                <h6>Per-gym teams</h6>
                                <p>Trainer rosters stay scoped to each vendor.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="feature-item">
                            <div class="feature-icon">📊</div>
                            <div>
                                <h6>Admin analytics</h6>
                                <p>Charts for sign-ups, revenue, and approvals.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="feature-item">
                            <div class="feature-icon">🔐</div>
                            <div>
                                <h6>Secure auth</h6>
                                <p>Hashed passwords and prepared SQL statements.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="feature-item">
                            <div class="feature-icon">🤝</div>
                            <div>
                                <h6>Member self-serve</h6>
                                <p>Join flows start from each gym profile page.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-5">
                    <a href="vendor_register.php" class="btn-main me-3">Become a vendor</a>
                    <a href="services.php" class="btn-outline-main">View services</a>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="stats-bar">
    <div class="container">
        <div class="row text-center g-4">
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <h2>Multi</h2>
                    <p>Tenant</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <h2>PDO</h2>
                    <p>Secure DB</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <h2>3</h2>
                    <p>Roles</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <h2>Bootstrap 5</h2>
                    <p>UI</p>
                </div>
            </div>
        </div>
    </div>
</div>

<section style="background:var(--snd-bg-color);padding:6rem 0;text-align:center;">
    <div class="container">
        <p class="section-label">Ready to Start?</p>
        <h2 class="section-title mb-4">Your <span>journey</span> begins here</h2>
        <p style="color:rgba(255,255,255,0.5);max-width:480px;margin:0 auto 2.5rem;">
            Explore the gym directory, open a profile, and register for the plan that matches your schedule.
        </p>
        <a href="index.php#gyms" class="btn-main">Browse gyms</a>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
