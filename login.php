<?php
require_once __DIR__ . '/includes/account.php';
$pageTitle='Sign In';
$next=safeNext(inputText($_GET,'next') ?: inputText($_POST,'next'));
if (currentUser()) redirect($next==='index.php'?'profile.php':$next);
$errors=[]; $identity='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $identity=inputText($_POST,'username');
    $password=is_string($_POST['password']??null)?$_POST['password']:'';
    if ($identity==='' || $password==='') $errors[]='Please enter your username or email and password.';
    elseif (mb_strlen($identity)>254 || strlen($password)>72) $errors[]='Incorrect username or password.';
    else {
        $key=hash('sha256',strtolower($identity).'|'.($_SERVER['REMOTE_ADDR']??''));
        $attempt=database()->prepare('SELECT attempts FROM login_attempts WHERE identity_key=? AND last_attempt > DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $attempt->execute([$key]);
        if ((int)$attempt->fetchColumn()>=8) $errors[]='Too many attempts. Please wait 15 minutes before trying again.';
        else {
            $query=database()->prepare('SELECT * FROM users WHERE username=? OR email=? LIMIT 1');
            $query->execute([$identity,$identity]);
            $account=$query->fetch();
            $valid=password_verify($password,$account['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            if ($account && $valid) {
                database()->prepare('DELETE FROM login_attempts WHERE identity_key=?')->execute([$key]);
                signIn($account);
                flash('Welcome back, '.$account['full_name'].'!');
                redirect($next);
            }
            database()->prepare('INSERT INTO login_attempts (identity_key,attempts,last_attempt) VALUES (?,1,NOW()) ON DUPLICATE KEY UPDATE attempts=IF(last_attempt < DATE_SUB(NOW(),INTERVAL 15 MINUTE),1,attempts+1),last_attempt=NOW()')->execute([$key]);
            $errors[]='Incorrect username or password.';
        }
    }
    http_response_code(422);
}
require __DIR__ . '/includes/header.php';
?>
<section class="auth-section"><div class="container auth-layout">
  <div class="auth-intro"><span class="eyebrow">Your next pizza night</span><h1>Good pizza.<br>Great to see you.</h1><p>Sign in to finish your order, save your delivery details, and find your favorites again.</p><div class="auth-photo"><img src="images/pepperoni_pizza.png" alt="Pepperoni pizza with melted mozzarella"></div></div>
  <div class="auth-card"><span class="auth-badge">PizzaHub account</span><h2>Welcome back</h2><p class="muted">A few details, then back to the good stuff.</p>
    <?php require __DIR__ . '/includes/form_errors.php'; ?>
    <form method="post" action="login.php" class="form-stack" data-submit-lock>
      <?= csrfField() ?><input type="hidden" name="next" value="<?= h($next) ?>">
      <label>Username or email<input name="username" value="<?= h($identity) ?>" maxlength="254" autocomplete="username" required></label>
      <label>Password<span class="password-field"><input id="login-password" aria-label="Password" name="password" type="password" maxlength="72" autocomplete="current-password" required><button type="button" class="password-toggle" data-password="login-password" aria-label="Show password">Show</button></span></label>
      <button type="submit" class="btn btn-primary btn-lg btn-block">Sign In</button>
    </form>
    <p class="auth-foot">New to PizzaHub? <a href="register.php?next=<?= h($next) ?>">Create an account</a></p>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
