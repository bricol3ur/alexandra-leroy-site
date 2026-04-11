<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin — Dashboard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Cormorant+SC:wght@300&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/admin.css" />
</head>
<body class="admin-page">

  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <span>Alexandra Leroy</span>
      <div class="sidebar-sub">Administration</div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-group-label">Contenu</div>
      <a href="dashboard.php" class="nav-item active">
        <span class="nav-icon">⬜</span> Dashboard
      </a>
      <a href="pages.php" class="nav-item">
        <span class="nav-icon">📄</span> Pages
      </a>
      <a href="sections.php" class="nav-item">
        <span class="nav-icon">🧩</span> Sections
      </a>
      <a href="medias.php" class="nav-item">
        <span class="nav-icon">🖼</span> Médias
      </a>
      <div class="nav-group-label">Système</div>
      <a href="settings.php" class="nav-item">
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

  <!-- OVERLAY MOBILE -->
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <!-- MAIN -->
  <div class="admin-main">

    <!-- TOPBAR -->
    <header class="topbar">
      <button class="burger-admin" id="burgerAdmin" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
      <div class="topbar-title">Dashboard</div>
      <div class="topbar-user">
        <?= htmlspecialchars($_SESSION['admin_user']) ?>
      </div>
    </header>

    <!-- CONTENT -->
    <main class="admin-content">

      <div class="page-header">
        <h1>Bonjour 👋</h1>
        <p>Bienvenue dans l'interface d'administration du site Alexandra Leroy.</p>
      </div>

      <!-- CARDS STATS -->
      <div class="cards-grid">
        <div class="card">
          <div class="card-label">Pages</div>
          <div class="card-value">1</div>
          <div class="card-hint">Page publiée : Accueil</div>
        </div>
        <div class="card">
          <div class="card-label">Sections</div>
          <div class="card-value">0</div>
          <div class="card-hint">Aucune section configurée</div>
        </div>
        <div class="card">
          <div class="card-label">Médias</div>
          <div class="card-value">—</div>
          <div class="card-hint">Bibliothèque non indexée</div>
        </div>
      </div>

      <!-- GUIDE D'USAGE -->
      <div class="guide">
        <div class="guide-title">Comment utiliser ce CMS ?</div>
        <div class="guide-steps">
          <div class="guide-step">
            <div class="step-num">01</div>
            <div class="step-body">
              <div class="step-title">Pages</div>
              <div class="step-desc">Gérez les pages du site (accueil, portfolio, contact…). Chaque page contient des sections ordonnées.</div>
            </div>
          </div>
          <div class="guide-step">
            <div class="step-num">02</div>
            <div class="step-body">
              <div class="step-title">Sections</div>
              <div class="step-desc">Ajoutez, réordonnez ou supprimez des blocs de contenu sur chaque page (hero, galerie, services…).</div>
            </div>
          </div>
          <div class="guide-step">
            <div class="step-num">03</div>
            <div class="step-body">
              <div class="step-title">Médias</div>
              <div class="step-desc">Uploadez et organisez vos photos. Utilisez-les dans vos sections depuis la bibliothèque.</div>
            </div>
          </div>
          <div class="guide-step">
            <div class="step-num">04</div>
            <div class="step-body">
              <div class="step-title">Paramètres</div>
              <div class="step-desc">Modifiez le nom du site, l'email de contact, les réseaux sociaux et autres réglages globaux.</div>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>

  <script src="../assets/js/admin.js"></script>
</body>
</html>