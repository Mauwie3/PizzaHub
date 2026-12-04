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
<meta name="theme-color" content="#1b1b1b">
<link rel="icon" type="image/png" href="images/Icon.png?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&amp;display=swap">
<link rel="stylesheet" href="css/style.css?v=dark-4"><script src="js/site.js?v=dark-4" defer></script>
</head><body>
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header"><div class="container nav-wrap">
 <a class="brand" href="index.php" aria-label="PizzaHub home"><img class="brand-logo" src="images/Icon.png?v=2" alt="" width="44" height="44"><span><strong>PizzaHub</strong><small>Hot. Fresh. Delivered.</small></span></a>
 <button class="mobile-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="main-nav"><?= icon('list') ?></button>
 <nav class="main-nav" id="main-nav" aria-label="Main navigation">
  <a <?= $currentPage==='index.php'?'aria-current="page"':'' ?> href="index.php">Home</a>
  <a <?= in_array($currentPage,['menu.php','product.php'],true)?'aria-current="page"':'' ?> href="menu.php">Our Menu</a>
  <?php if ($loggedIn): ?><a <?= in_array($currentPage,['orders.php','order_success.php'],true)?'aria-current="page"':'' ?> href="orders.php">My Orders</a><a <?= $currentPage==='profile.php'?'aria-current="page"':'' ?> href="profile.php">My Account</a><?php if (isAdmin()): ?><a <?= in_array($currentPage,['dashboard.php','view.php','add.php','edit.php','delete.php','manage_orders.php'],true)?'aria-current="page"':'' ?> href="dashboard.php">Team</a><?php endif; ?>
  <?php else: ?><a <?= $currentPage==='login.php'?'aria-current="page"':'' ?> href="login.php">Sign In</a><?php endif; ?>
  <a class="cart-link" <?= $currentPage==='cart.php'?'aria-current="page"':'' ?> href="cart.php"><?= icon('shopping-cart-simple') ?> Cart <span class="cart-badge"><?= $cartCount ?></span></a>
 </nav>
</div></header>
<?php if ($flash): ?><div class="container flash-wrap"><div class="flash flash-<?= h(in_array($flash['type']??'',['success','error','info'],true)?$flash['type']:'info') ?>" role="status"><span><?= icon(['success'=>'check','error'=>'warning'][$flash['type']??'']??'info') ?><?= h($flash['message']??'') ?></span><button type="button" class="flash-close" aria-label="Dismiss message"><?= icon('x') ?></button></div></div><?php endif; ?>
<main id="main-content">
