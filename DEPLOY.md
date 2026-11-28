# Deploying Kronos Obra to Laravel Cloud

The app is ready for [Laravel Cloud](https://cloud.laravel.com). You create the account and click through the steps below; there is nothing to install locally.

Cloud's screens change from time to time. If a label below doesn't match exactly, look for the closest equivalent.

## 1. Create the application

1. Sign in to Laravel Cloud and create an **organization** if asked.
2. **New application** → connect GitHub → choose the private repo **kronus-dev/kronus-app-design**, branch **main**.
3. Region: pick one in Europe (e.g. Frankfurt) — the users are in Portugal.
4. PHP **8.4** (8.2+ works), Node **22** (20+ works).

## 2. Add a database

In the environment's infrastructure canvas, add a **database** (Laravel MySQL or Serverless Postgres — both work) and attach it to the environment. Cloud fills in the `DB_*` settings itself.

## 3. Add a bucket for photos

1. Add an **object storage bucket**, visibility **Public** (photos are shown with plain links).
2. When attaching it, set the **disk name** to `photos`. Do **not** make it the default disk.

## 4. Environment variables

Add these in the environment's settings (keep whatever Cloud already set, such as `APP_KEY`, `DB_*`, `AWS_*`):

```
APP_NAME=Kronos
APP_ENV=production
APP_DEBUG=false
APP_LOCALE=pt_PT
APP_TIMEZONE=Europe/Lisbon

KRONOS_PHOTOS_DISK=photos
KRONOS_DEV_TOOLS=true
KRONOS_USER_NAME="Aníbal Lourenço"
KRONOS_USER_ROLE=Encarregado

SESSION_DRIVER=database
CACHE_STORE=database
```

`KRONOS_DEV_TOOLS=true` keeps the demo helpers on: the "Versão de teste: qualquer número serve." hint on the splash and the button that advances an order's status. Set it to `false` for a real rollout.

## 5. Build and deploy commands

Check the defaults include:

- **Build:** `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build`
- **Deploy:** `php artisan migrate --force`

Turn on the **scheduler** (it prunes abandoned draft orders daily).

## 6. Deploy, then load the demo data

1. Click **Deploy** and wait for it to finish.
2. Open the environment's **Commands** tab and run once:

   ```
   php artisan kronos:demo --force
   ```

   This creates the 3 demo sites and 6 demo orders, dated from today. Run it again any time to reset the demo (it deletes every site, order and photo, including ones people added).

3. Open the environment's URL (`https://….laravel.cloud`). You should land on the Kronos splash. Any 9-digit number signs in.

That URL is the link to share. You can add your own domain later under the environment's **Domains**.

## Notes

- Everyone who opens the link shares the same data and acts as the same simulated foreman (Aníbal Lourenço). There is no real login yet.
- The Laravel starter kit's account pages (`/register`, `/login`, `/dashboard`, settings) are switched off in production.
- Keep the app on a single instance: uploads are held on the server between choosing a photo and saving the material.
- Pushing to `main` redeploys automatically (if auto-deploy is on).
