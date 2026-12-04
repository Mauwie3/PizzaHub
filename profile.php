<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle='My Account'; $errors=[];
$fullName=$user['full_name']; $email=$user['email']??''; $phone=$user['phone']; $address=$user['address'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $fullName=inputText($_POST,'full_name'); $email=strtolower(inputText($_POST,'email')); $phone=inputText($_POST,'phone'); $address=inputText($_POST,'address');
    if (mb_strlen($fullName)<2 || mb_strlen($fullName)>100) $errors[]='Enter your full name (2–100 characters).';
    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254) $errors[]='Enter a valid email address.';
    if ($phone!=='' && (!preg_match('/^[+0-9() .-]{7,24}$/D',$phone) || strlen(preg_replace('/\D/','',$phone))<7 || strlen(preg_replace('/\D/','',$phone))>15)) $errors[]='Enter a valid contact number.';
    if ($address!=='' && (mb_strlen($address)<10 || mb_strlen($address)>500)) $errors[]='Enter a complete address (10–500 characters).';
    if (!$errors) {
        try {
            database()->prepare('UPDATE users SET full_name=?,email=?,phone=?,address=? WHERE id=?')->execute([$fullName,$email,$phone,$address,$user['id']]);
            flash('Your details have been updated.'); redirect('profile.php');
        } catch (PDOException $error) {
            if (($error->errorInfo[1]??0)===1062) $errors[]='That email address is already in use.'; else throw $error;
        }
    }
    http_response_code(422);
}
$query=database()->prepare('SELECT COUNT(*) FROM orders WHERE user_id=?'); $query->execute([$user['id']]); $orderCount=(int)$query->fetchColumn();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero compact"><div class="container"><span class="eyebrow">Your little corner of PizzaHub</span><h1>My account.</h1><p>Welcome back, <?= h($user['full_name']) ?>. Make your next order a little easier.</p></div></section>
<section class="section"><div class="container account-layout">
 <aside class="account-sidebar"><div class="profile-avatar"><?= h(mb_strtoupper(mb_substr($user['full_name'],0,1))) ?></div><h2><?= h($user['full_name']) ?></h2><p class="muted">@<?= h($user['username']) ?></p><div class="stat-card"><strong><?= $orderCount ?></strong><span><?= $orderCount===1?'order placed':'orders placed' ?></span></div><a class="btn btn-light btn-block" href="orders.php"><?= icon('receipt') ?>View My Orders</a><?php if (isAdmin()): ?><a class="btn btn-light btn-block" href="dashboard.php"><?= icon('chart-bar') ?>Dashboard</a><a class="btn btn-light btn-block" href="view.php"><?= icon('pizza') ?>Manage Menu</a><a class="btn btn-light btn-block" href="manage_orders.php"><?= icon('moped') ?>Manage Orders</a><?php endif; ?><form method="post" action="logout.php"><?= csrfField() ?><button class="btn btn-outline btn-block" type="submit"><?= icon('sign-out') ?>Sign Out</button></form></aside>
 <div class="auth-card"><h2>Your details</h2><p class="muted">Save your contact number and address for faster checkout.</p><?php require __DIR__ . '/includes/form_errors.php'; ?>
 <form method="post" action="profile.php" class="form-stack" data-submit-lock><?= csrfField() ?>
 <label>Full name<input name="full_name" value="<?= h($fullName) ?>" minlength="2" maxlength="100" autocomplete="name" required></label>
 <label>Email address<input name="email" type="email" value="<?= h($email) ?>" maxlength="254" autocomplete="email" required></label>
 <label>Contact number <span class="optional">Optional</span><input name="phone" type="tel" value="<?= h($phone) ?>" maxlength="24" autocomplete="tel"></label>
 <label>Delivery address <span class="optional">Optional</span><textarea name="address" rows="3" maxlength="500" autocomplete="street-address"><?= h($address) ?></textarea></label>
 <button class="btn btn-primary" type="submit">Save Details</button></form></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
