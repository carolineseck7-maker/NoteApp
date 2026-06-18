<?php

// ======================== MODULES ========================

function getAllModules($db) {
    $result = $db->query("SELECT m.*, 
        (SELECT COUNT(*) FROM notes_cours WHERE module_id = m.id) AS nb_notes,
        (SELECT COUNT(*) FROM exercices WHERE module_id = m.id) AS nb_exercices,
        (SELECT COUNT(*) FROM devoirs WHERE module_id = m.id) AS nb_devoirs,
        (SELECT COUNT(*) FROM examens WHERE module_id = m.id) AS nb_examens,
        (SELECT COUNT(*) FROM documents_importes WHERE module_id = m.id) AS nb_docs
        FROM modules m ORDER BY date_creation DESC");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getModuleById($db, $id) {
    $stmt = $db->prepare("SELECT * FROM modules WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getRecentModules($db, $limit = 4) {
    $stmt = $db->prepare("SELECT * FROM modules ORDER BY date_creation DESC LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function createModule($db, $nom, $description = '') {
    $stmt = $db->prepare("INSERT INTO modules (nom, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $nom, $description);
    $stmt->execute();
    return $db->insert_id;
}

function updateModule($db, $id, $nom, $description = '') {
    $stmt = $db->prepare("UPDATE modules SET nom=?, description=? WHERE id=?");
    $stmt->bind_param("ssi", $nom, $description, $id);
    $stmt->execute();
}

function deleteModule($db, $id) {
    // Supprimer les fichiers uploadés
    $dir = UPLOAD_BASE . "module_$id/";
    if (is_dir($dir)) {
        array_map('unlink', glob("$dir*.*"));
        rmdir($dir);
    }
    $stmt = $db->prepare("DELETE FROM modules WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// ======================== NOTES ========================

function addNoteCours($db, $module_id, $contenu, $titre = '') {
    $stmt = $db->prepare("INSERT INTO notes_cours (module_id, titre, contenu) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $module_id, $titre, $contenu);
    $stmt->execute();
    return $db->insert_id;
}

function updateNoteCours($db, $id, $titre, $contenu) {
    $stmt = $db->prepare("UPDATE notes_cours SET titre=?, contenu=? WHERE id=?");
    $stmt->bind_param("ssi", $titre, $contenu, $id);
    $stmt->execute();
}

function deleteNoteCours($db, $id) {
    $stmt = $db->prepare("DELETE FROM notes_cours WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

function getNotesCoursByModule($db, $module_id) {
    $stmt = $db->prepare("SELECT * FROM notes_cours WHERE module_id=? ORDER BY date_creation DESC");
    $stmt->bind_param("i", $module_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getNoteById($db, $id) {
    $stmt = $db->prepare("SELECT * FROM notes_cours WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// ======================== DOCUMENTS ========================

function addDocument($db, $module_id, $nom_fichier, $contenu_texte, $type_document, $chemin = '') {
    $stmt = $db->prepare("INSERT INTO documents_importes (module_id, nom_fichier, contenu_texte, type_document, chemin_fichier) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $module_id, $nom_fichier, $contenu_texte, $type_document, $chemin);
    $stmt->execute();
    return $db->insert_id;
}

function getDocumentsByModule($db, $module_id) {
    $stmt = $db->prepare("SELECT * FROM documents_importes WHERE module_id=? ORDER BY id DESC");
    $stmt->bind_param("i", $module_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function deleteDocument($db, $id) {
    $stmt = $db->prepare("SELECT chemin_fichier FROM documents_importes WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row && $row['chemin_fichier'] && file_exists($row['chemin_fichier'])) {
        unlink($row['chemin_fichier']);
    }
    $stmt = $db->prepare("DELETE FROM documents_importes WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// ======================== EXERCICES ========================

function addExercice($db, $module_id, $enonce, $correction = '', $titre = '') {
    $stmt = $db->prepare("INSERT INTO exercices (module_id, titre, enonce, correction) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $module_id, $titre, $enonce, $correction);
    $stmt->execute();
    return $db->insert_id;
}

function updateExercice($db, $id, $titre, $enonce, $correction) {
    $stmt = $db->prepare("UPDATE exercices SET titre=?, enonce=?, correction=? WHERE id=?");
    $stmt->bind_param("sssi", $titre, $enonce, $correction, $id);
    $stmt->execute();
}

function deleteExercice($db, $id) {
    $stmt = $db->prepare("DELETE FROM exercices WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

function getExercicesByModule($db, $module_id) {
    $stmt = $db->prepare("SELECT * FROM exercices WHERE module_id=? ORDER BY id DESC");
    $stmt->bind_param("i", $module_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getExerciceById($db, $id) {
    $stmt = $db->prepare("SELECT * FROM exercices WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// ======================== DEVOIRS ========================

function addDevoir($db, $module_id, $sujet, $note_obtenue = null, $correction = '', $titre = '') {
    $stmt = $db->prepare("INSERT INTO devoirs (module_id, titre, sujet, note_obtenue, correction) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issds", $module_id, $titre, $sujet, $note_obtenue, $correction);
    $stmt->execute();
    return $db->insert_id;
}

function updateDevoir($db, $id, $titre, $sujet, $note_obtenue, $correction) {
    $stmt = $db->prepare("UPDATE devoirs SET titre=?, sujet=?, note_obtenue=?, correction=? WHERE id=?");
    $stmt->bind_param("ssdsi", $titre, $sujet, $note_obtenue, $correction, $id);
    $stmt->execute();
}

function deleteDevoir($db, $id) {
    $stmt = $db->prepare("DELETE FROM devoirs WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

function getDevoirsByModule($db, $module_id) {
    $stmt = $db->prepare("SELECT * FROM devoirs WHERE module_id=? ORDER BY id DESC");
    $stmt->bind_param("i", $module_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getDevoirById($db, $id) {
    $stmt = $db->prepare("SELECT * FROM devoirs WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// ======================== EXAMENS ========================

function addExamen($db, $module_id, $sujet, $note_obtenue = null, $correction = '', $titre = '') {
    $stmt = $db->prepare("INSERT INTO examens (module_id, titre, sujet, note_obtenue, correction) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issds", $module_id, $titre, $sujet, $note_obtenue, $correction);
    $stmt->execute();
    return $db->insert_id;
}

function updateExamen($db, $id, $titre, $sujet, $note_obtenue, $correction) {
    $stmt = $db->prepare("UPDATE examens SET titre=?, sujet=?, note_obtenue=?, correction=? WHERE id=?");
    $stmt->bind_param("ssdsi", $titre, $sujet, $note_obtenue, $correction, $id);
    $stmt->execute();
}

function deleteExamen($db, $id) {
    $stmt = $db->prepare("DELETE FROM examens WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

function getExamensByModule($db, $module_id) {
    $stmt = $db->prepare("SELECT * FROM examens WHERE module_id=? ORDER BY id DESC");
    $stmt->bind_param("i", $module_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getExamenById($db, $id) {
    $stmt = $db->prepare("SELECT * FROM examens WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// ======================== STATS ========================

function getMoyenneModule($db, $module_id) {
    $notes = [];
    $stmt = $db->prepare("SELECT note_obtenue FROM devoirs WHERE module_id=? AND note_obtenue IS NOT NULL");
    $stmt->bind_param("i", $module_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as $r) $notes[] = $r['note_obtenue'];

    $stmt = $db->prepare("SELECT note_obtenue FROM examens WHERE module_id=? AND note_obtenue IS NOT NULL");
    $stmt->bind_param("i", $module_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as $r) $notes[] = $r['note_obtenue'];

    return count($notes) > 0 ? array_sum($notes) / count($notes) : null;
}

// ======================== FICHIERS ========================

function extractTextFromFile($filepath, $mime_type) {
    $content = '';
    if (in_array($mime_type, ['text/plain', 'text/markdown', 'text/x-markdown'])) {
        $content = file_get_contents($filepath);
    } elseif ($mime_type === 'application/pdf') {
        $output = [];
        exec("pdftotext -q \"$filepath\" -", $output, $rv);
        if ($rv === 0) $content = implode("\n", $output);
        else $content = "[Extraction PDF impossible. Installez pdftotext (poppler-utils).]";
    } elseif (strpos($mime_type, 'wordprocessingml') !== false) {
        // Tentative de lecture ZIP (docx = zip)
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($filepath) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xml) {
                    $xml = preg_replace('/<w:br[^>]*>/', "\n", $xml);
                    $xml = preg_replace('/<\/w:p>/', "\n", $xml);
                    $content = strip_tags($xml);
                }
            }
        }
        if (empty($content)) $content = "[Fichier DOCX importé — extraction basique. Pour meilleure extraction, convertissez en .txt ou .pdf]";
    }
    return $content ?: "[Contenu non extractible]";
}

function getFileType($mime_type, $ext = '') {
    $types = [
        'application/pdf' => 'PDF',
        'text/plain' => 'TXT',
        'text/markdown' => 'MD',
        'text/x-markdown' => 'MD',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'DOCX',
    ];
    if (isset($types[$mime_type])) return $types[$mime_type];
    return strtoupper($ext) ?: 'AUTRE';
}

// ======================== HELPERS ========================

function formatDate($date) {
    return date('d/m/Y à H:i', strtotime($date));
}

function noteColor($note) {
    if ($note === null) return '#aaa';
    if ($note >= 14) return '#22c55e';
    if ($note >= 10) return '#f59e0b';
    return '#ef4444';
}

function noteLabel($note) {
    if ($note === null) return 'Non noté';
    if ($note >= 16) return 'Excellent';
    if ($note >= 14) return 'Bien';
    if ($note >= 12) return 'Assez bien';
    if ($note >= 10) return 'Passable';
    return 'Insuffisant';
}
?>
