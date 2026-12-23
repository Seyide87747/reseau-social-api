# API du réseau social

API REST (Laravel, Sanctum, MySQL) utilisée par l'application Flutter du projet.

## Installation

Prérequis : PHP, Composer et XAMPP (MySQL démarré).

```bash
git clone https://github.com/Seyide87747/reseau-social-api.git
cd reseau-social-api
composer install
copy .env.example .env
php artisan key:generate
```

Crée une base MySQL vide (phpMyAdmin), puis renseigne `DB_DATABASE` dans `.env`.
Vérifie aussi que `.env` contient `APP_LOCALE=fr` et `APP_FALLBACK_LOCALE=fr`.

```bash
php artisan migrate
php artisan serve
```

L'API répond sur `http://localhost:8000/api`.
Depuis un émulateur Android, l'adresse est `http://10.0.2.2:8000/api`.

Ne jamais commiter le fichier `.env`.

## Authentification

Toutes les routes, sauf `register` et `login`, demandent l'en-tête :

```
Authorization: Bearer <token>
Accept: application/json
```

Le token est renvoyé par `register` et `login`.

## Format des réponses

- Champs en camelCase, identifiants sous forme de chaînes, `createdAt` en millisecondes.
- Un objet ou une liste est enveloppé dans `data`. Les listes paginées ajoutent `links` et `meta`.
- `register`, `login`, `GET /me` et `PUT /me` renvoient l'objet à plat.
- Erreurs : `{ "message": "..." }` avec le code 401, 403, 404 ou 422. Pour un 422, un champ `errors` détaille chaque champ.
- Les messages sont en français.

## Routes

| Route | Rôle |
| --- | --- |
| `POST /api/register` | Inscription : `username`, `email`, `password` |
| `POST /api/login` | Connexion : `email`, `password` |
| `POST /api/logout` | Déconnexion |
| `GET /api/me` | Utilisateur connecté |
| `PUT /api/me` | Modifier `username`, `bio`, `photoUrl` |
| `GET /api/users/{id}` | Profil et compteurs |
| `GET /api/users/{id}/posts` | Publications d'un utilisateur (20 par page) |
| `GET /api/users/search?q=` | Recherche d'utilisateurs |
| `GET /api/posts?page=1` | Fil d'actualité (20 par page) |
| `POST /api/posts` | Créer : `text`, `imageUrl` facultatif |
| `GET /api/posts/{id}` | Détail |
| `DELETE /api/posts/{id}` | Supprimer (auteur seulement) |
| `POST /api/posts/{id}/like` | Liker |
| `DELETE /api/posts/{id}/like` | Retirer son like |
| `GET /api/posts/{id}/comments` | Commentaires (30 par page) |
| `POST /api/posts/{id}/comments` | Commenter : `text` |
| `DELETE /api/comments/{id}` | Supprimer (auteur seulement) |
| `POST /api/users/{id}/follow` | S'abonner |
| `DELETE /api/users/{id}/follow` | Se désabonner |
| `GET /api/users/{id}/followers` | Abonnés (50 par page) |
| `GET /api/users/{id}/following` | Abonnements (50 par page) |
| `GET /api/conversations` | Une entrée par interlocuteur |
| `GET /api/messages/{userId}` | 100 derniers messages |
| `POST /api/messages/{userId}` | Envoyer : `text` |
| `GET /api/notifications` | Notifications (30 par page) |
| `POST /api/notifications/{id}/read` | Marquer comme lue |
| `POST /api/uploads` | Upload d'image (`image` jpg/jpeg/png/webp, 4 Mo max) |
| `GET /api/images/{filename}` | Servir une image uploadée (compatible CORS) |

Les notifications (`like`, `comment`, `follow`, `message`) sont créées automatiquement.

## Tests et déploiement

```bash
php artisan storage:link
php artisan test
```

Voir [DEPLOYMENT.md](DEPLOYMENT.md) pour la mise en production (`APP_URL`, `CORS_ALLOWED_ORIGINS`, HTTPS, caches Laravel).

## Exemple

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"loic@exemple.com","password":"motdepasse123"}'
```

## Workflow Git

- `main` : version stable. `develop` : intégration.
- Une tâche = une branche `feature/<nom>`, créée depuis `develop`.
- Pull request toujours vers `develop`, squash and merge.
- Messages de commit : `type: description` (`feat`, `fix`, `docs`, `chore`).