<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "1. Test du fichier<br>";
echo "Fichier actuel: " . __FILE__ . "<br>";
echo "Dossier actuel: " . __DIR__ . "<br><br>";

echo "2. Test de database.php<br>";
$db_path = __DIR__ . './config/database.php';
echo "Chemin testé: $db_path<br>";
echo "Existe: " . (file_exists($db_path) ? "OUI" : "NON") . "<br><br>";

if (file_exists($db_path)) {
    require_once $db_path;
    echo "3. Database.php chargé avec succès<br>";
    echo "PDO existe: " . (isset($pdo) ? "OUI" : "NON") . "<br><br>";
    
    if (isset($pdo)) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM eleve");
            $result = $stmt->fetch();
            echo "4. Test requête BD réussie<br>";
            echo "Nombre d'élèves: " . $result['total'] . "<br>";
        } catch (Exception $e) {
            echo "4. Erreur requête: " . $e->getMessage();
        }
    }
} else {
    echo "ERREUR: database.php introuvable!<br>";
    echo "Essayez ces chemins:<br>";
    echo "- " . __DIR__ . '/../database.php' . " : " . (file_exists(__DIR__ . '/../database.php') ? "OUI" : "NON") . "<br>";
    echo "- " . dirname(__DIR__) . '/database.php' . " : " . (file_exists(dirname(__DIR__) . '/database.php') ? "OUI" : "NON") . "<br>";
}
?>