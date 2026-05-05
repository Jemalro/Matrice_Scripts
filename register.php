<?php
session_start();
require_once 'includes/db.php';

// Si un admin existe déjà, cette page est inaccessible
$stmt = $pdo->query('SELECT COUNT(*) as cnt FROM admins');
$row  = $stmt->fetch();
if ($row['cnt'] > 0) {
    header('Location: login.php?msg=exists');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (!$username || !$password || !$confirm) {
        $error = 'Tous les champs sont obligatoires.';
    } elseif (strlen($username) < 3) {
        $error = 'Le nom d\'utilisateur doit faire au moins 3 caractères.';
    } elseif (strlen($password) < 8) {
        $error = 'Le mot de passe doit faire au moins 8 caractères.';
    } elseif ($password !== $confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, $hash]);
        header('Location: login.php?msg=created');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Créer le compte Admin - Askil</title>
  <link rel="icon" href="Images/logo_askil.ico" type="image/x-icon">
  <style>
    html, body {
      margin: 0; padding: 0; height: 100%;
      background: url("ELEMENT 02.jpg") no-repeat center center fixed;
      background-size: cover;
      font-family: 'Segoe UI', Arial, sans-serif;
      display: flex; align-items: center; justify-content: center;
    }
    .register-box {
      background: rgba(45, 47, 60, 0.92);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border: 1px solid rgba(255,255,255,0.15);
      border-radius: 14px;
      padding: 40px 36px;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 12px 40px rgba(0,0,0,0.5);
      color: #fff;
      text-align: center;
    }
    .register-box img { height: 60px; margin-bottom: 20px; }
    .register-box h1 { font-size: 20px; margin: 0 0 6px 0; color: #fff; }
    .register-box p.subtitle { font-size: 13px; color: rgba(255,255,255,0.5); margin: 0 0 8px 0; }
    .warning-banner {
      background: rgba(255, 180, 0, 0.15);
      border: 1px solid rgba(255, 180, 0, 0.4);
      border-radius: 8px;
      padding: 10px 14px;
      font-size: 12px;
      color: #ffd966;
      margin-bottom: 24px;
      text-align: left;
    }
    .form-group { text-align: left; margin-bottom: 16px; }
    .form-group label { display: block; font-size: 13px; color: rgba(255,255,255,0.7); margin-bottom: 6px; }
    .form-group input {
      width: 100%; padding: 10px 12px; border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px; background: rgba(255,255,255,0.08); color: #fff;
      font-size: 14px; outline: none; box-sizing: border-box;
      transition: border-color 0.2s;
    }
    .form-group input:focus { border-color: #007BFF; }
    .btn-register {
      width: 100%; padding: 12px; background: #28a745; color: #fff;
      border: none; border-radius: 8px; font-size: 15px; font-weight: bold;
      cursor: pointer; margin-top: 8px; transition: background 0.2s;
    }
    .btn-register:hover { background: #1e7e34; }
    .error-msg { color: #ff6b6b; font-size: 13px; margin-bottom: 16px; }
    .back-link { display: block; margin-top: 18px; font-size: 12px; color: rgba(255,255,255,0.4); text-decoration: none; }
    .back-link:hover { color: rgba(255,255,255,0.7); }
  </style>
</head>
<body>
  <div class="register-box">
    <img src="Logo ASKIL BLANC@4x.png" alt="Logo Askil">
    <h1>Créer le compte Admin</h1>
    <p class="subtitle">Cette page disparaîtra dès que le compte sera créé</p>

    <div class="warning-banner">
      &#9888; Cette opération est unique. Une fois le compte créé, cette page redirigera vers la connexion.
    </div>

    <?php if ($error): ?>
      <p class="error-msg">&#9888; <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="register.php">
      <div class="form-group">
        <label for="username">Nom d'utilisateur</label>
        <input type="text" id="username" name="username" required minlength="3"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="password">Mot de passe (min. 8 caractères)</label>
        <input type="password" id="password" name="password" required minlength="8">
      </div>
      <div class="form-group">
        <label for="confirm">Confirmer le mot de passe</label>
        <input type="password" id="confirm" name="confirm" required>
      </div>
      <button type="submit" class="btn-register">Créer le compte Admin</button>
    </form>

    <a href="index.php" class="back-link">&#8592; Retour au site</a>
  </div>
</body>
</html>
