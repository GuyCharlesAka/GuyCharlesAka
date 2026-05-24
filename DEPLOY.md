# Déploiement sur OVH via FileZilla

## 1. Prérequis

- Hébergement OVH mutualisé (Pro ou Perso avec PHP 8.0+)
- FileZilla installé sur votre machine
- Vos clés API : OpenAI, Google AI Studio, Anthropic

---

## 2. Configurer les clés API

Ouvrez `config.php` et remplacez les valeurs :

```php
define('OPENAI_API_KEY',    'sk-VOTRE_CLE_OPENAI');
define('GOOGLE_AI_API_KEY', 'AIza-VOTRE_CLE_GOOGLE');
define('ANTHROPIC_API_KEY', 'sk-ant-VOTRE_CLE_CLAUDE');
```

### Où obtenir les clés :
| API | URL |
|-----|-----|
| OpenAI (DALL·E 3) | https://platform.openai.com/api-keys |
| Google (Imagen 3) | https://aistudio.google.com/app/apikey |
| Anthropic (Claude) | https://console.anthropic.com/ |

---

## 3. Connexion FileZilla → OVH

1. Ouvrez FileZilla
2. Cliquez **Fichier → Gestionnaire de sites → Nouveau site**
3. Remplissez :
   - **Hôte** : `ftp.cluster0XX.hosting.ovh.net` *(vérifiez dans votre espace OVH)*
   - **Port** : `21` (FTP) ou `22` (SFTP — recommandé)
   - **Protocole** : SFTP (plus sécurisé)
   - **Authentification** : Normale
   - **Identifiant** : votre login FTP OVH
   - **Mot de passe** : votre mot de passe FTP OVH

> 💡 Trouvez vos identifiants FTP dans **Espace Client OVH → Hébergements → votre hébergement → FTP-SSH**

4. Cliquez **Connexion**

---

## 4. Transférer les fichiers

Dans FileZilla, votre panneau **droit** montre le serveur. Naviguez vers :
```
/www/
```
*(ou `/public_html/` selon la configuration OVH)*

Sélectionnez **TOUS** ces fichiers/dossiers depuis le panneau gauche :
```
├── index.html
├── api.php
├── download.php
├── config.php        ← ⚠️ Contient vos clés API
├── .htaccess
├── css/
│   └── style.css
└── js/
    └── app.js
```

Glissez-déposez dans `/www/` sur le serveur.

> ⚠️ **IMPORTANT** : Ne partagez jamais `config.php` publiquement.
> Le `.htaccess` fourni bloque l'accès direct à ce fichier.

---

## 5. Vérifier la version PHP

Dans **Espace Client OVH** :
1. Hébergements → votre hébergement
2. **Informations générales → Version PHP**
3. Sélectionnez **PHP 8.1** ou **8.2** (minimum 8.0)

---

## 6. Activer SSL (HTTPS) — Recommandé

1. Espace Client OVH → Hébergements → **Certificats SSL**
2. Cliquez **Commander un certificat SSL** (Let's Encrypt = gratuit)
3. Une fois activé, décommentez dans `.htaccess` :
   ```apache
   RewriteEngine On
   RewriteCond %{HTTPS} off
   RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```

---

## 7. Tester le déploiement

1. Ouvrez votre navigateur sur `https://votre-domaine.com`
2. Vérifiez que la page s'affiche correctement
3. Testez une génération avec OpenAI d'abord (le plus stable)

### En cas d'erreur :
- **Erreur 500** → Vérifiez les droits PHP et la version PHP (minimum 8.0)
- **Erreur API** → Vérifiez vos clés dans `config.php`
- **Erreur cURL** → Activez l'extension cURL PHP dans l'espace OVH
- **Page blanche** → Activez les erreurs PHP temporairement en ajoutant en haut de `api.php` :
  ```php
  ini_set('display_errors', 1);
  error_reporting(E_ALL);
  ```

---

## 8. Activer cURL (si nécessaire)

Dans **Espace Client OVH** → Hébergements → **Configuration PHP** :
- Vérifiez que `curl` est coché dans les extensions

---

## 9. Structure des fichiers sur le serveur

```
/www/
├── .htaccess           ← Sécurité Apache
├── index.html          ← Interface principale
├── api.php             ← Backend de génération
├── download.php        ← Proxy de téléchargement
├── config.php          ← 🔒 Clés API (accès bloqué)
├── css/
│   └── style.css
└── js/
    └── app.js
```

---

## 10. Coûts estimés des API

| API | Modèle | Prix indicatif |
|-----|--------|---------------|
| OpenAI | DALL·E 3 HD 1024x1024 | ~$0.08 / image |
| OpenAI | DALL·E 3 HD 1792x1024 | ~$0.12 / image |
| Google | Imagen 3 | ~$0.03 / image |
| Anthropic | Claude (prompt seulement) | ~$0.001 / appel |

> Créez des **limites de dépenses** dans les dashboards API pour éviter les surprises.
