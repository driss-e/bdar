<?php
session_start();
require_once("database.php");

// 1. Sécurité : Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['utilisateur'])) {
    header("Location: login.php");
    exit();
}

// Récupérer l'utilisateur connecté et son ID
$utilisateur = $_SESSION['utilisateur'];
$idCreateur = $utilisateur['id']; // Correspond à idCreateur dans la table activite

$erreur = null;
$succes = null;

// 2. Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupérer et nettoyer les données
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $lieu = trim($_POST['lieu']);
    $date = trim($_POST['date']);
    $nbPlaces = trim($_POST['nbPlaces']);
    $imageUrl = trim($_POST['imageUrl'] ?? null);
    if (empty($imageUrl)) {
        $imageUrl = null;
    }

    // 3. Validation des données
    if (empty($titre) || empty($lieu) || empty($date) || empty($nbPlaces)) {
        $erreur = "Les champs titre, lieu, date et nombre de places sont obligatoires.";
    } elseif (strtotime($date) < strtotime(date('Y-m-d'))) {
        $erreur = "La date de l'activité ne peut pas être dans le passé.";
    } elseif (!is_numeric($nbPlaces) || $nbPlaces <= 0) {
        $erreur = "Le nombre de places doit être un nombre positif.";
    } else {
        // 4. Insertion dans la base de données (activité ET inscription)
        try { // <-- Accolade ouvrante du try
            // Débuter la transaction
            $pdo->beginTransaction();

            // Insertion de l'activité
            $sql_activite = $pdo->prepare("
                INSERT INTO activite (titre, lieu, date, description, nbPlaces, idCreateur, imageUrl)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $sql_activite->execute([
                $titre,
                $lieu,
                $date,
                $description,
                $nbPlaces,
                $idCreateur,
                $imageUrl
            ]);

            // Récupérer l'ID de l'activité qui vient d'être créée
            $id_nouvelle_activite = $pdo->lastInsertId();

            // Inscrire automatiquement le créateur
            $sql_inscription = $pdo->prepare("
                INSERT INTO inscription (idUtilisateur, idActivite)
                VALUES (?, ?)
            ");
            $sql_inscription->execute([$idCreateur, $id_nouvelle_activite]);

            // Valider la transaction (tout s'est bien passé)
            $pdo->commit();

            $succes = "Activité créée avec succès ! Vous y êtes automatiquement inscrit.";

        } catch (PDOException $e) { // <-- 'catch' commence ici, après la fermeture du try
            // Annuler la transaction en cas d'erreur
            $pdo->rollBack();
            $erreur = "Erreur lors de la création de l'activité ou de l'inscription automatique : " . $e->getMessage();
        } // <-- Accolade fermante du catch
    } // <-- Accolade fermante du 'else' de validation
} // <-- Accolade fermante du 'if ($_SERVER["REQUEST_METHOD"] == "POST")'

/**
 * Fonction pour obtenir la première lettre du nom.
 */
function getInitial($name) {
    return !empty($name) ? htmlspecialchars(strtoupper(mb_substr($name, 0, 1))) : '?';
}
?>

<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer une activité - Activities Hub</title>
    <link rel="icon" type="image/png" href="images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            background-color: #f4f7fc;
            font-family: 'Poppins', sans-serif;
            color: #333;
        }
        .navbar {
            background-color: #ffffff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 12px 24px;
        }
        .navbar-brand i {
            color: #5A48F8;
            font-size: 1.5rem;
            vertical-align: middle;
        }
        .navbar-brand span {
            font-weight: 700;
            font-size: 1.5rem;
            vertical-align: middle;
            margin-left: 8px;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #5A48F8;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
        }
        .user-name {
            font-weight: 600;
            color: #212529;
        }
        .logout-link {
            color: #6c757d;
            font-size: 1.5rem;
            transition: color 0.2s;
        }
        .logout-link:hover { color: #dc3545; }

        .create-btn {
            background-color: #5A48F8;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 600;
            transition: background 0.3s;
            white-space: nowrap;
        }
        .create-btn:hover {
            background-color: #4737d6;
            color: white;
        }

        .form-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.07);
            background-color: #ffffff;
            padding: 2.5rem;
            max-width: 900px;
            margin: 0 auto;
        }
        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.5rem;
        }
        .form-control, .form-select {
            border-radius: 12px;
            padding: 12px 20px;
            background-color: #ffffff;
            border: 1px solid #e0e0e0;
            font-size: 0.95rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #5A48F8;
            box-shadow: 0 0 0 3px rgba(90, 72, 248, 0.15);
        }

        .btn-cancel {
            background-color: #f4f7fc;
            border: 1px solid #e0e0e0;
            color: #333;
            font-weight: 600;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-cancel:hover {
            background-color: #e9ecef;
            border-color: #d1d5db;
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <a class="navbar-brand" href="accueil.php">
            <i class="bi bi-calendar3-week"></i>
            <span>Activities Hub</span>
        </a>
        <div class="d-flex align-items-center">
            <span class="user-avatar me-2">
                <?= getInitial($utilisateur['nom'] ?? '') ?>
            </span>
            <span class="user-name me-3">
                <?= htmlspecialchars($utilisateur['nom'] ?? 'Utilisateur') ?>
            </span>
            <a href="logout.php" class_name="logout-link" title="Déconnexion">
                <i class="bi bi-box-arrow-right logout-link"></i>
            </a>
        </div>
    </nav>

    <main class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">
                <div class="form-card">
                    <h3 class="mb-4">Créer une nouvelle activité</h3>

                    <?php if ($erreur): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars($erreur) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($succes): ?>
                        <div class="alert alert-success" role="alert">
                            <?= htmlspecialchars($succes) ?>
                            <a href="accueil.php" class="alert-link ms-2">Retour à l'accueil</a>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="row g-3">

                        <div class="col-12">
                            <label for="titre" class="form-label">Titre de l'activité</label>
                            <input type="text" class="form-control" id="titre" name="titre" required>
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="5"></textarea>
                        </div>

                        <div class="col-12">
                            <label for="imageUrl" class="form-label">URL de l'image (Optionnel)</label>
                            <input type="url" class="form-control" id="imageUrl" name="imageUrl" placeholder="https://exemple.com/image.jpg">
                            <div class="form-text">Collez ici l'adresse web d'une image pour illustrer l'activité.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="date" name="date" required>
                        </div>

                        <div class="col-md-6">
                            <label for="lieu" class="form-label">Lieu</label>
                            <input type="text" class="form-control" id="lieu" name="lieu" placeholder="ex: Parc de la Tête d'Or, Lyon" required>
                        </div>

                        <div class="col-md-6">
                            <label for="nbPlaces" class="form-label">Nombre maximum de participants</label>
                            <input type="number" class="form-control" id="nbPlaces" name="nbPlaces" min="1" placeholder="10" required>
                        </div>

                        <div class="col-12 mt-4 d-flex justify-content-start gap-2">
                            <button type="submit" class="btn create-btn">Créer l'activité</button>
                            <a href="accueil.php" class="btn btn-cancel">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>