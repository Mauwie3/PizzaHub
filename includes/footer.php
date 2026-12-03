</main>
<footer class="site-footer"><div class="container footer-grid">
 <div><a class="footer-brand" href="index.php"><img class="footer-logo" src="images/Icon.png?v=2" alt="" width="44" height="44"><strong>PizzaHub</strong></a><p>For the nights in, the get-togethers, and the just-one-more slices. Make it a PizzaHub night.</p><span class="footer-tagline">Hot. Fresh. Delivered.</span></div>
 <div><h2>Find your favorite</h2><a href="menu.php">Our menu</a><a href="cart.php">Your cart</a><a href="index.php#how-it-works">How to order</a></div>
 <div><h2>Your PizzaHub</h2><a href="<?= $loggedIn?'profile.php':'login.php' ?>"><?= $loggedIn?'My account':'Sign in' ?></a><a href="<?= $loggedIn?'orders.php':'register.php' ?>"><?= $loggedIn?'My orders':'Create an account' ?></a><p><?= icon('money') ?>Cash on delivery<br><?= icon('moped') ?>₱50 delivery per order</p></div>
</div><div class="container footer-bottom"><span>© <?= date('Y') ?> PizzaHub. All rights reserved.</span><span>Good pizza. Good company.</span></div></footer>
</body></html>
