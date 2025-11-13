<?php
$dsn = "mysql:host=localhost;dbname=gestion_activites";
$user = "root";
$pass = "";

try {
    $pdo = new PDO($dsn, $user, $pass);
    // echo "Connexion reussie";

} catch (PDOException $e) {
    die('Erreur : ' . $e->getMessage());
}
?>
