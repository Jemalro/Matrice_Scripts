<?php
require_once 'includes/auth.php';
requireAuth();
require_once 'includes/db.php';
require_once 'includes/generator.php';

// ── Migration (déclenchée par POST) ──────────────────────────────────────────
$migrationResult = null;
if (isset($_POST['run_migration'])) {

    // Ajouter la colonne accueil_fichier si absente
    try { $pdo->exec("ALTER TABLE clients ADD COLUMN IF NOT EXISTS accueil_fichier VARCHAR(150) DEFAULT NULL"); } catch (Exception $e) {}

    $mapping = [
        ['nom'=>'Ammy',                    'slug'=>'ammy',                     'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Ventes','fichier'=>'Ammy.html'],['nom'=>'Frais Shopify','fichier'=>'Ammy-2.html']]],
        ['nom'=>'GTA',                     'slug'=>'gta',                      'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Vente Garage','fichier'=>'GTA prestation.html'],['nom'=>'Vente VO','fichier'=>'Gta.html']]],
        ['nom'=>'Chalus',                  'slug'=>'chalus',                   'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'OD Salarié','fichier'=>'ODsalarie.html'],['nom'=>'Journal OD','fichier'=>'JournalOD.html'],['nom'=>'Journal OD détaillé','fichier'=>'JournalODD.html']]],
        ['nom'=>'La Galerie 170',          'slug'=>'la-galerie-170',           'accueil_fichier'=>'Accueil-LG170.html',       'matrices'=>[['nom'=>'Avec TVA 10%','fichier'=>'lagalerie170.html'],['nom'=>'Sans TVA 10%','fichier'=>'lg170_2.html']]],
        ['nom'=>'Pennylane',               'slug'=>'pennylane',                'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Caisse tableau Excel','fichier'=>'Caisse.html'],['nom'=>'Écriture comptable','fichier'=>'EC.html'],['nom'=>'Écriture comptable Gavroch','fichier'=>'EC2.html']]],
        ['nom'=>'Les Boulangeries',        'slug'=>'les-boulangeries',         'accueil_fichier'=>'Accueil-Boulangerie.html', 'matrices'=>[['nom'=>'Caisse, Vente et Encaissement','fichier'=>'LB.html'],['nom'=>'Encaissement','fichier'=>'LB2.html']]],
        ['nom'=>'Crédit Agricole',         'slug'=>'credit-agricole',          'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Intégration ACD','fichier'=>'BanqueCreditAgricole.html'],['nom'=>'Jokoani','fichier'=>'CreditAgricole.html']]],
        ['nom'=>'Topo Etudes',             'slug'=>'topo-etudes',              'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Topo Etudes','fichier'=>'TopoEtudes.html']]],
        ['nom'=>'GTA Avranches',           'slug'=>'gta-avranches',            'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'GTA Avranches','fichier'=>'GTAV2.html']]],
        ['nom'=>'Kanoiz',                  'slug'=>'kanoiz',                   'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Kanoiz','fichier'=>'Villarubias.html']]],
        ['nom'=>'X.Viel',                  'slug'=>'x-viel',                   'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'X.Viel','fichier'=>'viel.html']]],
        ['nom'=>'Diva',                    'slug'=>'diva',                     'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Diva','fichier'=>'Diva.html']]],
        ['nom'=>'Techniques et Traditions','slug'=>'techniques-et-traditions', 'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Techniques et Traditions','fichier'=>'TeT.html']]],
        ['nom'=>'La Boulangerie ST-Martin','slug'=>'la-boulangerie-st-martin', 'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'La Boulangerie ST-Martin','fichier'=>'LBSM.html']]],
        ['nom'=>'Flasty',                  'slug'=>'flasty',                   'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Flasty','fichier'=>'Flasty-1.html']]],
        ['nom'=>'FULLL',                   'slug'=>'fulll',                    'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'FULLL','fichier'=>'Full.html']]],
        ['nom'=>'Centre de Santé',         'slug'=>'centre-de-sante',          'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Centre de Santé','fichier'=>'CDS.html']]],
        ['nom'=>'Lecompte Romuald',        'slug'=>'lecompte-romuald',         'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Lecompte Romuald','fichier'=>'LCRomuald.html']]],
        ['nom'=>'Caisse Épargne',          'slug'=>'caisse-epargne',           'accueil_fichier'=>null,                       'matrices'=>[['nom'=>'Caisse Épargne','fichier'=>'BanqueEpargne.html']]],
    ];

    $ok = 0; $skip = 0; $err = 0; $lines = [];

    foreach ($mapping as $c) {
        $af = $c['accueil_fichier'] ?? ('Accueil-' . toFileName($c['nom']) . '.html');
        $stmt = $pdo->prepare('SELECT id FROM clients WHERE slug = ?');
        $stmt->execute([$c['slug']]);
        $existing = $stmt->fetch();
        if ($existing) {
            $clientId = $existing['id'];
        } else {
            $pdo->prepare('INSERT INTO clients (nom, slug, accueil_fichier) VALUES (?,?,?)')->execute([$c['nom'], $c['slug'], $af]);
            $clientId = (int)$pdo->lastInsertId();
        }
        foreach ($c['matrices'] as $m) {
            $stmt = $pdo->prepare('SELECT id FROM matrices WHERE client_id=? AND nom_fichier=?');
            $stmt->execute([$clientId, $m['fichier']]);
            if ($stmt->fetch()) { $skip++; $lines[] = "⏭ {$c['nom']} / {$m['nom']} — déjà en BDD"; continue; }
            $path = __DIR__ . '/' . $m['fichier'];
            if (!file_exists($path)) { $err++; $lines[] = "❌ {$c['nom']} / {$m['nom']} — fichier introuvable : {$m['fichier']}"; continue; }
            $html    = file_get_contents($path);
            // Extraction bandeau
            $bandeau = '';
            if (preg_match('/<p\s+class="bandeau-desc">(.*?)<\/p>/s', $html, $bm)) {
                $bandeau = trim(html_entity_decode(strip_tags(preg_replace('/<strong[^>]*>(.*?)<\/strong>/s','$1',$bm[1])), ENT_QUOTES|ENT_HTML5,'UTF-8'));
                $bandeau = preg_replace('/\s+/',' ',$bandeau);
            }
            // Extraction JS principal
            preg_match_all('/<script(?![^>]*\bsrc\b)[^>]*>(.*?)<\/script>/si', $html, $sm);
            $scripts = array_filter($sm[1], fn($s) =>
                trim($s) !== '' &&
                !(str_contains($s,"querySelectorAll('.navbar a')") && strlen($s)<400) &&
                !((str_contains($s,'contactBtn.onclick')||str_contains($s,"contactBtn.addEventListener")) && strlen($s)<500)
            );
            usort($scripts, fn($a,$b) => strlen($b)-strlen($a));
            $scriptJs = trim(array_values($scripts)[0] ?? '// Script non extrait');
            try {
                $pdo->prepare('INSERT INTO matrices (client_id,nom,bandeau_description,script_js,nom_fichier) VALUES (?,?,?,?,?)')->execute([$clientId,$m['nom'],$bandeau,$scriptJs,$m['fichier']]);
                $ok++;
                $note = (!$bandeau?'⚠ bandeau vide':'✓').' | JS:'.strlen($scriptJs).'c';
                $lines[] = "✅ {$c['nom']} / {$m['nom']} — $note";
            } catch (Exception $e) { $err++; $lines[] = "❌ {$c['nom']} / {$m['nom']} — SQL: ".$e->getMessage(); }
        }
    }
    $migrationResult = ['ok'=>$ok,'skip'=>$skip,'err'=>$err,'lines'=>$lines];

    // Recharger les clients pour le select
    $clients = $pdo->query('SELECT id, nom FROM clients ORDER BY nom ASC')->fetchAll();
} else {
    $clients = $pdo->query('SELECT id, nom FROM clients ORDER BY nom ASC')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin - Créer une matrice</title>
  <link rel="icon" href="Images/logo_askil.ico" type="image/x-icon">
  <style>
    html, body {
      margin: 0; padding: 0; min-height: 100%;
      background: url("ELEMENT 02.jpg") no-repeat center center fixed;
      background-size: cover;
      font-family: 'Segoe UI', Arial, sans-serif;
      color: #fff;
    }
    /* ===== HEADER ===== */
    .admin-header {
      position: fixed; top: 0; left: 0; width: 100%;
      display: flex; align-items: center; justify-content: space-between;
      padding: 18px 30px; box-sizing: border-box; z-index: 100;
      background: rgba(30,32,44,0.85);
      backdrop-filter: blur(16px);
      border-bottom: 1px solid rgba(255,255,255,0.08);
    }
    .admin-header .logo { height: 50px; }
    .admin-header h1 { font-size: 18px; margin: 0; color: #fff; }
    .admin-header .right { display: flex; align-items: center; gap: 12px; }
    .badge-user {
      font-size: 13px; color: rgba(255,255,255,0.6);
      background: rgba(255,255,255,0.07); padding: 6px 12px;
      border-radius: 6px;
    }
    .btn-logout {
      background: rgba(220,53,69,0.8); color: #fff; border: none;
      padding: 8px 16px; border-radius: 8px; cursor: pointer;
      font-size: 13px; font-weight: bold; text-decoration: none;
      transition: background 0.2s;
    }
    .btn-logout:hover { background: #dc3545; }
    /* ===== MAIN ===== */
    .admin-main {
      max-width: 800px; margin: 100px auto 60px; padding: 0 20px;
    }
    /* ===== FORM CARD ===== */
    .form-card {
      background: rgba(45,47,60,0.9);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255,255,255,0.12);
      border-radius: 14px;
      padding: 36px 32px;
      box-shadow: 0 12px 40px rgba(0,0,0,0.4);
    }
    .form-card h2 { margin: 0 0 6px 0; font-size: 22px; color: #fff; }
    .form-card .sub { font-size: 13px; color: rgba(255,255,255,0.45); margin: 0 0 28px 0; }
    .section-title {
      font-size: 12px; font-weight: bold; letter-spacing: 0.8px;
      text-transform: uppercase; color: rgba(255,255,255,0.4);
      margin: 24px 0 12px 0; padding-bottom: 6px;
      border-bottom: 1px solid rgba(255,255,255,0.08);
    }
    .form-group { margin-bottom: 18px; }
    .form-group label {
      display: block; font-size: 13px;
      color: rgba(255,255,255,0.75); margin-bottom: 7px;
    }
    .form-group input,
    .form-group select,
    .form-group textarea {
      width: 100%; padding: 10px 14px; box-sizing: border-box;
      background: rgba(255,255,255,0.07);
      border: 1px solid rgba(255,255,255,0.18);
      border-radius: 8px; color: #fff; font-size: 14px; outline: none;
      transition: border-color 0.2s;
    }
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus { border-color: #007BFF; }
    .form-group select option { background: #2d2f3c; color: #fff; }
    .form-group textarea { resize: vertical; }
    #scriptJs { font-family: 'Courier New', monospace; font-size: 13px; min-height: 320px; }
    #bandeauDesc { min-height: 80px; }
    /* Champ "nouveau client" caché par défaut */
    #newClientGroup { display: none; }
    /* ===== BOUTON SUBMIT ===== */
    .btn-submit {
      width: 100%; padding: 14px; background: #007BFF; color: #fff;
      border: none; border-radius: 10px; font-size: 16px; font-weight: bold;
      cursor: pointer; margin-top: 8px; transition: background 0.2s;
    }
    .btn-submit:hover:not(:disabled) { background: #0056b3; }
    .btn-submit:disabled { background: #3a4a5a; cursor: not-allowed; }
    /* ===== FEEDBACK ===== */
    #feedback {
      margin-top: 20px; padding: 14px 18px; border-radius: 10px;
      font-size: 14px; display: none;
    }
    #feedback.success { background: rgba(40,167,69,0.2); border: 1px solid rgba(40,167,69,0.5); color: #6bffb8; }
    #feedback.error   { background: rgba(220,53,69,0.2); border: 1px solid rgba(220,53,69,0.5); color: #ff8a8a; }
    /* ===== HISTORIQUE ===== */
    .history-card {
      background: rgba(45,47,60,0.85);
      backdrop-filter: blur(16px);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 14px;
      padding: 28px 32px;
      margin-top: 28px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.3);
    }
    .history-card h3 { margin: 0 0 16px 0; font-size: 16px; color: rgba(255,255,255,0.8); }
    .matrix-list { list-style: none; padding: 0; margin: 0; }
    .matrix-list li {
      display: flex; align-items: center; justify-content: space-between;
      padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.06);
      font-size: 13px;
    }
    .matrix-list li:last-child { border-bottom: none; }
    .matrix-list .m-name { font-weight: bold; color: #fff; }
    .matrix-list .m-client { color: #7eb3ff; margin-left: 10px; }
    .matrix-list .m-date { color: rgba(255,255,255,0.35); font-size: 12px; }
    .matrix-list a { color: rgba(255,255,255,0.5); text-decoration: none; font-size: 12px; }
    .matrix-list a:hover { color: #fff; }
    .empty-list { color: rgba(255,255,255,0.3); font-size: 13px; font-style: italic; }
    /* ===== MIGRATION ===== */
    .migration-card {
      background: rgba(45,47,60,0.85);
      backdrop-filter: blur(16px);
      border: 1px solid rgba(255,200,0,0.2);
      border-radius: 14px;
      padding: 28px 32px;
      margin-top: 28px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.3);
    }
    .migration-card h3 { margin: 0 0 8px 0; font-size: 16px; color: rgba(255,220,100,0.9); }
    .migration-card p  { font-size: 13px; color: rgba(255,255,255,0.45); margin: 0 0 16px 0; }
    .btn-migrate { padding: 12px 24px; background: rgba(255,200,0,0.15); color: #ffd966; border: 1px solid rgba(255,200,0,0.4); border-radius: 8px; font-size: 14px; font-weight: bold; cursor: pointer; transition: background 0.2s; }
    .btn-migrate:hover { background: rgba(255,200,0,0.25); }
    .migration-log { margin-top: 16px; font-size: 12px; font-family: monospace; max-height: 260px; overflow-y: auto; background: rgba(0,0,0,0.3); border-radius: 8px; padding: 12px 14px; line-height: 1.9; }
    .migration-summary { font-size: 13px; margin-bottom: 12px; color: #fff; }
  </style>
</head>
<body>

  <header class="admin-header">
    <img src="Logo ASKIL BLANC@4x.png" alt="Logo" class="logo">
    <h1>&#9881; Panneau d'administration</h1>
    <div class="right">
      <span class="badge-user">&#128100; <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
      <a href="api/logout.php" class="btn-logout">Déconnexion</a>
    </div>
  </header>

  <main class="admin-main">

    <!-- Formulaire création matrice -->
    <div class="form-card">
      <h2>Créer une nouvelle matrice</h2>
      <p class="sub">La page HTML sera générée automatiquement et placée au bon endroit.</p>

      <form id="createForm">

        <p class="section-title">Client</p>

        <div class="form-group">
          <label for="clientSelect">Client associé</label>
          <select id="clientSelect" name="client_id">
            <option value="0">+ Nouveau client</option>
            <?php foreach ($clients as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group" id="newClientGroup">
          <label for="newClientNom">Nom du nouveau client</label>
          <input type="text" id="newClientNom" name="new_client_nom" placeholder="Ex : Dupont Boulangerie">
        </div>

        <p class="section-title">Matrice</p>

        <div class="form-group">
          <label for="nomMatrice">Nom de la matrice</label>
          <input type="text" id="nomMatrice" name="nom_matrice" placeholder="Ex : Export Ventes" required>
        </div>

        <div class="form-group">
          <label for="bandeauDesc">Description du bandeau</label>
          <textarea id="bandeauDesc" name="bandeau" placeholder="Décrivez ce que fait cette moulinette en quelques phrases..." required></textarea>
        </div>

        <p class="section-title">Script JavaScript</p>
        <p style="font-size: 12px; color: rgba(255,255,255,0.4); margin: -8px 0 12px 0;">
          Collez ici le code JS de traitement. Les bibliothèques SheetJS, PapaParse et ExcelJS sont disponibles.
          Le template fournit déjà : <code style="color:#7eb3ff">#inputFile</code>, <code style="color:#7eb3ff">#downloadBtn</code>, <code style="color:#7eb3ff">#message</code>.
        </p>

        <div class="form-group">
          <label for="scriptJs">Code JavaScript</label>
          <textarea id="scriptJs" name="script_js" placeholder="// Collez votre script ici..." required></textarea>
        </div>

        <button type="submit" class="btn-submit" id="submitBtn">&#10003; Générer la matrice</button>
      </form>

      <div id="feedback"></div>
    </div>

    <!-- Migration des matrices existantes -->
    <div class="migration-card">
      <h3>&#9889; Migration des matrices existantes</h3>
      <p>Importe en une fois tous les clients et matrices déjà créés manuellement dans la base de données.</p>
      <?php if ($migrationResult): ?>
        <div class="migration-summary">
          ✅ <?= $migrationResult['ok'] ?> insérées &nbsp;|&nbsp;
          ⏭ <?= $migrationResult['skip'] ?> déjà en BDD &nbsp;|&nbsp;
          ❌ <?= $migrationResult['err'] ?> erreurs
        </div>
        <div class="migration-log">
          <?php foreach ($migrationResult['lines'] as $l): ?>
            <?= htmlspecialchars($l) ?><br>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <form method="POST" onsubmit="document.getElementById('migrBtn').disabled=true; document.getElementById('migrBtn').textContent='Migration en cours...';">
          <input type="hidden" name="run_migration" value="1">
          <button type="submit" id="migrBtn" class="btn-migrate">&#9889; Lancer la migration</button>
        </form>
      <?php endif; ?>
    </div>

    <!-- Historique des matrices créées -->
    <div class="history-card">
      <h3>Matrices créées via l'admin</h3>
      <?php
        $stmt = $pdo->query('
          SELECT m.nom, m.nom_fichier, m.date_creation, c.nom as client_nom
          FROM matrices m JOIN clients c ON c.id = m.client_id
          ORDER BY m.date_creation DESC LIMIT 20
        ');
        $history = $stmt->fetchAll();
      ?>
      <?php if (empty($history)): ?>
        <p class="empty-list">Aucune matrice créée pour l'instant.</p>
      <?php else: ?>
        <ul class="matrix-list">
          <?php foreach ($history as $h): ?>
            <li>
              <div>
                <span class="m-name"><?= htmlspecialchars($h['nom']) ?></span>
                <span class="m-client"><?= htmlspecialchars($h['client_nom']) ?></span>
              </div>
              <div style="display:flex; align-items:center; gap:14px;">
                <span class="m-date"><?= date('d/m/Y H:i', strtotime($h['date_creation'])) ?></span>
                <a href="<?= htmlspecialchars($h['nom_fichier']) ?>" target="_blank">Ouvrir &#8599;</a>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

  </main>

  <script>
    // Afficher/masquer le champ nouveau client
    const clientSelect   = document.getElementById('clientSelect');
    const newClientGroup = document.getElementById('newClientGroup');
    const newClientNom   = document.getElementById('newClientNom');

    function toggleNewClient() {
      if (clientSelect.value === '0') {
        newClientGroup.style.display = 'block';
        newClientNom.required = true;
      } else {
        newClientGroup.style.display = 'none';
        newClientNom.required = false;
      }
    }
    clientSelect.addEventListener('change', toggleNewClient);
    toggleNewClient();

    // Soumission du formulaire
    const form      = document.getElementById('createForm');
    const submitBtn = document.getElementById('submitBtn');
    const feedback  = document.getElementById('feedback');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      submitBtn.disabled = true;
      submitBtn.textContent = 'Génération en cours...';
      feedback.style.display = 'none';

      const data = new FormData(form);

      try {
        const res  = await fetch('api/create_matrix.php', { method: 'POST', body: data });
        const json = await res.json();

        if (json.success) {
          feedback.className = 'success';
          let msg = `✅ Matrice <strong>${json.matrix_nom}</strong> créée avec succès !<br>`;
          msg    += `<a href="matrix.php?f=${encodeURIComponent(json.fichier)}" target="_blank" style="color:#7eb3ff">Voir la matrice</a><br>`;
          if (json.has_accueil) {
            msg += `<a href="accueil.php?c=${encodeURIComponent(json.client_slug)}" target="_blank" style="color:#7eb3ff">Voir la page Accueil ${json.client_nom}</a>`;
          }
          feedback.innerHTML = msg;

          // Ajouter le client dans le select si nouveau
          if (data.get('client_id') === '0') {
            const opt = document.createElement('option');
            opt.value = '_reload';
            opt.textContent = json.client_nom + ' (rechargez pour modifier)';
            clientSelect.insertBefore(opt, clientSelect.options[1]);
          }

          form.reset();
          newClientGroup.style.display = 'none';
          setTimeout(() => location.reload(), 3000);
        } else {
          feedback.className = 'error';
          feedback.innerHTML = `❌ ${json.error}`;
        }
      } catch (err) {
        feedback.className = 'error';
        feedback.innerHTML = '❌ Erreur de communication avec le serveur.';
      }

      feedback.style.display = 'block';
      submitBtn.disabled = false;
      submitBtn.textContent = '✓ Générer la matrice';
    });
  </script>

</body>
</html>
