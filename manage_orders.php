<?php
require_once __DIR__ . '/includes/account.php';
requireAdmin();
require_once __DIR__ . '/includes/order_repository.php';
$pageTitle='Manage Orders'; $errors=[];
$transitions=['Received'=>['Preparing','Cancelled'],'Preparing'=>['Out for delivery','Cancelled'],'Out for delivery'=>['Completed','Cancelled'],'Completed'=>[],'Cancelled'=>[]];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $id=filter_var(inputText($_POST,'order_id'),FILTER_VALIDATE_INT);
    $from=inputText($_POST,'current_status'); $to=inputText($_POST,'status');
    if (!$id || !in_array($to,$transitions[$from]??[],true)) $errors[]='Choose an available order update.';
    else {
        $query=database()->prepare('UPDATE orders SET status=? WHERE id=? AND status=?'); $query->execute([$to,$id,$from]);
        if ($query->rowCount()) flash('Order updated.'); else flash('This order has changed. Please review its current status.','info');
        redirect('manage_orders.php');
    }
    http_response_code(422);
}
$orders=database()->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero compact"><div class="container"><span class="eyebrow">PizzaHub team</span><h1>Manage orders.</h1><p>Review incoming orders and keep customers informed.</p></div></section>
<?php require __DIR__ . '/includes/team_nav.php'; ?>
<section class="section"><div class="container narrow-content"><?php require __DIR__ . '/includes/form_errors.php'; ?>
<?php if (!$orders): ?><div class="empty-state"><h2>No orders yet.</h2><p>New customer orders will appear here.</p></div><?php endif; ?>
<div class="orders-list"><?php foreach ($orders as $order): ?><div class="staff-order"><?php $order['items']=orderItems((int)$order['id']); $hideReceiptLink=true; require __DIR__ . '/includes/order_card.php'; ?><div class="staff-order-details"><h3><?= h($order['customer_name']) ?></h3><p><?= h($order['phone']) ?><br><?= nl2br(h($order['address'])) ?></p>
<?php if ($transitions[$order['status']]??[]): ?><form class="staff-order-form" method="post" action="manage_orders.php"><?= csrfField() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>"><input type="hidden" name="current_status" value="<?= h($order['status']) ?>"><label>Next step<select name="status" required><?php foreach ($transitions[$order['status']] as $status): ?><option value="<?= h($status) ?>"><?= h($status) ?></option><?php endforeach; ?></select></label><button class="btn btn-primary btn-sm" type="submit">Update Order</button></form><?php endif; ?></div></div><?php endforeach; ?></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
