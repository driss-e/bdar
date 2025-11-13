<?php
session_start();
require_once("database.php");

// 1️⃣ Sécurité : Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['utilisateur'])) {
    header("Location: login.php");
    exit();
}
$utilisateur = $_SESSION['utilisateur'];
$user_id = $utilisateur['id'];

// 2. Sécurité : Vérifier si un ID d'activité est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: accueil.php");
    exit();
}
$activite_id = (int) $_GET['id']; // Utiliser (int) pour plus de sécurité

// Messages pour les actions
$erreur = null;
$succes = null;

// 3. Traitement des actions (Inscription / Désinscription / Commentaire)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // --- ACTION : S'INSCRIRE ---
        if (isset($_POST['action']) && $_POST['action'] === 'inscrire') {
            $sql_check_places = $pdo->prepare("SELECT nbPlaces, (SELECT COUNT(*) FROM inscription WHERE idActivite = ?) AS participants FROM activite WHERE id = ?");
            $sql_check_places->execute([$activite_id, $activite_id]);
            $places_info = $sql_check_places->fetch();

            if ($places_info && $places_info['participants'] < $places_info['nbPlaces']) {
                $sql_check_inscrit = $pdo->prepare("SELECT COUNT(*) FROM inscription WHERE idActivite = ? AND idUtilisateur = ?");
                $sql_check_inscrit->execute([$activite_id, $user_id]);
                if ($sql_check_inscrit->fetchColumn() == 0) {
                    $sql_insert = $pdo->prepare("INSERT INTO inscription (idUtilisateur, idActivite) VALUES (?, ?)");
                    $sql_insert->execute([$user_id, $activite_id]);
                    $succes = "Inscription réussie !";
                } else {
                     $erreur = "Vous êtes déjà inscrit à cette activité.";
                }
            } else {
                 $erreur = "L'activité est complète.";
            }
        }

        // --- ACTION : SE DÉSINSCRIRE ---
        elseif (isset($_POST['action']) && $_POST['action'] === 'desinscrire') {
            $sql_delete = $pdo->prepare("DELETE FROM inscription WHERE idUtilisateur = ? AND idActivite = ?");
            $sql_delete->execute([$user_id, $activite_id]);
            $succes = "Vous avez été désinscrit de l'activité.";
        }

        // --- ACTION : COMMENTER ---
        elseif (isset($_POST['action']) && $_POST['action'] === 'commenter') {
            $texte = trim(htmlspecialchars($_POST['texte']));
            // Récupère la valeur du radio bouton coché (1 à 5) ou null si aucun n'est coché
            $note = isset($_POST['note']) && ctype_digit($_POST['note']) && $_POST['note'] >= 1 && $_POST['note'] <= 5 ? (int)$_POST['note'] : null;

             if (!empty($texte)) {
                 $sql_comm = $pdo->prepare("INSERT INTO commentaire (texte, note, idUtilisateur, idActivite) VALUES (?, ?, ?, ?)");
                 $sql_comm->execute([$texte, $note, $user_id, $activite_id]);
                 $succes = "Commentaire ajouté avec succès.";
             } else {
                 $erreur = "Le texte du commentaire ne peut pas être vide.";
             }
        }

        // --- Redirection après action réussie ou erreur logique gérée ---
        if ($succes) {
            $_SESSION['flash_message'] = $succes;
            $_SESSION['flash_type'] = 'success';
            header("Location: details_activite.php?id=$activite_id");
            exit();
        } elseif ($erreur && (!isset($_POST['action']) || $_POST['action'] !== 'commenter')) {
             $_SESSION['flash_message'] = $erreur;
             $_SESSION['flash_type'] = 'warning';
             header("Location: details_activite.php?id=$activite_id");
             exit();
        }

    } catch (PDOException $e) {
        $erreur = "Une erreur est survenue : " . $e->getMessage();
    }
}

// Récupérer les messages Flash de la session
if (isset($_SESSION['flash_message'])) {
    if (is_null($succes) && is_null($erreur)) {
        if ($_SESSION['flash_type'] == 'success') {
            $succes = $_SESSION['flash_message'];
        } else {
            $erreur = $_SESSION['flash_message'];
        }
    }
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
}


// 4. Récupération des données (activité, participants, commentaires)
try {
    $sql_activite = $pdo->prepare("
        SELECT a.*, u.nom AS createur_nom
        FROM activite a
        JOIN utilisateur u ON a.idCreateur = u.id
        WHERE a.id = ?
    ");
    $sql_activite->execute([$activite_id]);
    $activite = $sql_activite->fetch(PDO::FETCH_ASSOC);

    if (!$activite) {
        header("Location: accueil.php");
        exit();
    }

    $sql_participants = $pdo->prepare("
        SELECT u.id, u.nom
        FROM inscription i
        JOIN utilisateur u ON i.idUtilisateur = u.id
        WHERE i.idActivite = ?
    ");
    $sql_participants->execute([$activite_id]);
    $participants_list = $sql_participants->fetchAll(PDO::FETCH_ASSOC);
    $participants_count = count($participants_list);

    $sql_comments = $pdo->prepare("
        SELECT c.*, u.nom AS utilisateur_nom
        FROM commentaire c
        JOIN utilisateur u ON c.idUtilisateur = u.id
        WHERE c.idActivite = ?
        ORDER BY c.id DESC
    ");
    $sql_comments->execute([$activite_id]);
    $commentaires = $sql_comments->fetchAll(PDO::FETCH_ASSOC);

    $is_creator = ($activite['idCreateur'] == $user_id);
    $is_full = ($participants_count >= $activite['nbPlaces']);
    $is_past = (strtotime($activite['date']) < strtotime(date('Y-m-d')));

    $is_inscribed = false;
    foreach ($participants_list as $participant) {
        if ($participant['id'] == $user_id) {
            $is_inscribed = true;
            break;
        }
    }

} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des détails : " . $e->getMessage();
    $activite = null;
    $commentaires = [];
}

function getInitial($name) {
    return !empty($name) ? htmlspecialchars(strtoupper(mb_substr($name, 0, 1))) : '?';
}
?>

<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($activite['titre'] ?? 'Détails') ?> - Activities Hub</title>
    <link rel="icon" type="image/png" href="images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        /* Styles généraux */
        body { background-color: #f4f7fc; font-family: 'Poppins', sans-serif; color: #333; }
        .navbar { background-color: #ffffff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 12px 24px; }
        .navbar-brand i { color: #5A48F8; font-size: 1.5rem; vertical-align: middle; }
        .navbar-brand span { font-weight: 700; font-size: 1.5rem; vertical-align: middle; margin-left: 8px; }
        .user-avatar { width: 40px; height: 40px; border-radius: 50%; background-color: #5A48F8; color: white; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 1.1rem; }
        .user-name { font-weight: 600; color: #212529; }
        .logout-link { color: #6c757d; font-size: 1.5rem; transition: color 0.2s; }
        .logout-link:hover { color: #dc3545; }

        /* Styles image */
        .activity-detail-image { width: 100%; height: 300px; object-fit: cover; display: block; border-top-left-radius: 20px; border-top-right-radius: 20px; }
        .activity-detail-placeholder { width: 100%; height: 300px; background: linear-gradient(135deg, #a89ffb, #7b6ff8); display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,0.8); font-size: 6rem; border-top-left-radius: 20px; border-top-right-radius: 20px; }

        /* Styles carte */
        .card-details { border: none; border-radius: 20px; box-shadow: 0 8px 30px rgba(0,0,0,0.07); background-color: #ffffff; }
        .card-details .card-body { padding: 2rem; }
        .card-title { font-weight: 700; color: #212529; margin-bottom: 8px; line-height: 1.3; }
        .card-text { color: #6c757d; font-size: 0.9rem; margin-bottom: 15px; }
        .list-group-item { border: none; padding: 1rem 0; }
        .list-group-item i { color: #5A48F8; font-size: 1.25rem; width: 30px; text-align: center; margin-right: 15px; }
        .avatar-participant { width: 40px; height: 40px; border-radius: 50%; background-color: #e9ecef; color: #495057; display: inline-flex; align-items: center; justify-content: center; font-weight: 600; margin-right: 10px; }

        /* Styles boutons action */
        .btn-success { background-color: #198754; border-color: #198754;}
        .btn-danger { background-color: #dc3545; border-color: #dc3545;}
        .btn-secondary { background-color: #6c757d; border-color: #6c757d;}
        .btn-primary { background-color: #5A48F8; border-color: #5A48F8;}

        /* --- AJOUT CSS POUR LES ÉTOILES DE NOTATION --- */
        .rating-stars .star-widget input { display: none; }
        .rating-stars .star-widget label { font-size: 1.5rem; color: #e0e0e0; padding: 2px; transition: color 0.2s ease; cursor: pointer; }
        .rating-stars .star-widget:not(:checked) > label:hover,
        .rating-stars .star-widget:not(:checked) > label:hover ~ label { color: #ffc107; }
        .rating-stars .star-widget > input:checked ~ label { color: #ffc107; }
        /* --- FIN AJOUT CSS ÉTOILES --- */

        /* Styles commentaires */
        .comment-form .form-label { font-size: 0.9rem; }
        .comment-form .create-btn { /* Style du bouton Envoyer */
            background-color: #5A48F8; color: white; border: none; border-radius: 10px;
            padding: 8px 16px; font-weight: 600; transition: background 0.3s; font-size: 0.9rem;
        }
        .comment-form .create-btn:hover { background-color: #4737d6; }
        .comment-list .user-avatar { width: 35px; height: 35px; font-size: 0.9rem; }
        .comment-list .text-warning { font-size: 0.8rem; }
        .comment-list .text-muted { font-size: 0.9rem; margin-bottom: 0; }
        .comment-list hr { border-top: 1px solid #f4f7fc; }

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

        <?php if (isset($erreur)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($erreur) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($succes)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($succes) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($activite) && $activite): ?>

        <a href="accueil.php" class="btn btn-outline-secondary mb-3">
            <i class="bi bi-arrow-left me-1"></i> Retour aux activités
        </a>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card card-details">
                    <?php if (!empty($activite['imageUrl'])): ?>
                        <img src="<?= htmlspecialchars($activite['imageUrl']) ?>" class="activity-detail-image" alt="Image pour <?= htmlspecialchars($activite['titre']) ?>">
                    <?php else: ?>
                        <div class="activity-detail-placeholder">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                    <?php endif; ?>
                    <div class="card-body">
                        <h1 class="mb-1"><?= htmlspecialchars($activite['titre']) ?></h1>
                        <p class="text-muted fs-5 mb-3">Organisé par <span class="fw-bold"><?= htmlspecialchars($activite['createur_nom']) ?></span></p>
                        <hr class="my-3">
                        <h4 class="mb-2">Description</h4>
                        <p class="text-muted"><?= nl2br(htmlspecialchars($activite['description'])) ?></p>
                        <hr class="my-3">
                        <h4 class="mb-3">Participants (<?= $participants_count ?> / <?= htmlspecialchars($activite['nbPlaces']) ?>)</h4>
                        <?php if (empty($participants_list)): ?>
                            <p class="text-muted">Personne n'est encore inscrit.</p>
                        <?php else: ?>
                            <ul class="list-unstyled">
                                <?php foreach ($participants_list as $participant): ?>
                                    <li class="d-flex align-items-center mb-2">
                                        <span class="avatar-participant"><?= getInitial($participant['nom']) ?></span>
                                        <span><?= htmlspecialchars($participant['nom']) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>

                 <div class="card card-details mt-4">
                     <div class="card-body">
                         <h4 class="card-title mb-4" style="font-size: 1.3rem;"><i class="bi bi-chat-dots-fill me-2" style="color: #5A48F8;"></i> Commentaires (<?= count($commentaires ?? []) ?>)</h4>

                         <form method="POST" class="mb-3 comment-form">
                              <input type="hidden" name="action" value="commenter">
                             <h5 class="fw-bold" style="font-size: 1.1rem;">Laisser un commentaire</h5>

                             <div class="mb-3 rating-stars">
                                 <label class="form-label mb-1">Note (optionnel)</label>
                                 <div class="star-widget d-flex flex-row-reverse justify-content-end"> <input type="radio" name="note" id="rate-5" value="5"><label for="rate-5" class="bi bi-star-fill"></label>
                                     <input type="radio" name="note" id="rate-4" value="4"><label for="rate-4" class="bi bi-star-fill"></label>
                                     <input type="radio" name="note" id="rate-3" value="3"><label for="rate-3" class="bi bi-star-fill"></label>
                                     <input type="radio" name="note" id="rate-2" value="2"><label for="rate-2" class="bi bi-star-fill"></label>
                                     <input type="radio" name="note" id="rate-1" value="1"><label for="rate-1" class="bi bi-star-fill"></label>
                                 </div>
                             </div>
                             <div class="mb-2">
                                 <label for="texte" class="form-label">Commentaire</label>
                                 <textarea name="texte" id="texte" rows="2" class="form-control form-control-sm" required></textarea>
                             </div>
                             <button type="submit" class="btn create-btn btn-sm">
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
                                             <span class="user-avatar rounded-circle">
                                                 <?= getInitial($commentaire['utilisateur_nom']) ?>
                                             </span>
                                         </div>
                                         <div class="flex-grow-1">
                                             <h6 class="mt-0 mb-0 fw-bold" style="font-size: 0.95rem;"><?= htmlspecialchars($commentaire['utilisateur_nom']) ?></h6>
                                             <?php if ($commentaire['note']): ?>
                                                 <p class="text-warning mb-0">
                                                     <?php for($i = 0; $i < 5; $i++): ?>
                                                         <i class="bi <?= $i < $commentaire['note'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                                     <?php endfor; ?>
                                                 </p>
                                             <?php endif; ?>
                                             <p class="text-muted"><?= htmlspecialchars($commentaire['texte']) ?></p>
                                         </div>
                                     </div>
                                     <hr class="my-2">
                                 <?php endforeach; ?>
                             <?php endif; ?>
                         </div>
                     </div>
                 </div>

            </div>

            <div class="col-lg-4">
                <div class="card card-details sticky-top" style="top: 20px;">
                    <div class="card-body p-4">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex align-items-center">
                                <i class="bi bi-calendar-event-fill"></i>
                                <span class="fw-bold"><?= date('d F Y', strtotime($activite['date'])) ?></span>
                            </li>
                            <li class="list-group-item d-flex align-items-center">
                                <i class="bi bi-geo-alt-fill"></i>
                                <span class="fw-bold"><?= htmlspecialchars($activite['lieu']) ?></span>
                            </li>
                            <li class="list-group-item d-flex align-items-center">
                                <i class="bi bi-people-fill"></i>
                                <span class="fw-bold"><?= $participants_count ?> / <?= htmlspecialchars($activite['nbPlaces']) ?> places</span>
                            </li>
                        </ul>
                    </div>
                    <div class="card-footer p-4 border-0">
                        <form method="POST">
                           <input type="hidden" name="action" value="<?= $is_inscribed ? 'desinscrire' : 'inscrire' ?>"> <?php
                            if ($is_past) {
                                echo '<button class="btn btn-secondary w-100" disabled>Activité terminée</button>';
                            } elseif ($is_creator) {
                                echo '<button class="btn btn-primary w-100" disabled><i class="bi bi-person-check-fill me-2"></i>Vous organisez</button>';
                            } elseif ($is_inscribed) {
                                echo '<button type="submit" class="btn btn-danger w-100"><i class="bi bi-x-circle me-2"></i>Se désinscrire</button>';
                            } elseif ($is_full) {
                                echo '<button class="btn btn-secondary w-100" disabled><i class="bi bi-slash-circle me-2"></i>Activité complète</button>';
                            } else {
                                echo '<button type="submit" class="btn btn-success w-100"><i class="bi bi-check-circle me-2"></i>S\'inscrire</button>';
                            }
                            ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <?php elseif (!isset($erreur)): ?>
            <div class="alert alert-warning text-center">
                <h4>Activité introuvable</h4>
                <p>L'activité que vous cherchez n'existe pas ou a été supprimée.</p>
                <a href="accueil.php" class="btn btn-primary">Retour à l'accueil</a>
            </div>
        <?php endif; ?>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', (event) => {
            const alerts = document.querySelectorAll('.alert-dismissible');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    if (bsAlert) {
                         bsAlert.close();
                    }
                }, 5000);
            });
        });
    </script>
</body>
</html>