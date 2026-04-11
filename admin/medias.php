<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$baseDir   = realpath(__DIR__ . '/../assets/img/photos') . '/';
$instaDir  = realpath(__DIR__ . '/../assets/img/photos/sources insta') . '/';
$allowed   = ['jpg', 'jpeg', 'png', 'webp'];
$errors    = [];
$success   = '';

// Onglet actif
$tab = isset($_GET['tab']) && in_array($_GET['tab'], ['galerie', 'insta', 'miniatures'])
    ? $_GET['tab']
    : 'galerie';

// ── CONFIG ONGLETS ──
$tabs = [
    'galerie'    => ['dir' => $baseDir,  'prefix' => '',       'label' => 'Galerie',    'hint' => 'Nommage automatique : 1.jpg, 2.jpg…',           'state' => $baseDir  . '.gallery_state.json'],
    'insta'      => ['dir' => $instaDir, 'prefix' => 'insta_', 'label' => 'Instagram',  'hint' => 'Nommage automatique : insta_1.jpg, insta_2.jpg…','state' => $instaDir . '.insta_state.json'],
    'miniatures' => ['dir' => $instaDir, 'prefix' => 'thumb',  'label' => 'Miniatures', 'hint' => 'Nommage automatique : thumb1.jpg, thumb2.jpg…',  'state' => $instaDir . '.thumb_state.json'],
];

$currentDir    = $tabs[$tab]['dir'];
$currentPrefix = $tabs[$tab]['prefix'];
$stateFile     = $tabs[$tab]['state'];

// ── HELPERS ──

function nextIndex(string $dir, string $prefix, string $ext): int {
    $i = 1;
    while (file_exists($dir . $prefix . $i . '.' . $ext)) {
        $i++;
    }
    return $i;
}

function listFiles(string $dir, string $prefix, array $allowed): array {
    $files = [];
    if (!is_dir($dir)) return $files;
    foreach (scandir($dir) as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) continue;
        $name = pathinfo($file, PATHINFO_FILENAME);
        if ($prefix === '' && (str_starts_with($name, 'insta_') || str_starts_with($name, 'thumb'))) continue;
        if ($prefix !== '' && !str_starts_with($name, $prefix)) continue;
        $files[] = $file;
    }
    usort($files, fn($a, $b) => strnatcmp($a, $b));
    return $files;
}

function loadState(string $stateFile): array {
    if (!file_exists($stateFile)) return [];
    $data = json_decode(file_get_contents($stateFile), true);
    return is_array($data) ? $data : [];
}

function saveState(string $stateFile, array $state): void {
    file_put_contents($stateFile, json_encode($state, JSON_PRETTY_PRINT));
}

function isHidden(array $state, string $file): bool {
    return ($state[$file] ?? 'visible') === 'hidden';
}

// ── ACTION : MASQUER / AFFICHER ──
if (isset($_GET['toggle']) && isset($_GET['tab'])) {
    $file  = basename($_GET['toggle']);
    $state = loadState($stateFile);
    $state[$file] = isHidden($state, $file) ? 'visible' : 'hidden';
    saveState($stateFile, $state);
    $success = isHidden($state, $file)
        ? "Image masquée : " . htmlspecialchars($file)
        : "Image réaffichée : " . htmlspecialchars($file);
}

// ── ACTION : SUPPRESSION (fichier physique) ──
if (isset($_GET['delete']) && isset($_GET['tab'])) {
    $file  = basename($_GET['delete']);
    $path  = $currentDir . $file;
    $ext   = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (file_exists($path) && in_array($ext, $allowed)) {
        unlink($path);
        // Nettoyer l'état
        $state = loadState($stateFile);
        unset($state[$file]);
        saveState($stateFile, $state);
        $success = "Image supprimée définitivement : " . htmlspecialchars($file);
    } else {
        $errors[] = "Fichier introuvable ou non autorisé.";
    }
}

// ── UPLOAD ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['upload'])) {
    $uploadTab    = $_POST['tab'] ?? 'galerie';
    $uploadDir    = $tabs[$uploadTab]['dir'];
    $uploadPrefix = $tabs[$uploadTab]['prefix'];

    foreach ($_FILES['upload']['tmp_name'] as $i => $tmp) {
        if ($_FILES['upload']['error'][$i] !== UPLOAD_ERR_OK) continue;
        $origName = $_FILES['upload']['name'][$i];
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors[] = "Format non autorisé : " . htmlspecialchars($origName);
            continue;
        }
        if ($_FILES['upload']['size'][$i] > 10 * 1024 * 1024) {
            $errors[] = "Fichier trop lourd (max 10 Mo) : " . htmlspecialchars($origName);
            continue;
        }
        $idx     = nextIndex($uploadDir, $uploadPrefix, $ext);
        $newName = $uploadPrefix . $idx . '.' . $ext;
        move_uploaded_file($tmp, $uploadDir . $newName);
    }
    if (empty($errors)) $success = "Upload terminé.";
    $tab           = $uploadTab;
    $currentDir    = $tabs[$tab]['dir'];
    $currentPrefix = $tabs[$tab]['prefix'];
    $stateFile     = $tabs[$tab]['state'];
}

// ── LISTER + ÉTAT ──
$images    = listFiles($currentDir, $currentPrefix, $allowed);
$state     = loadState($stateFile);
$hiddenCount  = count(array_filter($images, fn($f) => isHidden($state, $f)));
$visibleCount = count($images) - $hiddenCount;

// Chemin web relatif selon onglet
$webPath = ($tab === 'galerie')
    ? '../assets/img/photos/'
    : '../assets/img/photos/sources insta/';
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
  <style>
    .tabs {
      display: flex;
      gap: 4px;
      margin-bottom: 28px;
      border-bottom: 1px solid var(--border, #d8d8d6);
      padding-bottom: 0;
    }
    .tab-btn {
      padding: 10px 22px;
      font-family: Inter, sans-serif;
      font-size: 0.875rem;
      font-weight: 500;
      color: #666;
      background: none;
      border: none;
      border-bottom: 2px solid transparent;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      margin-bottom: -1px;
      transition: color .15s, border-color .15s;
    }
    .tab-btn:hover { color: #111; }
    .tab-btn.active {
      color: #111;
      border-bottom-color: #111;
    }
    .tab-count {
      display: inline-block;
      background: #ececea;
      color: #666;
      font-size: 0.75rem;
      font-weight: 600;
      border-radius: 10px;
      padding: 1px 7px;
      margin-left: 6px;
      vertical-align: middle;
    }
    .tab-btn.active .tab-count {
      background: #111;
      color: #fff;
    }
    /* ── États masqué ── */
    .media-badge-hidden {
      position: absolute;
      top: 8px;
      left: 8px;
      background: rgba(0,0,0,.55);
      color: #fff;
      font-size: 0.7rem;
      font-weight: 600;
      letter-spacing: .04em;
      padding: 3px 8px;
      border-radius: 4px;
      pointer-events: none;
    }
    .media-btn-toggle {
      display: block;
      margin-bottom: 6px;
      padding: 5px 10px;
      background: rgba(255,255,255,.15);
      color: #fff;
      font-size: 0.75rem;
      font-weight: 500;
      border-radius: 4px;
      text-decoration: none;
      text-align: center;
      transition: background .15s;
    }
    .media-btn-toggle:hover { background: rgba(255,255,255,.28); }
    .media-btn-delete {
      display: block;
      padding: 5px 10px;
      background: rgba(180,40,40,.7);
      color: #fff;
      font-size: 0.75rem;
      font-weight: 500;
      border-radius: 4px;
      text-decoration: none;
      text-align: center;
      transition: background .15s;
    }
    .media-btn-delete:hover { background: rgba(180,40,40,1); }
  </style>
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
      </div>

      <?php if ($success): ?>
        <div class="alert-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <?php foreach ($errors as $e): ?>
          <div class="alert-error"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>

      <!-- ONGLETS -->
      <div class="tabs">
        <?php foreach ($tabs as $key => $cfg):
          $count = count(listFiles($cfg['dir'], $cfg['prefix'], $allowed));
        ?>
          <a href="?tab=<?= $key ?>"
             class="tab-btn <?= $tab === $key ? 'active' : '' ?>">
            <?= $cfg['label'] ?>
            <span class="tab-count"><?= $count ?></span>
          </a>
        <?php endforeach; ?>
      </div>

      <!-- UPLOAD -->
      <div class="settings-block" style="margin-bottom:32px;">
        <div class="settings-block-title">
          Ajouter des images — <?= $tabs[$tab]['label'] ?>
        </div>
        <div style="font-size:0.8rem;color:#888;margin-bottom:12px;">
          <?= $tabs[$tab]['hint'] ?>
        </div>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="tab" value="<?= $tab ?>" />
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
      <p style="font-size:0.85rem;color:#888;margin-bottom:16px;">
        <?= count($images) ?> image<?= count($images) > 1 ? 's' : '' ?>
        — <span style="color:#111;font-weight:500;"><?= $visibleCount ?> visible<?= $visibleCount > 1 ? 's' : '' ?></span>
        <?php if ($hiddenCount > 0): ?>
          · <span style="color:#aaa;"><?= $hiddenCount ?> masquée<?= $hiddenCount > 1 ? 's' : '' ?></span>
        <?php endif; ?>
      </p>

      <?php if (empty($images)): ?>
        <div class="media-empty">Aucune image pour l'instant.</div>
      <?php else: ?>
        <div class="media-grid">
          <?php foreach ($images as $file):
            $hidden = isHidden($state, $file);
          ?>
            <div class="media-item <?= $hidden ? 'media-item--hidden' : '' ?>">
              <div class="media-thumb">
                <img src="<?= $webPath . urlencode($file) ?>"
                     alt="<?= htmlspecialchars($file) ?>"
                     loading="lazy"
                     style="<?= $hidden ? 'opacity:.35;filter:grayscale(1)' : '' ?>" />
                <?php if ($hidden): ?>
                  <div class="media-badge-hidden">Masquée</div>
                <?php endif; ?>
                <div class="media-overlay">
                  <a href="?tab=<?= $tab ?>&toggle=<?= urlencode($file) ?>"
                     class="media-btn-toggle">
                    <?= $hidden ? '👁 Afficher' : '🙈 Masquer' ?>
                  </a>
                  <?php if ($hidden): ?>
                    <a href="?tab=<?= $tab ?>&delete=<?= urlencode($file) ?>"
                       class="media-btn-delete"
                       onclick="return confirm('Supprimer définitivement <?= htmlspecialchars($file) ?> ?\n\nCette action est irréversible.')">
                      🗑 Supprimer
                    </a>
                  <?php endif; ?>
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
    const uploadZone  = document.getElementById('uploadZone');
    const uploadInput = document.getElementById('uploadInput');
    uploadZone.addEventListener('click', () => uploadInput.click());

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

    uploadInput.addEventListener('change', () => {
      if (uploadInput.files.length > 0) {
        uploadZone.querySelector('.upload-label').textContent =
          uploadInput.files.length + ' fichier(s) sélectionné(s)';
      }
    });
  </script>
</body>
</html>
