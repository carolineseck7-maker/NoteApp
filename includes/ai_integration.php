<?php
require_once 'config.php';
require_once 'functions.php';

function buildModuleContext($db, $module_id) {
    $notes     = getNotesCoursByModule($db, $module_id);
    $documents = getDocumentsByModule($db, $module_id);
    $exercices = getExercicesByModule($db, $module_id);
    $devoirs   = getDevoirsByModule($db, $module_id);
    $examens   = getExamensByModule($db, $module_id);

    $ctx = "";

    foreach ($notes as $n) {
        $titre = $n['titre'] ? "[{$n['titre']}] " : "";
        $ctx .= "NOTE DE COURS : {$titre}\n" . $n['contenu'] . "\n\n";
    }
    foreach ($documents as $d) {
        $ctx .= "DOCUMENT IMPORTÉ ({$d['type_document']}) : {$d['nom_fichier']}\n";
        $ctx .= substr($d['contenu_texte'], 0, 1200) . "\n\n";
    }
    foreach ($exercices as $e) {
        $titre = $e['titre'] ? " — {$e['titre']}" : "";
        $ctx .= "EXERCICE{$titre} :\n{$e['enonce']}\n";
        if ($e['correction']) $ctx .= "Correction : {$e['correction']}\n";
        $ctx .= "\n";
    }
    foreach ($devoirs as $d) {
        $titre = $d['titre'] ? " — {$d['titre']}" : "";
        $note  = $d['note_obtenue'] ? " (Note : {$d['note_obtenue']}/20)" : "";
        $ctx .= "DEVOIR{$titre}{$note} :\n{$d['sujet']}\n";
        if ($d['correction']) $ctx .= "Correction : {$d['correction']}\n";
        $ctx .= "\n";
    }
    foreach ($examens as $e) {
        $titre = $e['titre'] ? " — {$e['titre']}" : "";
        $note  = $e['note_obtenue'] ? " (Note : {$e['note_obtenue']}/20)" : "";
        $ctx .= "EXAMEN{$titre}{$note} :\n{$e['sujet']}\n";
        if ($e['correction']) $ctx .= "Correction : {$e['correction']}\n";
        $ctx .= "\n";
    }

    return [
        'context' => $ctx,
        'has_data' => !empty($notes) || !empty($documents) || !empty($exercices) || !empty($devoirs) || !empty($examens)
    ];
}

function callAI($db, $module_id, $extra_prompt = '', $action = 'devoir') {
    $module = getModuleById($db, $module_id);
    $result = buildModuleContext($db, $module_id);

    $system_prompts = [
        'devoir' => "Tu es un assistant pédagogique expert. À partir des notes et documents fournis, génère un **devoir complet et structuré** comprenant :\n1. Un sujet clair avec plusieurs questions progressives\n2. Une correction détaillée\nSois précis, pédagogue, et adapté au niveau universitaire. Réponds en français.",
        'examen' => "Tu es un assistant pédagogique expert. À partir des notes et documents fournis, génère un **examen complet** comprenant :\n1. Instructions générales\n2. Partie QCM (5 questions)\n3. Questions de cours (3 questions ouvertes)\n4. Exercice d'application\n5. Corrigé détaillé\nRéponds en français.",
        'module_fini' => "Tu es un assistant pédagogique expert. Génère un **rapport de synthèse complet** pour ce module :\n1. Résumé des notions clés (avec exemples)\n2. Points forts et points à approfondir\n3. Conseils de révision personnalisés\n4. Ressources recommandées\nSois structuré, motivant et précis. Réponds en français.",
        'resume' => "Tu es un assistant pédagogique. Génère un **résumé clair et synthétique** des notions abordées dans ce module. Utilise des listes à puces pour les points clés. Réponds en français."
    ];

    $system_prompt = $system_prompts[$action] ?? $system_prompts['devoir'];

    if (!$result['has_data']) {
        // Pas de données locales → Wikipedia
        $wiki = searchWikipedia($module['nom']);
        $user_prompt = "Module : {$module['nom']}\n\nAucune donnée locale disponible.\n\n{$wiki}\n\n{$extra_prompt}";
    } else {
        $user_prompt = "Module : **{$module['nom']}**\n\n=== DONNÉES DU MODULE ===\n\n{$result['context']}";
        if ($extra_prompt) $user_prompt .= "\n=== DEMANDE SPÉCIFIQUE ===\n{$extra_prompt}";
    }

    switch (AI_PROVIDER) {
        case 'ollama':     return callOllama($system_prompt, $user_prompt);
        case 'openrouter': return callOpenRouter($system_prompt, $user_prompt);
        case 'groq':       return callGroq($system_prompt, $user_prompt);
        case 'gemini':    return callGemini($system_prompt, $user_prompt);
        default:           return "❌ Aucun fournisseur IA configuré dans config.php.";
    }
}

function callOllama($system_prompt, $user_prompt) {
    $data = [
        'model'  => AI_MODEL_OLLAMA,
        'prompt' => $user_prompt,
        'system' => $system_prompt,
        'stream' => false
    ];
    $response = httpPost(OLLAMA_URL, $data);
    if ($response === false) return "❌ Ollama inaccessible. Vérifiez qu'il tourne sur http://localhost:11434";
    $json = json_decode($response, true);
    return $json['response'] ?? "❌ Réponse Ollama vide.";
}

function callOpenRouter($system_prompt, $user_prompt) {
    if (AI_API_KEY === 'VOTRE_CLE_API_ICI') return "❌ Clé API OpenRouter non configurée dans config.php.";
    $data = [
        'model'    => AI_MODEL_OPENROUTER,
        'messages' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user',   'content' => $user_prompt]
        ]
    ];
    $headers = ["Authorization: Bearer " . AI_API_KEY, "HTTP-Referer: http://localhost/mon_app_cours/"];
    $response = httpPost(OPENROUTER_URL, $data, $headers);
    if ($response === false) return "❌ Erreur appel OpenRouter.";
    $json = json_decode($response, true);
    return $json['choices'][0]['message']['content'] ?? "❌ Réponse OpenRouter vide.";
}

function callGroq($system_prompt, $user_prompt) {
    if (AI_API_KEY === 'VOTRE_CLE_API_ICI') return "❌ Clé API Groq non configurée dans config.php.\n\nObtenir une clé gratuite sur https://console.groq.com";
    $data = [
        'model'    => AI_MODEL_GROQ,
        'messages' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user',   'content' => $user_prompt]
        ],
        'max_tokens' => 2048
    ];
    $headers = ["Authorization: Bearer " . AI_API_KEY];
    $response = httpPost(GROQ_URL, $data, $headers);
    if ($response === false) return "❌ Erreur appel Groq.";
    $json = json_decode($response, true);
    if (isset($json['error'])) return "❌ Erreur Groq : " . $json['error']['message'];
    return $json['choices'][0]['message']['content'] ?? "❌ Réponse Groq vide.";
}

function callGemini($system_prompt, $user_prompt) {
    $url = GEMINI_URL . '?key=' . GEMINI_API_KEY;
    
    $data = [
        'system_instruction' => [
            'parts' => [['text' => $system_prompt]]
        ],
        'contents' => [
            ['role' => 'user', 'parts' => [['text' => $user_prompt]]]
        ],
        'generationConfig' => [
            'maxOutputTokens' => 2048,
            'temperature' => 0.7
        ]
    ];
    
    $response = httpPost($url, $data);
    if ($response === false) return "❌ Erreur appel Gemini.";
    $json = json_decode($response, true);
    if (isset($json['error'])) return "❌ Erreur Gemini : " . $json['error']['message'];
    return $json['candidates'][0]['content']['parts'][0]['text'] ?? "❌ Réponse Gemini vide.";
}

function httpPost($url, $data, $extra_headers = []) {
    $headers = array_merge(["Content-Type: application/json"], $extra_headers);
    $ctx = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => implode("\r\n", $headers),
            'content'       => json_encode($data),
            'timeout'       => 60,
            'ignore_errors' => true
        ]
    ]);
    return @file_get_contents($url, false, $ctx);
}

function searchWikipedia($query) {
    $url = "https://fr.wikipedia.org/w/api.php?action=query&format=json&prop=extracts&exintro=1&explaintext=1&redirects=1&titles=" . urlencode($query);
    $response = @file_get_contents($url);
    if (!$response) return "Impossible de contacter Wikipedia.";
    $data = json_decode($response, true);
    $pages = $data['query']['pages'] ?? [];
    $page = reset($pages);
    if (isset($page['extract']) && strlen($page['extract']) > 100) {
        return "=== Contenu Wikipedia : {$page['title']} ===\n\n" . substr($page['extract'], 0, 2000);
    }
    // Recherche plein texte
    $url2 = "https://fr.wikipedia.org/w/api.php?action=query&format=json&list=search&srsearch=" . urlencode($query) . "&srlimit=3";
    $r2 = @file_get_contents($url2);
    if ($r2) {
        $d2 = json_decode($r2, true);
        $results = $d2['query']['search'] ?? [];
        if ($results) {
            $out = "=== Résultats Wikipedia pour « $query » ===\n";
            foreach ($results as $r) {
                $out .= "- {$r['title']} : " . strip_tags($r['snippet']) . "\n";
            }
            return $out;
        }
    }
    return "Aucune information Wikipedia trouvée pour « $query ».";
}
?>
