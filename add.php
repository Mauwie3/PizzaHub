<?php
require_once __DIR__ . '/includes/crud.php';
$pageTitle = 'Add a pizza.';
$isEdit = false;
$errors = [];
$pizza = ['name'=>'', 'description'=>'', 'price'=>'', 'image'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPhoto = readPizzaForm($pizza, $errors);
    if (!$errors) {
        try {
            // CREATE: save a new pizza permanently in MySQL.
            $query = database()->prepare('INSERT INTO pizzas (name, description, price, image) VALUES (?, ?, ?, ?)');
            $query->execute([$pizza['name'], $pizza['description'], $pizza['price'], $pizza['image']]);
            $_SESSION['flash'] = ['type'=>'success', 'message'=>'Pizza added successfully.'];
            header('Location: view.php');
            exit;
        } catch (PDOException $error) {
            $errors[] = saveError($error);
            removePhoto($newPhoto);
            if ($newPhoto !== null) { $pizza['image'] = ''; $errors[] = 'Choose your photo again before you save.'; }
        }
    }
    http_response_code(422);
}
require __DIR__ . '/includes/pizza_form.php';
