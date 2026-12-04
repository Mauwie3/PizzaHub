<?php
require_once __DIR__ . '/includes/account.php';
requireAdmin();
require_once __DIR__ . '/includes/order_repository.php';
$pageTitle = 'Dashboard';

// Date range: every number on this page uses the same range.
$ranges = ['today' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days', 'all' => 'All time'];
$range = inputText($_GET, 'range');
if (!array_key_exists($range, $ranges)) $range = '30';
$days = ['today' => 1, '7' => 7, '30' => 30, 'all' => null][$range];
$since = $days ? date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days')) : null;
$where = $since ? ' AND o.created_at >= ?' : '';
$params = $since ? [$since] : [];
$db = database();
$counted = "o.status <> 'Cancelled'";

function rows(PDO $db, string $sql, array $params): array {
    $query = $db->prepare($sql);
    $query->execute($params);
    return $query->fetchAll();
}

// READ: totals for the stat boxes. Cancelled orders are not counted as sales.
$totals = rows($db, "SELECT COUNT(*) AS orders, COALESCE(SUM(o.total), 0) AS sales FROM orders o WHERE $counted$where", $params)[0];
$pizzasSold = (int)rows($db, "SELECT COALESCE(SUM(i.quantity), 0) AS n FROM order_items i JOIN orders o ON o.id = i.order_id WHERE $counted$where", $params)[0]['n'];
$orderCount = (int)$totals['orders'];
$sales = (float)$totals['sales'];
$average = $orderCount ? $sales / $orderCount : 0;
$openOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status IN ('Received', 'Preparing', 'Out for delivery')")->fetchColumn();

// Orders in each step, in the order the kitchen works through them.
$statusOrder = ['Received', 'Preparing', 'Out for delivery', 'Completed', 'Cancelled'];
$byStatus = array_fill_keys($statusOrder, 0);
foreach (rows($db, "SELECT o.status, COUNT(*) AS n FROM orders o WHERE 1 = 1$where GROUP BY o.status", $params) as $row) {
    $byStatus[$row['status']] = (int)$row['n'];
}
$statusMax = max(1, ...array_values($byStatus));

// Best sellers.
$bestSellers = rows($db, "SELECT i.name, SUM(i.quantity) AS sold, SUM(i.unit_price * i.quantity) AS sales FROM order_items i JOIN orders o ON o.id = i.order_id WHERE $counted$where GROUP BY i.name ORDER BY sold DESC, sales DESC LIMIT 10", $params);
$bestMax = max(1, ...array_map(fn($row) => (int)$row['sold'], $bestSellers ?: [['sold' => 1]]));

// Sales over time: one bar per day, or per month when "All time" covers more than a month.
$chart = [];
if ($range !== 'today') {
    $first = $since ?? ($db->query("SELECT MIN(created_at) FROM orders WHERE status <> 'Cancelled'")->fetchColumn() ?: date('Y-m-d'));
    $byMonth = $range === 'all' && strtotime($first) < strtotime('-60 days');
    $format = $byMonth ? '%Y-%m' : '%Y-%m-%d';
    $found = [];
    foreach (rows($db, "SELECT DATE_FORMAT(o.created_at, '$format') AS bucket, COUNT(*) AS orders, SUM(o.total) AS sales FROM orders o WHERE $counted$where GROUP BY bucket", $params) as $row) {
        $found[$row['bucket']] = $row;
    }
    $step = new DateTime(date($byMonth ? 'Y-m-01' : 'Y-m-d', strtotime($first)));
    $end = new DateTime(date($byMonth ? 'Y-m-01' : 'Y-m-d'));
    while ($step <= $end && count($chart) < 400) {
        $key = $step->format($byMonth ? 'Y-m' : 'Y-m-d');
        $chart[] = ['key' => $key, 'label' => $step->format($byMonth ? 'M Y' : 'M j'), 'short' => $step->format($byMonth ? 'M' : 'j'),
                    'orders' => (int)($found[$key]['orders'] ?? 0), 'sales' => (float)($found[$key]['sales'] ?? 0)];
        $step->modify($byMonth ? '+1 month' : '+1 day');
    }
}
$chartMax = $chart ? max(array_column($chart, 'sales')) : 0;
// A round top for the chart's scale, such as 500, 1,000 or 2,500.
function roundTop(float $max): float {
    if ($max <= 0) return 100;
    $power = 10 ** floor(log10($max));
    foreach ([1, 2, 2.5, 5, 10] as $unit) {
        if ($unit * $power >= $max) return $unit * $power;
    }
    return 10 * $power;
}
$scaleTop = roundTop($chartMax);
$labelEvery = count($chart) > 16 ? (int)ceil(count($chart) / 8) : 1;

// Every order in the range, newest first.
$orders = rows($db, "SELECT o.* FROM orders o WHERE 1 = 1$where ORDER BY o.id DESC LIMIT 500", $params);
$items = [];
if ($orders) {
    $ids = array_column($orders, 'id');
    foreach (rows($db, 'SELECT order_id, name, size, quantity FROM order_items WHERE order_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id', $ids) as $row) {
        $items[(int)$row['order_id']][] = $row;
    }
}
$tablePizzas = 0; $tableSales = 0.0; $tableCounted = 0;
foreach ($orders as &$order) {
    $order['pizzas'] = array_sum(array_map(fn($item) => (int)$item['quantity'], $items[(int)$order['id']] ?? []));
    if ($order['status'] !== 'Cancelled') { $tablePizzas += $order['pizzas']; $tableSales += (float)$order['total']; $tableCounted++; }
}
unset($order);

// Download the order table as a spreadsheet file (CSV).
if (inputText($_GET, 'export') === 'csv') {
    $cell = fn($value) => preg_match('/^[=+\-@\t\r]/', (string)$value) ? "'" . $value : (string)$value;
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pizzahub-orders-' . match ($range) { 'all' => 'all-time', 'today' => 'today', default => 'last-' . $range . '-days' } . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Order', 'Date', 'Time', 'Customer', 'Phone', 'Pizzas', 'Items', 'Subtotal', 'Delivery', 'Total', 'Status'], ',', '"', '');
    foreach ($orders as $order) {
        $list = implode('; ', array_map(fn($item) => $item['quantity'] . ' x ' . $item['name'] . ' (' . $item['size'] . ')', $items[(int)$order['id']] ?? []));
        fputcsv($out, array_map($cell, [$order['order_number'], date('Y-m-d', strtotime($order['created_at'])), date('g:i A', strtotime($order['created_at'])), $order['customer_name'], $order['phone'],
            $order['pizzas'], $list, $order['subtotal'], $order['delivery_fee'], $order['total'], $order['status']]), ',', '"', '');
    }
    fclose($out);
    exit;
}

$statusClass = fn(string $status) => ['Completed' => ' is-done', 'Cancelled' => ' is-cancelled'][$status] ?? '';
$pesoRound = fn(float $value) => '₱' . number_format($value);
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero compact"><div class="container"><span class="eyebrow">PizzaHub team</span><h1>Dashboard.</h1><p>Your orders and sales at a glance. Cancelled orders are not counted as sales.</p></div></section>
<?php require __DIR__ . '/includes/team_nav.php'; ?>
<section class="section dashboard"><div class="container">
<?php if ($openOrders): ?>
  <div class="dash-alert"><span><?= icon('receipt') ?><strong><?= $openOrders ?> <?= $openOrders === 1 ? 'order needs' : 'orders need' ?> action</strong> Received, preparing, or out for delivery.</span><a class="btn btn-primary btn-sm" href="manage_orders.php">Manage Orders <?= icon('arrow-right') ?></a></div>
<?php endif; ?>

  <nav class="range-row" aria-label="Date range">
<?php foreach ($ranges as $key => $label): ?>
    <a class="range-chip" href="dashboard.php?range=<?= h($key) ?>" <?= (string)$key === $range ? 'aria-current="true"' : '' ?>><?php if ((string)$key === $range): ?><?= icon('check') ?><?php endif; ?><?= h($label) ?></a>
<?php endforeach; ?>
  </nav>

  <div class="stat-row">
    <div class="stat-tile stat-hero"><span class="stat-label">Sales</span><strong class="stat-value"><?= formatPeso($sales) ?></strong><span class="stat-note"><?= h($ranges[$range]) ?></span></div>
    <div class="stat-tile"><span class="stat-label">Orders</span><strong class="stat-value"><?= number_format($orderCount) ?></strong><span class="stat-note">Not counting cancelled</span></div>
    <div class="stat-tile"><span class="stat-label">Average order</span><strong class="stat-value"><?= formatPeso($average) ?></strong><span class="stat-note">Sales ÷ orders</span></div>
    <div class="stat-tile"><span class="stat-label">Pizzas sold</span><strong class="stat-value"><?= number_format($pizzasSold) ?></strong><span class="stat-note">Every pizza in those orders</span></div>
  </div>

  <div class="dash-grid">
    <article class="dash-card dash-chart-card">
      <h2>Sales <?= !empty($byMonth) ? 'by month' : 'by day' ?></h2>
<?php if ($range === 'today'): ?>
      <p class="muted">Choose a longer range to see sales over time.</p>
<?php elseif (!$chartMax): ?>
      <p class="muted">No sales in this range yet.</p>
<?php else: ?>
      <div class="col-chart" role="group" aria-label="Sales <?= !empty($byMonth) ? 'by month' : 'by day' ?>, <?= h(strtolower($ranges[$range])) ?>">
        <div class="col-axis" aria-hidden="true"><span><?= $pesoRound($scaleTop) ?></span><span><?= $pesoRound($scaleTop / 2) ?></span><span>₱0</span></div>
        <div class="col-plot">
<?php foreach ($chart as $index => $bar): $height = $bar['sales'] / $scaleTop * 100; ?>
          <div class="col" tabindex="0" aria-label="<?= h($bar['label']) ?>: <?= h(formatPeso($bar['sales'])) ?>, <?= $bar['orders'] ?> <?= $bar['orders'] === 1 ? 'order' : 'orders' ?>">
            <span class="col-bar" style="height:<?= number_format($height, 2, '.', '') ?>%"></span>
            <span class="col-tip" aria-hidden="true"><strong><?= h(formatPeso($bar['sales'])) ?></strong><?= h($bar['label']) ?> · <?= $bar['orders'] ?> <?= $bar['orders'] === 1 ? 'order' : 'orders' ?></span>
            <span class="col-label" aria-hidden="true"><?= $index % $labelEvery === 0 || $index === count($chart) - 1 ? h($bar['short']) : '' ?></span>
          </div>
<?php endforeach; ?>
        </div>
      </div>
      <details class="table-toggle"><summary>Show as a table</summary>
        <div class="dash-table-wrap"><table class="dash-table"><thead><tr><th scope="col"><?= !empty($byMonth) ? 'Month' : 'Day' ?></th><th scope="col" class="num">Orders</th><th scope="col" class="num">Sales</th></tr></thead><tbody>
<?php foreach (array_reverse($chart) as $bar): ?>
          <tr><td><?= h($bar['label']) ?></td><td class="num"><?= $bar['orders'] ?></td><td class="num"><?= h(formatPeso($bar['sales'])) ?></td></tr>
<?php endforeach; ?>
        </tbody></table></div>
      </details>
<?php endif; ?>
    </article>

    <article class="dash-card">
      <h2>Orders by status</h2>
      <ul class="meter-list">
<?php foreach ($byStatus as $status => $count): ?>
        <li><span class="meter-name"><?= h($status) ?></span><span class="meter-track" aria-hidden="true"><span style="width:<?= number_format($count / $statusMax * 100, 2, '.', '') ?>%"></span></span><strong class="meter-value"><?= $count ?></strong></li>
<?php endforeach; ?>
      </ul>
    </article>
  </div>

  <article class="dash-card">
    <h2>Best sellers</h2>
<?php if (!$bestSellers): ?>
    <p class="muted">No pizzas sold in this range yet.</p>
<?php else: ?>
    <div class="dash-table-wrap"><table class="dash-table best-table"><thead><tr><th scope="col">Pizza</th><th scope="col" class="num">Sold</th><th scope="col" class="bar-col"><span class="visually-hidden">Share of pizzas sold</span></th><th scope="col" class="num">Sales</th></tr></thead><tbody>
<?php foreach ($bestSellers as $row): ?>
      <tr><td><?= h($row['name']) ?></td><td class="num"><?= (int)$row['sold'] ?></td><td class="bar-col"><span class="meter-track" aria-hidden="true"><span style="width:<?= number_format($row['sold'] / $bestMax * 100, 2, '.', '') ?>%"></span></span></td><td class="num"><?= h(formatPeso((float)$row['sales'])) ?></td></tr>
<?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
  </article>

  <article class="dash-card">
    <div class="dash-card-head"><h2>All orders <span class="count-label"><?= count($orders) ?></span></h2><?php if ($orders): ?><a class="btn btn-light btn-sm" href="dashboard.php?range=<?= h($range) ?>&amp;export=csv"><?= icon('arrow-down') ?>Download CSV</a><?php endif; ?></div>
<?php if (!$orders): ?>
    <p class="muted">No orders in this range yet.</p>
<?php else: ?>
    <div class="dash-table-wrap"><table class="dash-table orders-table"><thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Customer</th><th scope="col">Items</th><th scope="col" class="num">Pizzas</th><th scope="col" class="num">Total</th><th scope="col">Status</th></tr></thead><tbody>
<?php foreach ($orders as $order): ?>
      <tr class="<?= $order['status'] === 'Cancelled' ? 'is-cancelled' : '' ?>"><td class="order-no"><?= h($order['order_number']) ?></td><td class="nowrap"><?= h(date('M j, Y', strtotime($order['created_at']))) ?><small><?= h(date('g:i a', strtotime($order['created_at']))) ?></small></td><td><?= h($order['customer_name']) ?><small><?= h($order['phone']) ?></small></td>
        <td class="items-cell"><?php foreach ($items[(int)$order['id']] ?? [] as $item): ?><span><?= (int)$item['quantity'] ?> × <?= h($item['name']) ?> <small>(<?= h($item['size']) ?>)</small></span><?php endforeach; ?></td>
        <td class="num"><?= $order['pizzas'] ?></td><td class="num"><?= h(formatPeso((float)$order['total'])) ?></td><td><span class="status-pill<?= $statusClass($order['status']) ?>"><?= h($order['status']) ?></span></td></tr>
<?php endforeach; ?>
    </tbody><tfoot><tr><th scope="row" colspan="4">Total for <?= $tableCounted ?> <?= $tableCounted === 1 ? 'order' : 'orders' ?> (cancelled not counted)</th><td class="num"><?= $tablePizzas ?></td><td class="num"><?= h(formatPeso($tableSales)) ?></td><td></td></tr></tfoot></table></div>
<?php if (count($orders) === 500): ?><p class="muted small-print">Showing the newest 500 orders. Download the CSV for the same list in a spreadsheet.</p><?php endif; ?>
<?php endif; ?>
  </article>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
