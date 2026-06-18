<?php
require_once 'includes/database.php';
require_once 'includes/functions.php';

$success = $error = '';

// Créer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'create') {
        $nom = trim($_POST['nom'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($nom) {
            $id = createModule($db, $nom, $desc);
            $success = "Module « $nom » créé avec succès !";
        } else {
            $error = "Le nom du module est obligatoire.";
        }
    } elseif ($action === 'edit') {
        $id  = intval($_POST['id']);
        $nom = trim($_POST['nom'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($id && $nom) {
            updateModule($db, $id, $nom, $desc);
            $success = "Module mis à jour.";
        }
    }
}

// Supprimer
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    deleteModule($db, intval($_GET['delete']));
    header("Location: modules.php?deleted=1");
    exit();
}

if (isset($_GET['deleted'])) $success = "Module supprimé.";

$modules = getAllModules($db);

$page_title  = 'Gestion des modules';
$active_nav  = 'modules';
$topbar_icon = 'fas fa-book';
$topbar_actions = '<button class="btn btn-sm" onclick="openModal(\'createModal\')"><i class="fas fa-plus"></i> Nouveau module</button>';
include 'includes/header.php';
?>

<?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-list"></i> Tous les modules (<?= count($modules) ?>)</div>
    <button class="btn" onclick="openModal('createModal')"><i class="fas fa-plus"></i> Nouveau</button>
  </div>

  <?php if (empty($modules)): ?>
    <div class="empty-state">
      <div><i class="fas fa-folder-open"></i></div>
      <p>Aucun module créé.<br>Cliquez sur <strong>Nouveau</strong> pour commencer.</p>
    </div>
  <?php else: ?>
    <div class="module-grid">
      <?php foreach ($modules as $m):
        $moy = getMoyenneModule($db, $m['id']);
        $color = noteColor($moy);
      ?>
        <div class="module-card">
          <div class="module-card-name"><?= htmlspecialchars($m['nom']) ?></div>
          <?php if ($m['description']): ?>
            <div style="font-size:0.8rem;color:#666;padding-left:8px"><?= htmlspecialchars(substr($m['description'],0,80)) ?></div>
          <?php endif; ?>
          <div class="module-card-date"><i class="fas fa-calendar-alt" style="margin-right:4px"></i><?= formatDate($m['date_creation']) ?></div>
          <div class="module-card-stats">
            <?php if ($m['nb_notes'])     echo "<span class='stat-badge'><i class='fas fa-sticky-note'></i> {$m['nb_notes']}</span>"; ?>
            <?php if ($m['nb_exercices']) echo "<span class='stat-badge'><i class='fas fa-tasks'></i> {$m['nb_exercices']}</span>"; ?>
            <?php if ($m['nb_devoirs'])   echo "<span class='stat-badge'><i class='fas fa-file-alt'></i> {$m['nb_devoirs']}</span>"; ?>
            <?php if ($m['nb_examens'])   echo "<span class='stat-badge'><i class='fas fa-file-signature'></i> {$m['nb_examens']}</span>"; ?>
            <?php if ($m['nb_docs'])      echo "<span class='stat-badge'><i class='fas fa-paperclip'></i> {$m['nb_docs']}</span>"; ?>
            <?php if ($moy !== null): ?>
              <span class="stat-badge" style="background:<?= $color ?>;color:#fff">
                <i class="fas fa-star"></i> <?= number_format($moy,1) ?>/20
              </span>
            <?php endif; ?>
          </div>
          <div class="module-card-actions">
            <a href="module_detail.php?id=<?= $m['id'] ?>" class="btn btn-sm"><i class="fas fa-eye"></i> Ouvrir</a>
            <a href="ai_assistant.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-violet"><i class="fas fa-robot"></i> IA</a>
            <button class="btn btn-sm btn-ghost" onclick="editModule(<?= $m['id'] ?>, '<?= htmlspecialchars(addslashes($m['nom'])) ?>', '<?= htmlspecialchars(addslashes($m['description'] ?? '')) ?>')">
              <i class="fas fa-edit"></i>
            </button>
            <a href="modules.php?delete=<?= $m['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce module et toutes ses données ?')">
              <i class="fas fa-trash"></i>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Créer -->
<div class="modal-overlay" id="createModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-plus-circle"></i> Nouveau module</div>
      <button class="modal-close" onclick="closeModal('createModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="form-group">
        <label>Nom du module *</label>
        <input type="text" name="nom" placeholder="Ex: Algorithmes, Droit civil, Physique quantique…" required>
      </div>
      <div class="form-group">
        <label>Description (optionnelle)</label>
        <textarea name="description" style="min-height:80px" placeholder="Quelques mots sur ce module…"></textarea>
      </div>
      <div class="btn-group">
        <button type="submit" class="btn"><i class="fas fa-save"></i> Créer le module</button>
        <button type="button" class="btn btn-ghost" onclick="closeModal('createModal')">Annuler</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Éditer -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-edit"></i> Modifier le module</div>
      <button class="modal-close" onclick="closeModal('editModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="edit_id">
      <div class="form-group">
        <label>Nom du module *</label>
        <input type="text" name="nom" id="edit_nom" required>
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea name="description" id="edit_desc" style="min-height:80px"></textarea>
      </div>
      <div class="btn-group">
        <button type="submit" class="btn"><i class="fas fa-save"></i> Enregistrer</button>
        <button type="button" class="btn btn-ghost" onclick="closeModal('editModal')">Annuler</button>
      </div>
    </form>
  </div>
</div>

<script>
function editModule(id, nom, desc) {
  document.getElementById('edit_id').value  = id;
  document.getElementById('edit_nom').value = nom;
  document.getElementById('edit_desc').value = desc;
  openModal('editModal');
}
</script>

<?php include 'includes/footer.php'; ?>
