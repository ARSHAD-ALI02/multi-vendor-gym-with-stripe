<?php
declare(strict_types=1);
?>
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Multi<span style="color:var(--main-color);">Vendor</span> <small class="fw-normal" style="font-size:0.55em;letter-spacing:3px;color:rgba(255,255,255,0.45);">ADMIN</small></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" aria-controls="adminNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Analytics</a></li>
                <li class="nav-item"><a class="nav-link" href="vendors.php">Vendors</a></li>
                <li class="nav-item"><a class="nav-link" href="trainers.php">Trainers</a></li>
                <li class="nav-item"><a class="nav-link" href="plans.php">Plans</a></li>
                <li class="nav-item"><a class="nav-link" href="members.php">Members</a></li>
                <li class="nav-item"><a class="nav-link" href="../index.php" target="_blank" rel="noopener">Public site</a></li>
                <li class="nav-item ms-lg-2"><a class="btn btn-outline-danger btn-sm" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
