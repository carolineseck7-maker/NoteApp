<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'app_cours');

define('AI_PROVIDER', 'gemini');
define('GEMINI_API_KEY', 'AIzaSyChvw76dW2Hz5aOrIjf42N1HcNCE3os8sk');
define('GEMINI_URL', 'https://generativelanguage.googlapis.com/v1beta/models/gemini-2.0-flash:generateContent');

define('UPLOAD_BASE', dirname(__DIR__) . '/uploads/');
if (!file_exists(UPLOAD_BASE)) {
    mkdir(UPLOAD_BASE, 0777, true);
}
?>