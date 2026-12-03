<?php
require_once __DIR__ . '/includes/data.php';
$pageTitle='Your Cart'; $errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $action=inputText($_POST,'action'); $key=inputText($_POST,'key');
    if (!in_array($action,['increase','decrease','remove','clear','update'],true)) $errors[]='Please choose a valid cart action.';
    elseif ($action!=='clear' && !isset($_SESSION['cart'][$key])) $errors[]='This item is no longer in your cart.';
    else {
        $quantity=$action==='clear'?0:$_SESSION['cart'][$key]['quantity'];
        if ($action==='increase') $quantity++;
        if ($action==='decrease') $quantity--;
        if ($action==='update') $quantity=filter_var(inputText($_POST,'quantity'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>20]]);
        if (in_array($action,['increase','decrease','update'],true) && ($quantity===false || $quantity<1 || $quantity>20)) $errors[]='Choose a quantity from 1 to 20, or use Remove to take an item out.';
        elseif (!consumeActionToken()) { flash('Your cart is up to date.','info'); redirect('cart.php'); }
        else {
            if ($action==='clear') $_SESSION['cart']=[];
            elseif ($action==='remove') unset($_SESSION['cart'][$key]);
            else $_SESSION['cart'][$key]['quantity']=$quantity;
            flash($action==='remove'?'Item removed from your cart.':($action==='clear'?'Your cart has been cleared.':'Your cart has been updated.'));
            redirect('cart.php');
        }
    }
    http_response_code(422);
}
$totals=cartTotals(); $actionToken=newActionToken();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero compact"><div class="container"><span class="eyebrow">A little closer to pizza</span><h1>Your cart.</h1><p>Made your way. Ready when you are.</p></div></section>
<section class="section"><div class="container">
<?php require __DIR__ . '/includes/form_errors.php'; ?>
<?php if (!$_SESSION['cart']): ?>
 <div class="empty-state"><span class="empty-symbol" aria-hidden="true"><?= icon('shopping-cart-simple') ?></span><h2>Your cart is empty.</h2><p>A good pizza night starts with your favorite slice. Let’s find yours.</p><a class="btn btn-primary" href="menu.php">Browse Pizzas</a></div>
<?php else: ?><div class="cart-layout"><div class="cart-list">
 <div class="cart-list-heading"><h2>Your pizzas <span class="count-label"><?= $cartCount ?></span></h2><a class="text-link icon-first" href="menu.php"><?= icon('plus') ?>Add more</a></div>
 <?php foreach ($_SESSION['cart'] as $item): ?>
 <article class="cart-item"><a class="cart-item-art" href="product.php?id=<?= (int)$item['product_id'] ?>"><img src="<?= h($item['image']) ?>" alt="<?= h($item['name']) ?>"></a><div class="cart-item-info">
 <div class="cart-item-top"><div><h3><?= h($item['name']) ?></h3><p><?= h($item['size']) ?> · <?= h($item['crust']) ?></p><small><?= $item['toppings']?'Extras: '.h(implode(', ',$item['toppings'])):'No extra toppings' ?></small></div><strong><?= formatPeso($item['unit_price']*$item['quantity']) ?></strong></div>
 <div class="cart-item-bottom"><form class="cart-controls" method="post" action="cart.php"><?= csrfField() ?><input type="hidden" name="action_token" value="<?= h($actionToken) ?>"><input type="hidden" name="key" value="<?= h($item['key']) ?>"><div class="qty-control"><button type="submit" name="action" value="decrease" aria-label="Decrease <?= h($item['name']) ?> quantity" <?= $item['quantity']<=1?'disabled':'' ?>><?= icon('minus') ?></button><span aria-label="Quantity"><?= (int)$item['quantity'] ?></span><button type="submit" name="action" value="increase" aria-label="Increase <?= h($item['name']) ?> quantity" <?= $item['quantity']>=20?'disabled':'' ?>><?= icon('plus') ?></button></div><span class="unit-note"><?= formatPeso($item['unit_price']) ?> each</span><button class="remove-link" type="submit" name="action" value="remove" aria-label="Remove <?= h($item['name']) ?>"><?= icon('trash') ?>Remove</button></form></div>
 </div></article>
 <?php endforeach; ?>
 <div class="cart-bottom-links"><a class="back-link" href="menu.php"><?= icon('arrow-left') ?>Continue shopping</a><form method="post" action="cart.php"><?= csrfField() ?><input type="hidden" name="action_token" value="<?= h($actionToken) ?>"><button class="text-button muted" type="submit" name="action" value="clear">Clear cart</button></form></div>
 </div><aside class="summary-card"><h2>Order summary</h2><div class="summary-line"><span>Subtotal</span><strong><?= formatPeso($totals['subtotal']) ?></strong></div><div class="summary-line"><span>Delivery</span><strong><?= formatPeso($totals['delivery_fee']) ?></strong></div><div class="summary-line total"><span>Total</span><strong><?= formatPeso($totals['total']) ?></strong></div><p class="muted summary-note">Pay with cash when your order arrives.</p><a class="btn btn-primary btn-block btn-lg" href="checkout.php">Continue to Checkout <?= icon('arrow-right') ?></a><?php if (!$loggedIn): ?><p class="small-note">You’ll sign in or create an account before placing your order.</p><?php endif; ?></aside>
 </div><?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
