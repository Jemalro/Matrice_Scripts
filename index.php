<?php
// Charger les matrices depuis la BDD (silencieux si MySQL non disponible)
$db_buttons = [];
try {
    require_once 'includes/db.php';
    require_once 'includes/generator.php';
    $stmt = $pdo->query('
        SELECT c.nom AS client_nom, c.slug AS client_slug,
               c.accueil_fichier,
               COUNT(m.id) AS nb_matrices,
               MIN(m.nom_fichier) AS first_fichier,
               MIN(m.nom) AS first_nom
        FROM clients c
        JOIN matrices m ON m.client_id = c.id
        GROUP BY c.id
        ORDER BY c.nom ASC
    ');
    $db_buttons = $stmt->fetchAll();
} catch (Exception $e) {
    // BDD indisponible : on continue avec les boutons statiques seulement
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Moulinette - Askil</title>
  <link rel="icon" href="Images/logo_askil.ico" type="image/x-icon">
  <style>
    /* =================== SPLASH SCREEN =================== */
    #splash {
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: #2d2f3c;
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 2000;
      opacity: 1;
      transition: opacity 1s ease;
    }
    #splash img {
      max-width: 250px;
      width: 60%;
      height: auto;
    }
    #splash.hidden {
      opacity: 0;
      pointer-events: none;
    }
    /* =================== GLOBAL =================== */
    html, body {
      height: 100%;
      margin: 0;
      padding: 0;
      background: url("ELEMENT 02.jpg") no-repeat center center fixed;
      background-size: cover;
      font-family: 'Segoe UI', Arial, sans-serif;
      display: flex;
      flex-direction: column;
      overflow-x: hidden;
    }
    #wrapper {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
      padding: 40px 20px;
      box-sizing: border-box;
      margin-top: 150px;
    }
    h1 {
      color: #ffffff;
      font-weight: 900;
      margin-bottom: 20px;
    }
    /* =================== HEADER =================== */
    .main-header {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      background: transparent;
      box-shadow: none;
      display: grid;
      grid-template-columns: auto 1fr auto auto auto;
      align-items: center;
      padding: 25px 20px;
      z-index: 1000;
      column-gap: 12px;
      box-sizing: border-box;
    }
    .logo-container img {
      height: 80px;
      width: auto;
      cursor: pointer;
    }
    .site-title {
      font-weight: bold;
      color: #fff;
      text-align: center;
      text-decoration: none;
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      border-radius: 12px;
      border: 1px solid rgba(255, 255, 255, 0.18);
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.25);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      display: flex;
      justify-content: center;
      align-items: center;
      width: max-content;
      height: auto;
      padding: 6px 40px;
      min-width: 0;
      min-height: 0;
      font-size: clamp(18px, 2.5vw, 26px);
      letter-spacing: 0.5px;
    }
    .header-search {
      display: flex;
      justify-content: flex-end;
      width: 100%;
    }
    .header-search input {
      width: 220px;
      padding: 8px 12px;
      border-radius: 6px;
      border: none;
      outline: none;
      font-size: 14px;
      box-sizing: border-box;
      transition: background-color 0.3s ease;
    }
    /* =================== BOUTON ADMIN =================== */
    .admin-button button {
      background: rgba(255,255,255,0.1);
      color: rgba(255,255,255,0.7);
      padding: 10px 16px;
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 8px;
      font-size: 14px;
      cursor: pointer;
      font-weight: bold;
      backdrop-filter: blur(10px);
      transition: background 0.2s, color 0.2s;
      white-space: nowrap;
    }
    .admin-button button:hover {
      background: rgba(255,255,255,0.2);
      color: #fff;
    }
    /* =================== BOUTON CONTACT =================== */
    .contact-button {
      justify-self: end;
    }
    .contact-button button {
      background-color: #ff0000;
      color: white;
      padding: 12px 20px;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      cursor: pointer;
      font-weight: bold;
      transition: background-color 0.3s ease, transform 0.2s;
    }
    .contact-button button:hover {
      background-color: #ffffff;
      color: red;
      transform: translateY(-2px);
    }
    /* =================== MODAL =================== */
    .modal {
      display: none;
      position: fixed;
      z-index: 2000;
      left: 0; top: 0;
      width: 100%; height: 100%;
      background-color: rgba(0,0,0,0.5);
      justify-content: center;
      align-items: center;
      opacity: 0;
      transition: opacity 0.4s ease;
    }
    .modal.show {
      display: flex;
      opacity: 1;
    }
    .modal-content {
      background-color: #2d2f3c;
      color: white;
      padding: 30px;
      border-radius: 12px;
      width: 90%;
      max-width: 450px;
      text-align: center;
      box-shadow: 0 4px 20px rgba(0,0,0,0.5);
      position: relative;
    }
    .modal-content .close {
      position: absolute;
      right: 15px; top: 10px;
      color: #aaa;
      font-size: 24px;
      font-weight: bold;
      cursor: pointer;
    }
    .modal-content h2 { margin-top: 0; font-size: 22px; color: #fff; }
    .help-options { display: flex; flex-direction: column; gap: 15px; margin-top: 20px; }
    .help-btn {
      background-color: #007BFF; color: white; padding: 15px;
      border: none; border-radius: 8px; font-size: 16px; cursor: pointer; transition: 0.3s;
    }
    .help-btn:hover { background-color: #0056b3; transform: scale(1.02); }
    .btn-secondary { background-color: #6c757d; margin-top: 10px; }
    select#moulinetteSelect {
      width: 100%; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 16px;
    }
    /* =================== BOUTONS PAGE PRINCIPALE =================== */
    .container {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 15px;
      width: 100%;
      max-width: 900px;
      margin: 0 auto;
    }
    .link-button {
      display: block;
      padding: 15px;
      text-align: center;
      text-decoration: none;
      color: rgb(255, 255, 255);
      backdrop-filter: blur(18px);
      border-radius: 8px;
      font-size: 18px;
      font-weight: bold;
      transition: background-color 0.3s ease, transform 0.2s;
      box-shadow: 0 0px 15px rgba(0,0,0,0.4);
    }
    .link-button:hover {
      background-color: rgb(255, 255, 255);
      transform: translateY(-2px);
      color: #143a7b;
    }
    /* =================== FOOTER =================== */
    footer {
      margin-top: auto;
      padding: 15px 30px;
      color: #ccc;
      font-size: 14px;
      width: 100%;
      background-color: rgba(42,44,58,0.7);
      box-sizing: border-box;
      display: flex;
      justify-content: center;
      align-items: center;
    }
    /* =================== LAYOUT PRINCIPAL =================== */
    .main-layout {
      display: flex;
      gap: 30px;
      align-items: flex-start;
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
    }
    /* =================== ENCADRE INFO =================== */
    .info-panel {
      position: fixed;
      top: 150px; left: 20px;
      width: 210px;
      background: rgba(255, 255, 255, 0.07);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border: 1px solid rgba(255, 255, 255, 0.15);
      border-radius: 12px;
      padding: 20px 16px;
      color: #fff;
      text-align: left;
      box-shadow: 0 8px 32px rgba(0,0,0,0.3);
      z-index: 500;
    }
    .info-panel h2 { font-size: 14px; font-weight: 700; margin: 0 0 10px 0; color: #fff; letter-spacing: 0.3px; }
    .info-panel p  { font-size: 13px; line-height: 1.6; color: rgba(255,255,255,0.8); margin: 0 0 14px 0; }
    .info-panel ul { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 9px; }
    .info-panel ul li { font-size: 12.5px; color: rgba(255,255,255,0.85); display: flex; align-items: flex-start; gap: 7px; line-height: 1.4; }
    .info-panel ul li::before { content: "→"; color: #7eb3ff; font-weight: bold; flex-shrink: 0; margin-top: 1px; }
    .info-divider { border: none; border-top: 1px solid rgba(255,255,255,0.12); margin: 14px 0; }
    .info-tip { font-size: 11.5px; color: rgba(255,255,255,0.45); font-style: italic; margin: 0; }
    /* =================== RESPONSIVE =================== */
    @media (max-width: 1200px) {
      .info-panel { width: 180px; left: 12px; padding: 16px 12px; }
      .info-panel h2 { font-size: 13px; }
      .info-panel p  { font-size: 12px; }
    }
    @media (max-width: 1024px) {
      .info-panel { width: 160px; left: 8px; top: 140px; padding: 14px 10px; }
      .info-panel h2 { font-size: 12px; }
      .info-panel p, .info-panel ul li { font-size: 11px; }
      .info-panel button { font-size: 11px !important; padding: 8px !important; }
    }
    @media (max-width: 900px) {
      #wrapper { margin-top: 130px; padding: 20px 16px; }
      .main-layout { flex-direction: column; gap: 16px; }
      .info-panel { position: relative; top: auto; left: auto; width: 100%; box-sizing: border-box; display: flex; flex-wrap: wrap; gap: 10px 20px; align-items: center; padding: 14px 16px; border-radius: 10px; }
      .info-panel h2 { width: 100%; font-size: 13px; margin-bottom: 4px; }
      .info-panel p  { flex: 1 1 200px; font-size: 12px; margin: 0; }
      .info-divider, .info-tip { display: none; }
      .info-panel button { flex-shrink: 0; width: auto !important; padding: 8px 16px !important; font-size: 12px !important; }
    }
    @media (max-width: 768px) {
      .container { grid-template-columns: repeat(2, 1fr); }
      .main-header { grid-template-columns: 1fr; text-align: center; }
      .site-title { position: relative; left: 0; transform: none; width: 80%; margin: 10px auto; }
      .header-search { justify-content: center; }
      .admin-button button { font-size: 12px; padding: 8px 10px; }
    }
    @media (max-width: 600px) {
      #wrapper { margin-top: 110px; padding: 12px 10px; }
      .info-panel { flex-direction: column; align-items: flex-start; gap: 8px; padding: 12px 14px; }
      .info-panel p:not(:first-of-type) { display: none; }
    }
    @media (max-width: 480px) {
      .container { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div id="splash">
    <img src="Logo ASKIL BLANC BLEU@4x.png" alt="Logo Splash">
  </div>

  <header class="main-header">
    <a href="index.php" class="logo-container">
      <img src="Logo ASKIL BLANC@4x.png" alt="Logo Askil">
    </a>
    <a href="index.php" class="site-title">MOULINETTE ASKIL</a>
    <div class="header-search">
      <input type="text" id="searchBar" placeholder="Rechercher...">
    </div>
    <div class="admin-button">
      <button onclick="window.location.href='login.php'">Admin</button>
    </div>
    <div class="contact-button">
      <button id="contactBtn">Besoin d'aide ?</button>
    </div>
  </header>

  <div id="contactModal" class="modal">
    <div class="modal-content">
      <span class="close">&times;</span>
      <div id="helpStep1">
        <h2>Comment pouvons-nous vous aider ?</h2>
        <div class="help-options">
          <button class="help-btn" onclick="showStep(2)">J'ai un problème sur une moulinette</button>
          <button class="help-btn" onclick="sendRequestMail()">Je souhaite demander une nouvelle moulinette</button>
        </div>
      </div>
      <div id="helpStep2" style="display: none;">
        <h2>Sur quelle moulinette ?</h2>
        <p style="font-size: 14px; margin-bottom: 10px;">Sélectionnez la moulinette concernée :</p>
        <select id="moulinetteSelect"></select>
        <button class="help-btn" onclick="sendBugMail()">Signaler le problème</button>
        <button class="help-btn btn-secondary" onclick="showStep(1)">Retour</button>
      </div>
    </div>
  </div>

  <div id="wrapper">
    <div class="main-layout">
      <aside class="info-panel">
        <h2>Vous perdez du temps sur vos fichiers ?</h2>
        <p>Exports comptables, rapprochements, mises en forme répétitives… <strong style="color:#fff">On automatise tout ça pour vous.</strong></p>
        <hr class="info-divider">
        <p>Chaque bouton sur ce site est une tâche qu'un<strong style="color:#fff"> collaborateur ne fait plus à la main.</strong></p>
        <hr class="info-divider">
        <p class="info-tip">Vous aussi, vous avez un fichier chronophage ? Demandez votre automatisation →</p>
        <button onclick="sendRequestMail()" style="margin-top:10px;width:100%;padding:10px;background:#ff0000;color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:bold;cursor:pointer;">Faire une demande</button>
      </aside>
      <div style="flex:1;min-width:0;">
        <p><br></p>
        <div class="container" id="linkContainer">
          <?php foreach ($db_buttons as $btn):
            if ($btn['nb_matrices'] >= 2) {
                $href  = 'accueil.php?c=' . urlencode($btn['client_slug']);
                $label = htmlspecialchars($btn['client_nom']);
            } else {
                $href  = 'matrix.php?f=' . urlencode($btn['first_fichier']);
                $label = htmlspecialchars($btn['first_nom']);
            }
          ?>
          <a class="link-button" href="<?= $href ?>"><?= $label ?></a>
          <?php endforeach; ?>
          <a class="link-button" href="page2.html">À venir...</a>
        </div>
      </div>
    </div>
  </div>

  <footer>
    <div>&copy; 2026 Askil - Tous droits réservés |&nbsp;</div>
    <div class="footer-version">Dernière mise à jour : <strong>13/03/2026</strong> | Version : <strong>v3.0</strong></div>
  </footer>

  <script>
    const recipientEmail = "tickit@askil.fr";
    // Splash screen
    window.addEventListener("load", () => {
      setTimeout(() => {
        document.getElementById("splash").classList.add("hidden");
      }, 250);
    });
    // Tri alphabétique (garde "À venir..." en dernier)
    const linkContainer = document.getElementById("linkContainer");
    const allLinks      = Array.from(linkContainer.querySelectorAll(".link-button"));
    const lastLink      = allLinks.find(l => l.textContent.trim() === "À venir...");
    const sortableLinks = allLinks.filter(l => l.textContent.trim() !== "À venir...");
    sortableLinks.sort((a, b) => a.textContent.trim().localeCompare(b.textContent.trim(), 'fr'));
    linkContainer.innerHTML = "";
    sortableLinks.forEach(l => linkContainer.appendChild(l));
    if (lastLink) linkContainer.appendChild(lastLink);
    // Recherche
    const searchInput = document.getElementById("searchBar");
    const links = document.querySelectorAll("#linkContainer .link-button");
    searchInput.addEventListener("input", function () {
      const filter = searchInput.value.toLowerCase();
      links.forEach(link => {
        link.style.display = link.textContent.toLowerCase().includes(filter) ? "block" : "none";
      });
    });
    // Modal
    const contactBtn       = document.getElementById('contactBtn');
    const contactModal     = document.getElementById('contactModal');
    const closeBtn         = document.querySelector('.close');
    const moulinetteSelect = document.getElementById('moulinetteSelect');
    function populateSelect() {
      moulinetteSelect.innerHTML = "";
      links.forEach(link => {
        if (link.textContent !== "À venir...") {
          let option = document.createElement("option");
          option.value = option.textContent = link.textContent;
          moulinetteSelect.appendChild(option);
        }
      });
    }
    function showStep(step) {
      document.getElementById('helpStep1').style.display = (step === 1) ? 'block' : 'none';
      document.getElementById('helpStep2').style.display = (step === 2) ? 'block' : 'none';
      if (step === 2) populateSelect();
    }
    contactBtn.addEventListener('click', () => { showStep(1); contactModal.classList.add('show'); });
    closeBtn.addEventListener('click', () => contactModal.classList.remove('show'));
    window.addEventListener('click', (e) => { if (e.target === contactModal) contactModal.classList.remove('show'); });
    function sendBugMail() {
      const selectedMoul = moulinetteSelect.value;
      const subject = encodeURIComponent(`[Moulinette] Problème sur ${selectedMoul}`);
      const body    = encodeURIComponent("Bonjour,\n\nJe rencontre le problème suivant sur cette moulinette :");
      window.location.href = `mailto:${recipientEmail}?subject=${subject}&body=${body}`;
    }
    function sendRequestMail() {
      const subject = encodeURIComponent("[Moulinette] Demande de nouvelle automatisation");
      const body    = encodeURIComponent(
        "Bonjour,\n\nJe souhaite faire une demande pour une nouvelle moulinette. Voici les informations :\n\n" +
        "1. CLIENT CONCERNÉ\n→ Indiquez ici le nom du client :\n\n\n" +
        "2. DESCRIPTION DE LA DEMANDE\n→ Décrivez précisément ce que vous souhaitez automatiser :\n\n\n" +
        "3. FICHIERS D'EXEMPLE\n→ Joignez si possible :\n" +
        "   - Le fichier reçu du client\n   - Le fichier adapté à la main\n\nMerci !"
      );
      window.location.href = `mailto:${recipientEmail}?subject=${subject}&body=${body}`;
    }
  </script>
</body>
</html>
