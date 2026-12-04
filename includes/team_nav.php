<?php $teamPage = basename($_SERVER['SCRIPT_NAME'] ?? ''); ?>
<nav class="team-nav" aria-label="Team pages"><div class="container">
  <a href="dashboard.php" <?= $teamPage === 'dashboard.php' ? 'aria-current="page"' : '' ?>><?= icon('chart-bar') ?>Dashboard</a>
  <a href="manage_orders.php" <?= $teamPage === 'manage_orders.php' ? 'aria-current="page"' : '' ?>><?= icon('receipt') ?>Orders</a>
  <a href="view.php" <?= in_array($teamPage, ['view.php', 'add.php', 'edit.php', 'delete.php'], true) ? 'aria-current="page"' : '' ?>><?= icon('pizza') ?>Menu</a>
</div></nav>
