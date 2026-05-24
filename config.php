<?php
// =============================================================
//  AI Image Generator — Configuration
//  Remplissez vos clés API ci-dessous avant de mettre en ligne
// =============================================================

// --- OpenAI (DALL-E 3) ---
// Obtenez votre clé sur : https://platform.openai.com/api-keys
define('OPENAI_API_KEY', 'sk-VOTRE_CLE_OPENAI_ICI');

// --- Google AI (Imagen 3) ---
// Obtenez votre clé sur : https://aistudio.google.com/app/apikey
define('GOOGLE_AI_API_KEY', 'AIza-VOTRE_CLE_GOOGLE_ICI');

// --- Anthropic (Claude — amélioration de prompt) ---
// Obtenez votre clé sur : https://console.anthropic.com/
define('ANTHROPIC_API_KEY', 'sk-ant-VOTRE_CLE_CLAUDE_ICI');

// --- Paramètres généraux ---
define('MAX_HISTORY_SERVER', 20);  // Nombre max d'images sauvegardées
define('SAVE_IMAGES_LOCALLY', false); // true = sauvegarde images sur serveur
define('IMAGES_DIR', __DIR__ . '/generated/');
define('RATE_LIMIT_PER_MINUTE', 10); // Requêtes max par minute par IP
define('APP_VERSION', '1.0.0');
