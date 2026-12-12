<?php
$pageTitle = 'Dashboard';
$active = 'analytics';
require_once 'header.php';
markLateOrders($pdo);

$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
$lateCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status='late'")->fetchColumn();
$completeCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status='complete'")->fetchColumn();

// Revenue by payment method
$payRows = $pdo->query("SELECT payment_method, COALESCE(SUM(total),0) AS revenue, COUNT(*) AS cnt FROM orders WHERE status <> 'cancelled' GROUP BY payment_method")->fetchAll();

// Top bouquets
$topBouquets = $pdo->query("SELECT b.name, COALESCE(SUM(oi.quantity),0) AS qty, COALESCE(SUM(oi.quantity*oi.price),0) AS revenue
  FROM order_items oi JOIN bouquets b ON b.id=oi.bouquet_id JOIN orders o ON o.id=oi.order_id
  WHERE o.status <> 'cancelled' GROUP BY b.id, b.name ORDER BY qty DESC LIMIT 8")->fetchAll();

// Fulfillment distribution
$fulfillRows = $pdo->query("SELECT fulfillment_status, COUNT(*) AS cnt FROM orders GROUP BY fulfillment_status")->fetchAll();
$fulfillMap = [];
foreach ($fulfillRows as $r) { $fulfillMap[$r['fulfillment_status']] = (int)$r['cnt']; }

// Orders & revenue chart (same logic as before)
$chartStart = '2026-12-11';
$minSlots = 7;

$stmt = $pdo->prepare("SELECT DATE(created_at) AS d, COUNT(*) AS cnt, COALESCE(SUM(total),0) AS rev
  FROM orders
  WHERE status <> 'cancelled' AND created_at >= ?
  GROUP BY DATE(created_at) ORDER BY d ASC");
$stmt->execute([$chartStart . ' 00:00:00']);

$labels = [];
$counts = [];
$revs = [];
foreach ($stmt->fetchAll() as $r) {
  $labels[] = date('j M', strtotime($r['d']));
  $counts[] = (int)$r['cnt'];
  $revs[] = (float)$r['rev'];
}
while (count($labels) < $minSlots) {
  $labels[] = '';
  $counts[] = null;
  $revs[] = null;
}

// Fulfillment status: label + color (same colors as the new design)
$statusMeta = [
  'pending'   => ['label' => 'Pending',          'color' => '#fbbf24'], // yellow
  'arranging' => ['label' => 'Arranging',        'color' => '#f97316'], // orange
  'ready'     => ['label' => 'Ready for pickup', 'color' => '#2dd4bf'], // teal
  'complete'  => ['label' => 'Order complete',   'color' => '#22c55e'], // green
  'late'      => ['label' => 'Late pickup',      'color' => '#ef4444'], // red
];
$fulfillLabels = [];
$fulfillData = [];
$fulfillColors = [];
foreach ($statusMeta as $key => $meta) {
  if (!empty($fulfillMap[$key])) {
    $fulfillLabels[] = $meta['label'];
    $fulfillData[] = $fulfillMap[$key];
    $fulfillColors[] = $meta['color'];
  }
}
foreach ($fulfillMap as $key => $cnt) {
  if (!isset($statusMeta[$key]) && $cnt > 0) {
    $fulfillLabels[] = ucfirst((string)$key);
    $fulfillData[] = $cnt;
    $fulfillColors[] = '#9ca3af';
  }
}
?>
<div class="admin-page-head analytics-page-head">
  <div class="admin-title-block">
    <span class="eyebrow">Shop performance</span>
    <h1>Dashboard</h1>
    <p class="desc">Revenue, orders, and fulfillment insights.</p>
  </div>
  <div class="admin-date"><?php echo date('l, j F Y'); ?></div>
  <a href="analytics_export.php" class="btn btn-outline-green btn-sm" style="margin-left:12px;">Export CSV</a>
</div>

<div class="admin-container analytics-container">
  <div class="analytics-stats-grid analytics-stats-four">
    <article class="analytics-stat stat-revenue">
      <span class="analytics-stat-label">Total revenue</span>
      <strong class="analytics-stat-value">₱<?php echo number_format($totalRevenue); ?></strong>
    </article>
    <article class="analytics-stat stat-orders">
      <span class="analytics-stat-label">Total orders</span>
      <strong class="analytics-stat-value"><?php echo $totalOrders; ?></strong>
    </article>
    <article class="analytics-stat stat-late">
      <span class="analytics-stat-label">Late</span>
      <strong class="analytics-stat-value"><?php echo $lateCount; ?></strong>
    </article>
    <article class="analytics-stat stat-complete">
      <span class="analytics-stat-label">Completed</span>
      <strong class="analytics-stat-value"><?php echo $completeCount; ?></strong>
    </article>
  </div>

  <div class="analytics-chart-grid">
    <section class="admin-card analytics-card analytics-daily-card">
      <div class="analytics-card-heading">
        <h2>Orders &amp; revenue</h2>
        <p>Daily order count and revenue</p>
      </div>
      <div class="analytics-chart-stage">
        <canvas id="dailyChart" role="img" aria-label="Orders and revenue per day"></canvas>
      </div>
    </section>
    <section class="admin-card analytics-card analytics-fulfillment-card">
      <div class="analytics-card-heading">
        <h2>Fulfillment status</h2>
        <p>All orders by status</p>
      </div>
      <div class="analytics-chart-stage">
        <canvas id="fulfillChart" role="img" aria-label="Distribution of orders by fulfillment status"></canvas>
      </div>
    </section>
  </div>

  <div class="analytics-data-grid">
    <section class="admin-card analytics-card analytics-table-card">
      <div class="analytics-card-heading"><h2>Revenue by payment method</h2></div>
      <div class="table-wrap">
        <table class="data-table">
        <thead><tr><th>Method</th><th>Orders</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($payRows as $r): ?>
          <tr>
            <td><?php echo htmlspecialchars($r['payment_method']); ?></td>
            <td><?php echo (int)$r['cnt']; ?></td>
            <td>₱<?php echo number_format((float)$r['revenue']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        </table>
      </div>
    </section>
    <section class="admin-card analytics-card analytics-table-card">
      <div class="analytics-card-heading"><h2>Top bouquets</h2></div>
      <div class="table-wrap">
        <table class="data-table">
        <thead><tr><th>Bouquet</th><th>Qty</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($topBouquets as $b): ?>
          <tr>
            <td><?php echo htmlspecialchars($b['name']); ?></td>
            <td><?php echo (int)$b['qty']; ?></td>
            <td>₱<?php echo number_format((float)$b['revenue']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  var dailyLabels = <?php echo json_encode($labels); ?>;
  var dailyCounts = <?php echo json_encode($counts); ?>;
  var dailyRevs = <?php echo json_encode($revs); ?>;

  new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: {
      labels: dailyLabels,
      datasets: [
        { label: 'Orders', data: dailyCounts, backgroundColor: 'rgba(236,72,153,0.6)', maxBarThickness: 48, yAxisID: 'y' },
        { label: 'Revenue', data: dailyRevs, type: 'line', borderColor: '#22c55e', backgroundColor: '#22c55e', spanGaps: false, yAxisID: 'y1' }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { labels: { font: { size: 14 }, usePointStyle: true, padding: 18 } } },
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0, font: { size: 13 } } },
        y1: {
          beginAtZero: true,
          position: 'right',
          grid: { drawOnChartArea: false },
          ticks: { font: { size: 13 }, callback: function (v) { return '₱' + Number(v).toLocaleString(); } }
        },
        x: { ticks: { font: { size: 13 } } }
      }
    }
  });

  var fulfillLabels = <?php echo json_encode($fulfillLabels); ?>;
  var fulfillData = <?php echo json_encode($fulfillData); ?>;
  var fulfillColors = <?php echo json_encode($fulfillColors); ?>;
  new Chart(document.getElementById('fulfillChart'), {
    type: 'doughnut',
    data: { labels: fulfillLabels, datasets: [{ data: fulfillData, backgroundColor: fulfillColors }] },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '58%',
      plugins: { legend: { position: 'bottom', labels: { font: { size: 15 }, usePointStyle: true, padding: 20 } } }
    }
  });
})();
</script>

<?php require_once 'footer.php'; ?>