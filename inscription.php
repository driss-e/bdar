<?php
require_once("database.php");
session_start();

if (isset($_POST["register"])) {
    $nom = trim($_POST["nom"]);
    $email = trim($_POST["email"]);
    $mot_de_passe = trim($_POST["mot_de_passe"]);
    $confirm = trim($_POST["confirm"]);

    if (!empty($nom) && !empty($email) && !empty($mot_de_passe) && !empty($confirm)) {
        if ($mot_de_passe === $confirm) {
            // Vérifier si l'email existe déjà
            $check = $pdo->prepare("SELECT * FROM utilisateur WHERE email = ?");
            $check->execute([$email]);
            if ($check->rowCount() > 0) {
                $erreur = "Cet email est déjà utilisé !";
            } else {
                // Insérer l'utilisateur
                $insert = $pdo->prepare("INSERT INTO utilisateur (nom, email, motDePasse) VALUES (?, ?, ?)");
                $insert->execute([$nom, $email, $mot_de_passe]);
                $success = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
            }
        } else {
            $erreur = "Les mots de passe ne correspondent pas.";
        }
    } else {
        $erreur = "Tous les champs sont obligatoires.";
    }
}
?>

<!doctype html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inscription - Activities Hub</title>
  <link rel="icon" type="image/png" href="images/logo.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #f5f7ff, #e6e9ff);
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Inter', sans-serif;
    }

    .card {
      border: none;
      border-radius: 20px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.1);
      padding: 40px 30px;
      max-width: 420px;
      width: 100%;
    }

    .icon {
      background-color: #5A48F8;
      color: white;
      font-size: 2rem;
      border-radius: 50%;
      width: 70px;
      height: 70px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
    }

    .btn-primary {
      background-color: #5A48F8;
      border: none;
      border-radius: 10px;
      transition: background 0.3s;
    }

    .btn-primary:hover {
      background-color: #4737d6;
    }

    .form-control {
      border-radius: 10px;
      padding: 12px;
    }

    .text-muted a {
      color: #5A48F8;
      text-decoration: none;
      font-weight: 600;
    }

    .text-muted a:hover {
      text-decoration: underline;
    }
  </style>
</head>

<body>
  <div class="card text-center">
    <div class="icon">📅</div>
    <h3 class="mb-3">Activities Hub</h3>
    <p class="text-muted mb-4">Créez un compte pour découvrir des activités</p>

    <?php if (isset($erreur)) : ?>
      <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
    <?php elseif (isset($success)) : ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="post">
      <div class="mb-3 text-start">
        <label for="nom" class="form-label">Nom complet</label>
        <input type="text" class="form-control" id="nom" name="nom" placeholder="Votre nom" required>
      </div>

      <div class="mb-3 text-start">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email" placeholder="votre@email.com" required>
      </div>

      <div class="mb-3 text-start">
        <label for="mot_de_passe" class="form-label">Mot de passe</label>
        <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" placeholder="********" required>
      </div>

      <div class="mb-3 text-start">
        <label for="confirm" class="form-label">Confirmer le mot de passe</label>
        <input type="password" class="form-control" id="confirm" name="confirm" placeholder="********" required>
      </div>

      <button type="submit" name="register" class="btn btn-primary w-100">S’inscrire</button>
    </form>

    <div class="text-muted mt-4">
      Déjà un compte ? <a href="login.php">Connectez-vous</a>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
