<?php
$page_title  = $page_title  ?? 'Mon App Cours';
$active_nav  = $active_nav  ?? '';
$topbar_icon = $topbar_icon ?? 'fas fa-home';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?> — Mon App Cours</title>
  <link rel="stylesheet" href="<?= $base_path ?? '' ?>css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="app-wrapper">

  <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="sidebar-brand-icon"><i class="fas fa-graduation-cap"></i></div>
      <div class="sidebar-brand-text">
        <strong>Mon App Cours</strong>
        <small>WAMP local · v2.0</small>
      </div>
    </div>

    <nav class="sidebar-nav">
      <span class="sidebar-section">Navigation</span>
      <a href="<?= $base_path ?? '' ?>index.php" class="<?= $active_nav==='home' ? 'active' : '' ?>">
        <i class="fas fa-home"></i> Tableau de bord
      </a>
      <a href="<?= $base_path ?? '' ?>modules.php" class="<?= $active_nav==='modules' ? 'active' : '' ?>">
        <i class="fas fa-book"></i> Mes modules
      </a>

      <?php if (!empty($sidebar_module)): ?>
      <span class="sidebar-section">Module actif</span>
      <a href="<?= $base_path ?? '' ?>module_detail.php?id=<?= $sidebar_module['id'] ?>" class="<?= $active_nav==='detail' ? 'active' : '' ?>">
        <i class="fas fa-book-open"></i> <?= htmlspecialchars(substr($sidebar_module['nom'],0,22)) ?>
      </a>
      <a href="<?= $base_path ?? '' ?>import.php?id=<?= $sidebar_module['id'] ?>" class="<?= $active_nav==='import' ? 'active' : '' ?>">
        <i class="fas fa-upload"></i> Importer document
      </a>
      <a href="<?= $base_path ?? '' ?>ai_assistant.php?id=<?= $sidebar_module['id'] ?>" class="<?= $active_nav==='ai' ? 'active' : '' ?>">
        <i class="fas fa-robot"></i> Assistant IA
      </a>
      <?php endif; ?>
    </nav>

    <?php if (!empty($sidebar_module)): ?>
    <div class="sidebar-module-card">
      <div class="label">Module actif</div>
      <div class="name"><?= htmlspecialchars($sidebar_module['nom']) ?></div>
    </div>
    <?php endif; ?>

    <div class="sidebar-ia-badge">
      <div class="ia-title"><i class="fas fa-robot"></i> IA Assistant</div>
      <div class="ia-desc">L'IA analyse vos notes et documents pour générer des résumés personnalisés.</div>
    </div>

    <div class="sidebar-footer">
      <i class="fas fa-circle" style="color:#22c55e;font-size:0.55rem"></i>
      WAMP actif
    </div>
  </aside>

  <div class="main-area">
    <div class="topbar">
      <div class="topbar-title">
        <button class="hamburger" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <i class="<?= $topbar_icon ?>"></i>
        <?= htmlspecialchars($page_title) ?>
      </div>
      <div class="topbar-actions">
        <?php if (!empty($topbar_actions)) echo $topbar_actions; ?>
        <a href="<?= $base_path ?? '' ?>modules.php" class="btn btn-ghost btn-sm">
          <i class="fas fa-book"></i> Modules
        </a>
      </div>
    </div>
    <div class="page-content">