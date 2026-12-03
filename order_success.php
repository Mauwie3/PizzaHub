<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/order_repository.php';
preserveLegacyOrders($user);
$raw=$_GET['order']??($_SESSION['last_order_id']??null);
$id=is_scalar($raw)?filter_var($raw,FILTER_VALIDATE_INT):false;
$order=$id?customerOrder((int)$id,(int)$user['id']):null;
if (!$order && isset($_GET['order'])) friendlyError(404,'We couldn’t find that order.','Visit My Orders to see your order history.');
$pageTitle=$order?'Order Details':'Your Orders';
require __DIR__ . '/includes/header.php';
?>
<section class="success-section"><div class="container narrow-content">
<?php if (!$order): ?><div class="empty-state"><h1>No recent order yet.</h1><p>Find something delicious on the menu.</p><a class="btn btn-primary" href="menu.php">Browse Pizzas</a></div><?php else: ?>
<div class="success-heading"><div class="success-mark" aria-hidden="true"><?= icon('check') ?></div><span class="eyebrow">Thanks for choosing PizzaHub</span><h1>Order placed.<br>Pizza night is on.</h1><p>Thank you, <?= h($order['customer_name']) ?>. Your order has been received.</p></div>
<?php $hideReceiptLink=true; require __DIR__ . '/includes/order_card.php'; ?>
<div class="delivery-details"><div><span class="eyebrow">Delivering to</span><h3><?= icon('map-pin') ?><?= h($order['customer_name']) ?></h3><p><?= nl2br(h($order['address'])) ?></p><p><?= h($order['phone']) ?></p></div><div><span class="eyebrow">Payment</span><h3><?= icon('money') ?>Cash on delivery</h3><p>Amount due: <strong><?= formatPeso($order['total']) ?></strong></p></div></div>
<div class="success-actions"><a class="btn btn-primary" href="menu.php">Continue Browsing</a><a class="btn btn-light" href="orders.php">My Orders</a></div>
<?php endif; ?></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
