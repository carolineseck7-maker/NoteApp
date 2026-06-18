<?php
require_once 'includes/database.php';
require_once 'includes/functions.php';
require_once 'includes/ai_integration.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header("Location: modules.php"); exit(); }
$module_id = intval($_GET['id']);
$module    = getModuleById($db, $module_id);
if (!$module) { header("Location: modules.php"); exit(); }

// Appel IA via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_ai'])) {
    header('Content-Type: application/json');
    $action      = $_POST['action']      ?? 'devoir';
    $extra       = trim($_POST['extra']  ?? '');
    $response    = callAI($db, $module_id, $extra, $action);
    echo json_encode(['response' => $response]);
    exit();
}

$page_title     = 'Assistant IA — ' . $module['nom'];
$active_nav     = 'ai';
$topbar_icon    = 'fas fa-robot';
$sidebar_module = $module;
$topbar_actions = '<a href="module_detail.php?id='.$module_id.'" class="btn btn-sm btn-ghost"><i class="fas fa-arrow-left"></i> Module</a>';

include 'includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-robot"></i> Assistant IA — <?= htmlspecialchars($module['nom']) ?></div>
  </div>

  <div class="alert alert-info">
    <i class="fas fa-info-circle"></i>
    L'IA analyse toutes vos notes, documents, exercices, devoirs et examens du module pour générer sa réponse.
    Si le module est vide, elle recherche des informations sur Wikipedia.
  </div>

  <!-- Action buttons -->
  <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
    <button class="btn ai-action-btn active" data-action="devoir" onclick="selectAction(this)">
      <i class="fas fa-file-alt"></i> Générer un Devoir
    </button>
    <button class="btn ai-action-btn" data-action="examen" onclick="selectAction(this)">
      <i class="fas fa-file-signature"></i> Générer un Examen
    </button>
    <button class="btn ai-action-btn" data-action="resume" onclick="selectAction(this)">
      <i class="fas fa-align-left"></i> Résumé du cours
    </button>
    <button class="btn ai-action-btn" data-action="module_fini" onclick="selectAction(this)">
      <i class="fas fa-check-circle"></i> Module terminé — Bilan complet
    </button>
  </div>

  <!-- Extra prompt -->
  <div class="form-group">
    <label>Précisions supplémentaires (optionnel)</label>
    <textarea id="extraPrompt" placeholder="Ex: Focus sur les algorithmes de tri, niveau débutant, inclure des exemples Python…" style="min-height:80px"></textarea>
  </div>

  <div class="btn-group">
    <button class="btn btn-violet" id="generateBtn" onclick="generateAI()">
      <i class="fas fa-magic"></i> Générer avec l'IA
    </button>
    <button class="btn btn-ghost" id="copyBtn" style="display:none" onclick="copyResponse()">
      <i class="fas fa-copy"></i> Copier
    </button>
    <a href="generate_rapport.php?id=<?= $module_id ?>" class="btn" style="display:none" id="rapportBtn">
      <i class="fas fa-file-download"></i> Télécharger rapport complet
    </a>
  </div>
</div>

<!-- Response area -->
<div class="card" id="responseCard" style="display:none">
  <div class="card-header">
    <div class="card-title" id="responseTitle"><i class="fas fa-lightbulb"></i> Réponse de l'IA</div>
    <div class="btn-group">
      <button class="btn btn-sm btn-ghost" onclick="copyResponse()"><i class="fas fa-copy"></i> Copier</button>
      <a href="generate_rapport.php?id=<?= $module_id ?>" class="btn btn-sm"><i class="fas fa-file-download"></i> Rapport PDF</a>
    </div>
  </div>
  <div id="loadingDiv" class="ai-loading">
    <div class="spinner"></div>
    <span>L'IA analyse vos données…</span>
  </div>
  <div class="ai-response-box" id="aiResponseBox" style="display:none"></div>
</div>

<!-- Historique de session -->
<div id="historyCard" style="display:none" class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-history"></i> Historique de session</div>
    <button class="btn btn-sm btn-ghost" onclick="clearHistory()"><i class="fas fa-trash"></i> Effacer</button>
  </div>
  <div id="historyList"></div>
</div>

<script>
let currentAction = 'devoir';
let sessionHistory = [];

function selectAction(btn) {
  document.querySelectorAll('.ai-action-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  currentAction = btn.dataset.action;
}

// Style active sur le premier bouton
document.querySelector('.ai-action-btn[data-action="devoir"]').style.background = 'var(--violet)';
document.querySelector('.ai-action-btn[data-action="devoir"]').style.color = '#fff';

function selectAction(btn) {
  document.querySelectorAll('.ai-action-btn').forEach(b => {
    b.style.background = '';
    b.style.color = '';
    b.classList.remove('active');
  });
  btn.style.background = 'var(--violet)';
  btn.style.color = '#fff';
  btn.classList.add('active');
  currentAction = btn.dataset.action;
}

async function generateAI() {
  const extra = document.getElementById('extraPrompt').value;

  document.getElementById('responseCard').style.display = 'block';
  document.getElementById('loadingDiv').style.display = 'flex';
  document.getElementById('aiResponseBox').style.display = 'none';
  document.getElementById('generateBtn').disabled = true;
  document.getElementById('generateBtn').innerHTML = '<div class="spinner" style="display:inline-block"></div> Génération en cours…';

  // Scroll to response
  document.getElementById('responseCard').scrollIntoView({ behavior: 'smooth', block: 'start' });

  const actionLabels = {
    'devoir': 'Devoir généré',
    'examen': 'Examen généré',
    'resume': 'Résumé du cours',
    'module_fini': 'Bilan complet'
  };
  document.getElementById('responseTitle').innerHTML = '<i class="fas fa-lightbulb"></i> ' + (actionLabels[currentAction] || 'Réponse IA');

  try {
    const formData = new FormData();
    formData.append('ajax_ai', '1');
    formData.append('action', currentAction);
    formData.append('extra', extra);

    const res = await fetch('ai_assistant.php?id=<?= $module_id ?>', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    document.getElementById('loadingDiv').style.display = 'none';
    const box = document.getElementById('aiResponseBox');
    box.style.display = 'block';

    // Formatage markdown basique
    box.innerHTML = formatMarkdown(data.response || '❌ Aucune réponse.');

    // Ajouter à l'historique
    addToHistory(actionLabels[currentAction] || currentAction, data.response);

    document.getElementById('copyBtn').style.display = 'inline-flex';
    document.getElementById('rapportBtn').style.display = 'inline-flex';

  } catch(e) {
    document.getElementById('loadingDiv').style.display = 'none';
    document.getElementById('aiResponseBox').style.display = 'block';
    document.getElementById('aiResponseBox').innerHTML = '❌ Erreur de communication : ' + e.message;
  }

  document.getElementById('generateBtn').disabled = false;
  document.getElementById('generateBtn').innerHTML = '<i class="fas fa-magic"></i> Générer avec l\'IA';
}

function formatMarkdown(text) {
  return text
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
    .replace(/\*(.+?)\*/g, '<em>$1</em>')
    .replace(/^### (.+)$/gm, '<h4 style="color:var(--rose);margin:12px 0 4px">$1</h4>')
    .replace(/^## (.+)$/gm, '<h3 style="color:var(--violet);margin:16px 0 6px">$1</h3>')
    .replace(/^# (.+)$/gm, '<h2 style="color:var(--violet);margin:18px 0 8px">$1</h2>')
    .replace(/^[-*] (.+)$/gm, '<li style="margin:2px 0 2px 20px">$1</li>')
    .replace(/^(\d+)\. (.+)$/gm, '<li style="margin:2px 0 2px 20px"><b>$1.</b> $2</li>')
    .replace(/\n\n/g, '<br><br>').replace(/\n/g, '<br>');
}

function copyResponse() {
  const box = document.getElementById('aiResponseBox');
  const text = box.innerText;
  navigator.clipboard.writeText(text).then(() => {
    const btn = document.querySelector('[onclick="copyResponse()"]');
    if (btn) { const orig = btn.innerHTML; btn.innerHTML = '<i class="fas fa-check"></i> Copié !'; setTimeout(() => btn.innerHTML = orig, 2000); }
  });
}

function addToHistory(label, content) {
  sessionHistory.push({ label, content, time: new Date().toLocaleTimeString() });
  renderHistory();
}

function renderHistory() {
  if (sessionHistory.length === 0) return;
  document.getElementById('historyCard').style.display = 'block';
  const list = document.getElementById('historyList');
  list.innerHTML = sessionHistory.slice().reverse().map((h, i) => `
    <div class="content-item" style="margin-bottom:8px">
      <div class="content-item-header" style="cursor:pointer" onclick="toggleHistory(${sessionHistory.length-1-i})">
        <div>
          <div class="content-item-title"><i class="fas fa-robot" style="color:var(--rose);margin-right:6px"></i>${h.label}</div>
          <div class="content-item-meta">${h.time}</div>
        </div>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div id="history_${sessionHistory.length-1-i}" style="display:none;margin-top:10px" class="ai-response-box">${formatMarkdown(h.content)}</div>
    </div>
  `).join('');
}

function toggleHistory(i) {
  const el = document.getElementById('history_' + i);
  el.style.display = el.style.display === 'none' ? 'block' : 'none';
}

function clearHistory() {
  sessionHistory = [];
  document.getElementById('historyCard').style.display = 'none';
}
</script>

<?php include 'includes/footer.php'; ?>
