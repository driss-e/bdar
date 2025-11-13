<?php
session_start();
require_once("database.php");

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['utilisateur'])) {
    header("Location: login.php");
    exit();
}

$utilisateur = $_SESSION['utilisateur'];
$user_id = $utilisateur['id'];
$message = "";

// Vérifier si un ID est passé en paramètre
if (!isset($_GET['id'])) {
    header("Location: mes_activites.php");
    exit();
}

$id = (int) $_GET['id'];

// --- FONCTION POUR RÉCUPÉRER L'ACTIVITÉ ---
// (SELECT * inclut imageUrl si la colonne existe)
function getActivite($pdo, $id, $user_id) {
    try {
        $sql = $pdo->prepare("SELECT * FROM activite WHERE id = ? AND idCreateur = ?");
        $sql->execute([$id, $user_id]);
        return $sql->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Afficher l'erreur de manière plus sécurisée en production
        error_log("Erreur DB getActivite : " . $e->getMessage());
        // Pour le développement, on peut laisser die() mais attention aux infos sensibles
         die("<div class='alert alert-danger text-center'>❌ Erreur DB : " . $e->getMessage() . "</div>");
    }
}

// 1. Récupérer les infos de l’activité (premier chargement)
$activite = getActivite($pdo, $id, $user_id);

if (!$activite) {
    // Peut-être ajouter un message flash ici
    header("Location: mes_activites.php");
    exit();
}

// Si formulaire soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']); // Utiliser trim est une bonne pratique
    $lieu = trim($_POST['lieu']);
    $date = $_POST['date']; // Doit être YYYY-MM-DD
    $description = trim($_POST['description']);
    $nbPlaces = trim($_POST['nbPlaces']);
    // --- AJOUT : Récupérer l'URL de l'image ---
    $imageUrl = trim($_POST['imageUrl'] ?? null);
     if (empty($imageUrl)) {
         $imageUrl = null; // S'assurer que c'est bien NULL si vide
     }
    // --- FIN AJOUT ---

    // Validation
    // (Ajout de contrôles pour nbPlaces et date)
    if (empty($titre) || empty($lieu) || empty($date) || empty($description) || empty($nbPlaces)) {
         $message = "<div class='alert alert-warning text-center'>⚠️ Tous les champs (sauf l'URL de l'image) sont obligatoires.</div>";
    } elseif (strtotime($date) < strtotime(date('Y-m-d')) && $date !== date('Y-m-d', strtotime($activite['date'])) ) { // Permet de garder la date passée si elle n'est pas modifiée
         $message = "<div class='alert alert-warning text-center'>⚠️ La date de l'activité ne peut pas être mise dans le passé.</div>";
    } elseif (!is_numeric($nbPlaces) || $nbPlaces <= 0) {
         $message = "<div class='alert alert-warning text-center'>⚠️ Le nombre de places doit être un nombre positif.</div>";
    // Optionnel : Valider l'URL
    // elseif ($imageUrl !== null && !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
    //      $message = "<div class='alert alert-warning text-center'>⚠️ L'URL de l'image n'est pas valide.</div>";
    // }
    } else {
        try {
            // --- MODIFICATION : Ajouter imageUrl à la requête UPDATE ---
            $update = $pdo->prepare("UPDATE activite
                                     SET titre=?, lieu=?, date=?, description=?, nbPlaces=?, imageUrl=?
                                     WHERE id=? AND idCreateur=?");
            $update->execute([$titre, $lieu, $date, $description, (int)$nbPlaces, $imageUrl, $id, $user_id]);
            // --- FIN MODIFICATION ---

            $message = "<div class='alert alert-success text-center'>✅ Activité modifiée avec succès.</div>";

            // Re-charger les données pour afficher les nouvelles valeurs dans le formulaire
            $activite = getActivite($pdo, $id, $user_id);

        } catch (PDOException $e) {
            $message = "<div class='alert alert-danger text-center'>❌ Erreur lors de la modification : " . $e->getMessage() . "</div>";
        }
    }
}

// Préparer la date pour l'input type="date"
$date_value = date('Y-m-d', strtotime($activite['date']));

// ✨ AJOUT : Fonction pour initiales
function getInitial($name) {
    return !empty($name) ? htmlspecialchars(strtoupper(mb_substr($name, 0, 1))) : '?';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier l’activité - Activities Hub</title>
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
        .navbar-brand i { color: #5A48F8; font-size: 1.5rem; vertical-align: middle; }
        .navbar-brand span { font-weight: 700; font-size: 1.5rem; vertical-align: middle; margin-left: 8px; }
        .user-avatar { width: 40px; height: 40px; border-radius: 50%; background-color: #5A48F8; color: white; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 1.1rem; }
        .user-name { font-weight: 600; color: #212529; }
        .logout-link { color: #6c757d; font-size: 1.5rem; transition: color 0.2s; }
        .logout-link:hover { color: #dc3545; }

        .create-btn { /* Style pour le bouton Enregistrer */
            background-color: #5A48F8;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 600;
            transition: background 0.3s;
            white-space: nowrap;
        }
        .create-btn:hover { background-color: #4737d6; color: white; }

        .form-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.07);
            background-color: #ffffff;
            padding: 2.5rem;
            max-width: 900px;
            margin: 0 auto;
        }
        .form-label { font-weight: 600; color: #495057; margin-bottom: 0.5rem; }
        .form-control, .form-select {
            border-radius: 12px; padding: 12px 20px; background-color: #ffffff;
            border: 1px solid #e0e0e0; font-size: 0.95rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #5A48F8;
            box-shadow: 0 0 0 3px rgba(90, 72, 248, 0.15);
        }

        .btn-cancel { /* Style repris pour Annuler */
            background-color: #f4f7fc; border: 1px solid #e0e0e0; color: #333;
            font-weight: 600; padding: 12px 24px; border-radius: 12px;
            text-decoration: none; transition: all 0.2s;
        }
        .btn-cancel:hover { background-color: #e9ecef; border-color: #d1d5db; }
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

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="form-card">

                <h3 class="mb-4 text-center fw-bold" style="color:#5A48F8;">
                    <i class="bi bi-pencil-square me-2"></i> Modifier l’activité
                </h3>

                <div class="mb-4">
                    <?= $message ?>
                </div>

                <?php if ($activite): ?>
                <form method="POST" class="row g-3">
                    <div class="col-12">
                        <label for="titre" class="form-label">Titre</label>
                        <input type="text" id="titre" name="titre" class="form-control" value="<?= htmlspecialchars($activite['titre']) ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4" required><?= htmlspecialchars($activite['description']) ?></textarea>
                    </div>

                    <div class="col-12">
                        <label for="imageUrl" class="form-label">URL de l'image (Optionnel)</label>
                        <input type="url" class="form-control" id="imageUrl" name="imageUrl" placeholder="https://exemple.com/image.jpg" value="<?= htmlspecialchars($activite['imageUrl'] ?? '') ?>">
                        <div class="form-text">Laissez vide pour ne pas avoir d'image ou pour supprimer l'image actuelle.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" id="date" name="date" class="form-control" value="<?= htmlspecialchars($date_value) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="lieu" class="form-label">Lieu</label>
                        <input type="text" id="lieu" name="lieu" class="form-control" value="<?= htmlspecialchars($activite['lieu']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="nbPlaces" class="form-label">Nombre maximum de participants</label>
                        <input type="number" id="nbPlaces" name="nbPlaces" class="form-control" min="1" value="<?= htmlspecialchars($activite['nbPlaces']) ?>" required>
                    </div>

                    <div class="col-12 mt-4 d-flex justify-content-start gap-2">
                         <button type="submit" class="btn create-btn">
                            <i class="bi bi-save me-2"></i> Enregistrer les modifications
                        </button>
                        <a href="mes_activites.php" class="btn btn-cancel">
                           Annuler
                        </a>
                    </div>
                </form>
                 <?php else: ?>
                    <div class="alert alert-warning">Activité non trouvée ou vous n'avez pas la permission de la modifier.</div>
                    <a href="mes_activites.php" class="btn btn-secondary">Retour à mes activités</a>
                 <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>