# Mahta Shop

## Architecture

- The repository root is the React 19 + Vite storefront.
- `backend/` is the Laravel 13 JSON API and owns the PostgreSQL connection.
- The React app calls `/api`; Vite proxies that path to the Laravel server in development. Database credentials stay in `backend/.env` and are never bundled into the browser.
- The original root Laravel application files are not used by the React development server.

## Local development

Install and start the React app from the repository root:

```bash
npm install
npm run dev
```

In another terminal, start the Laravel API:

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve --host 127.0.0.1 --port 8001
```

Configure the backend database with `DB_CONNECTION=pgsql` and `DB_URL` in `backend/.env` to use Neon. Keep that file private; it is ignored by Git. SQLite remains the backend's default for a fresh local setup.

Open the React storefront at `http://127.0.0.1:5173`. Check the API at `http://127.0.0.1:8001/api/storefront`.

## Administration

The React admin panel is available at `http://127.0.0.1:5173/login`. It uses Laravel's database-backed session and CSRF protection; only users marked as administrators can sign in.

Set `ADMIN_NAME`, `ADMIN_EMAIL`, and an `ADMIN_PASSWORD` of at least 12 characters in the private `backend/.env`, then create the admin account after migrating:

```bash
cd backend
php artisan db:seed --class=AdminUserSeeder
```

The password is stored as a hash in the users table. Do not put `ADMIN_PASSWORD` in Vercel or commit it.

## Tests and build

```bash
npm run build
cd backend
php artisan test
```

The backend tests use in-memory SQLite and do not write to Neon.

## Deployment

The React storefront and the Laravel API in `backend/` deploy together as one Vercel Container service. The root `Dockerfile.vercel` builds the React app into `dist/` and packages the Laravel API with FrankenPHP. `Caddyfile` serves the React app for browser routes and sends `/api/*` to Laravel.

From the repository root, run `vercel link` and choose the new-project option when prompted. The project must use the **Container** framework preset; set it with:

```bash
vercel project update --framework container --yes
```

Set these Production environment variables in the Vercel project settings:

- `APP_KEY` — generate a stable key with `cd backend && php artisan key:generate --show`.
- `APP_NAME=Mahta Shop` — the backend application label. Update this value if it is already set differently in Vercel.
- `DB_CONNECTION=pgsql` — the Laravel driver name; never put the connection URL in this variable.
- `DB_URL` — a newly rotated PostgreSQL connection URL. Do not reuse a database password that has been exposed in chat or source control.
- `APP_URL` — the deployed site URL.

The container uses a PostgreSQL-backed Laravel session store and secure session cookies. The frontend calls the API at the same origin (`/api`), so no Vite API URL or cross-origin setting is needed. Keep secrets in Vercel's Environment Variables settings; never put them in `vercel.json`, Docker images, or Git.

After setting the variables, apply database migrations and create the administrator once from a trusted machine whose private `backend/.env` points to the intended database and contains `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD`:

```bash
cd backend
php artisan migrate --force
php artisan db:seed --class=AdminUserSeeder --force
```

Do not run database migrations at container startup; the Neon schema is managed separately. Then deploy from the repository root with `vercel deploy --prod`. The container filesystem is ephemeral, so persistent uploads must use external object storage.
