<?php
require_once 'includes/database.php';
require_once 'includes/functions.php';
require_once 'includes/ai_integration.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header("Location: modules.php"); exit(); }
$module_id = intval($_GET['id']);
$module    = getModuleById($db, $module_id);
if (!$module) { header("Location: modules.php"); exit(); }

$notes     = getNotesCoursByModule($db, $module_id);
$documents = getDocumentsByModule($db, $module_id);
$exercices = getExercicesByModule($db, $module_id);
$devoirs   = getDevoirsByModule($db, $module_id);
$examens   = getExamensByModule($db, $module_id);
$moyenne   = getMoyenneModule($db, $module_id);

// Générer résumé IA
$ai_summary = callAI($db, $module_id, "Génère un résumé structuré de ce module avec les notions clés, les points forts, les conseils de révision et une conclusion.", "module_fini");

// ---- Build HTML report ----
ob_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Rapport — <?= htmlspecialchars($module['nom']) ?></title>
  <style>
    :root { --violet:#5D1C6A; --rose:#CA5995; --peach:#FFB090; --bg:#FFF1D3; }
    * { box-sizing:border-box; margin:0; padding:0; }
    body { font-family:'Segoe UI',Arial,sans-serif; background:var(--bg); color:var(--violet); padding:0; }
    .page { max-width:900px; margin:0 auto; padding:30px; }
    .report-header { text-align:center; background:linear-gradient(135deg,var(--violet),#8b2fa8); color:#fff; padding:40px 30px; border-radius:12px; margin-bottom:28px; }
    .report-header h1 { font-size:2rem; margin-bottom:8px; }
    .report-header p { opacity:0.85; }
    .section { background:#fff; border:1px solid var(--peach); border-radius:10px; padding:22px 26px; margin-bottom:20px; page-break-inside:avoid; }
    .section h2 { font-size:1.2rem; color:var(--rose); margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid var(--peach); display:flex; align-items:center; gap:8px; }
    .item { background:rgba(255,176,144,0.08); border-left:4px solid var(--peach); border-radius:6px; padding:12px 14px; margin-bottom:12px; }
    .item-title { font-weight:700; color:var(--violet); margin-bottom:4px; }
    .item-body { font-size:0.9rem; line-height:1.7; color:#444; white-space:pre-wrap; }
    .correction { background:rgba(202,89,149,0.07); border:1px dashed var(--rose); border-radius:5px; padding:10px 12px; margin-top:10px; }
    .correction-label { font-size:0.75rem; font-weight:700; color:var(--rose); text-transform:uppercase; margin-bottom:5px; }
    .note-badge { display:inline-block; font-weight:700; padding:3px 12px; border-radius:20px; color:#fff; font-size:0.9rem; }
    .good  { background:#16a34a; }
    .mid   { background:#f59e0b; }
    .low   { background:#ef4444; }
    .none  { background:#9ca3af; }
    .stats-row { display:flex; flex-wrap:wrap; gap:12px; margin-bottom:20px; }
    .stat-box { flex:1; min-width:120px; background:#fff; border:1px solid var(--peach); border-radius:8px; padding:14px; text-align:center; }
    .stat-val { font-size:1.8rem; font-weight:800; color:var(--violet); }
    .stat-lbl { font-size:0.78rem; color:#888; }
    .ai-box { background:rgba(93,28,106,0.04); border:1px solid var(--rose); border-radius:8px; padding:16px 18px; white-space:pre-wrap; line-height:1.8; font-size:0.92rem; }
    .footer-note { text-align:center; padding:16px; font-size:0.8rem; color:#aaa; margin-top:20px; }
    @media print { body { background:white; } .page { padding:10px; } }
  </style>
</head>
<body>
<div class="page">

  <div class="report-header">
    <h1>📚 Rapport de module</h1>
    <p style="font-size:1.3rem;font-weight:700;margin-top:6px"><?= htmlspecialchars($module['nom']) ?></p>
    <?php if ($module['description']): ?><p style="margin-top:4px"><?= htmlspecialchars($module['description']) ?></p><?php endif; ?>
    <p style="margin-top:10px;opacity:0.7">Généré le <?= date('d/m/Y à H:i') ?></p>
  </div>

  <!-- Stats -->
  <div class="stats-row">
    <div class="stat-box"><div class="stat-val"><?= count($notes) ?></div><div class="stat-lbl">Notes de cours</div></div>
    <div class="stat-box"><div class="stat-val"><?= count($documents) ?></div><div class="stat-lbl">Documents</div></div>
    <div class="stat-box"><div class="stat-val"><?= count($exercices) ?></div><div class="stat-lbl">Exercices</div></div>
    <div class="stat-box"><div class="stat-val"><?= count($devoirs) ?></div><div class="stat-lbl">Devoirs</div></div>
    <div class="stat-box"><div class="stat-val"><?= count($examens) ?></div><div class="stat-lbl">Examens</div></div>
    <?php if ($moyenne !== null): ?>
    <div class="stat-box">
      <div class="stat-val" style="color:<?= noteColor($moyenne) ?>"><?= number_format($moyenne,1) ?>/20</div>
      <div class="stat-lbl">Moyenne générale</div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Résumé IA -->
  <div class="section">
    <h2>🤖 Résumé généré par l'IA</h2>
    <div class="ai-box"><?= htmlspecialchars($ai_summary) ?></div>
  </div>

  <!-- Notes -->
  <?php if (!empty($notes)): ?>
  <div class="section">
    <h2>📝 Notes de cours</h2>
    <?php foreach ($notes as $n): ?>
    <div class="item">
      <?php if ($n['titre']): ?><div class="item-title"><?= htmlspecialchars($n['titre']) ?></div><?php endif; ?>
      <div class="item-body"><?= $n['contenu'] ?></div>
      <div style="font-size:0.75rem;color:#aaa;margin-top:6px"><?= formatDate($n['date_creation']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Documents -->
  <?php if (!empty($documents)): ?>
  <div class="section">
    <h2>📁 Documents importés</h2>
    <?php foreach ($documents as $d): ?>
    <div class="item">
      <div class="item-title"><?= htmlspecialchars($d['nom_fichier']) ?> <span style="font-weight:normal;color:#888">(<?= $d['type_document'] ?>)</span></div>
      <?php if ($d['contenu_texte']): ?>
        <div class="item-body"><?= htmlspecialchars(substr($d['contenu_texte'],0,500)) ?>…</div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Exercices -->
  <?php if (!empty($exercices)): ?>
  <div class="section">
    <h2>🧩 Exercices</h2>
    <?php foreach ($exercices as $i => $ex): ?>
    <div class="item">
      <div class="item-title"><?= $ex['titre'] ?: 'Exercice '.($i+1) ?></div>
      <div class="item-body"><?= nl2br(htmlspecialchars($ex['enonce'])) ?></div>
      <?php if ($ex['correction']): ?>
      <div class="correction">
        <div class="correction-label">✅ Correction</div>
        <div class="item-body"><?= nl2br(htmlspecialchars($ex['correction'])) ?></div>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Devoirs -->
  <?php if (!empty($devoirs)): ?>
  <div class="section">
    <h2>📄 Devoirs</h2>
    <?php foreach ($devoirs as $i => $d):
      $note = $d['note_obtenue'];
      $cls  = $note === null ? 'none' : ($note >= 14 ? 'good' : ($note >= 10 ? 'mid' : 'low'));
      $label = $note === null ? 'Non noté' : $note.'/20';
    ?>
    <div class="item">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
        <div class="item-title"><?= $d['titre'] ?: 'Devoir '.($i+1) ?></div>
        <span class="note-badge <?= $cls ?>"><?= $label ?></span>
      </div>
      <div class="item-body"><?= nl2br(htmlspecialchars($d['sujet'])) ?></div>
      <?php if ($d['correction']): ?>
      <div class="correction">
        <div class="correction-label">✅ Correction</div>
        <div class="item-body"><?= nl2br(htmlspecialchars($d['correction'])) ?></div>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Examens -->
  <?php if (!empty($examens)): ?>
  <div class="section">
    <h2>🎓 Examens</h2>
    <?php foreach ($examens as $i => $e):
      $note = $e['note_obtenue'];
      $cls  = $note === null ? 'none' : ($note >= 14 ? 'good' : ($note >= 10 ? 'mid' : 'low'));
      $label = $note === null ? 'Non noté' : $note.'/20';
    ?>
    <div class="item">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
        <div class="item-title"><?= $e['titre'] ?: 'Examen '.($i+1) ?></div>
        <span class="note-badge <?= $cls ?>"><?= $label ?></span>
      </div>
      <div class="item-body"><?= nl2br(htmlspecialchars($e['sujet'])) ?></div>
      <?php if ($e['correction']): ?>
      <div class="correction">
        <div class="correction-label">✅ Correction</div>
        <div class="item-body"><?= nl2br(htmlspecialchars($e['correction'])) ?></div>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Bilan -->
  <div class="section">
    <h2>📊 Bilan personnel</h2>
    <?php if ($moyenne !== null): ?>
      <p>Moyenne générale (devoirs + examens) : <strong style="color:<?= noteColor($moyenne) ?>;font-size:1.2rem"><?= number_format($moyenne,2) ?>/20</strong> — <?= noteLabel($moyenne) ?></p>
      <!-- Progress bar -->
      <div class="progress-bar" style="height:12px;background:rgba(255,176,144,0.25);border-radius:20px;overflow:hidden;margin-top:12px">
        <div style="height:100%;width:<?= min(($moyenne/20)*100, 100) ?>%;background:linear-gradient(90deg,<?= noteColor($moyenne) ?>,<?= noteColor($moyenne) ?>aa);border-radius:20px"></div>
      </div>
    <?php else: ?>
      <p>Aucune note enregistrée pour ce module.</p>
    <?php endif; ?>
  </div>

  <div class="footer-note">
    Rapport généré par Mon App Cours — <?= date('d/m/Y H:i') ?>
  </div>
</div>
</body>
</html>
<?php
$html = ob_get_clean();

// Envoyer en téléchargement
$filename = 'rapport_' . preg_replace('/[^a-zA-Z0-9]/', '_', $module['nom']) . '_' . date('Ymd_His') . '.html';
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($html));
echo $html;
exit();
?>
