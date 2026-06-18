<?php
require_once 'includes/database.php';
require_once 'includes/functions.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header("Location: modules.php"); exit(); }
$module_id = intval($_GET['id']);
$module    = getModuleById($db, $module_id);
if (!$module) { header("Location: modules.php"); exit(); }

$success = $error = '';
$action  = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($action) {
        case 'add_note':
            $titre = trim($_POST['titre'] ?? ''); $contenu = trim($_POST['contenu'] ?? '');
            if ($contenu) { addNoteCours($db, $module_id, $contenu, $titre); $success = "Note ajoutée."; }
            else $error = "Le contenu est obligatoire."; break;
        case 'edit_note':
            updateNoteCours($db, intval($_POST['item_id']), trim($_POST['titre']??''), trim($_POST['contenu']??''));
            $success = "Note mise à jour."; break;
        case 'delete_note':
            deleteNoteCours($db, intval($_POST['item_id'])); $success = "Note supprimée."; break;
        case 'add_exercice':
            addExercice($db, $module_id, trim($_POST['enonce']??''), trim($_POST['correction']??''), trim($_POST['titre']??''));
            $success = "Exercice ajouté."; break;
        case 'edit_exercice':
            updateExercice($db, intval($_POST['item_id']), trim($_POST['titre']??''), trim($_POST['enonce']??''), trim($_POST['correction']??''));
            $success = "Exercice mis à jour."; break;
        case 'delete_exercice':
            deleteExercice($db, intval($_POST['item_id'])); $success = "Exercice supprimé."; break;
        case 'add_devoir':
            $note = is_numeric($_POST['note_obtenue']??'') ? floatval($_POST['note_obtenue']) : null;
            addDevoir($db, $module_id, trim($_POST['sujet']??''), $note, trim($_POST['correction']??''), trim($_POST['titre']??''));
            $success = "Devoir ajouté."; break;
        case 'edit_devoir':
            $note = is_numeric($_POST['note_obtenue']??'') ? floatval($_POST['note_obtenue']) : null;
            updateDevoir($db, intval($_POST['item_id']), trim($_POST['titre']??''), trim($_POST['sujet']??''), $note, trim($_POST['correction']??''));
            $success = "Devoir mis à jour."; break;
        case 'delete_devoir':
            deleteDevoir($db, intval($_POST['item_id'])); $success = "Devoir supprimé."; break;
        case 'add_examen':
            $note = is_numeric($_POST['note_obtenue']??'') ? floatval($_POST['note_obtenue']) : null;
            addExamen($db, $module_id, trim($_POST['sujet']??''), $note, trim($_POST['correction']??''), trim($_POST['titre']??''));
            $success = "Examen ajouté."; break;
        case 'edit_examen':
            $note = is_numeric($_POST['note_obtenue']??'') ? floatval($_POST['note_obtenue']) : null;
            updateExamen($db, intval($_POST['item_id']), trim($_POST['titre']??''), trim($_POST['sujet']??''), $note, trim($_POST['correction']??''));
            $success = "Examen mis à jour."; break;
        case 'delete_examen':
            deleteExamen($db, intval($_POST['item_id'])); $success = "Examen supprimé."; break;
    }
}

if (isset($_GET['del_doc']) && is_numeric($_GET['del_doc'])) {
    deleteDocument($db, intval($_GET['del_doc']));
    header("Location: module_detail.php?id=$module_id&tab=documents"); exit();
}

$notes     = getNotesCoursByModule($db, $module_id);
$exercices = getExercicesByModule($db, $module_id);
$devoirs   = getDevoirsByModule($db, $module_id);
$examens   = getExamensByModule($db, $module_id);
$documents = getDocumentsByModule($db, $module_id);
$moyenne   = getMoyenneModule($db, $module_id);

$page_title     = $module['nom'];
$active_nav     = 'detail';
$topbar_icon    = 'fas fa-book-open';
$sidebar_module = $module;
$topbar_actions = '
  <a href="import.php?id='.$module_id.'" class="btn btn-ghost btn-sm"><i class="fas fa-upload"></i> Importer</a>
  <a href="ai_assistant.php?id='.$module_id.'" class="btn btn-sm"><i class="fas fa-robot"></i> IA</a>
  <a href="generate_rapport.php?id='.$module_id.'" class="btn btn-peach btn-sm"><i class="fas fa-file-download"></i> Rapport</a>
';

include 'includes/header.php';

function renderNoteBadge($note) {
    if ($note === null) return "<span class='note-badge non-note'>Non noté</span>";
    $label = noteLabel($note);
    if ($note >= 16) $cls = 'excellent';
    elseif ($note >= 12) $cls = 'bien';
    elseif ($note >= 10) $cls = 'passable';
    else $cls = 'insuffisant';
    return "<span class='note-badge {$cls}'>{$note}/20</span>";
}
?>

<?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- Module header -->
<div class="module-header-card">
  <div class="module-header-left">
    <div class="module-header-name"><?= htmlspecialchars($module['nom']) ?></div>
    <?php if ($module['description']): ?>
      <div class="module-header-desc"><?= htmlspecialchars($module['description']) ?></div>
    <?php endif; ?>
    <div class="module-header-meta">
      <span class="stat-badge"><i class="fas fa-sticky-note"></i> <?= count($notes) ?> notes</span>
      <span class="stat-badge"><i class="fas fa-tasks"></i> <?= count($exercices) ?> exercices</span>
      <span class="stat-badge"><i class="fas fa-file-alt"></i> <?= count($devoirs) ?> devoirs</span>
      <span class="stat-badge"><i class="fas fa-file-signature"></i> <?= count($examens) ?> examens</span>
      <span class="stat-badge"><i class="fas fa-paperclip"></i> <?= count($documents) ?> docs</span>
      <?php if ($moyenne !== null): ?>
        <span class="stat-badge" style="background:rgba(93,28,106,0.1);color:var(--violet);border-color:rgba(93,28,106,0.2)">
          <i class="fas fa-star"></i> Moy. <?= number_format($moyenne,1) ?>/20
        </span>
      <?php endif; ?>
    </div>
  </div>
  <div class="module-header-actions">
    <a href="import.php?id=<?= $module_id ?>" class="btn btn-ghost btn-sm"><i class="fas fa-upload"></i> Importer documents</a>
    <a href="ai_assistant.php?id=<?= $module_id ?>" class="btn btn-sm"><i class="fas fa-robot"></i> IA Assistant</a>
  </div>
</div>

<!-- TABS -->
<div class="tabs">
  <button class="tab-btn active" onclick="switchTab('notes',this)"><i class="fas fa-sticky-note"></i> Prendre des notes</button>
  <button class="tab-btn" onclick="switchTab('documents',this)"><i class="fas fa-paperclip"></i> Documents importés</button>
  <button class="tab-btn" onclick="switchTab('exercices',this)"><i class="fas fa-tasks"></i> Exercices</button>
  <button class="tab-btn" onclick="switchTab('evaluations',this)"><i class="fas fa-chart-bar"></i> Devoirs & Examens</button>
</div>

<!-- ===== TAB NOTES ===== -->
<div id="tab-notes" class="tab-content active">
  <!-- Éditeur de note -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-pen"></i> Nouvelle note</div>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add_note">
      <div class="form-group">
        <label>Titre (optionnel)</label>
        <input type="text" name="titre" placeholder="Ex: Introduction, Chapitre 3…">
      </div>
      <div class="form-group">
        <label>Contenu *</label>
        <div class="editor-toolbar">
          <button type="button" onclick="fmt('bold')"><b>B</b></button>
          <button type="button" onclick="fmt('italic')"><i>I</i></button>
          <button type="button" onclick="fmt('underline')"><u>S</u></button>
          <div class="sep"></div>
          <button type="button" onclick="fmt('insertUnorderedList')">• Liste</button>
          <button type="button" onclick="fmt('insertOrderedList')">1. Liste</button>
          <div class="sep"></div>
          <button type="button" onclick="fmtBlock('h3')">Titre</button>
          <button type="button" onclick="fmtBlock('p')">Paragraphe</button>
        </div>
        <div class="editor-content" id="noteEditor" contenteditable="true" oninput="syncNote()" placeholder="Commencez à taper vos notes de cours ici…"></div>
        <textarea name="contenu" id="noteContent" style="display:none" required></textarea>
      </div>
      <button type="submit" class="btn btn-sm"><i class="fas fa-save"></i> Enregistrer les notes</button>
    </form>
  </div>

  <!-- Liste des notes -->
  <?php foreach ($notes as $n): ?>
  <div class="content-item">
    <div class="content-item-header">
      <div>
        <div class="content-item-title"><?= $n['titre'] ? htmlspecialchars($n['titre']) : '<em style="color:var(--text-muted)">Note sans titre</em>' ?></div>
        <div class="content-item-meta"><i class="fas fa-clock"></i> <?= formatDate($n['date_creation']) ?></div>
      </div>
      <div class="btn-group">
        <button class="btn btn-ghost btn-sm" onclick="openEditNote(<?= $n['id'] ?>,<?= htmlspecialchars(json_encode($n['titre']),ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($n['contenu']),ENT_QUOTES) ?>)">
          <i class="fas fa-edit"></i>
        </button>
        <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer cette note ?')">
          <input type="hidden" name="action" value="delete_note">
          <input type="hidden" name="item_id" value="<?= $n['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
        </form>
      </div>
    </div>
    <div class="content-item-body"><?= $n['contenu'] ?></div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($notes)): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i class="fas fa-sticky-note"></i></div>
      <p>Aucune note pour ce module.<br>Utilisez l'éditeur ci-dessus pour commencer.</p>
    </div>
  <?php endif; ?>
</div>

<!-- ===== TAB DOCUMENTS ===== -->
<div id="tab-documents" class="tab-content">
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-folder-open"></i> Documents importés</div>
      <a href="import.php?id=<?= $module_id ?>" class="btn btn-sm"><i class="fas fa-upload"></i> Importer</a>
    </div>
    <?php if (!empty($documents)): ?>
      <div class="documents-grid">
        <?php foreach ($documents as $doc):
          $type = strtolower($doc['type_document']);
          $icons = ['pdf'=>'fas fa-file-pdf','txt'=>'fas fa-file-alt','md'=>'fab fa-markdown','docx'=>'fas fa-file-word'];
          $icon = $icons[$type] ?? 'fas fa-file';
        ?>
        <div class="doc-card">
          <div class="doc-icon <?= $type ?>"><i class="<?= $icon ?>"></i></div>
          <div class="doc-info">
            <div class="doc-name"><?= htmlspecialchars($doc['nom_fichier']) ?></div>
            <div class="doc-meta"><?= strtoupper($type) ?> · <?= formatDate($doc['date_import']) ?></div>
          </div>
          <a href="?id=<?= $module_id ?>&del_doc=<?= $doc['id'] ?>" class="doc-menu-btn" onclick="return confirm('Supprimer ?')" title="Supprimer">
            <i class="fas fa-trash"></i>
          </a>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <!-- Zone drop -->
    <div class="upload-zone" onclick="window.location='import.php?id=<?= $module_id ?>'">
      <i class="fas fa-cloud-upload-alt"></i>
      <p><strong>Glisser-déposer</strong> ou cliquer pour importer</p>
    </div>
    <?php if (empty($documents)): ?>
      <div class="empty-state" style="padding:20px">
        <p>Aucun document importé. Cliquez sur la zone ci-dessus pour commencer.</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- ===== TAB EXERCICES ===== -->
<div id="tab-exercices" class="tab-content">
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-plus"></i> Nouvel exercice</div>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add_exercice">
      <div class="form-group"><label>Titre</label><input type="text" name="titre" placeholder="Ex: Exercice 1 — Algorithmes de tri"></div>
      <div class="form-group"><label>Énoncé *</label><textarea name="enonce" required placeholder="Rédigez l'énoncé ici…"></textarea></div>
      <div class="form-group"><label>Correction (optionnelle)</label><textarea name="correction" placeholder="Corrigé détaillé…"></textarea></div>
      <button type="submit" class="btn btn-sm"><i class="fas fa-save"></i> Ajouter l'exercice</button>
    </form>
  </div>

  <?php foreach ($exercices as $ex): ?>
  <div class="content-item">
    <div class="content-item-header">
      <div>
        <div class="content-item-title"><?= $ex['titre'] ? htmlspecialchars($ex['titre']) : 'Exercice #'.$ex['id'] ?></div>
        <div class="content-item-meta"><i class="fas fa-clock"></i> <?= formatDate($ex['date_creation']) ?>
          <?php if ($ex['correction']): ?> · <span class="de-tag corrige" style="margin-left:4px">Corrigé</span><?php endif; ?>
        </div>
      </div>
      <div class="btn-group">
        <button class="btn btn-ghost btn-sm" onclick="openEditGeneric(<?= $ex['id'] ?>,<?= htmlspecialchars(json_encode($ex['titre']),ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($ex['enonce']),ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($ex['correction']),ENT_QUOTES) ?>)"><i class="fas fa-edit"></i></button>
        <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ?')">
          <input type="hidden" name="action" value="delete_exercice">
          <input type="hidden" name="item_id" value="<?= $ex['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
        </form>
      </div>
    </div>
    <div class="content-item-body"><?= nl2br(htmlspecialchars($ex['enonce'])) ?></div>
    <?php if ($ex['correction']): ?>
    <div class="correction-block">
      <div class="correction-block-label"><i class="fas fa-check"></i> Correction</div>
      <div style="font-size:0.85rem;line-height:1.7;color:var(--text-secondary)"><?= nl2br(htmlspecialchars($ex['correction'])) ?></div>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
  <?php if (empty($exercices)): ?>
    <div class="empty-state"><div class="empty-state-icon"><i class="fas fa-tasks"></i></div><p>Aucun exercice pour ce module.</p></div>
  <?php endif; ?>
</div>

<!-- ===== TAB ÉVALUATIONS (Devoirs + Examens côte à côte) ===== -->
<div id="tab-evaluations" class="tab-content">

  <div class="two-col-grid">
    <!-- DEVOIRS -->
    <div class="devoir-examen-card">
      <div class="devoir-examen-header">
        <div class="devoir-examen-title"><i class="fas fa-file-alt" style="color:var(--violet);margin-right:6px"></i> Devoirs</div>
        <button class="devoir-examen-add" onclick="openModal('addDevoirModal')" title="Ajouter un devoir"><i class="fas fa-plus"></i></button>
      </div>

      <?php foreach ($devoirs as $d): ?>
      <div class="de-item">
        <div class="de-item-info">
          <div class="de-item-name"><?= $d['titre'] ? htmlspecialchars($d['titre']) : 'Devoir #'.$d['id'] ?></div>
          <div class="de-item-tags">
            <span class="de-tag">Sujet</span>
            <?php if ($d['correction']): ?><span class="de-tag corrige">Correction</span><?php endif; ?>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
          <div class="de-item-note"><?= $d['note_obtenue'] !== null ? $d['note_obtenue'].'/20' : '—' ?></div>
          <button class="btn btn-ghost btn-sm" onclick="openEditDevoir(<?= $d['id'] ?>,<?= htmlspecialchars(json_encode($d['titre']),ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($d['sujet']),ENT_QUOTES) ?>,'<?= $d['note_obtenue'] ?>',<?= htmlspecialchars(json_encode($d['correction']),ENT_QUOTES) ?>)" style="padding:4px 6px"><i class="fas fa-edit"></i></button>
          <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ?')">
            <input type="hidden" name="action" value="delete_devoir">
            <input type="hidden" name="item_id" value="<?= $d['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm" style="padding:4px 6px"><i class="fas fa-trash"></i></button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>

      <div class="import-zone-sm" onclick="openModal('addDevoirModal')">
        <i class="fas fa-file-upload"></i>
        Importer un devoir
      </div>
    </div>

    <!-- EXAMENS -->
    <div class="devoir-examen-card">
      <div class="devoir-examen-header">
        <div class="devoir-examen-title"><i class="fas fa-file-signature" style="color:var(--violet);margin-right:6px"></i> Examens</div>
        <button class="devoir-examen-add" onclick="openModal('addExamenModal')" title="Ajouter un examen"><i class="fas fa-plus"></i></button>
      </div>

      <?php foreach ($examens as $e): ?>
      <div class="de-item">
        <div class="de-item-info">
          <div class="de-item-name"><?= $e['titre'] ? htmlspecialchars($e['titre']) : 'Examen #'.$e['id'] ?></div>
          <div class="de-item-tags">
            <span class="de-tag">Sujet</span>
            <?php if ($e['correction']): ?><span class="de-tag corrige">Correction</span><?php endif; ?>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
          <div class="de-item-note"><?= $e['note_obtenue'] !== null ? $e['note_obtenue'].'/20' : '—' ?></div>
          <button class="btn btn-ghost btn-sm" onclick="openEditExamen(<?= $e['id'] ?>,<?= htmlspecialchars(json_encode($e['titre']),ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($e['sujet']),ENT_QUOTES) ?>,'<?= $e['note_obtenue'] ?>',<?= htmlspecialchars(json_encode($e['correction']),ENT_QUOTES) ?>)" style="padding:4px 6px"><i class="fas fa-edit"></i></button>
          <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ?')">
            <input type="hidden" name="action" value="delete_examen">
            <input type="hidden" name="item_id" value="<?= $e['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm" style="padding:4px 6px"><i class="fas fa-trash"></i></button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>

      <div class="import-zone-sm" onclick="openModal('addExamenModal')">
        <i class="fas fa-file-upload"></i>
        Importer un examen
      </div>
    </div>
  </div>

  <!-- Section IA intégrée -->
  <div class="ia-section">
    <div class="ia-section-header">
      <div class="ia-section-icon"><i class="fas fa-robot"></i></div>
      <div>
        <div class="ia-section-title">Génération IA</div>
        <div class="ia-section-desc">Créez des résumés intelligents avec l'IA</div>
      </div>
    </div>
    <div class="ia-buttons">
      <a href="ai_assistant.php?id=<?= $module_id ?>&action=devoir" class="ia-btn"><i class="fas fa-file-alt"></i> Générer Devoir</a>
      <a href="ai_assistant.php?id=<?= $module_id ?>&action=examen" class="ia-btn"><i class="fas fa-file-signature"></i> Générer Examen</a>
      <a href="ai_assistant.php?id=<?= $module_id ?>&action=module_fini" class="ia-btn"><i class="fas fa-flag-checkered"></i> Module Fini</a>
    </div>
    <div class="ia-info-box">
      <i class="fas fa-info-circle" style="flex-shrink:0;margin-top:1px"></i>
      L'IA analysera vos notes et documents. Sans documents, elle effectuera des recherches pour approfondir les notions.
    </div>
  </div>

  <!-- Rapport -->
  <div class="rapport-card">
    <div class="rapport-card-header">
      <div class="card-title"><i class="fas fa-file-download"></i> Rapport généré</div>
      <a href="generate_rapport.php?id=<?= $module_id ?>" class="btn btn-sm"><i class="fas fa-download"></i> Télécharger</a>
    </div>
    <div class="rapport-preview">
      <div class="rapport-section-title">Résumé du cours</div>
      <div class="rapport-section-desc">
        <?php
        $firstNote = !empty($notes) ? strip_tags($notes[0]['contenu']) : null;
        echo $firstNote ? htmlspecialchars(substr($firstNote,0,140)).'…' : 'Généré par l\'IA à partir de vos notes et documents du module.';
        ?>
      </div>
      <?php if (!empty($documents)): ?>
      <div class="rapport-divider"></div>
      <div class="rapport-section-title">Documents de référence</div>
      <div class="rapport-docs-list">
        <?php foreach (array_slice($documents,0,3) as $d): ?>
          <div class="rapport-doc-item"><i class="fas fa-paperclip"></i> <?= htmlspecialchars($d['nom_fichier']) ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="rapport-divider"></div>
      <div class="rapport-section-title">Corrections incluses</div>
      <div class="rapport-corrections">
        <div class="correction-check"><i class="fas fa-check-circle"></i> Exercices (<?= count($exercices) ?>)</div>
        <div class="correction-check"><i class="fas fa-check-circle"></i> Devoirs (<?= count($devoirs) ?>)</div>
        <div class="correction-check"><i class="fas fa-check-circle"></i> Examens (<?= count($examens) ?>)</div>
      </div>
      <div class="rapport-footer">
        <span>Généré le <?= date('d F Y') ?></span>
        <span>Format HTML</span>
      </div>
    </div>
  </div>
</div>

<!-- ===== MODALS ===== -->

<!-- Edit Note -->
<div class="modal-overlay" id="editNoteModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-edit"></i> Modifier la note</div>
      <button class="modal-close" onclick="closeModal('editNoteModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit_note">
      <input type="hidden" name="item_id" id="eNote_id">
      <div class="form-group"><label>Titre</label><input type="text" name="titre" id="eNote_titre"></div>
      <div class="form-group">
        <label>Contenu</label>
        <div class="editor-toolbar">
          <button type="button" onclick="fmt2('bold')"><b>B</b></button>
          <button type="button" onclick="fmt2('italic')"><i>I</i></button>
          <button type="button" onclick="fmt2('underline')"><u>S</u></button>
          <div class="sep"></div>
          <button type="button" onclick="fmt2('insertUnorderedList')">• Liste</button>
        </div>
        <div class="editor-content" id="eNote_editor" contenteditable="true" oninput="syncEditNote()"></div>
        <textarea name="contenu" id="eNote_contenu" style="display:none" required></textarea>
      </div>
      <div class="btn-group">
        <button type="submit" class="btn btn-sm"><i class="fas fa-save"></i> Enregistrer</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="closeModal('editNoteModal')">Annuler</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Exercice -->
<div class="modal-overlay" id="editExerciceModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-edit"></i> Modifier l'exercice</div>
      <button class="modal-close" onclick="closeModal('editExerciceModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit_exercice">
      <input type="hidden" name="item_id" id="eEx_id">
      <div class="form-group"><label>Titre</label><input type="text" name="titre" id="eEx_titre"></div>
      <div class="form-group"><label>Énoncé</label><textarea name="enonce" id="eEx_enonce" required></textarea></div>
      <div class="form-group"><label>Correction</label><textarea name="correction" id="eEx_correction"></textarea></div>
      <div class="btn-group">
        <button type="submit" class="btn btn-sm"><i class="fas fa-save"></i> Enregistrer</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="closeModal('editExerciceModal')">Annuler</button>
      </div>
    </form>
  </div>
</div>

<!-- Add/Edit Devoir -->
<div class="modal-overlay" id="addDevoirModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-file-alt"></i> Devoir</div>
      <button class="modal-close" onclick="closeModal('addDevoirModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" id="devoirAction" value="add_devoir">
      <input type="hidden" name="item_id" id="eDev_id">
      <div class="form-row">
        <div class="form-group"><label>Titre</label><input type="text" name="titre" id="eDev_titre" placeholder="Ex: Devoir maison n°2"></div>
        <div class="form-group"><label>Note /20</label><input type="number" name="note_obtenue" id="eDev_note" min="0" max="20" step="0.25" placeholder="Ex: 14.5"></div>
      </div>
      <div class="form-group"><label>Sujet *</label><textarea name="sujet" id="eDev_sujet" required placeholder="Sujet du devoir…"></textarea></div>
      <div class="form-group"><label>Correction</label><textarea name="correction" id="eDev_correction" placeholder="Correction ou commentaires…"></textarea></div>
      <div class="btn-group">
        <button type="submit" class="btn btn-sm"><i class="fas fa-save"></i> Enregistrer</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="closeModal('addDevoirModal')">Annuler</button>
      </div>
    </form>
  </div>
</div>

<!-- Add/Edit Examen -->
<div class="modal-overlay" id="addExamenModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-file-signature"></i> Examen</div>
      <button class="modal-close" onclick="closeModal('addExamenModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" id="examenAction" value="add_examen">
      <input type="hidden" name="item_id" id="eExam_id">
      <div class="form-row">
        <div class="form-group"><label>Titre</label><input type="text" name="titre" id="eExam_titre" placeholder="Ex: Partiel S1"></div>
        <div class="form-group"><label>Note /20</label><input type="number" name="note_obtenue" id="eExam_note" min="0" max="20" step="0.25"></div>
      </div>
      <div class="form-group"><label>Sujet *</label><textarea name="sujet" id="eExam_sujet" required placeholder="Sujet de l'examen…"></textarea></div>
      <div class="form-group"><label>Correction</label><textarea name="correction" id="eExam_correction" placeholder="Corrigé officiel…"></textarea></div>
      <div class="btn-group">
        <button type="submit" class="btn btn-sm"><i class="fas fa-save"></i> Enregistrer</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="closeModal('addExamenModal')">Annuler</button>
      </div>
    </form>
  </div>
</div>

<script>
function fmt(cmd)  { document.getElementById('noteEditor').focus(); document.execCommand(cmd,false); }
function fmt2(cmd) { document.getElementById('eNote_editor').focus(); document.execCommand(cmd,false); }
function fmtBlock(tag) { document.getElementById('noteEditor').focus(); document.execCommand('formatBlock',false,tag); }
function syncNote()     { document.getElementById('noteContent').value = document.getElementById('noteEditor').innerHTML; }
function syncEditNote() { document.getElementById('eNote_contenu').value = document.getElementById('eNote_editor').innerHTML; }

function openEditNote(id,titre,contenu) {
  document.getElementById('eNote_id').value = id;
  document.getElementById('eNote_titre').value = titre;
  document.getElementById('eNote_editor').innerHTML = contenu;
  document.getElementById('eNote_contenu').value = contenu;
  openModal('editNoteModal');
}
function openEditGeneric(id,titre,enonce,correction) {
  document.getElementById('eEx_id').value = id;
  document.getElementById('eEx_titre').value = titre;
  document.getElementById('eEx_enonce').value = enonce;
  document.getElementById('eEx_correction').value = correction;
  openModal('editExerciceModal');
}
function openEditDevoir(id,titre,sujet,note,correction) {
  document.getElementById('devoirAction').value = 'edit_devoir';
  document.getElementById('eDev_id').value = id;
  document.getElementById('eDev_titre').value = titre;
  document.getElementById('eDev_sujet').value = sujet;
  document.getElementById('eDev_note').value = note;
  document.getElementById('eDev_correction').value = correction;
  openModal('addDevoirModal');
}
function openEditExamen(id,titre,sujet,note,correction) {
  document.getElementById('examenAction').value = 'edit_examen';
  document.getElementById('eExam_id').value = id;
  document.getElementById('eExam_titre').value = titre;
  document.getElementById('eExam_sujet').value = sujet;
  document.getElementById('eExam_note').value = note;
  document.getElementById('eExam_correction').value = correction;
  openModal('addExamenModal');
}

document.querySelector('#tab-notes form').addEventListener('submit', syncNote);

const urlTab = new URLSearchParams(location.search).get('tab');
if (urlTab) { const btn = document.querySelector(`.tab-btn[onclick*="'${urlTab}'"]`); if (btn) btn.click(); }

// Pre-select IA action if passed in URL
const urlAction = new URLSearchParams(location.search).get('action');
if (urlAction) {
  switchTab('evaluations', document.querySelector('.tab-btn[onclick*="evaluations"]'));
}
</script>

<?php include 'includes/footer.php'; ?>