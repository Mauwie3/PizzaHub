<?php
require_once __DIR__ . '/includes/account.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $_SESSION=[];
    session_regenerate_id(true);
    $_SESSION['csrf_token']=bin2hex(random_bytes(32));
    flash('You have been signed out. See you next time!');
    redirect('index.php');
}
if (!currentUser()) redirect('index.php');
$pageTitle='Sign Out';
require __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container empty-state narrow-content"><h1>Ready to sign out?</h1><p>Your orders and account details will be here when you return.</p><form method="post" action="logout.php"><?= csrfField() ?><button class="btn btn-primary" type="submit">Sign Out</button> <a class="btn btn-light" href="profile.php">Stay Signed In</a></form></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
