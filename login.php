<?php
session_start();
require_once("database.php");

if (isset($_POST["login"])) {
    $email = trim($_POST["email"]);
    $mot_de_passe = trim($_POST["mot_de_passe"]);

    if (!empty($email) && !empty($mot_de_passe)) {
        $sql = $pdo->prepare("SELECT * FROM utilisateur WHERE email = ? AND motDePasse = ?");
        $sql->execute([$email, $mot_de_passe]);

        if ($sql->rowCount() >= 1) {
            $_SESSION['utilisateur'] = $sql->fetch(PDO::FETCH_ASSOC);
            header("Location: accueil.php");
            exit();
        } else {
            $erreur = "Email ou mot de passe incorrect !";
        }
    } else {
        $erreur = "Tous les champs sont obligatoires !";
    }
}
?>

<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - Activities Hub</title>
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
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
            padding: 40px 30px;
            max-width: 400px;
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
        <p class="text-muted mb-4">Connectez-vous pour découvrir des activités</p>

        <?php if (isset($erreur)) : ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3 text-start">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="votre@email.com" required>
            </div>

            <div class="mb-3 text-start">
                <label for="mot_de_passe" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" placeholder="********" required>
            </div>

            <button type="submit" name="login" class="btn btn-primary w-100">Se connecter</button>
        </form>

        <div class="text-muted mt-4">
            Pas encore de compte ? <a href="inscription.php">S’inscrire</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
