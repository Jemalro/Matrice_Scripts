<?php
session_start();
if (!empty($_SESSION['admin_id'])) {
    header('Location: admin.php');
    exit;
}

$error = '';
$msg   = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'includes/db.php';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_id']       = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            header('Location: admin.php');
            exit;
        } else {
            $error = 'Identifiants incorrects.';
        }
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion Admin - Askil</title>
  <link rel="icon" href="Images/logo_askil.ico" type="image/x-icon">
  <style>
    html, body {
      margin: 0; padding: 0; height: 100%;
      background: url("ELEMENT 02.jpg") no-repeat center center fixed;
      background-size: cover;
      font-family: 'Segoe UI', Arial, sans-serif;
      display: flex; align-items: center; justify-content: center;
    }
    .login-box {
      background: rgba(45, 47, 60, 0.92);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border: 1px solid rgba(255,255,255,0.15);
      border-radius: 14px;
      padding: 40px 36px;
      width: 100%;
      max-width: 380px;
      box-shadow: 0 12px 40px rgba(0,0,0,0.5);
      color: #fff;
      text-align: center;
    }
    .login-box img { height: 60px; margin-bottom: 20px; }
    .login-box h1 { font-size: 20px; margin: 0 0 6px 0; color: #fff; }
    .login-box p.subtitle { font-size: 13px; color: rgba(255,255,255,0.5); margin: 0 0 28px 0; }
    .form-group { text-align: left; margin-bottom: 16px; }
    .form-group label { display: block; font-size: 13px; color: rgba(255,255,255,0.7); margin-bottom: 6px; }
    .form-group input {
      width: 100%; padding: 10px 12px; border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px; background: rgba(255,255,255,0.08); color: #fff;
      font-size: 14px; outline: none; box-sizing: border-box;
      transition: border-color 0.2s;
    }
    .form-group input:focus { border-color: #007BFF; }
    .btn-login {
      width: 100%; padding: 12px; background: #007BFF; color: #fff;
      border: none; border-radius: 8px; font-size: 15px; font-weight: bold;
      cursor: pointer; margin-top: 8px; transition: background 0.2s;
    }
    .btn-login:hover { background: #0056b3; }
    .error-msg { color: #ff6b6b; font-size: 13px; margin-bottom: 16px; }
    .info-msg  { color: #6bffb8; font-size: 13px; margin-bottom: 16px; }
    .back-link { display: block; margin-top: 18px; font-size: 12px; color: rgba(255,255,255,0.4); text-decoration: none; }
    .back-link:hover { color: rgba(255,255,255,0.7); }
  </style>
</head>
<body>
  <div class="login-box">
    <img src="Logo ASKIL BLANC@4x.png" alt="Logo Askil">
    <h1>Espace Administrateur</h1>
    <p class="subtitle">Connexion requise pour accéder au panneau d'administration</p>

    <?php if ($error): ?>
      <p class="error-msg">&#9888; <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($msg === 'created'): ?>
      <p class="info-msg">&#10003; Compte créé avec succès. Connectez-vous.</p>
    <?php elseif ($msg === 'exists'): ?>
      <p class="info-msg">Un compte admin existe déjà. Connectez-vous.</p>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="form-group">
        <label for="username">Nom d'utilisateur</label>
        <input type="text" id="username" name="username" required autocomplete="username"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn-login">Se connecter</button>
    </form>

    <a href="index.php" class="back-link">&#8592; Retour au site</a>
  </div>
</body>
</html>
