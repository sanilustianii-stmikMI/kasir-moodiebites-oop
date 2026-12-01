<?php
require_once 'Auth.php';

$auth = new Auth();
if ($auth->isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error = "";
if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if ($auth->login($username, $password)) {
        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Kasir MoodieBites</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">

<div class="login-box">
    <h2>MoodieBites POS</h2>
    <p class="subtitle">Silakan masuk untuk mengakses sistem kasir</p>

    <?php if ($error != ""): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="login-group">
            <label>Username</label>
            <input type="text" name="username" placeholder="Masukkan username" required autofocus>
        </div>
        <div class="login-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Masukkan password" required>
        </div>
        <button type="submit" name="login" class="btn-primary">Masuk</button>
    </form>

    <div class="demo-info">
        <strong>Akun Akses:</strong><br>
        Admin: <code>admin</code> / <code>admin123</code><br>
        Kasir: <code>kasir</code> / <code>kasir123</code>
    </div>
</div>

</body>
</html>