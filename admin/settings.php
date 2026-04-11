<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

require_once '../config/db.php';
$pdo = getDB();

// Charger les settings existants
$stmt = $pdo->query("SELECT key_name, value FROM settings");
$rawSettings = $stmt->fetchAll();
$s = [];
foreach ($rawSettings as $row) {
    $s[$row['key_name']] = $row['value'];
}

// Sauvegarder
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'site_name', 'site_email', 'site_address',
        'instagram_url', 'seo_title', 'seo_description', 'seo_keywords'
    ];
    foreach ($fields as $key) {
        $val = trim($_POST[$key] ?? '');
        $stmt = $pdo->prepare("
            INSERT INTO settings (key_name, value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE value = VALUES(value)
        ");
        $stmt->execute([$key, $val]);
    }
    $success = true;
    // Recharger
    $stmt = $pdo->query("SELECT key_name, value FROM settings");
    $rawSettings = $stmt->fetchAll();
    $s = [];
    foreach ($rawSettings as $row) {
        $s[$row['key_name']] = $row['value'];
    }
}

function val($s, $key) {
    return htmlspecialchars($s[$key] ?? '');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Atelier — Paramètres</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Cormorant+SC:wght@300&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/admin.css" />
</head>
<body class="admin-page">

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <span>Alexandra Leroy</span>
      <div class="sidebar-sub">Administration</div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-group-label">Contenu</div>
      <a href="dashboard.php" class="nav-item">
        <span class="nav-icon">⬜</span> Dashboard
      </a>
      <a href="medias.php" class="nav-item">
        <span class="nav-icon">🖼</span> Médias
      </a>
      <div class="nav-group-label">Système</div>
      <a href="settings.php" class="nav-item active">
        <span class="nav-icon">⚙️</span> Paramètres
      </a>
      <a href="logout.php" class="nav-item nav-logout">
        <span class="nav-icon">↩</span> Déconnexion
      </a>
    </nav>
    <div class="sidebar-footer">
      <a href="http://localhost/alexandraleroy/" target="_blank">← Voir le site</a>
    </div>
  </aside>

  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <div class="admin-main">
    <header class="topbar">
      <button class="burger-admin" id="burgerAdmin" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
      <div class="topbar-title">Paramètres</div>
      <div class="topbar-user"><?= htmlspecialchars($_SESSION['admin_user']) ?></div>
    </header>

    <main class="admin-content">
      <div class="page-header">
        <h1>Paramètres</h1>
        <p>Informations globales du site et données SEO.</p>
      </div>

      <?php if ($success): ?>
        <div class="alert-success">Paramètres enregistrés avec succès.</div>
      <?php endif; ?>

      <form method="POST">

        <div class="settings-block">
          <div class="settings-block-title">Informations générales</div>
          <div class="field">
            <label>Nom du site</label>
            <input type="text" name="site_name" value="<?= val($s, 'site_name') ?>" placeholder="Alexandra Leroy" />
          </div>
          <div class="field">
            <label>Email de contact</label>
            <input type="email" name="site_email" value="<?= val($s, 'site_email') ?>" placeholder="hello@alexandraleroy.fr" />
          </div>
          <div class="field">
            <label>Adresse / Localisation</label>
            <input type="text" name="site_address" value="<?= val($s, 'site_address') ?>" placeholder="Poitiers — Paris" />
          </div>
          <div class="field">
            <label>URL Instagram</label>
            <input type="text" name="instagram_url" value="<?= val($s, 'instagram_url') ?>" placeholder="https://www.instagram.com/alexaleroy/" />
          </div>
        </div>

        <div class="settings-block">
          <div class="settings-block-title">SEO</div>
          <div class="field">
            <label>Titre SEO</label>
            <input type="text" name="seo_title" value="<?= val($s, 'seo_title') ?>" placeholder="Alexandra Leroy — Photographe & Directrice Artistique" />
            <div class="field-hint">Recommandé : 50–60 caractères</div>
          </div>
          <div class="field">
            <label>Description SEO</label>
            <textarea name="seo_description" placeholder="Portrait studio, portrait éditorial, direction créative…"><?= val($s, 'seo_description') ?></textarea>
            <div class="field-hint">Recommandé : 140–160 caractères</div>
          </div>
          <div class="field">
            <label>Mots-clés SEO</label>
            <input type="text" name="seo_keywords" value="<?= val($s, 'seo_keywords') ?>" placeholder="photographe portrait Poitiers, direction artistique…" />
            <div class="field-hint">Séparés par des virgules</div>
          </div>
        </div>

        <button type="submit" class="btn-admin-primary" style="max-width:220px;">
          Enregistrer
        </button>

      </form>
    </main>
  </div>

  <script src="../assets/js/admin.js"></script>
</body>
</html>