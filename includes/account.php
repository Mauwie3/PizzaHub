<?php
require_once __DIR__ . '/../config/database.php';
function currentUser(): ?array {
    static $loaded=false, $user=null;
    if ($loaded) return $user;
    $loaded=true;
    // Preserve the previously authenticated owner without treating new customers as staff.
    if (empty($_SESSION['user_id']) && !empty($_SESSION['logged_in']) && ($_SESSION['username'] ?? '')==='student') {
        $id=database()->query("SELECT id FROM users WHERE username='student' AND role='admin'")->fetchColumn();
        if ($id) $_SESSION['user_id']=(int)$id;
    }
    if (!empty($_SESSION['user_id'])) {
        $query=database()->prepare('SELECT id,username,full_name,email,role,phone,address FROM users WHERE id=?');
        $query->execute([(int)$_SESSION['user_id']]);
        $user=$query->fetch() ?: null;
    }
    if (!$user) unset($_SESSION['logged_in'],$_SESSION['username'],$_SESSION['user_id']);
    return $user;
}
function requireUser(): array {
    $user=currentUser();
    if (!$user) {
        flash('Sign in to continue. Your cart is waiting for you.', 'info');
        redirect('login.php?next='.rawurlencode(safeNext(basename($_SERVER['SCRIPT_NAME']))));
    }
    return $user;
}
function isAdmin(): bool { return (currentUser()['role'] ?? '')==='admin'; }
function requireAdmin(): array {
    $user=requireUser();
    if ($user['role']!=='admin') friendlyError(403,'This page is for our team.','Browse the menu or visit your account to continue.');
    return $user;
}
function signIn(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']=(int)$user['id'];
    $_SESSION['username']=$user['username'];
    $_SESSION['logged_in']=true;
    $_SESSION['csrf_token']=bin2hex(random_bytes(32));
    unset($_SESSION['last_order_id'],$_SESSION['checkout_tokens']);
}
function validateContact(string $name, string $phone, string $address): array {
    $errors=[];
    if (mb_strlen($name)<2 || mb_strlen($name)>100) $errors[]='Enter your full name (2–100 characters).';
    if (!preg_match('/^[+0-9() .-]{7,24}$/D',$phone) || strlen(preg_replace('/\D/','',$phone))<7 || strlen(preg_replace('/\D/','',$phone))>15) $errors[]='Enter a valid contact number.';
    if (mb_strlen($address)<10 || mb_strlen($address)>500) $errors[]='Enter your complete delivery address (10–500 characters).';
    return $errors;
}
