<?php
require_once __DIR__ . '/includes/crud.php';
$pizza = findPizza();
$id = (int)$pizza['id'];
$pageTitle = 'Edit pizza.';
$isEdit = true;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $pizza = pizzaInput();
    $errors = validatePizza($pizza);
    if (!$errors) {
        try {
            // UPDATE: only the selected record changes.
            $query = database()->prepare('UPDATE pizzas SET name = ?, description = ?, price = ?, image = ? WHERE id = ?');
            $query->execute([$pizza['name'], $pizza['description'], $pizza['price'], $pizza['image'], $id]);
            $_SESSION['flash'] = ['type'=>'success', 'message'=>'Pizza updated successfully.'];
            header('Location: view.php');
            exit;
        } catch (PDOException $error) { $errors[] = saveError($error); }
    }
    http_response_code(422);
}
require __DIR__ . '/includes/pizza_form.php';
