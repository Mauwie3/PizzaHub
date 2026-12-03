<?php
require_once __DIR__ . '/includes/crud.php';
$pizza = findPizza();
$id = (int)$pizza['id'];
$savedImage = $pizza['image'];
$pageTitle = 'Edit pizza.';
$isEdit = true;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPhoto = readPizzaForm($pizza, $errors);
    if (!$errors) {
        try {
            // UPDATE: only the selected record changes.
            $query = database()->prepare('UPDATE pizzas SET name = ?, description = ?, price = ?, image = ? WHERE id = ?');
            $query->execute([$pizza['name'], $pizza['description'], $pizza['price'], $pizza['image'], $id]);
            $_SESSION['flash'] = ['type'=>'success', 'message'=>'Pizza updated successfully.'];
            header('Location: view.php');
            exit;
        } catch (PDOException $error) {
            $errors[] = saveError($error);
            removePhoto($newPhoto);
            if ($newPhoto !== null) { $pizza['image'] = $savedImage; $errors[] = 'Choose your photo again before you save.'; }
        }
    }
    http_response_code(422);
}
require __DIR__ . '/includes/pizza_form.php';
