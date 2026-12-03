<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/order_repository.php';
$pageTitle='Checkout'; $errors=[];
$fullName=$user['full_name']; $phone=$user['phone']; $address=$user['address'];
$isPost=$_SERVER['REQUEST_METHOD']==='POST';
if ($isPost) {
    verifyCsrf();
    $token=inputText($_POST,'checkout_token');
    // A retry of a completed request returns the same receipt, even after the cart is cleared.
    $existing=database()->prepare('SELECT id FROM orders WHERE request_token=? AND user_id=?');
    $existing->execute([$token,$user['id']]);
    if ($orderId=$existing->fetchColumn()) { $_SESSION['last_order_id']=(int)$orderId; redirect('order_success.php?order='.(int)$orderId); }
}
if (!$_SESSION['cart']) { flash('Your cart is empty. Choose a pizza to get started.','info'); redirect('cart.php'); }
if ($isPost) {
    $fullName=inputText($_POST,'full_name'); $phone=inputText($_POST,'phone'); $address=inputText($_POST,'address');
    $errors=validateContact($fullName,$phone,$address);
    if (inputText($_POST,'payment_method')!=='Cash on Delivery') $errors[]='Cash on delivery is the available payment option.';
    $expected=$_SESSION['checkout_tokens'][$token]??null;
    if (!$expected) $errors[]='Please review your order and try again.';
    if (!$errors) {
        $pdo=database();
        try {
            $pdo->beginTransaction();
            // Lock selected prices until the order and all its items have been saved.
            $ids=array_values(array_unique(array_column($_SESSION['cart'],'product_id'))); sort($ids);
            $query=$pdo->prepare('SELECT id,name,description,price,image FROM pizzas WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).') ORDER BY id FOR UPDATE');
            $query->execute($ids); $locked=[];
            foreach ($query as $record) $locked[(int)$record['id']]=$record;
            refreshCart($locked,$sizes,$crusts,$toppings);
            if (!$_SESSION['cart'] || !hash_equals($expected,cartSignature())) {
                $pdo->rollBack(); unset($_SESSION['checkout_tokens'][$token]);
                flash('Your cart has changed. Please review the latest items and prices before placing your order.','info'); redirect('cart.php');
            }
            $totals=cartTotals();
            $orderId=saveOrder(array_merge($totals,['user_id'=>$user['id'],'order_number'=>'PZ-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4))),'request_token'=>$token,'customer_name'=>$fullName,'phone'=>$phone,'address'=>$address]),array_values($_SESSION['cart']));
            $pdo->commit();
            $_SESSION['last_order_id']=$orderId; $_SESSION['cart']=[]; unset($_SESSION['checkout_tokens'][$token]);
            redirect('order_success.php?order='.$orderId);
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
    http_response_code(422);
}
$token=bin2hex(random_bytes(32)); $_SESSION['checkout_tokens'][$token]=cartSignature();
$_SESSION['checkout_tokens']=array_slice($_SESSION['checkout_tokens'],-10,null,true);
$totals=cartTotals();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero compact"><div class="container"><a class="back-link" href="cart.php"><?= icon('arrow-left') ?>Back to cart</a><span class="eyebrow">The last little step</span><h1>Let’s make it a pizza night.</h1><p>Check your details. We’ll take it from here.</p></div></section>
<section class="section"><div class="container checkout-layout">
 <div class="checkout-form-card"><h2>Where are we delivering?</h2><p class="muted">All fields are required.</p><?php require __DIR__ . '/includes/form_errors.php'; ?>
 <form method="post" action="checkout.php" class="form-stack" data-submit-lock><?= csrfField() ?><input type="hidden" name="checkout_token" value="<?= h($token) ?>">
 <label>Full name<input name="full_name" value="<?= h($fullName) ?>" minlength="2" maxlength="100" autocomplete="name" required></label>
 <label>Contact number<input name="phone" type="tel" value="<?= h($phone) ?>" minlength="7" maxlength="24" autocomplete="tel" required><small>So we can contact you about your delivery.</small></label>
 <label>Delivery address<textarea name="address" rows="4" minlength="10" maxlength="500" autocomplete="street-address" required><?= h($address) ?></textarea><small>House or unit number, street, barangay, and city.</small></label>
 <div class="payment-section"><h3>How would you like to pay?</h3><label class="payment-card"><input type="radio" name="payment_method" value="Cash on Delivery" checked required><span><b><?= icon('money') ?>Cash on delivery</b><small>Pay <?= formatPeso($totals['total']) ?> when your order arrives.</small></span></label></div>
 <button type="submit" class="btn btn-primary btn-lg btn-block">Place Order · <?= formatPeso($totals['total']) ?></button><p class="small-note">Review your address and total before placing your order.</p>
 </form></div>
 <aside class="summary-card checkout-summary"><h2>Your order</h2>
 <?php foreach ($_SESSION['cart'] as $item): ?><div class="mini-item"><img src="<?= h($item['image']) ?>" alt=""><div><strong><?= h($item['name']) ?></strong><small><?= h($item['size']) ?> · <?= h($item['crust']) ?></small><?php if ($item['toppings']): ?><small><?= h(implode(', ',$item['toppings'])) ?></small><?php endif; ?><small><?= (int)$item['quantity'] ?> × <?= formatPeso($item['unit_price']) ?></small></div><strong><?= formatPeso($item['unit_price']*$item['quantity']) ?></strong></div><?php endforeach; ?>
 <div class="summary-line"><span>Subtotal</span><strong><?= formatPeso($totals['subtotal']) ?></strong></div><div class="summary-line"><span>Delivery</span><strong><?= formatPeso($totals['delivery_fee']) ?></strong></div><div class="summary-line total"><span>Total</span><strong><?= formatPeso($totals['total']) ?></strong></div><a class="text-link summary-edit" href="cart.php">Edit your order</a>
 </aside>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
