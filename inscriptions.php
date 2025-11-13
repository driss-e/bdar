<?php
session_start();
require_once("database.php");

// --- AJOUT : Afficher les messages Flash ---
$flash_message = null;
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    $flash_type = $_SESSION['flash_type'] ?? 'info';
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
}
// --- FIN DE L'AJOUT ---

// 1️⃣ Sécurité : Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['utilisateur'])) {
    header("Location: login.php");
    exit();
}

// 2️⃣ Informations utilisateur connecté
$utilisateur = $_SESSION['utilisateur'];
$user_id = $utilisateur['id'];

// 3️⃣ Récupération des données
try {
    // --- Requêtes pour les Compteurs des Onglets ---
    $all_activities_count = $pdo->query("SELECT COUNT(*) FROM activite")->fetchColumn();
    $sql_my_count = $pdo->prepare("SELECT COUNT(*) FROM activite WHERE idCreateur = ?");
    $sql_my_count->execute([$user_id]);
    $my_activities_count = $sql_my_count->fetchColumn();
    $sql_ins_count = $pdo->prepare("SELECT COUNT(*) FROM inscription WHERE idUtilisateur = ?");
    $sql_ins_count->execute([$user_id]);
    $my_inscriptions_count = $sql_ins_count->fetchColumn();

    // --- Requête Principale : Activités où l'utilisateur est INSCRIT (a.* inclut imageUrl) ---
    $sql_my_list = $pdo->prepare("
        SELECT
            a.*,
            u.nom AS createur_nom,
            (SELECT COUNT(*) FROM inscription i WHERE i.idActivite = a.id) AS participants_count
        FROM
            activite a
        JOIN
            inscription i ON a.id = i.idActivite
        JOIN
            utilisateur u ON a.idCreateur = u.id
        WHERE
            i.idUtilisateur = ?
        ORDER BY
            a.date ASC
    ");
    $sql_my_list->execute([$user_id]);
    $my_inscriptions_list = $sql_my_list->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $erreur_db = "Erreur lors de la récupération des données : " . $e->getMessage();
}

// Fonction pour initiales
function getInitial($name) {
    return !empty($name) ? htmlspecialchars(strtoupper(mb_substr($name, 0, 1))) : '?';
}
?>

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes Inscriptions - Activities Hub</title>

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
        .search-bar { border-radius: 12px; padding: 12px 20px; background-color: #ffffff; border: 1px solid #e0e0e0; font-size: 0.95rem; }
        .search-bar:focus { border-color: #5A48F8; box-shadow: 0 0 0 3px rgba(90, 72, 248, 0.15); }
        .create-btn { background-color: #5A48F8; color: white; border: none; border-radius: 12px; padding: 12px 24px; font-weight: 600; transition: background 0.3s; white-space: nowrap; }
        .create-btn:hover { background-color: #4737d6; color: white; }
        .main-tabs .nav-link { color: #6c757d; font-weight: 600; border: none; border-bottom: 3px solid transparent; padding-bottom: 10px; margin-right: 20px; }
        .main-tabs .nav-link.active { color: #5A48F8; border-bottom-color: #5A48F8; background-color: transparent; }
        .main-tabs .nav-link .badge { border-radius: 8px; font-size: 0.75rem; padding: 4px 8px; }
        .main-tabs .nav-link.active .badge { background-color: #5A48F8 !important; color: white; }
        .main-tabs .nav-link:not(.active) .badge { background-color: #e9ecef !important; color: #495057; }
        .activity-card { border: none; border-radius: 20px; box-shadow: 0 8px 30px rgba(0,0,0,0.07); overflow: hidden; transition: all 0.3s ease; background-color: #ffffff; }
        .activity-card:hover { transform: translateY(-5px); box-shadow: 0 12px 35px rgba(0,0,0,0.1); }

         /* --- AJOUT CSS POUR L'IMAGE --- */
        .card-img-top-real {
            height: 200px;
            width: 100%;
            object-fit: cover;
        }
        .card-img-placeholder {
            height: 200px;
            background: linear-gradient(135deg, #a89ffb, #7b6ff8);
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255,255,255,0.8);
            font-size: 4rem;
        }
         /* --- FIN AJOUT CSS --- */

        .card-body { padding: 24px; position: relative; padding-bottom: 80px; }
        .card-title { font-weight: 700; color: #212529; margin-top: 12px; margin-bottom: 8px; line-height: 1.3; }
        .card-text { color: #6c757d; font-size: 0.9rem; margin-bottom: 20px; min-height: 4.2em; } /* Garder min-height? */
        .card-meta { list-unstyled: none; padding-left: 0; font-size: 0.85rem; color: #495057; margin-bottom: 30px; }
        .card-meta li { margin-bottom: 10px; display: flex; align-items: center; }
        .card-meta li i { color: #5A48F8; font-size: 1.1rem; margin-right: 12px; width: 20px; text-align: center; }
        .card-actions { position: absolute; bottom: 24px; right: 24px; display: flex; gap: 10px; }
        .btn-action { border: none; border-radius: 10px; padding: 8px 16px; font-size: 0.85rem; font-weight: 600; transition: all 0.2s; text-decoration: none; }
        .btn-action-details { background-color: #e9ecef; color: #495057; }
        .btn-action-details:hover { background-color: #d1d5db; color: #212529; }
        .btn-action-delete { background-color: #fde8e8; color: #dc3545; }
        .btn-action-delete:hover { background-color: #f8c1c1; color: #a42632; }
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

    <main class="container-xl mt-4 px-4">

        <?php if ($flash_message): ?>
            <div class="alert alert-<?= htmlspecialchars($flash_type) ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($flash_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($erreur_db)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erreur_db) ?></div>
        <?php endif; ?>

        <div class="row g-3 align-items-center mb-4">
            <div class="col-lg-8 col-md-7">
                <form action="rechercher.php" method="GET" class="input-group">
                    <span class="input-group-text bg-white border-end-0 pe-1" style="border-radius: 12px 0 0 12px;"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" name="q" class="form-control search-bar border-start-0" placeholder="Rechercher une activité..." style="border-radius: 0 12px 12px 0;">
                </form>
            </div>
            <div class="col-lg-4 col-md-5 text-md-end">
                <a href="creer_activite.php" class="btn create-btn w-100 w-md-auto">
                    <i class="bi bi-plus-lg me-2"></i> Créer une activité
                </a>
            </div>
        </div>

        <ul class="nav main-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link" href="accueil.php">
                    <i class="bi bi-calendar3 me-1"></i> Toutes les activités
                    <span class="badge"><?= $all_activities_count ?? 0 ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="mes_activites.php">
                    <i class="bi bi-person-workspace me-1"></i> Mes activités
                    <span class="badge"><?= $my_activities_count ?? 0 ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="inscriptions.php">
                    <i class="bi bi-check-circle me-1"></i> Inscriptions
                    <span class="badge"><?= $my_inscriptions_count ?? 0 ?></span>
                </a>
            </li>
        </ul>

        <div class="row g-4">
            <?php if (empty($my_inscriptions_list)): ?>
                <div class="col-12">
                    <?php if (!isset($erreur_db)): ?>
                    <div class="alert alert-light text-center py-5">
                        <i class="bi bi-emoji-frown fs-1 text-muted"></i>
                        <h4 class="mt-3">Vous n'êtes inscrit à aucune activité</h4>
                        <p class="text-muted">Explorez les activités et rejoignez celles qui vous intéressent !</p>
                        <a href="accueil.php" class="btn create-btn mt-2">
                             <i class="bi bi-search me-2"></i> Voir les activités
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php foreach ($my_inscriptions_list as $activite): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card activity-card h-100">

                             <?php if (!empty($activite['imageUrl'])): ?>
                                <img src="<?= htmlspecialchars($activite['imageUrl']) ?>" class="card-img-top-real" alt="Image pour <?= htmlspecialchars($activite['titre']) ?>">
                            <?php else: ?>
                                <div class="card-img-placeholder">
                                    <i class="bi bi-calendar-check"></i> </div>
                            <?php endif; ?>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?= htmlspecialchars($activite['titre']) ?></h5>
                                <ul class="card-meta">
                                    <li>
                                        <i class="bi bi-person-fill"></i>
                                        Organisé par : <strong><?= htmlspecialchars($activite['createur_nom']) ?></strong>
                                    </li>
                                    <li>
                                        <i class="bi bi-geo-alt-fill"></i>
                                        <?= htmlspecialchars($activite['lieu']) ?>
                                    </li>
                                    <li>
                                        <i class="bi bi-calendar-event-fill"></i>
                                        <?= date('d/m/Y', strtotime($activite['date'])) ?>
                                    </li>
                                    <li>
                                        <i class="bi bi-people-fill"></i>
                                        <?= $activite['participants_count'] ?> / <?= htmlspecialchars($activite['nbPlaces']) ?> participants
                                    </li>
                                </ul>

                                <div class="card-actions mt-auto"> <a href="details_activite.php?id=<?= $activite['id'] ?>" class="btn-action btn-action-details">
                                        <i class="bi bi-eye me-1"></i> Détails
                                    </a>
                                    <a href="desinscrire.php?id=<?= $activite['id'] ?>" class="btn-action btn-action-delete" onclick="return confirm('Êtes-vous sûr de vouloir vous désinscrire ?');">
                                        <i class="bi bi-x-circle me-1"></i> Se désinscrire
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
     <script>
        document.addEventListener('DOMContentLoaded', (event) => {
            const alerts = document.querySelectorAll('.alert-dismissible');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                     if (bsAlert) { // Vérifier si l'alerte existe toujours
                         bsAlert.close();
                    }
                }, 5000); // Ferme après 5 secondes
            });
        });
    </script>
</body>
</html>