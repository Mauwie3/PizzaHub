<?php require_once __DIR__ . '/header.php'; ?>
<section class="page-hero compact"><div class="container"><span class="eyebrow">PizzaHub management</span><h1><?= h($pageTitle) ?></h1><p><?= $isEdit ? 'Update the details customers see on the menu.' : 'Add something new to the PizzaHub menu.' ?></p></div></section>
<section class="section"><div class="container crud-form-layout">
  <div class="auth-card">
    <a class="back-link" href="view.php"><?= icon('arrow-left') ?>Back to Manage Pizzas</a>
    <?php if ($errors): ?><div class="form-alert" role="alert"><strong>Please check the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="form-stack" method="post" action="<?= $isEdit ? 'edit.php?id=' . (int)$id : 'add.php' ?>">
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
      <label>Pizza name<input name="name" maxlength="100" value="<?= h($pizza['name']) ?>" required></label>
      <label>Description<textarea name="description" rows="4" maxlength="1000" required><?= h($pizza['description']) ?></textarea></label>
      <label>Base price (₱)<input type="number" name="price" min="0.01" max="999999.99" step="0.01" value="<?= h($pizza['price']) ?>" required></label>
      <label>Pizza image<select name="image" id="pizza-image" required><option value="">Choose an image</option><?php foreach (pizzaImages() as $path => $label): ?><option value="<?= h($path) ?>" <?= $pizza['image'] === $path ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
      <p class="muted">All fields are required. Each pizza must have a unique name.</p>
      <div class="crud-actions"><button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save Changes' : 'Save Pizza' ?></button><a class="btn btn-light" href="view.php">Cancel</a></div>
    </form>
  </div>
  <aside class="crud-preview"><img id="image-preview" src="<?= h(array_key_exists($pizza['image'], pizzaImages()) ? $pizza['image'] : 'images/Icon.png?v=2') ?>" alt="Selected pizza image"><h2>Make it look delicious.</h2><p>Choose from your existing pizza photos. The selected photo appears on the menu and product page.</p></aside>
</div></section>
<script>
document.getElementById('pizza-image').addEventListener('change', function () {
    document.getElementById('image-preview').src = this.value || 'images/Icon.png?v=2';
});
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
