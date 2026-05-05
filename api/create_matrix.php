<?php
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non autorisé.']);
    exit;
}

require_once '../includes/db.php';
require_once '../includes/generator.php';

$clientId      = intval($_POST['client_id']      ?? 0);
$newClientNom  = trim($_POST['new_client_nom']   ?? '');
$nomMatrice    = trim($_POST['nom_matrice']       ?? '');
$bandeau       = trim($_POST['bandeau']           ?? '');
$scriptJs      = $_POST['script_js']              ?? '';

// Validation
if (!$nomMatrice || !$bandeau || !$scriptJs) {
    echo json_encode(['success' => false, 'error' => 'Tous les champs sont obligatoires.']);
    exit;
}
if ($clientId === 0 && $newClientNom === '') {
    echo json_encode(['success' => false, 'error' => 'Veuillez sélectionner ou créer un client.']);
    exit;
}

try {
    // Créer le client si nouveau
    if ($clientId === 0) {
        $slug = toSlug($newClientNom);
        $stmt = $pdo->prepare('SELECT id FROM clients WHERE slug = ?');
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Un client avec ce nom existe déjà.']);
            exit;
        }
        $accueilFichier = 'Accueil-' . toFileName($newClientNom) . '.html';
        $stmt = $pdo->prepare('INSERT INTO clients (nom, slug, accueil_fichier) VALUES (?, ?, ?)');
        $stmt->execute([$newClientNom, $slug, $accueilFichier]);
        $clientId = (int) $pdo->lastInsertId();
    }

    // Récupérer les infos du client
    $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ?');
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    if (!$client) {
        echo json_encode(['success' => false, 'error' => 'Client introuvable.']);
        exit;
    }

    // Générer le nom du fichier unique
    $baseFile = toFileName($client['nom']) . '-' . toFileName($nomMatrice) . '.html';
    $nomFichier = $baseFile;
    $counter = 2;
    while (file_exists(PROJECT_ROOT . '/' . $nomFichier)) {
        $nomFichier = toFileName($client['nom']) . '-' . toFileName($nomMatrice) . '-' . $counter . '.html';
        $counter++;
    }

    // Compter les matrices existantes du client AVANT insertion
    $stmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM matrices WHERE client_id = ?');
    $stmt->execute([$clientId]);
    $countBefore = (int) $stmt->fetch()['cnt'];

    // Insérer la matrice en BDD
    $stmt = $pdo->prepare('INSERT INTO matrices (client_id, nom, bandeau_description, script_js, nom_fichier) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$clientId, $nomMatrice, $bandeau, $scriptJs, $nomFichier]);
    $newMatrixId = (int) $pdo->lastInsertId();

    // Récupérer toutes les matrices du client après insertion
    $stmt = $pdo->prepare('SELECT * FROM matrices WHERE client_id = ? ORDER BY date_creation ASC');
    $stmt->execute([$clientId]);
    $allMatrices = $stmt->fetchAll();
    $countAfter  = count($allMatrices);

    // Récupérer la nouvelle matrice
    $stmt = $pdo->prepare('SELECT * FROM matrices WHERE id = ?');
    $stmt->execute([$newMatrixId]);
    $newMatrix = $stmt->fetch();

    echo json_encode([
        'success'     => true,
        'fichier'     => $nomFichier,
        'has_accueil' => $countAfter >= 2,
        'client_nom'  => $client['nom'],
        'client_slug' => $client['slug'],
        'matrix_nom'  => $nomMatrice,
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()]);
}
