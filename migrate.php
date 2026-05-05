<?php
/**
 * Script de migration unique — à supprimer après exécution.
 * Insère tous les clients et matrices existants dans la base de données.
 * Extrait automatiquement les bandeaux et scripts JS depuis les fichiers HTML.
 */

require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/generator.php';

// Protection : accessible uniquement si connecté en tant qu'admin
if (!isLoggedIn()) {
    die('<p style="font-family:Arial;color:red;padding:20px">Accès refusé. <a href="login.php">Se connecter</a> d\'abord.</p>');
}

define('ROOT', __DIR__);

// Ajoute la colonne accueil_fichier si elle n'existe pas encore
try {
    $pdo->exec("ALTER TABLE clients ADD COLUMN IF NOT EXISTS accueil_fichier VARCHAR(150) DEFAULT NULL");
} catch (Exception $e) { /* déjà présente */ }

// ============================================================
// MAPPING COMPLET : client → matrices existantes
// accueil_fichier : nom réel du fichier Accueil existant
//   null = auto-généré via toFileName(nom)
// ============================================================
$migration = [
    // --- Clients avec page Accueil (2+ matrices) ---
    // accueil_fichier null = auto (Accueil-{toFileName(nom)}.html)
    ['nom' => 'Ammy',                    'slug' => 'ammy',                     'accueil_fichier' => null,                        'matrices' => [
        ['nom' => 'Ventes',                          'fichier' => 'Ammy.html'],
        ['nom' => 'Frais Shopify',                   'fichier' => 'Ammy-2.html'],
    ]],
    ['nom' => 'GTA',                     'slug' => 'gta',                      'accueil_fichier' => null,                        'matrices' => [
        ['nom' => 'Vente Garage',                    'fichier' => 'GTA prestation.html'],
        ['nom' => 'Vente VO',                        'fichier' => 'Gta.html'],
    ]],
    ['nom' => 'Chalus',                  'slug' => 'chalus',                   'accueil_fichier' => null,                        'matrices' => [
        ['nom' => 'OD Salarié',                      'fichier' => 'ODsalarie.html'],
        ['nom' => 'Journal OD',                      'fichier' => 'JournalOD.html'],
        ['nom' => 'Journal OD détaillé',             'fichier' => 'JournalODD.html'],
    ]],
    ['nom' => 'La Galerie 170',          'slug' => 'la-galerie-170',           'accueil_fichier' => 'Accueil-LG170.html',        'matrices' => [
        ['nom' => 'Avec TVA 10%',                    'fichier' => 'lagalerie170.html'],
        ['nom' => 'Sans TVA 10%',                    'fichier' => 'lg170_2.html'],
    ]],
    ['nom' => 'Pennylane',               'slug' => 'pennylane',                'accueil_fichier' => null,                        'matrices' => [
        ['nom' => 'Caisse tableau Excel',            'fichier' => 'Caisse.html'],
        ['nom' => 'Écriture comptable',              'fichier' => 'EC.html'],
        ['nom' => 'Écriture comptable Gavroch',      'fichier' => 'EC2.html'],
    ]],
    ['nom' => 'Les Boulangeries',        'slug' => 'les-boulangeries',         'accueil_fichier' => 'Accueil-Boulangerie.html',  'matrices' => [
        ['nom' => 'Caisse, Vente et Encaissement',   'fichier' => 'LB.html'],
        ['nom' => 'Encaissement',                    'fichier' => 'LB2.html'],
    ]],
    ['nom' => 'Crédit Agricole',         'slug' => 'credit-agricole',          'accueil_fichier' => null,                        'matrices' => [
        ['nom' => 'Intégration ACD',                 'fichier' => 'BanqueCreditAgricole.html'],
        ['nom' => 'Jokoani',                         'fichier' => 'CreditAgricole.html'],
    ]],

    // --- Clients avec une seule matrice (accueil_fichier non utilisé pour l'instant) ---
    ['nom' => 'Topo Etudes',             'slug' => 'topo-etudes',              'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'Topo Etudes',                     'fichier' => 'TopoEtudes.html'],
    ]],
    ['nom' => 'GTA Avranches',           'slug' => 'gta-avranches',            'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'GTA Avranches',                   'fichier' => 'GTAV2.html'],
    ]],
    ['nom' => 'Kanoiz',                  'slug' => 'kanoiz',                   'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'Kanoiz',                          'fichier' => 'Villarubias.html'],
    ]],
    ['nom' => 'X.Viel',                  'slug' => 'x-viel',                   'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'X.Viel',                          'fichier' => 'viel.html'],
    ]],
    ['nom' => 'Diva',                    'slug' => 'diva',                     'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'Diva',                            'fichier' => 'Diva.html'],
    ]],
    ['nom' => 'Techniques et Traditions','slug' => 'techniques-et-traditions', 'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'Techniques et Traditions',        'fichier' => 'TeT.html'],
    ]],
    ['nom' => 'La Boulangerie ST-Martin','slug' => 'la-boulangerie-st-martin', 'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'La Boulangerie ST-Martin',        'fichier' => 'LBSM.html'],
    ]],
    ['nom' => 'Flasty',                  'slug' => 'flasty',                   'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'Flasty',                          'fichier' => 'Flasty-1.html'],
    ]],
    ['nom' => 'FULLL',                   'slug' => 'fulll',                    'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'FULLL',                           'fichier' => 'Full.html'],
    ]],
    ['nom' => 'Centre de Santé',         'slug' => 'centre-de-sante',          'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'Centre de Santé',                 'fichier' => 'CDS.html'],
    ]],
    ['nom' => 'Lecompte Romuald',        'slug' => 'lecompte-romuald',         'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'Lecompte Romuald',                'fichier' => 'LCRomuald.html'],
    ]],
    ['nom' => 'Caisse Épargne',          'slug' => 'caisse-epargne',           'accueil_fichier' => null, 'matrices' => [
        ['nom' => 'Caisse Épargne',                  'fichier' => 'BanqueEpargne.html'],
    ]],
];

// ============================================================
// FONCTIONS D'EXTRACTION
// ============================================================

function extractBandeau(string $html): string {
    if (preg_match('/<p\s+class="bandeau-desc">(.*?)<\/p>/s', $html, $m)) {
        $text = $m[1];
        // Remplace les balises strong par leur contenu
        $text = preg_replace('/<strong[^>]*>(.*?)<\/strong>/s', '$1', $text);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }
    return '';
}

function extractMainScript(string $html): string {
    // Extraire tous les blocs <script> sans attribut src
    preg_match_all('/<script(?![^>]*\bsrc\b)[^>]*>(.*?)<\/script>/si', $html, $matches);
    $scripts = $matches[1] ?? [];

    $userScripts = [];
    foreach ($scripts as $script) {
        $s = trim($script);
        if ($s === '') continue;

        // Exclure le script nav-active (court, contient querySelectorAll('.navbar a'))
        if (str_contains($s, "querySelectorAll('.navbar a')") && strlen($s) < 400) continue;

        // Exclure le script contact modal (court, contient contactBtn.onclick / addEventListener)
        if ((str_contains($s, 'contactBtn.onclick') || str_contains($s, "contactBtn.addEventListener"))
            && strlen($s) < 500) continue;

        $userScripts[] = $s;
    }

    if (empty($userScripts)) {
        return '// Script non extrait automatiquement';
    }

    // Trier par longueur décroissante, prendre le plus grand
    usort($userScripts, fn($a, $b) => strlen($b) - strlen($a));
    return $userScripts[0];
}

// ============================================================
// MIGRATION
// ============================================================

$results   = [];
$totalOk   = 0;
$totalSkip = 0;
$totalErr  = 0;

foreach ($migration as $clientData) {
    $clientNom  = $clientData['nom'];
    $clientSlug = $clientData['slug'];

    // Vérifier si client existe déjà
    $stmt = $pdo->prepare('SELECT id FROM clients WHERE slug = ?');
    $stmt->execute([$clientSlug]);
    $existing = $stmt->fetch();

    if ($existing) {
        $clientId     = $existing['id'];
        $clientStatus = 'existant';
    } else {
        // accueil_fichier : explicite si défini, sinon auto-généré
        $accueilFichier = $clientData['accueil_fichier'] ?? null;
        if ($accueilFichier === null) {
            $accueilFichier = 'Accueil-' . toFileName($clientNom) . '.html';
        }
        $stmt = $pdo->prepare('INSERT INTO clients (nom, slug, accueil_fichier) VALUES (?, ?, ?)');
        $stmt->execute([$clientNom, $clientSlug, $accueilFichier]);
        $clientId     = (int) $pdo->lastInsertId();
        $clientStatus = 'créé';
    }

    $clientResult = ['nom' => $clientNom, 'status' => $clientStatus, 'matrices' => []];

    foreach ($clientData['matrices'] as $matrixData) {
        $matrixNom    = $matrixData['nom'];
        $matrixFichier = $matrixData['fichier'];
        $filePath     = ROOT . '/' . $matrixFichier;

        // Vérifier si matrice existe déjà en BDD
        $stmt = $pdo->prepare('SELECT id FROM matrices WHERE client_id = ? AND nom_fichier = ?');
        $stmt->execute([$clientId, $matrixFichier]);
        if ($stmt->fetch()) {
            $clientResult['matrices'][] = ['nom' => $matrixNom, 'status' => 'déjà en BDD', 'ok' => true];
            $totalSkip++;
            continue;
        }

        // Vérifier que le fichier HTML existe
        if (!file_exists($filePath)) {
            $clientResult['matrices'][] = ['nom' => $matrixNom, 'status' => "ERREUR : fichier '$matrixFichier' introuvable", 'ok' => false];
            $totalErr++;
            continue;
        }

        // Lire le fichier HTML
        $html    = file_get_contents($filePath);
        $bandeau = extractBandeau($html);
        $script  = extractMainScript($html);

        // Insérer en BDD
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO matrices (client_id, nom, bandeau_description, script_js, nom_fichier) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$clientId, $matrixNom, $bandeau, $script, $matrixFichier]);

            $hasBandeau = !empty($bandeau) ? '✓' : '⚠ bandeau vide';
            $hasScript  = strlen($script) > 50 ? '✓' : '⚠ script court';

            $clientResult['matrices'][] = [
                'nom'    => $matrixNom,
                'status' => "inséré — bandeau: $hasBandeau | JS: $hasScript (" . strlen($script) . " car.)",
                'ok'     => true
            ];
            $totalOk++;
        } catch (Exception $e) {
            $clientResult['matrices'][] = ['nom' => $matrixNom, 'status' => 'ERREUR SQL : ' . $e->getMessage(), 'ok' => false];
            $totalErr++;
        }
    }

    $results[] = $clientResult;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Migration BDD - Résultats</title>
  <style>
    body { font-family: 'Segoe UI', Arial, sans-serif; background: #1e2030; color: #fff; padding: 30px; }
    h1   { color: #7eb3ff; }
    h2   { color: #fff; margin: 24px 0 8px; font-size: 16px; }
    .client { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; padding: 16px 20px; margin-bottom: 14px; }
    .client-header { display: flex; gap: 12px; align-items: center; margin-bottom: 8px; }
    .badge { font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: bold; }
    .badge-new  { background: #28a745; }
    .badge-skip { background: #6c757d; }
    .matrix { font-size: 13px; padding: 4px 0 4px 14px; border-left: 2px solid rgba(255,255,255,0.1); margin: 4px 0; }
    .matrix .ok   { color: #6bffb8; }
    .matrix .warn { color: #ffd966; }
    .matrix .err  { color: #ff8a8a; }
    .summary { background: rgba(0,123,255,0.15); border: 1px solid #007BFF; border-radius: 10px; padding: 16px 20px; margin-bottom: 24px; }
    .btn { display: inline-block; margin-top: 20px; padding: 12px 24px; background: #007BFF; color: #fff; border-radius: 8px; text-decoration: none; font-weight: bold; }
    .warning-box { background: rgba(255,200,0,0.1); border: 1px solid rgba(255,200,0,0.4); border-radius: 10px; padding: 16px 20px; margin-top: 20px; color: #ffd966; }
    code { background: rgba(255,255,255,0.1); padding: 2px 6px; border-radius: 4px; font-size: 13px; }
  </style>
</head>
<body>
  <h1>Migration BDD — Résultats</h1>

  <div class="summary">
    <strong>Résumé :</strong>
    ✅ <?= $totalOk ?> matrices insérées &nbsp;|&nbsp;
    ⏭ <?= $totalSkip ?> déjà en BDD &nbsp;|&nbsp;
    ❌ <?= $totalErr ?> erreurs
  </div>

  <?php foreach ($results as $r): ?>
    <div class="client">
      <div class="client-header">
        <strong><?= htmlspecialchars($r['nom']) ?></strong>
        <span class="badge <?= $r['status'] === 'créé' ? 'badge-new' : 'badge-skip' ?>">
          <?= $r['status'] === 'créé' ? 'Nouveau client' : 'Client existant' ?>
        </span>
      </div>
      <?php foreach ($r['matrices'] as $m): ?>
        <div class="matrix">
          <?php
            $cls = 'ok';
            if (!$m['ok']) $cls = 'err';
            elseif (str_contains($m['status'], '⚠')) $cls = 'warn';
          ?>
          <span class="<?= $cls ?>">
            <?= $m['ok'] ? '→' : '✗' ?> <strong><?= htmlspecialchars($m['nom']) ?></strong>
            — <?= htmlspecialchars($m['status']) ?>
          </span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>

  <?php if ($totalErr === 0): ?>
    <div class="warning-box">
      <strong>⚠ Étape suivante :</strong><br><br>
      La migration est terminée. Tu dois maintenant supprimer les boutons codés en dur dans <code>index.php</code>
      et utiliser la version dynamique uniquement.<br><br>
      Remplace la section <code>&lt;!-- ===== BOUTONS EXISTANTS ===== --&gt;</code> dans <code>index.php</code>
      par rien (supprime tous les boutons hardcodés) — ils viennent maintenant de la BDD.<br><br>
      <strong>Ensuite, supprime ce fichier <code>migrate.php</code>.</strong>
    </div>
  <?php endif; ?>

  <a href="admin.php" class="btn">← Retour à l'admin</a>
</body>
</html>
