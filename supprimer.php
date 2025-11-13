<?php
session_start();
require_once("database.php");

// Réinitialiser les messages flash potentiels
unset($_SESSION['flash_message']);
unset($_SESSION['flash_type']);

// 1. Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['utilisateur'])) {
    // Si non connecté, stocker un message d'erreur et rediriger vers login
    $_SESSION['flash_message'] = "Vous devez être connecté pour supprimer une activité.";
    $_SESSION['flash_type'] = "danger"; // Type d'alerte Bootstrap
    header("Location: login.php");
    exit();
}

$utilisateur = $_SESSION['utilisateur'];
$user_id = $utilisateur['id'];

// 2. Vérifier si un ID d'activité est passé via GET
if (!isset($_GET['id'])) {
    // Si pas d'ID, stocker un message d'avertissement et rediriger vers mes_activites
    $_SESSION['flash_message'] = "Aucune activité spécifiée pour la suppression.";
    $_SESSION['flash_type'] = "warning";
    header("Location: mes_activites.php");
    exit();
}

$id_activite = (int) $_GET['id'];

// 3. Logique de suppression
try {
    // Vérifier que l'utilisateur est bien le créateur AVANT de supprimer
    $sql_check = $pdo->prepare("SELECT id FROM activite WHERE id = ? AND idCreateur = ?");
    $sql_check->execute([$id_activite, $user_id]);
    $activite_exists = $sql_check->fetch();

    if (!$activite_exists) {
        // L'activité n'existe pas ou n'appartient pas à l'utilisateur
        $_SESSION['flash_message'] = "Vous n'êtes pas autorisé à supprimer cette activité ou elle n'existe pas.";
        $_SESSION['flash_type'] = "warning";
    } else {
        // L'utilisateur est autorisé, procéder à la suppression avec transaction
        $pdo->beginTransaction();

        try {
            // 1. Supprimer les inscriptions liées
            $pdo->prepare("DELETE FROM inscription WHERE idActivite = ?")->execute([$id_activite]);

            // 2. Supprimer les commentaires liés
            $pdo->prepare("DELETE FROM commentaire WHERE idActivite = ?")->execute([$id_activite]);

            // 3. Supprimer l'activité elle-même
            $pdo->prepare("DELETE FROM activite WHERE id = ?")->execute([$id_activite]); // Pas besoin de re-vérifier idCreateur ici

            // Valider la transaction
            $pdo->commit();

            // Stocker le message de succès dans la session
            $_SESSION['flash_message'] = "L'activité a été supprimée avec succès.";
            $_SESSION['flash_type'] = "success";

        } catch (PDOException $e) {
            // Annuler la transaction en cas d'erreur PENDANT la suppression
            $pdo->rollBack();
            $_SESSION['flash_message'] = "Erreur lors de la suppression des données liées : " . $e->getMessage();
            $_SESSION['flash_type'] = "danger";
        }
    }

} catch (PDOException $e) {
    // Erreur lors de la vérification initiale ou connexion DB
    $_SESSION['flash_message'] = "Erreur de base de données : " . $e->getMessage();
    $_SESSION['flash_type'] = "danger";
}

// 4. Rediriger TOUJOURS vers mes_activites.php
header("Location: mes_activites.php");
exit(); // Important d'arrêter le script après la redirection
?>