<?php
declare(strict_types=1);
$gymId = (int)($_SESSION['gym_id'] ?? 0);
?>
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Multi<span style="color:var(--main-color);">Vendor</span> <small class="fw-normal" style="font-size:0.55em;letter-spacing:3px;color:rgba(255,255,255,0.45);">GYM PANEL</small></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#vNav" aria-controls="vNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="vNav">
            <ul class="navbar-nav me-auto gap-1">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="trainers.php">Trainers</a></li>
                <li class="nav-item"><a class="nav-link" href="plans.php">Plans</a></li>
                <li class="nav-item"><a class="nav-link" href="members.php">Members</a></li>
            </ul>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($gymId > 0): ?>
                    <a class="btn btn-outline-main btn-sm" style="border:2px solid var(--main-color);color:var(--main-color);font-weight:700;text-transform:uppercase;font-size:0.75rem;" href="../gym_profile.php?gym_id=<?php echo $gymId; ?>" target="_blank" rel="noopener">Public profile</a>
                <?php endif; ?>
                <a class="btn btn-outline-danger btn-sm" href="../logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>
