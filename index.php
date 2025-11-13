<?php
session_start();

// Exemple : vérifier si l’utilisateur est connecté
if (!isset($_SESSION['utilisateur'])) {
  header("Location: login.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Activities Hub - Tableau de bord</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

  <!-- Navbar -->
  <nav class="navbar navbar-light bg-white shadow-sm px-4">
    <a class="navbar-brand fw-bold fs-4" href="index.php">Activities Hub</a>
    <div>
      <span class="me-3 text-muted">Bonjour, <?= htmlspecialchars($_SESSION['utilisateur']) ?></span>
      <a href="logout.php" class="btn btn-outline-danger">Déconnexion</a>
    </div>
  </nav>

  <!-- Contenu principal -->
  <div class="container mt-5">
    <h2 class="mb-4">Vos activités</h2>

    <!-- Exemple : affichage d’activités (statique ici, à remplacer par du SQL plus tard) -->
    <div class="row g-3">
      <div class="col-md-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Randonnée dans l’Atlas</h5>
            <p class="card-text text-muted">Une belle sortie en montagne ce week-end.</p>
            <button class="btn btn-primary btn-sm">Voir plus</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
