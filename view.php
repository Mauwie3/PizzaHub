<?php
require_once __DIR__ . '/includes/crud.php';
$pageTitle = 'Manage Pizzas';
$search = mb_substr(inputText($_GET, 'q'), 0, 100);
// READ and SEARCH: parameters keep user input separate from SQL.
$pattern = '%' . strtr($search, ['!'=>'!!', '%'=>'!%', '_'=>'!_']) . '%';
$query = database()->prepare("SELECT * FROM pizzas WHERE name LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!' ORDER BY id DESC");
$query->execute([$pattern, $pattern]);
$records = $query->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero compact"><div class="container"><span class="eyebrow">PizzaHub management</span><h1>Manage pizzas.</h1><p>Keep the menu fresh. Add a pizza, change its details, or remove it from the menu.</p></div></section>
<?php require __DIR__ . '/includes/team_nav.php'; ?>
<section class="section"><div class="container">
  <div class="crud-toolbar">
    <form class="crud-search" method="get" action="view.php"><label for="search">Search pizzas</label><div><input id="search" type="search" name="q" maxlength="100" value="<?= h($search) ?>" placeholder="Name or description"><button class="btn btn-light" type="submit"><?= icon('magnifying-glass') ?>Search</button><?php if ($search !== ''): ?><a class="text-link" href="view.php">Clear</a><?php endif; ?></div></form>
    <a class="btn btn-primary" href="add.php"><?= icon('plus') ?>Add Pizza</a>
  </div>
  <p class="muted" role="status"><?= count($records) ?> <?= count($records) === 1 ? 'pizza' : 'pizzas' ?><?= $search !== '' ? ' matching “' . h($search) . '”' : ' on the menu' ?></p>
  <?php if (!$records): ?>
    <div class="empty-state"><h2><?= $search !== '' ? 'No matching pizzas.' : 'Your menu is empty.' ?></h2><p><?= $search !== '' ? 'Try a different name or description.' : 'Add your first pizza to get started.' ?></p><a class="btn btn-primary" href="<?= $search !== '' ? 'view.php' : 'add.php' ?>"><?= $search !== '' ? 'Show All Pizzas' : 'Add Pizza' ?></a></div>
  <?php else: ?>
    <div class="crud-table-wrap" tabindex="0" role="region" aria-label="Pizza records"><table class="crud-table"><caption class="crud-caption">Pizza menu records</caption><thead><tr><th scope="col">ID</th><th scope="col">Pizza</th><th scope="col">Description</th><th scope="col">Base price</th><th scope="col">Actions</th></tr></thead><tbody>
    <?php foreach ($records as $record): ?>
      <tr><td>#<?= (int)$record['id'] ?></td><td><div class="crud-product"><img src="<?= h($record['image']) ?>" alt=""><strong><?= h($record['name']) ?></strong></div></td><td class="crud-description"><?= h($record['description']) ?></td><td class="crud-price"><?= formatPeso($record['price']) ?></td><td><div class="crud-actions"><a class="btn btn-light btn-sm" href="edit.php?id=<?= (int)$record['id'] ?>" aria-label="Edit <?= h($record['name']) ?>"><?= icon('pencil-simple') ?>Edit</a><a class="btn btn-danger-outline btn-sm" href="delete.php?id=<?= (int)$record['id'] ?>" aria-label="Delete <?= h($record['name']) ?>"><?= icon('trash') ?>Delete</a></div></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
  <p class="crud-footnote">Prices shown are for a small pizza with classic crust. Changes appear on the customer menu.</p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
