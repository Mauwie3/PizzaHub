<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/order_repository.php';
preserveLegacyOrders($user);
$pageTitle='My Orders';
$query=database()->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC'); $query->execute([$user['id']]); $orders=$query->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero compact"><div class="container"><span class="eyebrow">Good times, great pizza</span><h1>My orders.</h1><p>Your pizza nights, all in one place.</p></div></section>
<section class="section"><div class="container narrow-content"><?php if (!$orders): ?><div class="empty-state"><span class="empty-symbol" aria-hidden="true"><?= icon('receipt') ?></span><h2>Your first pizza night awaits.</h2><p>Once you place an order, you can find its details here.</p><a class="btn btn-primary" href="menu.php">Explore the Menu</a></div><?php else: ?><div class="orders-list"><?php foreach ($orders as $order): $order['items']=orderItems((int)$order['id']); require __DIR__ . '/includes/order_card.php'; endforeach; ?></div><?php endif; ?></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
