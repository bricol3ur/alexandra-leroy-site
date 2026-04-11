<?php
$pdo = getDB();
// Récupère le slug depuis l'URL (?page=slug) ou 'home' par défaut
$slug = trim($_GET['page'] ?? 'home');
$slug = preg_replace('/[^a-z0-9\-]/', '', $slug);

// Charge la page depuis la BDD
$stmt = $pdo->prepare("SELECT * FROM pages WHERE slug = ? AND status = 'published'");
$stmt->execute([$slug]);
$page = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$page) {
    http_response_code(404);
    die('Page introuvable.');
}

// Charge les sections de la page, triées par ordre
$stmt = $pdo->prepare("SELECT * FROM sections WHERE page_id = ? AND status = 'active' ORDER BY sort_order ASC");
$stmt->execute([$page['id']]);
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Charge le thème
require_once THEMES . '/alexandraleroy/layout.php';