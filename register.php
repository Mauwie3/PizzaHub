<?php
require_once __DIR__ . '/includes/account.php';
$pageTitle='Create Account';
$next=safeNext(inputText($_GET,'next') ?: inputText($_POST,'next'));
if (currentUser()) redirect('profile.php');
$errors=[]; $fullName=''; $username=''; $email='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $fullName=inputText($_POST,'full_name'); $username=inputText($_POST,'username'); $email=strtolower(inputText($_POST,'email'));
    $password=is_string($_POST['password']??null)?$_POST['password']:'';
    $confirm=is_string($_POST['confirm_password']??null)?$_POST['confirm_password']:'';
    if (mb_strlen($fullName)<2 || mb_strlen($fullName)>100) $errors[]='Enter your full name (2–100 characters).';
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/D',$username)) $errors[]='Choose a username with 3–30 letters, numbers, or underscores.';
    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254) $errors[]='Enter a valid email address.';
    if (strlen($password)<8 || strlen($password)>72) $errors[]='Use a password with 8–72 characters.';
    if ($password!==$confirm) $errors[]='Your passwords don’t match.';
    if (!$errors) {
        try {
            $query=database()->prepare('INSERT INTO users (username, full_name, email, password_hash) VALUES (?, ?, ?, ?)');
            $query->execute([$username,$fullName,$email,password_hash($password,PASSWORD_DEFAULT)]);
            signIn(['id'=>database()->lastInsertId(),'username'=>$username]);
            flash('Welcome to PizzaHub, '.$fullName.'! Your account is ready.');
            redirect($next);
        } catch (PDOException $error) {
            if (($error->errorInfo[1]??0)===1062) $errors[]='That username or email is already in use. Try signing in or choose another.';
            else throw $error;
        }
    }
    http_response_code(422);
}
require __DIR__ . '/includes/header.php';
?>
<section class="auth-section"><div class="container auth-layout">
  <div class="auth-intro"><span class="eyebrow">Make yourself at home</span><h1>Your favorites.<br>One happy place.</h1><p>Create an account to order your way and keep all your pizza nights in one place.</p><div class="auth-photo"><img src="images/cheese_pizza.png" alt="Cheese pizza ready to share"></div></div>
  <div class="auth-card"><span class="auth-badge">Join the table</span><h2>Create account</h2><p class="muted">All fields are required.</p>
    <?php require __DIR__ . '/includes/form_errors.php'; ?>
    <form method="post" action="register.php" class="form-stack" data-submit-lock>
      <?= csrfField() ?><input type="hidden" name="next" value="<?= h($next) ?>">
      <label>Full name<input name="full_name" value="<?= h($fullName) ?>" minlength="2" maxlength="100" autocomplete="name" required></label>
      <label>Email address<input name="email" type="email" value="<?= h($email) ?>" maxlength="254" autocomplete="email" required></label>
      <label>Username<input name="username" value="<?= h($username) ?>" minlength="3" maxlength="30" pattern="[A-Za-z0-9_]{3,30}" autocomplete="username" aria-describedby="username-help" required><small id="username-help">3–30 letters, numbers, or underscores.</small></label>
      <label>Password<span class="password-field"><input id="new-password" aria-label="Password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required><button type="button" class="password-toggle" data-password="new-password" aria-label="Show password">Show</button></span><small>At least 8 characters.</small></label>
      <label>Confirm password<input name="confirm_password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
      <button type="submit" class="btn btn-primary btn-lg btn-block">Create Account</button>
    </form><p class="auth-foot">Already have an account? <a href="login.php?next=<?= h($next) ?>">Sign in</a></p>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
