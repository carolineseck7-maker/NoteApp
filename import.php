<?php
require_once 'includes/database.php';
require_once 'includes/functions.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header("Location: modules.php"); exit(); }
$module_id = intval($_GET['id']);
$module    = getModuleById($db, $module_id);
if (!$module) { header("Location: modules.php"); exit(); }

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['document'])) {
    $file = $_FILES['document'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowed_mimes = [
            'application/pdf',
            'text/plain',
            'text/markdown',
            'text/x-markdown',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['pdf','txt','md','docx'];
        $max_size = 15 * 1024 * 1024;

        // Détection mime robuste
        $mime = $file['type'];
        if ($ext === 'md') $mime = 'text/markdown';

        if (!in_array($ext, $allowed_exts)) {
            $error = "Extension non autorisée. Formats acceptés : PDF, TXT, MD, DOCX.";
        } elseif ($file['size'] > $max_size) {
            $error = "Fichier trop volumineux (max 15 Mo).";
        } else {
            $upload_dir = UPLOAD_BASE . "module_{$module_id}/";
            if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

            // Nom sécurisé
            $safe_name = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
            $target    = $upload_dir . time() . '_' . $safe_name;

            if (move_uploaded_file($file['tmp_name'], $target)) {
                $content = extractTextFromFile($target, $mime);
                $type    = getFileType($mime, $ext);
                addDocument($db, $module_id, $file['name'], $content, $type, $target);
                $success = "Document « {$file['name']} » importé avec succès !";
            } else {
                $error = "Erreur lors du déplacement du fichier. Vérifiez les droits du dossier uploads/.";
            }
        }
    } else {
        $error_codes = [
            UPLOAD_ERR_INI_SIZE   => "Fichier trop grand (limite php.ini).",
            UPLOAD_ERR_FORM_SIZE  => "Fichier trop grand (limite formulaire).",
            UPLOAD_ERR_PARTIAL    => "Upload incomplet.",
            UPLOAD_ERR_NO_FILE    => "Aucun fichier sélectionné.",
            UPLOAD_ERR_NO_TMP_DIR => "Dossier temporaire manquant.",
            UPLOAD_ERR_CANT_WRITE => "Impossible d'écrire sur le disque.",
        ];
        $error = $error_codes[$file['error']] ?? "Erreur upload inconnue.";
    }
}

$documents = getDocumentsByModule($db, $module_id);

$page_title     = 'Importer un document';
$active_nav     = 'import';
$topbar_icon    = 'fas fa-upload';
$sidebar_module = $module;
include 'includes/header.php';
?>

<div style="margin-bottom:16px">
  <a href="module_detail.php?id=<?= $module_id ?>" class="btn btn-ghost btn-sm">
    <i class="fas fa-arrow-left"></i> Retour au module
  </a>
</div>

<?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-cloud-upload-alt"></i> Importer un document dans « <?= htmlspecialchars($module['nom']) ?> »</div>
  </div>

  <form method="POST" enctype="multipart/form-data" id="uploadForm">
    <div class="upload-zone" id="dropZone" onclick="document.getElementById('fileInput').click()">
      <i class="fas fa-cloud-upload-alt"></i>
      <p><strong>Cliquez ici</strong> ou glissez-déposez votre fichier</p>
      <p style="margin-top:4px">PDF, TXT, MD, DOCX — max 15 Mo</p>
      <input type="file" id="fileInput" name="document" accept=".pdf,.txt,.md,.docx" onchange="updateFileName(this)">
    </div>
    <div id="fileName" style="display:none;margin-top:10px;padding:10px;background:rgba(202,89,149,0.08);border-radius:8px;font-size:0.9rem;color:var(--violet)">
      <i class="fas fa-file"></i> <span id="fileNameText"></span>
    </div>
    <div style="margin-top:16px">
      <button type="submit" class="btn" id="submitBtn">
        <i class="fas fa-upload"></i> Importer le document
      </button>
    </div>
  </form>

  <div class="alert alert-info" style="margin-top:16px">
    <i class="fas fa-info-circle"></i>
    <div>
      <strong>Extraction automatique du texte :</strong>
      TXT et MD sont extraits nativement. PDF nécessite <code>pdftotext</code> (poppler-utils).
      DOCX est extrait via ZIP (basique). Pour une meilleure compatibilité, préférez PDF ou TXT.
    </div>
  </div>
</div>

<!-- Docs existants -->
<?php if (!empty($documents)): ?>
<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-folder-open"></i> Documents déjà importés (<?= count($documents) ?>)</div>
  </div>
  <?php foreach ($documents as $doc):
    $type = strtolower($doc['type_document']);
    $icons = ['pdf'=>'fas fa-file-pdf','txt'=>'fas fa-file-alt','md'=>'fab fa-markdown','docx'=>'fas fa-file-word'];
    $icon = $icons[$type] ?? 'fas fa-file';
  ?>
  <div class="doc-card">
    <div class="doc-icon <?= $type ?>"><i class="<?= $icon ?>"></i></div>
    <div class="doc-info">
      <div class="doc-name"><?= htmlspecialchars($doc['nom_fichier']) ?></div>
      <div class="doc-type"><?= strtoupper($type) ?> — <?= formatDate($doc['date_import']) ?></div>
      <?php if ($doc['contenu_texte']): ?>
        <div class="doc-preview"><?= htmlspecialchars(substr($doc['contenu_texte'],0,200)) ?>…</div>
      <?php endif; ?>
    </div>
    <a href="module_detail.php?id=<?= $module_id ?>&del_doc=<?= $doc['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce document ?')">
      <i class="fas fa-trash"></i>
    </a>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script>
// Drag & drop
const dz = document.getElementById('dropZone');
dz.addEventListener('dragover',  e => { e.preventDefault(); dz.classList.add('dragover'); });
dz.addEventListener('dragleave', () => dz.classList.remove('dragover'));
dz.addEventListener('drop', e => {
  e.preventDefault();
  dz.classList.remove('dragover');
  const fi = document.getElementById('fileInput');
  fi.files = e.dataTransfer.files;
  updateFileName(fi);
});

function updateFileName(input) {
  if (input.files[0]) {
    document.getElementById('fileNameText').textContent = input.files[0].name + ' (' + (input.files[0].size / 1024).toFixed(1) + ' Ko)';
    document.getElementById('fileName').style.display = 'block';
  }
}

document.getElementById('uploadForm').addEventListener('submit', () => {
  document.getElementById('submitBtn').innerHTML = '<div class="spinner" style="display:inline-block"></div> Import en cours…';
  document.getElementById('submitBtn').disabled = true;
});
</script>

<?php include 'includes/footer.php'; ?>
