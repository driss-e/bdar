<?php
session_start();
require_once("database.php");

// 1️⃣ Sécurité : Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['utilisateur'])) {
    header("Location: login.php");
    exit();
}

// 2️⃣ Informations utilisateur et ID Activité
$utilisateur = $_SESSION['utilisateur'];
$user_id = $utilisateur['id'];
$message = "";

if (!isset($_GET['id'])) {
    header("Location: accueil.php"); // Pas d'ID, retour à l'accueil
    exit();
}
$id_activite = (int) $_GET['id'];

// 3️⃣ Traitement des Actions (POST) : Inscription, Désinscription, Commentaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // --- ACTION : S'INSCRIRE ---
        if (isset($_POST['action']) && $_POST['action'] === 'inscrire') {
            $sql_check = $pdo->prepare("SELECT nbPlaces, (SELECT COUNT(*) FROM inscription WHERE idActivite = ?) AS participants FROM activite WHERE id = ?");
            $sql_check->execute([$id_activite, $id_activite]);
            $check = $sql_check->fetch();

            if ($check['participants'] < $check['nbPlaces']) {
                $sql_insert = $pdo->prepare("INSERT INTO inscription (idUtilisateur, idActivite) VALUES (?, ?)");
                $sql_insert->execute([$user_id, $id_activite]);
                $message = "<div class='alert alert-success text-center'>✅ Inscription confirmée ! Vous participez à cette activité.</div>";
            } else {
                $message = "<div class='alert alert-warning text-center'>⚠️ Désolé, l'activité est désormais complète.</div>";
            }
        }

        // --- ACTION : SE DÉSINSCRIRE ---
        if (isset($_POST['action']) && $_POST['action'] === 'desinscrire') {
            $sql_delete = $pdo->prepare("DELETE FROM inscription WHERE idUtilisateur = ? AND idActivite = ?");
            $sql_delete->execute([$user_id, $id_activite]);
            $message = "<div class='alert alert-success text-center'>✅ Désinscription confirmée.</div>";
        }

        // --- ACTION : COMMENTER ---
        if (isset($_POST['action']) && $_POST['action'] === 'commenter') {
            $texte = htmlspecialchars($_POST['texte']);
            $note = isset($_POST['note']) && !empty($_POST['note']) ? (int)$_POST['note'] : null;

            if (!empty($texte)) {
                $sql_comm = $pdo->prepare("INSERT INTO commentaire (texte, note, idUtilisateur, idActivite) VALUES (?, ?, ?, ?)");
                $sql_comm->execute([$texte, $note, $user_id, $id_activite]);
                $message = "<div class='alert alert-success text-center'>✅ Commentaire ajouté avec succès.</div>";
            } else {
                $message = "<div class='alert alert-warning text-center'>⚠️ Le texte du commentaire ne peut pas être vide.</div>";
            }
        }

    } catch (PDOException $e) {
        $message = "<div class='alert alert-danger text-center'>Erreur : " . $e->getMessage() . "</div>";
    }
}

// 4️⃣ Récupération des données (APRÈS les actions POST pour avoir les infos à jour)
try {
    // Requête principale pour l'activité (a.* inclut imageUrl)
    $sql_activite = $pdo->prepare("
        SELECT
            a.*,
            u.nom AS createur_nom,
            (SELECT COUNT(*) FROM inscription i WHERE i.idActivite = a.id) AS participants_count,
            (SELECT COUNT(*) FROM inscription i WHERE i.idActivite = a.id AND i.idUtilisateur = ?) AS user_is_inscribed
        FROM
            activite a
        JOIN
            utilisateur u ON a.idCreateur = u.id
        WHERE
            a.id = ?
    ");
    $sql_activite->execute([$user_id, $id_activite]);
    $activite = $sql_activite->fetch(PDO::FETCH_ASSOC);

    if (!$activite) {
        header("Location: accueil.php");
        exit();
    }

    // Requête pour les commentaires
    $sql_comments = $pdo->prepare("
        SELECT c.*, u.nom AS utilisateur_nom
        FROM commentaire c
        JOIN utilisateur u ON c.idUtilisateur = u.id
        WHERE c.idActivite = ?
        ORDER BY c.id DESC
    ");
    $sql_comments->execute([$id_activite]);
    $commentaires = $sql_comments->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $erreur_db = "Erreur lors de la récupération des données : " . $e->getMessage();
}

// Fonction pour initiales
function getInitial($name) {
    return !empty($name) ? htmlspecialchars(strtoupper(mb_substr($name, 0, 1))) : '?';
}

// Variables pour l'affichage
$is_creator = ($activite['idCreateur'] == $user_id);
$is_inscribed = ($activite['user_is_inscribed'] > 0);
$is_full = ($activite['participants_count'] >= $activite['nbPlaces']);

?>

<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($activite['titre']) ?> - Activities Hub</title>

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

        .search-bar { /* Gardé pour cohérence si besoin ailleurs */
            border-radius: 12px;
            padding: 12px 20px;
            background-color: #ffffff;
            border: 1px solid #e0e0e0;
            font-size: 0.95rem;
        }
        .search-bar:focus {
            border-color: #5A48F8;
            box-shadow: 0 0 0 3px rgba(90, 72, 248, 0.15);
        }
        .create-btn { /* Gardé pour cohérence si besoin ailleurs */
            background-color: #5A48F8;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 10px 20px;
            font-weight: 600;
            transition: background 0.3s;
            white-space: nowrap;
        }
        .create-btn:hover {
            background-color: #4737d6;
            color: white;
        }

        .activity-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.07);
            overflow: hidden; /* Important pour l'image */
            background-color: #ffffff;
        }

        /* --- AJOUT CSS POUR L'IMAGE DE DÉTAIL --- */
        .activity-detail-image {
            width: 100%;
            height: 300px; /* Plus grande pour la page détail */
            object-fit: cover;
            display: block; /* Évite les espaces sous l'image */
        }
        .activity-detail-placeholder {
            width: 100%;
            height: 300px;
            background: linear-gradient(135deg, #a89ffb, #7b6ff8);
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255,255,255,0.8);
            font-size: 6rem; /* Icône plus grande */
        }
        /* --- FIN AJOUT CSS --- */


        .card-body {
            padding: 1.5rem;
            position: relative;
        }
        .card-title {
            font-weight: 700;
            color: #212529;
            margin-bottom: 8px;
            line-height: 1.3;
        }
        .card-text {
            color: #6c757d;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        .card-meta {
            list-unstyled: none;
            padding-left: 0;
            font-size: 0.95rem;
            color: #495057;
            margin-bottom: 15px;
        }
        .card-meta li {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }
        .card-meta li i {
            color: #5A48F8;
            font-size: 1.1rem;
            margin-right: 10px;
            width: 18px;
            text-align: center;
        }

        .card-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .btn-action {
            border: none;
            border-radius: 10px;
            padding: 6px 12px;
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.2s;
            text-decoration: none;
        }
        .btn-action-edit { background-color: #e9ecef; color: #495057; }
        .btn-action-edit:hover { background-color: #d1d5db; color: #212529; }
        .btn-action-delete { background-color: #fde8e8; color: #dc3545; }
        .btn-action-delete:hover { background-color: #f8c1c1; color: #a42632; }

        .form-control:focus, .form-select:focus {
            border-color: #5A48F8;
            box-shadow: 0 0 0 0.25rem rgba(90, 72, 248, 0.15);
        }

        .my-3 {
            margin-top: 1rem !important;
            margin-bottom: 1rem !important;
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

    <main class="container-xl mt-4 px-4">
        <div class="row justify-content-center">
            <div class="col-md-11 col-lg-10">

                <?php if (isset($erreur_db)): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erreur_db) ?></div>
                <?php endif; ?>

                <?= $message ?>

                <div class="card activity-card">

                    <?php if (!empty($activite['imageUrl'])): ?>
                        <img src="<?= htmlspecialchars($activite['imageUrl']) ?>" class="activity-detail-image" alt="Image pour <?= htmlspecialchars($activite['titre']) ?>">
                    <?php else: ?>
                        <div class="activity-detail-placeholder">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                    <?php endif; ?>
                    <div class="card-body">

                        <h2 class="card-title" style="font-size: 2rem; margin-top: 0;"><?= htmlspecialchars($activite['titre']) ?></h2>

                        <ul class="card-meta mt-4">
                            <li>
                                <i class="bi bi-person-fill"></i>
                                Organisé par : <strong><?= htmlspecialchars($activite['createur_nom']) ?></strong>
                            </li>
                            <li>
                                <i class="bi bi-geo-alt-fill"></i>
                                Lieu : <strong><?= htmlspecialchars($activite['lieu']) ?></strong>
                            </li>
                            <li>
                                <i class="bi bi-calendar-event-fill"></i>
                                Date : <strong><?= date('d/m/Y \à H:i', strtotime($activite['date'])) ?></strong>
                            </li>
                            <li>
                                <i class="bi bi-people-fill"></i>
                                Participants : <strong><?= $activite['participants_count'] ?> / <?= $activite['nbPlaces'] ?></strong>
                            </li>
                        </ul>

                        <hr class="my-3">

                        <h4 class="card-title" style="font-size: 1.3rem;">Description</h4>
                        <p class="card-text" style="font-size: 0.95rem;"><?= nl2br(htmlspecialchars($activite['description'])) ?></p>

                        <hr class="my-3">

                        <div class="text-center">
                            <?php if ($is_creator): ?>
                                <h5 class="mb-3">Gérer votre activité</h5>
                                <div class="card-actions justify-content-center">
                                    <a href="modifier.php?id=<?= $activite['id'] ?>" class="btn-action btn-action-edit">
                                        <i class="bi bi-pencil me-1"></i> Modifier
                                    </a>
                                    <a href="supprimer.php?id=<?= $activite['id'] ?>" class="btn-action btn-action-delete" onclick="return confirm('Êtes-vous sûr ?');">
                                        <i class="bi bi-trash3 me-1"></i> Supprimer
                                    </a>
                                </div>

                            <?php elseif ($is_inscribed): ?>
                                <h5 class="mb-3">Vous participez à cet événement !</h5>
                                <form method="POST">
                                    <button type="submit" name="action" value="desinscrire" class="btn btn-danger btn-sm w-100">
                                        <i class="bi bi-x-circle me-2"></i> Se désinscrire
                                    </button>
                                </form>

                            <?php elseif ($is_full): ?>
                                <h5 class="mb-3 text-muted">Cette activité est complète</h5>
                                <button class="btn btn-secondary btn-sm w-100" disabled>
                                    <i class="bi bi-slash-circle me-2"></i> Complet
                                </button>

                            <?php else: ?>
                                <h5 class="mb-3">Rejoindre l'activité ?</h5>
                                <form method="POST">
                                    <button type="submit" name="action" value="inscrire" class="btn create-btn btn-sm w-100">
                                        <i class="bi bi-check-circle me-2"></i> S'inscrire (<?= $activite['nbPlaces'] - $activite['participants_count'] ?> places restantes)
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="card activity-card mt-4">
                    <div class="card-body">
                        <h4 class="card-title mb-4" style="font-size: 1.3rem;"><i class="bi bi-chat-dots-fill me-2" style="color: #5A48F8;"></i> Commentaires (<?= count($commentaires) ?>)</h4>

                        <form method="POST" class="mb-3">
                            <h5 class="fw-bold" style="font-size: 1.1rem;">Laisser un commentaire</h5>
                            <div class="mb-2">
                                <label for="note" class="form-label" style="font-size: 0.9rem;">Note (optionnel)</label>
                                <select name="note" id="note" class="form-select form-select-sm" style="max-width: 180px;">
                                    <option value="">-- Pas de note --</option>
                                    <option value="5">⭐⭐⭐⭐⭐ (Excellent)</option>
                                    <option value="4">⭐⭐⭐⭐ (Très bien)</option>
                                    <option value="3">⭐⭐⭐ (Moyen)</option>
                                    <option value="2">⭐⭐ (Mauvais)</option>
                                    <option value="1">⭐ (Très mauvais)</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label for="texte" class="form-label" style="font-size: 0.9rem;">Commentaire</label>
                                <textarea name="texte" id="texte" rows="2" class="form-control form-control-sm" required></textarea>
                            </div>
                            <button type="submit" name="action" value="commenter" class="btn create-btn btn-sm">
                                <i class="bi bi-send me-1"></i> Envoyer
                            </button>
                        </form>

                        <hr class="my-3">

                        <div class="comment-list mt-3">
                            <?php if (empty($commentaires)): ?>
                                <p class="text-muted text-center" style="font-size: 0.9rem;">Aucun commentaire pour le moment.</p>
                            <?php else: ?>
                                <?php foreach ($commentaires as $commentaire): ?>
                                    <div class="d-flex mb-2">
                                        <div class="flex-shrink-0 me-2">
                                            <span class="user-avatar rounded-circle" style="width: 35px; height: 35px; font-size: 0.9rem;">
                                                <?= getInitial($commentaire['utilisateur_nom']) ?>
                                            </span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mt-0 mb-0 fw-bold" style="font-size: 0.95rem;"><?= htmlspecialchars($commentaire['utilisateur_nom']) ?></h6>
                                            <?php if ($commentaire['note']): ?>
                                                <p class="text-warning mb-0" style="font-size: 0.8rem;">
                                                    <?php for($i = 0; $i < 5; $i++): ?>
                                                        <i class="bi <?= $i < $commentaire['note'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                                    <?php endfor; ?>
                                                </p>
                                            <?php endif; ?>
                                            <p class="text-muted mb-0" style="font-size: 0.9rem;"><?= htmlspecialchars($commentaire['texte']) ?></p>
                                        </div>
                                    </div>
                                    <hr class="my-2" style="border-top: 1px solid #f4f7fc;">
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>