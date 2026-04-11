<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$mediaDir = realpath(__DIR__ . '/../assets/img/photos') . '/';
$allowed  = ['jpg', 'jpeg', 'png', 'webp'];
$errors   = [];
$success  = '';

// ── SUPPRESSION ──
if (isset($_GET['delete'])) {
    $file = basename($_GET['delete']);
    $path = $mediaDir . $file;
    if (file_exists($path) && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), $allowed)) {
        unlink($path);
        $success = "Image supprimée : " . htmlspecialchars($file);
    } else {
        $errors[] = "Fichier introuvable ou non autorisé.";
    }
}

// ── UPLOAD ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['upload'])) {
    foreach ($_FILES['upload']['tmp_name'] as $i => $tmp) {
        if ($_FILES['upload']['error'][$i] !== UPLOAD_ERR_OK) continue;
        $origName = $_FILES['upload']['name'][$i];
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors[] = "Format non autorisé : " . htmlspecialchars($origName);
            continue;
        }
        $size = $_FILES['upload']['size'][$i];
        if ($size > 10 * 1024 * 1024) {
            $errors[] = "Fichier trop lourd (max 10 Mo) : " . htmlspecialchars($origName);
            continue;
        }
        $newName = uniqid('photo_', true) . '.' . $ext;
        move_uploaded_file($tmp, $mediaDir . $newName);
    }
    $success = "Upload terminé.";
}

// ── LISTER LES IMAGES ──
$images = [];
foreach (scandir($mediaDir) as $file) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (in_array($ext, $allowed)) {
        $images[] = $file;
    }
}
sort($images);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Atelier — Médias</title>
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
      <a href="medias.php" class="nav-item active">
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

  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <div class="admin-main">
    <header class="topbar">
      <button class="burger-admin" id="burgerAdmin" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
      <div class="topbar-title">Médias</div>
      <div class="topbar-user"><?= htmlspecialchars($_SESSION['admin_user']) ?></div>
    </header>

    <main class="admin-content" style="max-width:1100px;">

      <div class="page-header">
        <h1>Médiathèque</h1>
        <p><?= count($images) ?> image<?= count($images) > 1 ? 's' : '' ?> dans la galerie.</p>
      </div>

      <?php if ($success): ?>
        <div class="alert-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <?php foreach ($errors as $e): ?>
          <div class="alert-error"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>

      <!-- UPLOAD -->
      <div class="settings-block" style="margin-bottom:32px;">
        <div class="settings-block-title">Ajouter des images</div>
        <form method="POST" enctype="multipart/form-data">
          <div class="upload-zone" id="uploadZone">
            <div class="upload-icon">↑</div>
            <div class="upload-label">Glisser-déposer ou cliquer pour sélectionner</div>
            <div class="upload-hint">JPG, PNG, WEBP — max 10 Mo par image</div>
            <input type="file" name="upload[]" id="uploadInput" multiple accept=".jpg,.jpeg,.png,.webp" />
          </div>
          <button type="submit" class="btn-admin-primary" style="max-width:200px;margin-top:16px;">
            Uploader
          </button>
        </form>
      </div>

      <!-- MOSAÏQUE -->
      <?php if (empty($images)): ?>
        <div class="media-empty">Aucune image pour l'instant.</div>
      <?php else: ?>
        <div class="media-grid">
          <?php foreach ($images as $file): ?>
            <div class="media-item">
              <div class="media-thumb">
                <img src="../assets/img/photos/<?= urlencode($file) ?>" alt="<?= htmlspecialchars($file) ?>" loading="lazy" />
                <div class="media-overlay">
                  <a href="?delete=<?= urlencode($file) ?>"
                     class="media-btn-delete"
                     onclick="return confirm('Supprimer <?= htmlspecialchars($file) ?> ?')">
                    Supprimer
                  </a>
                </div>
              </div>
              <div class="media-name"><?= htmlspecialchars($file) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </main>
  </div>

  <script src="../assets/js/admin.js"></script>
  <script>
    // Clic sur la zone d'upload
    const uploadZone  = document.getElementById('uploadZone');
    const uploadInput = document.getElementById('uploadInput');
    uploadZone.addEventListener('click', () => uploadInput.click());

    // Drag & drop visuel
    uploadZone.addEventListener('dragover', e => {
      e.preventDefault();
      uploadZone.classList.add('drag-over');
    });
    uploadZone.addEventListener('dragleave', () => {
      uploadZone.classList.remove('drag-over');
    });
    uploadZone.addEventListener('drop', e => {
      e.preventDefault();
      uploadZone.classList.remove('drag-over');
      uploadInput.files = e.dataTransfer.files;
      uploadZone.querySelector('.upload-label').textContent =
        e.dataTransfer.files.length + ' fichier(s) sélectionné(s)';
    });

    // Feedback sélection fichiers
    uploadInput.addEventListener('change', () => {
      if (uploadInput.files.length > 0) {
        uploadZone.querySelector('.upload-label').textContent =
          uploadInput.files.length + ' fichier(s) sélectionné(s)';
      }
    });
  </script>
</body>
</html>