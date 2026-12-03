<?php
require_once __DIR__ . '/account.php';
requireAdmin();
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/photos.php';
function pizzaImages(): array {
    $images = [];
    foreach (glob(__DIR__ . '/../images/*_pizza.png') as $path) {
        $images['images/' . basename($path)] = ucwords(str_replace('_', ' ', pathinfo($path, PATHINFO_FILENAME)));
    }
    return $images + uploadedPhotos();
}
function pizzaInput(): array {
    return [
        'name' => inputText($_POST, 'name'),
        'description' => inputText($_POST, 'description'),
        'price' => inputText($_POST, 'price'),
        'image' => inputText($_POST, 'image'),
    ];
}
function validatePizza(array $pizza): array {
    $errors = [];
    if ($pizza['name'] === '' || mb_strlen($pizza['name']) > 100) $errors[] = 'Enter a pizza name from 1 to 100 characters.';
    if ($pizza['description'] === '' || mb_strlen($pizza['description']) > 1000) $errors[] = 'Enter a description from 1 to 1,000 characters.';
    if (!preg_match('/^\d{1,6}(?:\.\d{1,2})?$/D', $pizza['price']) || (float)$pizza['price'] <= 0 || (float)$pizza['price'] > 999999.99) {
        $errors[] = 'Price must be from 0.01 to 999,999.99, with at most two decimal places.';
    }
    // An uploaded photo is checked by savePhoto(), so it replaces the choice from the list.
    if (!photoWasSent() && !array_key_exists($pizza['image'], pizzaImages())) $errors[] = 'Upload a photo or choose one from the list.';
    return $errors;
}
// Checks the form and saves its photo, if there is one. Returns the path of a newly saved photo.
function readPizzaForm(array &$pizza, array &$errors): ?string {
    if (formWasTooLarge()) { $errors[] = 'The photo is too large. Use one that is 5 MB or smaller.'; return null; }
    verifyCsrf();
    $chosen = $pizza['image'];
    $pizza = pizzaInput();
    $errors = validatePizza($pizza);
    if (!photoWasSent()) return null;
    $photo = null;
    if (!$errors) {
        $error = '';
        $photo = savePhoto($pizza['name'], $error);
        if ($photo === null) $errors[] = $error;
        else $pizza['image'] = $photo;
    }
    if ($photo === null) {
        $errors[] = 'Choose your photo again before you save.';
        if (!array_key_exists($pizza['image'], pizzaImages())) $pizza['image'] = $chosen;
    }
    return $photo;
}
function findPizza(): array {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $query = database()->prepare('SELECT * FROM pizzas WHERE id = ?');
    $query->execute([$id ?: 0]);
    $pizza = $query->fetch();
    if (!$pizza) {
        http_response_code(404);
        $pageTitle = 'Pizza not found';
        require __DIR__ . '/header.php';
        echo '<section class="section"><div class="container empty-state"><h1>Pizza not found</h1><p>It may have already been deleted.</p><a class="btn btn-primary" href="view.php">Back to Manage Pizzas</a></div></section>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $pizza;
}
function saveError(PDOException $error): string {
    if (($error->errorInfo[1] ?? null) === 1062) return 'A pizza with that name already exists. Choose a different name.';
    error_log('PizzaHub save: ' . $error->getMessage());
    return 'The pizza could not be saved. Please try again.';
}
