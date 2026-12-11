# Deploying BarengKampus

The assignment requires the project to be hosted. Any host works if it provides:

- PHP 8.3 or newer with the `pdo_mysql`, `mbstring`, `fileinfo`, `gd` extensions
- MySQL 8
- HTTPS
- A cron entry (or scheduler) that runs every minute

## Option A: PHP host or VPS

1. Create a MySQL database and user.
2. Upload the code (git clone or zip). Point the web root to `public/`.
3. Install and build:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```
4. Create `.env` from `.env.example` and set:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain
   DB_HOST=... DB_DATABASE=... DB_USERNAME=... DB_PASSWORD=...
   MAIL_MAILER=smtp   # or keep log and use the pre-verified demo accounts
   ```
5. Run:
   ```bash
   php artisan key:generate --force
   php artisan migrate --force
   php artisan db:seed --force          # demo data, safe to rerun
   php artisan config:cache route:cache view:cache
   ```
6. Add the scheduler to cron:
   ```
   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
   ```
   Check with `php artisan schedule:list`. It should list `rides:generate` daily at 00:10.

## Option B: Vercel

Vercel has no MySQL, so use an external MySQL 8 database (for example Aiven's free plan). Uploaded documents are stored in MySQL, so no disk is needed.

1. Create the MySQL database. If it requires TLS with a private CA (Aiven does), save the CA as `storage/ca.pem` and set `MYSQL_ATTR_SSL_CA=/var/task/user/storage/ca.pem`.
2. From your machine, with `.env` pointing at that database, run `php artisan migrate --force --seed`.
3. Set the environment variables in Vercel (`vercel env add`): `APP_KEY`, `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `CRON_SECRET`, and the `CAMPUS_*` values. `vercel.json` already sets the serverless paths, logging, session and cache drivers.
4. Deploy: `vercel --prod`.
5. Vercel Cron calls `/api/cron.php` daily at 17:10 UTC (00:10 WIB) to post recurring rides. It checks `CRON_SECRET`.

Limit: Vercel rejects request bodies over 4.5 MB, so each document upload is capped at 1.2 MB.

## Verify

- Open the site over HTTPS and log in with each demo account.
- Passenger: search, request a seat. Driver: accept. Both: check the WhatsApp button.
- Admin: open `/admin`, approve the pending driver and vehicle.
- Check one page on a phone.

## Email verification

Registration sends a verification email. If BINUS mail filters messages from the host, new users cannot verify. The three demo accounts are pre-verified, so the presentation still works. For real users, use a transactional mail provider (Mailgun, Postmark, Resend, Brevo) in `MAIL_*`.
