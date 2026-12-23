# Guide de déploiement — API Réseau social

## 1. Variables d'environnement de production (`.env`)

```env
APP_NAME="Réseau social API"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.votre-domaine.com
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr

DB_CONNECTION=mysql
DB_HOST=<hote-mysql>
DB_PORT=3306
DB_DATABASE=<nom-base>
DB_USERNAME=<utilisateur>
DB_PASSWORD=<mot-de-passe>

# Restreindre aux origines web autorisées (séparées par des virgules)
CORS_ALLOWED_ORIGINS=https://votre-app.com
```

## 2. Commandes d'installation / mise à jour

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 3. Points d'attention

- Servir l'API en **HTTPS** uniquement.
- Les images uploadées via `POST /api/uploads` sont servies par `GET /api/images/{filename}` (compatible CORS pour Flutter web).
- Penser à sauvegarder régulièrement le dossier `storage/app/public/images` (ou migrer vers S3/R2 en production).
- Côté Flutter, mettre à jour `AppConfig.apiBaseUrl` (ou passer `--dart-define=API_BASE_URL=https://api.votre-domaine.com/api`) et définir `useFakeData = false` uniquement pour les builds de production.
- Limitation de débit active : `register`/`login` (`10/min`), `uploads` (`20/min`).
