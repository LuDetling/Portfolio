# Portfolio

Portfolio de Lucas Detling — front **Vue 3** (Vite, Pinia, Tailwind/DaisyUI) et API **Symfony 7** (JWT, Doctrine, Cloudinary).

```
api/       API Symfony (projets, tags, contact, authentification JWT)
frontend/  Application Vue
```

## Lancer en local

```bash
git clone https://github.com/LuDetling/Portfolio.git
```

### API (`api/`)

```bash
cd api
composer install
```

Créer `api/.env.local` (non versionné) avec au minimum :

```dotenv
APP_ENV=dev
APP_SECRET=une_chaine_aleatoire          # ex : php -r "echo bin2hex(random_bytes(16));"
DATABASE_URL="mysql://db_user:db_password@127.0.0.1:3306/db_name?serverVersion=8.0.32&charset=utf8mb4"
MAILER_DSN=smtp://ADRESSE_GMAIL:MOT_DE_PASSE_APPLICATION@smtp.gmail.com:587   # "@" de l adresse encodé en %40
CONTACT_EMAIL=adresse qui envoie et reçoit les messages du formulaire
CLOUDINARY_URL=cloudinary://<api_key>:<api_secret>@<cloud_name>
```

Générer les clés JWT, créer la base et charger les données :

```bash
php bin/console lexik:jwt:generate-keypair
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
symfony server:start
```

### Front (`frontend/`)

```bash
cd frontend
npm install
npm run dev
```

L'URL de l'API se règle dans `frontend/.env` (`VITE_API_URL`, `VITE_IMAGE_URL`).

## Administration

L'espace `/admin` et toutes les routes d'écriture de l'API (`POST`/`PUT`/`DELETE` sur `/api/project*`, `/api/tags*`, `/api/register`) exigent un utilisateur ayant le rôle `ROLE_ADMIN`.

Pour donner ce rôle à un utilisateur existant :

```bash
php bin/console dbal:run-sql "UPDATE \"user\" SET roles = '[\"ROLE_ADMIN\"]' WHERE username = 'mon_login'"
```

(en MySQL, remplacer `\"user\"` par `` `user` ``)

## Déploiement

Variables d'environnement à définir côté hébergeur pour l'API : `APP_ENV=prod`, `APP_SECRET`, `DATABASE_URL`, `MAILER_DSN`, `CONTACT_EMAIL`, `CLOUDINARY_URL`, `CORS_ALLOW_ORIGIN`, ainsi que les clés JWT (`JWT_SECRET_KEY`, `JWT_PUBLIC_KEY`, `JWT_PASSPHRASE`).

Les images des projets sont stockées sur Cloudinary (le disque des hébergeurs type Koyeb/Render est effacé à chaque déploiement).
