# Mon App Cours v2.0

Application de prise de notes avec IA intégrée, tournant sur WAMP (Apache + MySQL + PHP).

## Installation

1. Copiez le dossier `mon_app_cours/` dans `C:\wamp64\www\`
2. Démarrez WAMP (icône verte dans la barre des tâches)
3. Ouvrez `http://localhost/mon_app_cours/` dans votre navigateur
   — ou double-cliquez sur `Ouvrir_App_Cours.bat`
4. La base de données `app_cours` est créée automatiquement au premier lancement

## Configuration de l'IA (config.php)

Ouvrez `includes/config.php` et choisissez votre fournisseur :

### Option 1 — Groq (gratuit, recommandé)
1. Créez un compte sur https://console.groq.com
2. Générez une clé API (gratuite)
3. Dans `config.php` : `define('AI_PROVIDER', 'groq');`
4. Collez votre clé : `define('AI_API_KEY', 'votre_clé');`

### Option 2 — OpenRouter (gratuit avec certains modèles)
1. Compte sur https://openrouter.ai
2. `define('AI_PROVIDER', 'openrouter');`
3. Collez votre clé API

### Option 3 — Ollama (100% local, aucune clé)
1. Installez Ollama : https://ollama.com
2. Lancez : `ollama run mistral`
3. `define('AI_PROVIDER', 'ollama');`

## Fonctionnalités

- **Modules** : créez un module par matière
- **Notes** : éditeur de texte enrichi (gras, italique, listes…)
- **Documents** : importez PDF, TXT, MD, DOCX
- **Exercices / Devoirs / Examens** : avec corrections et notes
- **Assistant IA** : génération de devoirs, examens, résumés
- **Rapport** : téléchargez un rapport HTML complet par module

## Structure des fichiers

```
mon_app_cours/
├── index.php              Tableau de bord
├── modules.php            Gestion des modules
├── module_detail.php      Détail d'un module (onglets)
├── import.php             Import de documents
├── ai_assistant.php       Assistant IA
├── generate_rapport.php   Génération du rapport
├── css/style.css          Styles
├── js/script.js           JavaScript
├── includes/
│   ├── config.php         Configuration
│   ├── database.php       Connexion MySQL
│   ├── functions.php      Fonctions CRUD
│   ├── ai_integration.php Intégration IA
│   ├── header.php         En-tête commun
│   └── footer.php         Pied de page commun
├── uploads/               Fichiers importés
└── Ouvrir_App_Cours.bat   Raccourci bureau
```
