<?php
require_once 'includes/db.php';
require_once 'includes/generator.php';

$nomFichier = basename($_GET['f'] ?? '');
if (!$nomFichier) {
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare('
        SELECT m.*, c.nom AS client_nom, c.slug AS client_slug, c.accueil_fichier,
               (SELECT COUNT(*) FROM matrices WHERE client_id = c.id) AS nb_matrices
        FROM matrices m
        JOIN clients c ON c.id = m.client_id
        WHERE m.nom_fichier = ?
    ');
    $stmt->execute([$nomFichier]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        echo "Matrice introuvable.";
        exit;
    }

    $client = [
        'nom'            => $row['client_nom'],
        'slug'           => $row['client_slug'],
        'accueil_fichier' => $row['accueil_fichier'],
    ];

    echo generateMatrixHTML($row, $client, (int) $row['nb_matrices']);

} catch (Exception $e) {
    http_response_code(500);
    echo "Erreur serveur.";
}
