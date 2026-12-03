<?php
require_once __DIR__ . '/includes/crud.php';
$pizza = findPizza();
$pageTitle = 'Delete pizza';
$error = '';
// GET only shows confirmation. Deleting requires an authenticated POST and token.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (inputText($_POST, 'confirm') !== 'delete') {
        http_response_code(422);
        $error = 'Please use the Delete Pizza button to confirm.';
    } else {
        try {
            // DELETE: remove exactly the record shown on this confirmation page.
            $query = database()->prepare('DELETE FROM pizzas WHERE id = ?');
            $query->execute([(int)$pizza['id']]);
            $_SESSION['flash'] = ['type'=>'success', 'message'=>'Pizza deleted successfully.'];
            header('Location: view.php');
            exit;
        } catch (PDOException $exception) {
            error_log('PizzaHub delete: ' . $exception->getMessage());
            $error = 'The pizza could not be deleted. Please try again.';
        }
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container crud-confirm auth-card">
  <span class="eyebrow">PizzaHub management</span><h1>Delete this pizza?</h1>
  <div class="crud-product"><img src="<?= h($pizza['image']) ?>" alt=""><div><strong><?= h($pizza['name']) ?></strong><p><?= formatPeso($pizza['price']) ?></p></div></div>
  <p>This removes the pizza from the menu and current carts. Previous orders keep their original details. This action cannot be undone.</p>
  <?php if ($error): ?><div class="form-alert" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="delete.php?id=<?= (int)$pizza['id'] ?>" class="crud-actions">
    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
    <button class="btn btn-danger" type="submit" name="confirm" value="delete"><?= icon('trash') ?>Delete Pizza</button><a class="btn btn-light" href="view.php">Cancel</a>
  </form>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
