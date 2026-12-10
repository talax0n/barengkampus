# Deploying BarengKampus

The assignment requires the project to be hosted. Any host works if it provides:

- PHP 8.3 or newer with the `pdo_mysql`, `mbstring`, `fileinfo`, `gd` extensions
- MySQL 8
- HTTPS
- A cron entry (or scheduler) that runs every minute
- Persistent disk for `storage/app/private` (uploaded documents)

## Steps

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

## Verify

- Open the site over HTTPS and log in with each demo account.
- Passenger: search, request a seat. Driver: accept. Both: check the WhatsApp button.
- Admin: open `/admin`, approve the pending driver and vehicle.
- Check one page on a phone.

## Email verification

Registration sends a verification email. If BINUS mail filters messages from the host, new users cannot verify. The three demo accounts are pre-verified, so the presentation still works. For real users, use a transactional mail provider (Mailgun, Postmark, Resend, Brevo) in `MAIL_*`.
