<?php
require_once 'includes/database.php';
require_once 'includes/functions.php';

$page_title  = 'Tableau de bord';
$active_nav  = 'home';
$topbar_icon = 'fas fa-home';

$modules   = getAllModules($db);
$nb_total  = count($modules);
$nb_notes  = 0; $nb_docs = 0; $nb_ex = 0; $nb_dev = 0; $nb_exam = 0;
foreach ($modules as $m) {
    $nb_notes += $m['nb_notes'];
    $nb_docs  += $m['nb_docs'];
    $nb_ex    += $m['nb_exercices'];
    $nb_dev   += $m['nb_devoirs'];
    $nb_exam  += $m['nb_examens'];
}
$recent = array_slice($modules, 0, 4);

include 'includes/header.php';
?>

<!-- Hero -->
 <div class="mt-12">
<div class="hero-banner">
  <h1><i class="fas fa-graduation-cap"></i> Bienvenue dans Mon App Cours</h1>
  <p>Gérez vos cours, exercices, devoirs et examens avec l'aide de l'IA.</p>
  <a href="modules.php" class="btn btn-ghost" style="color:#3D0F47;border-color:rgba(255,255,255,0.4)">
    <i class="fas fa-plus"></i> Nouveau module
  </a>
</div>

<!-- Stats -->
<div class="stats-row">
  <div class="stat-card">
    <div class="stat-card-icon"><i class="fas fa-book"></i></div>
    <div class="stat-card-value"><?= $nb_total ?></div>
    <div class="stat-card-label">Modules</div>
  </div>
  <div class="stat-card">
    <div class="stat-card-icon"><i class="fas fa-sticky-note"></i></div>
    <div class="stat-card-value"><?= $nb_notes ?></div>
    <div class="stat-card-label">Notes de cours</div>
  </div>
  <div class="stat-card">
    <div class="stat-card-icon"><i class="fas fa-file-import"></i></div>
    <div class="stat-card-value"><?= $nb_docs ?></div>
    <div class="stat-card-label">Documents</div>
  </div>
  <div class="stat-card">
    <div class="stat-card-icon"><i class="fas fa-tasks"></i></div>
    <div class="stat-card-value"><?= $nb_ex + $nb_dev + $nb_exam ?></div>
    <div class="stat-card-label">Exercices / Devoirs / Examens</div>
  </div>
</div>

<!-- Modules récents -->
<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-clock"></i> Modules récents</div>
    <a href="modules.php" class="btn btn-sm"><i class="fas fa-list"></i> Voir tout</a>
  </div>

  <?php if (empty($recent)): ?>
    <div class="empty-state">
      <div><i class="fas fa-book-open"></i></div>
      <p>Aucun module pour l'instant.<br>
         <a href="modules.php" style="color:var(--rose)">Créez votre premier module →</a></p>
    </div>
  <?php else: ?>
    <div class="module-grid">
      <?php foreach ($recent as $m): ?>
        <div class="module-card">
          <div class="module-card-name"><i class="fas fa-book" style="color:var(--rose);margin-right:6px"></i><?= htmlspecialchars($m['nom']) ?></div>
          <div class="module-card-date"><i class="fas fa-calendar-alt" style="margin-right:4px"></i><?= formatDate($m['date_creation']) ?></div>
          <div class="module-card-stats">
            <?php if ($m['nb_notes'])    echo "<span class='stat-badge'><i class='fas fa-sticky-note'></i> {$m['nb_notes']} notes</span>"; ?>
            <?php if ($m['nb_exercices']) echo "<span class='stat-badge'><i class='fas fa-tasks'></i> {$m['nb_exercices']} ex.</span>"; ?>
            <?php if ($m['nb_devoirs'])  echo "<span class='stat-badge'><i class='fas fa-file-alt'></i> {$m['nb_devoirs']} dev.</span>"; ?>
            <?php if ($m['nb_examens'])  echo "<span class='stat-badge'><i class='fas fa-file-signature'></i> {$m['nb_examens']} exam.</span>"; ?>
            <?php if ($m['nb_docs'])     echo "<span class='stat-badge'><i class='fas fa-paperclip'></i> {$m['nb_docs']} docs</span>"; ?>
          </div>
          <div class="module-card-actions">
            <a href="module_detail.php?id=<?= $m['id'] ?>" class="btn btn-sm"><i class="fas fa-arrow-right"></i> Ouvrir</a>
            <a href="ai_assistant.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-violet"><i class="fas fa-robot"></i> IA</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Guide rapide -->
<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-lightbulb"></i> Guide rapide</div>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px">
    <?php
    $steps = [
      ['fas fa-plus-circle','1. Créer un module','Commencez par créer un module pour chaque matière ou cours.','modules.php'],
      ['fas fa-sticky-note','2. Prendre des notes','Dans chaque module, saisissez vos notes avec l\'éditeur enrichi.',''],
      ['fas fa-upload','3. Importer des docs','Importez vos PDF, TXT, MD ou DOCX pour les analyser avec l\'IA.',''],
      ['fas fa-robot','4. Utiliser l\'IA','Générez devoirs, examens et rapports grâce à l\'assistant IA.',''],
    ];
    foreach ($steps as $s): ?>
      <div style="background:rgba(255,176,144,0.08);border:1px solid rgba(255,176,144,0.3);border-radius:8px;padding:14px 16px">
        <div style="font-size:1.5rem;color:var(--rose);margin-bottom:8px"><i class="<?= $s[0] ?>"></i></div>
        <div style="font-weight:700;color:var(--violet);margin-bottom:4px;font-size:0.9rem"><?= $s[1] ?></div>
        <div style="font-size:0.82rem;color:#666"><?= $s[2] ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
</div>

<?php include 'includes/footer.php'; ?>
