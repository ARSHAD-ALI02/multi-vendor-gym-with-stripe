<?php
/**
 * Super Admin analytics: KPIs + Chart.js visuals (revenue, signups, vendor mix).
 */
require_once dirname(__DIR__) . '/db_connection.php';
require_once dirname(__DIR__) . '/includes/auth.php';

require_role('super_admin');

$title = 'Super Admin — Analytics';
$dbErr = null;

try {
    $pdo = get_pdo();

    $kpis = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM vendors) AS vendors_total,
            (SELECT COUNT(*) FROM vendors WHERE approval_status = 'pending') AS vendors_pending,
            (SELECT COUNT(*) FROM vendors WHERE approval_status = 'approved') AS vendors_approved,
            (SELECT COUNT(*) FROM gyms g INNER JOIN vendors v ON v.id = g.vendor_id WHERE v.approval_status = 'approved') AS gyms_live,
            (SELECT COUNT(*) FROM members) AS members_total,
            (SELECT COALESCE(SUM(amount_paid),0) FROM members) AS revenue_total
    ")->fetch();

    $revenueByGym = $pdo->query("
        SELECT g.name AS gym_name, COALESCE(SUM(m.amount_paid),0) AS revenue
        FROM gyms g
        INNER JOIN vendors v ON v.id = g.vendor_id AND v.approval_status = 'approved'
        LEFT JOIN members m ON m.gym_id = g.id
        GROUP BY g.id, g.name
        ORDER BY revenue DESC
        LIMIT 12
    ")->fetchAll();

    $signupsByMonth = $pdo->query("
        SELECT DATE_FORMAT(joined_at, '%Y-%m') AS ym, COUNT(*) AS c
        FROM members
        WHERE joined_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH)
        GROUP BY ym
        ORDER BY ym ASC
    ")->fetchAll();

    $vendorMix = $pdo->query("
        SELECT approval_status, COUNT(*) AS c
        FROM vendors
        GROUP BY approval_status
    ")->fetchAll();
} catch (Exception $e) {
    $kpis = ['vendors_total' => 0, 'vendors_pending' => 0, 'vendors_approved' => 0, 'gyms_live' => 0, 'members_total' => 0, 'revenue_total' => 0];
    $revenueByGym = [];
    $signupsByMonth = [];
    $vendorMix = [];
    $dbErr = $e->getMessage();
}

$labelsGym = array_column($revenueByGym, 'gym_name');
$dataGym = array_map(function ($r) { return (float)$r['revenue']; }, $revenueByGym);

$labelsMonth = array_column($signupsByMonth, 'ym');
$dataMonth = array_map(function ($r) { return (int)$r['c']; }, $signupsByMonth);

$mixLabels = [];
$mixData = [];
foreach ($vendorMix as $row) {
    $mixLabels[] = $row['approval_status'];
    $mixData[] = (int)$row['c'];
}

$panel_root = '..';
?><!DOCTYPE html>
<html lang="en">
<head>
<?php require dirname(__DIR__) . '/includes/panel_head.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="panel-app">
<?php require __DIR__ . '/admin_nav.php'; ?>

<div class="container py-4">
    <h1 class="h3 mb-4">Platform overview</h1>
    <?php if (!empty($dbErr)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($dbErr, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Total vendors</div>
                <div class="fs-4"><?php echo (int)$kpis['vendors_total']; ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card shadow-sm h-100 border-warning"><div class="card-body">
                <div class="text-muted small">Pending approval</div>
                <div class="fs-4 text-warning"><?php echo (int)$kpis['vendors_pending']; ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Approved vendors</div>
                <div class="fs-4"><?php echo (int)$kpis['vendors_approved']; ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Live gyms</div>
                <div class="fs-4"><?php echo (int)$kpis['gyms_live']; ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Members</div>
                <div class="fs-4"><?php echo (int)$kpis['members_total']; ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card shadow-sm h-100 border-success"><div class="card-body">
                <div class="text-muted small">Total revenue</div>
                <div class="fs-4 text-success"><?php echo number_format((float)$kpis['revenue_total'], 2); ?></div>
                <div class="small text-muted mt-1">From Stripe-paid member totals</div>
            </div></div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header">Revenue by gym (Stripe member totals)</div>
                <div class="card-body"><canvas id="chartRevenue" height="220"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header">New member sign-ups by month</div>
                <div class="card-body"><canvas id="chartSignups" height="220"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header">Vendor approval mix</div>
                <div class="card-body"><canvas id="chartMix" height="220"></canvas></div>
            </div>
        </div>
    </div>
</div>

<script>
const gymLabels = <?php echo json_encode($labelsGym) ?: '[]'; ?>;
const gymData = <?php echo json_encode($dataGym) ?: '[]'; ?>;
const monthLabels = <?php echo json_encode($labelsMonth) ?: '[]'; ?>;
const monthData = <?php echo json_encode($dataMonth) ?: '[]'; ?>;
const mixLabels = <?php echo json_encode($mixLabels) ?: '[]'; ?>;
const mixData = <?php echo json_encode($mixData) ?: '[]'; ?>;

const mint = 'rgba(69, 255, 202, 0.75)';
const mintFill = 'rgba(69, 255, 202, 0.2)';
const gridColor = 'rgba(69, 255, 202, 0.08)';

Chart.defaults.color = 'rgba(255,255,255,0.65)';
Chart.defaults.borderColor = gridColor;

new Chart(document.getElementById('chartRevenue'), {
  type: 'bar',
  data: {
    labels: gymLabels.length ? gymLabels : ['No data'],
    datasets: [{ label: 'Revenue', data: gymLabels.length ? gymData : [0], backgroundColor: mint, borderColor: '#45ffca', borderWidth: 1 }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { ticks: { color: 'rgba(255,255,255,0.5)' }, grid: { color: gridColor } },
      y: { ticks: { color: 'rgba(255,255,255,0.5)' }, grid: { color: gridColor } }
    }
  }
});

new Chart(document.getElementById('chartSignups'), {
  type: 'line',
  data: {
    labels: monthLabels.length ? monthLabels : ['No data'],
    datasets: [{ label: 'Members', data: monthLabels.length ? monthData : [0], borderColor: '#45ffca', backgroundColor: mintFill, tension: 0.25, fill: true }]
  },
  options: {
    responsive: true,
    plugins: { legend: { labels: { color: 'rgba(255,255,255,0.7)' } } },
    scales: {
      x: { ticks: { color: 'rgba(255,255,255,0.5)' }, grid: { color: gridColor } },
      y: { ticks: { color: 'rgba(255,255,255,0.5)' }, grid: { color: gridColor } }
    }
  }
});

new Chart(document.getElementById('chartMix'), {
  type: 'doughnut',
  data: {
    labels: mixLabels.length ? mixLabels : ['none'],
    datasets: [{ data: mixLabels.length ? mixData : [1], backgroundColor: ['rgba(69,255,202,0.85)','rgba(232,211,90,0.9)','rgba(255,107,107,0.85)'], borderWidth: 0 }]
  },
  options: { responsive: true, plugins: { legend: { labels: { color: 'rgba(255,255,255,0.75)' } } } }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
