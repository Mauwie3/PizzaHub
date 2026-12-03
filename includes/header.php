<?php
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/account.php';
$currentUser=currentUser(); $loggedIn=$currentUser!==null;
if ($loggedIn && !empty($_SESSION['orders']) && $currentUser['role']==='admin') {
    require_once __DIR__ . '/order_repository.php'; preserveLegacyOrders($currentUser);
}
$cartCount=array_sum(array_column($_SESSION['cart'],'quantity'));
$currentPage=basename($_SERVER['SCRIPT_NAME']??'index.php');
$flash=$_SESSION['flash']??null; unset($_SESSION['flash']);
?>
<!doctype html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="Make it a PizzaHub night. Explore our pizzas, choose your crust and toppings, and order your favorites for delivery.">
<title><?= h(($pageTitle??'Hot. Fresh. Delivered.').' | PizzaHub') ?></title>
<link rel="icon" type="image/png" href="images/Icon.png"><link rel="stylesheet" href="css/style.css?v=customer-3"><script src="js/site.js?v=customer-3" defer></script>
</head><body>
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header"><div class="container nav-wrap">
 <a class="brand" href="index.php" aria-label="PizzaHub home"><img class="brand-logo" src="images/Icon.png" alt="" width="44" height="44"><span><strong>PizzaHub</strong><small>Hot. Fresh. Delivered.</small></span></a>
 <button class="mobile-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="main-nav"><span aria-hidden="true">☰</span></button>
 <nav class="main-nav" id="main-nav" aria-label="Main navigation">
  <a <?= $currentPage==='index.php'?'aria-current="page"':'' ?> href="index.php">Home</a>
  <a <?= in_array($currentPage,['menu.php','product.php'],true)?'aria-current="page"':'' ?> href="menu.php">Our Menu</a>
  <?php if ($loggedIn): ?><a <?= in_array($currentPage,['orders.php','order_success.php'],true)?'aria-current="page"':'' ?> href="orders.php">My Orders</a><a <?= $currentPage==='profile.php'?'aria-current="page"':'' ?> href="profile.php">My Account</a><?php if (isAdmin()): ?><a <?= in_array($currentPage,['view.php','add.php','edit.php','delete.php','manage_orders.php'],true)?'aria-current="page"':'' ?> href="view.php">Team</a><?php endif; ?>
  <?php else: ?><a <?= $currentPage==='login.php'?'aria-current="page"':'' ?> href="login.php">Sign In</a><?php endif; ?>
  <a class="cart-link" <?= $currentPage==='cart.php'?'aria-current="page"':'' ?> href="cart.php"><svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 3h2l2.2 11h11.4L21 6H6M8 18a1 1 0 1 0 0 2 1 1 0 0 0 0-2M18 18a1 1 0 1 0 0 2 1 1 0 0 0 0-2"/></svg> Cart <span class="cart-badge"><?= $cartCount ?></span></a>
 </nav>
</div></header>
<?php if ($flash): ?><div class="container flash-wrap"><div class="flash flash-<?= h(in_array($flash['type']??'',['success','error','info'],true)?$flash['type']:'info') ?>" role="status"><span><?= h($flash['message']??'') ?></span><button type="button" class="flash-close" aria-label="Dismiss message">×</button></div></div><?php endif; ?>
<main id="main-content">
