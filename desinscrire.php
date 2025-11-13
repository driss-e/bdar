<?php
session_start();
require_once("database.php");

// Réinitialiser les messages flash potentiels
unset($_SESSION['flash_message']);
unset($_SESSION['flash_type']);

// 1. Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['utilisateur'])) {
    $_SESSION['flash_message'] = "Vous devez être connecté pour vous désinscrire.";
    $_SESSION['flash_type'] = "danger";
    header("Location: login.php");
    exit();
}

$utilisateur = $_SESSION['utilisateur'];
$user_id = $utilisateur['id'];

// 2. Vérifier si un ID d'activité est passé via GET
if (!isset($_GET['id'])) {
    $_SESSION['flash_message'] = "Aucune activité spécifiée pour la désinscription.";
    $_SESSION['flash_type'] = "warning";
    header("Location: inscriptions.php"); // Redirige vers la liste des inscriptions
    exit();
}

$id_activite = (int) $_GET['id'];

// 3. Logique de désinscription
try {
    // Vérifier que l'utilisateur est bien inscrit AVANT de tenter de supprimer
    $sql_check = $pdo->prepare("SELECT COUNT(*) FROM inscription WHERE idUtilisateur = ? AND idActivite = ?");
    $sql_check->execute([$user_id, $id_activite]);
    $is_inscribed = $sql_check->fetchColumn();

    if ($is_inscribed == 0) {
        // L'utilisateur n'est pas (ou plus) inscrit
        $_SESSION['flash_message'] = "Vous n'êtes pas inscrit à cette activité.";
        $_SESSION['flash_type'] = "warning";
    } else {
        // L'utilisateur est inscrit, procéder à la désinscription
        $delete = $pdo->prepare("DELETE FROM inscription WHERE idUtilisateur = ? AND idActivite = ?");
        $delete->execute([$user_id, $id_activite]);

        // Vérifier si la suppression a réussi (optionnel, mais bonne pratique)
        if ($delete->rowCount() > 0) {
            $_SESSION['flash_message'] = "Vous avez été désinscrit de l'activité avec succès.";
            $_SESSION['flash_type'] = "success";
        } else {
            // Devrait rarement arriver si la vérification initiale est passée
            $_SESSION['flash_message'] = "Une erreur s'est produite lors de la tentative de désinscription.";
            $_SESSION['flash_type'] = "danger";
        }
    }

} catch (PDOException $e) {
    // Erreur lors de la vérification ou de la suppression
    $_SESSION['flash_message'] = "Erreur de base de données : " . $e->getMessage();
    $_SESSION['flash_type'] = "danger";
}

// 4. Rediriger TOUJOURS vers inscriptions.php
header("Location: inscriptions.php");
exit(); // Arrêter le script
?>