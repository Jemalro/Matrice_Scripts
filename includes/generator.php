<?php

define('PROJECT_ROOT', dirname(__DIR__));

function toAscii(string $str): string {
    $from = ['à','á','â','ã','ä','å','è','é','ê','ë','ì','í','î','ï','ò','ó','ô','õ','ö',
             'ù','ú','û','ü','ý','ñ','ç','À','Á','Â','Ã','Ä','Å','È','É','Ê','Ë',
             'Ì','Í','Î','Ï','Ò','Ó','Ô','Õ','Ö','Ù','Ú','Û','Ü','Ý','Ñ','Ç','œ','Œ','æ','Æ'];
    $to   = ['a','a','a','a','a','a','e','e','e','e','i','i','i','i','o','o','o','o','o',
             'u','u','u','u','y','n','c','A','A','A','A','A','A','E','E','E','E',
             'I','I','I','I','O','O','O','O','O','U','U','U','U','Y','N','C','oe','OE','ae','AE'];
    return str_replace($from, $to, $str);
}

// Génère un slug URL-safe (ex: "Crédit Agricole" → "credit-agricole")
function toSlug(string $str): string {
    $str = toAscii($str);
    $str = strtolower($str);
    $str = preg_replace('/[^a-z0-9]+/', '-', $str);
    return trim($str, '-');
}

// Génère un nom de fichier PascalCase sans espaces (ex: "Crédit Agricole" → "CreditAgricole")
function toFileName(string $str): string {
    $str = toAscii($str);
    $str = preg_replace('/[^a-zA-Z0-9\s]/', '', $str);
    $str = ucwords(strtolower($str));
    return str_replace(' ', '', $str);
}

// Génère le HTML complet d'une page moulinette
function generateMatrixHTML(array $matrix, array $client, int $clientMatrixCount): string {
    $matrixNom   = htmlspecialchars($matrix['nom']);
    $clientNom   = htmlspecialchars($client['nom']);
    $bandeauDesc = nl2br(htmlspecialchars($matrix['bandeau_description']));
    $scriptJs    = $matrix['script_js'];
    $nomFichier  = $matrix['nom_fichier'];
    $date        = date('d/m/Y', strtotime($matrix['date_creation']));
    $bugSubject  = addslashes("[Moulinette] Problème sur $matrixNom");
    $bugBody     = addslashes("Bonjour,\\n\\nJe rencontre un problème avec la moulinette $matrixNom.");
    $accueilHref = 'accueil.php?c=' . urlencode($client['slug']);
    $matrixHref  = 'matrix.php?f=' . urlencode($nomFichier);

    if ($clientMatrixCount >= 2) {
        $breadcrumb  = <<<HTML
        <li><a href="{$accueilHref}">{$clientNom}</a></li>
        <li class="separator" style="list-style: none;">&gt;</li>
        <li><a href="{$matrixHref}" class="active">{$matrixNom}</a></li>
HTML;
    } else {
        $breadcrumb = <<<HTML
        <li><a href="{$matrixHref}" class="active">{$matrixNom}</a></li>
HTML;
    }

    return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>{$matrixNom} - Askil</title>
  <link rel="icon" href="Images/logo_askil.ico" type="image/x-icon">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.3.2/papaparse.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.3.0/exceljs.min.js"></script>
  <link rel="stylesheet" href="Couleur.css">
</head>
<body>

  <header class="main-header">
    <a href="index.php" class="logo-container">
      <img src="Logo ASKIL BLANC@4x.png" alt="Logo Askil">
    </a>
    <a href="index.php" class="site-title">MOULINETTE ASKIL</a>
    <div class="contact-button">
      <button id="contactBtn">Besoin d'aide ?</button>
    </div>
    <div id="contactModal" class="modal">
      <div class="modal-content">
        <span class="close">&times;</span>
        <p style="font-size: 20px; margin-bottom: 10px;">Un problème avec cette moulinette ?</p>
        <p style="font-size: 14px; color: #ccc;">En cliquant sur le bouton ci-dessous, un mail sera préparé pour le service informatique.</p>
        <button onclick="sendBugMail()" style="background-color: #007BFF; width: 100%; margin-top: 20px;">Signaler un problème</button>
      </div>
    </div>
  </header>

  <div id="wrapper">
    <nav class="navbar">
      <ul>
        {$breadcrumb}
      </ul>
    </nav>

    <div class="info-bandeau">
      <p class="bandeau-title">À quoi sert cette moulinette ?</p>
      <p class="bandeau-desc">{$bandeauDesc}</p>
    </div>

    <div class="file-section">
      <h3>Sélection du fichier</h3>
      <input type="file" id="inputFile" accept=".xlsx,.xls,.csv">
      <br>
      <button id="processBtn" disabled>Traiter et Télécharger</button>
      <div id="message"></div>
    </div>
  </div>

  <footer>&copy; 2026 Askil - Tous droits réservés | Créé le : <strong>{$date}</strong> | Version : <strong>v1.0</strong></footer>

  <script>
    function sendBugMail() {
      const recipient = "tickit@askil.fr";
      const subject   = encodeURIComponent("{$bugSubject}");
      const body      = encodeURIComponent("{$bugBody}");
      window.location.href = `mailto:\${recipient}?subject=\${subject}&body=\${body}`;
    }
    const contactBtn   = document.getElementById('contactBtn');
    const contactModal = document.getElementById('contactModal');
    const closeBtn     = document.querySelector('.close');
    contactBtn.onclick = () => contactModal.style.display = 'flex';
    closeBtn.onclick   = () => contactModal.style.display = 'none';
    window.onclick = (e) => { if (e.target === contactModal) contactModal.style.display = 'none'; };
  </script>

  <script>
    // Activation automatique du bouton dès qu'un fichier est sélectionné
    document.getElementById('inputFile').addEventListener('change', function() {
      document.getElementById('processBtn').disabled = this.files.length === 0;
    });
  </script>

  <script>
{$scriptJs}
  </script>

  <script>
    const navLinks   = document.querySelectorAll('.navbar a');
    const currentPage = decodeURIComponent(window.location.pathname.split('/').pop());
    navLinks.forEach(link => {
      const href = link.getAttribute('href').split('/').pop();
      if (href === currentPage) link.classList.add('active');
    });
  </script>

</body>
</html>
HTML;
}

// Génère le HTML complet d'une page Accueil client
function generateAccueilHTML(array $client, array $matrices): string {
    $clientNom  = htmlspecialchars($client['nom']);
    $accueilHref = 'accueil.php?c=' . urlencode($client['slug']);
    $date       = date('d/m/Y');

    $buttons = '';
    foreach ($matrices as $m) {
        $nom      = htmlspecialchars($m['nom']);
        $fichier  = htmlspecialchars($m['nom_fichier']);
        $buttons .= "        <a class=\"accueil-btn\" href=\"matrix.php?f={$fichier}\">{$nom}</a>\n";
    }

    $bugBodyBase   = addslashes("Bonjour,\\n\\nJe rencontre un problème sur la moulinette suivante : ");
    $reqSubject    = addslashes("[Moulinette] Demande - Client $clientNom");
    $reqBody       = addslashes("Bonjour,\\n\\nJe souhaite faire une demande pour une nouvelle moulinette.\\n\\n1. CLIENT CONCERNÉ\\n→ Client $clientNom\\n\\n2. DESCRIPTION DE LA DEMANDE\\n→ \\n\\n3. FICHIERS D'EXEMPLE\\n→ \\n\\nMerci !");

    return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil {$clientNom} - Askil</title>
    <link rel="icon" href="Images/logo_askil.ico" type="image/x-icon">
    <link rel="stylesheet" href="Couleur2.css">
    <style>
        /* Styles critiques en inline pour éviter tout conflit de cache ou de cascade */
        .accueil-container {
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            background: rgba(255, 255, 255, 0.15) !important;
            background-color: rgba(255, 255, 255, 0.15) !important;
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.4);
            display: flex;
            flex-direction: column;
            gap: 20px;
            width: 90%;
            max-width: 450px;
        }
        .accueil-btn {
            display: block;
            padding: 18px 20px;
            background-color: #ffffff !important;
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            color: #143a7b !important;
            font-size: 20px;
            font-weight: bold;
            transition: background-color 0.3s ease, transform 0.2s;
        }
        .accueil-btn:hover {
            background-color: #e0e0e0 !important;
            color: #143a7b !important;
            transform: translateY(-3px);
        }
    </style>
</head>
<body>
<header class="main-header">
    <a href="index.php" class="logo-container">
        <img src="Logo ASKIL BLANC@4x.png" alt="Logo Askil">
    </a>
    <a href="index.php" class="site-title">MOULINETTE ASKIL</a>
    <div class="contact-button">
        <button id="contactBtn">Besoin d'aide ?</button>
    </div>
</header>

<div id="contactModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2 style="margin-top: 0;">Besoin d'aide ?</h2>
        <div class="help-section">
            <p style="font-weight: bold; text-align: left; margin-bottom: 5px;">1. Signaler un problème sur la moulinette concernée</p>
            <select id="moulinetteSelect"></select>
            <button class="modal-btn" onclick="sendBugMail()">Signaler le problème</button>
        </div>
        <div class="help-section">
            <p style="font-weight: bold; text-align: left; margin-bottom: 10px;">2. Nouvelle demande</p>
            <button class="modal-btn btn-request" onclick="sendRequestMail()">Demander une nouvelle moulinette</button>
        </div>
    </div>
</div>

<div id="wrapper">
    <nav class="navbar">
        <ul>
            <li><a href="{$accueilHref}">Accueil {$clientNom}</a></li>
        </ul>
    </nav>

    <div class="accueil-container" id="moulinetteContainer">
{$buttons}
    </div>
</div>

<footer>
    <div>&copy; 2026 Askil - Tous droits réservés |&nbsp;</div>
    <div>Dernière mise à jour : <strong>{$date}</strong> | Version : <strong>v1.0</strong></div>
</footer>

<script>
    const recipient         = "tickit@askil.fr";
    const contactBtn        = document.getElementById('contactBtn');
    const contactModal      = document.getElementById('contactModal');
    const closeBtn          = document.querySelector('.close');
    const moulinetteSelect  = document.getElementById('moulinetteSelect');
    const linksInContainer  = document.querySelectorAll('#moulinetteContainer .accueil-btn');

    contactBtn.onclick = () => {
        moulinetteSelect.innerHTML = "";
        linksInContainer.forEach(link => {
            let opt         = document.createElement('option');
            opt.value       = link.textContent;
            opt.textContent = link.textContent;
            moulinetteSelect.appendChild(opt);
        });
        contactModal.style.display = 'flex';
    };
    closeBtn.onclick   = () => contactModal.style.display = 'none';
    window.onclick = (e) => { if (e.target === contactModal) contactModal.style.display = 'none'; };

    function sendBugMail() {
        const chosen  = moulinetteSelect.value;
        const subject = encodeURIComponent(`[Moulinette] Problème sur \${chosen}`);
        const body    = encodeURIComponent("{$bugBodyBase}" + chosen);
        window.location.href = `mailto:\${recipient}?subject=\${subject}&body=\${body}`;
    }

    function sendRequestMail() {
        const subject = encodeURIComponent("{$reqSubject}");
        const body    = encodeURIComponent("{$reqBody}");
        window.location.href = "mailto:" + recipient + "?subject=" + subject + "&body=" + body;
    }

    const navLinks    = document.querySelectorAll('.navbar a');
    const currentPage = window.location.pathname.split('/').pop() || 'index.php';
    navLinks.forEach(link => {
        if (link.getAttribute('href').split('/').pop() === currentPage) link.classList.add('active');
    });
</script>
</body>
</html>
HTML;
}