# Mon App Cours v2.0

Application de prise de notes avec IA intégrée, tournant sur WAMP (Apache + MySQL + PHP).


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
