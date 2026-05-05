<?php
require_once 'includes/db.php';
require_once 'includes/generator.php';

$slug = $_GET['c'] ?? '';
if (!$slug) {
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT * FROM clients WHERE slug = ?');
    $stmt->execute([$slug]);
    $client = $stmt->fetch();

    if (!$client) {
        http_response_code(404);
        echo "Client introuvable.";
        exit;
    }

    $stmt = $pdo->prepare('SELECT * FROM matrices WHERE client_id = ? ORDER BY date_creation ASC');
    $stmt->execute([$client['id']]);
    $matrices = $stmt->fetchAll();

    echo generateAccueilHTML($client, $matrices);

} catch (Exception $e) {
    http_response_code(500);
    echo "Erreur serveur.";
}
