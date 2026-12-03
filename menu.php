<?php
require_once __DIR__ . '/includes/data.php';
$pageTitle='Our Menu';
$search=mb_substr(inputText($_GET,'q'),0,100);
$sort=inputText($_GET,'sort'); if (!in_array($sort,['name','price-low','price-high'],true)) $sort='name';
$sortSql=['name'=>'name ASC','price-low'=>'price ASC, name ASC','price-high'=>'price DESC, name ASC'][$sort];
$pattern='%'.strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
$query=database()->prepare("SELECT * FROM pizzas WHERE name LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!' ORDER BY ".$sortSql); $query->execute([$pattern,$pattern]); $menuPizzas=$query->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container"><span class="eyebrow">A slice for every craving</span><h1>Meet your next favorite.</h1><p>Go classic, go cheesy, or go all in. Every pizza is yours to make your own.</p></div></section>
<section class="section menu-section"><div class="container">
 <form class="menu-filter" method="get" action="menu.php"><div class="search-field"><label for="menu-search">Find a pizza</label><?= icon('magnifying-glass') ?><input id="menu-search" name="q" type="search" maxlength="100" value="<?= h($search) ?>" placeholder="Try pepperoni, cheese, or mushroom"></div><label class="sort-field">Sort by<select name="sort"><option value="name" <?= $sort==='name'?'selected':'' ?>>Name: A–Z</option><option value="price-low" <?= $sort==='price-low'?'selected':'' ?>>Price: low to high</option><option value="price-high" <?= $sort==='price-high'?'selected':'' ?>>Price: high to low</option></select></label><button class="btn btn-primary" type="submit">Find Pizzas</button><?php if ($search!=='' || $sort!=='name'): ?><a class="text-link" href="menu.php">Reset</a><?php endif; ?></form>
 <div class="menu-results"><span role="status"><?= count($menuPizzas) ?> <?= count($menuPizzas)===1?'pizza':'pizzas' ?><?= $search!==''?' matching “'.h($search).'”':'' ?></span><span>Pick your pizza. Make it yours.</span></div>
 <?php if (!$menuPizzas): ?><div class="empty-state"><h2><?= $search!==''?'No pizzas match that search.':'No pizzas are available right now.' ?></h2><p><?= $search!==''?'Try another flavor or browse the full menu.':'Please check back soon.' ?></p><?php if ($search!==''): ?><a class="btn btn-primary" href="menu.php">See All Pizzas</a><?php endif; ?></div><?php endif; ?>
 <div class="pizza-grid"><?php foreach ($menuPizzas as $pizza) require __DIR__ . '/includes/product_card.php'; ?></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
