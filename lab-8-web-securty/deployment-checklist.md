# Production deployment checklist

Use placeholders only. Real secrets live in the server's environment / secret manager, never in Git.

## Configuration (`.env` on the server)
- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false` (never true in production — it exposes stack traces and config)
- [ ] `APP_KEY` generated once on the server (`php artisan key:generate --show`), stored in the secret manager
- [ ] `APP_URL=https://events.example.edu`
- [ ] `APP_TRUSTED_HOSTS=events.example.edu`
- [ ] `LOG_LEVEL=info` (not `debug`); `LOG_CHANNEL=daily` or a central log service
- [ ] `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`
- [ ] `SANCTUM_STATEFUL_DOMAINS=events.example.edu`

## HTTPS and proxy
- [ ] TLS certificate installed; HTTP redirects to HTTPS
- [ ] If behind a load balancer: configure `$middleware->trustProxies(at: ['10.0.0.0/8'])` with the real proxy range (not `*`)
- [ ] HSTS header present (added by `SecurityHeaders` on HTTPS requests)
- [ ] Check headers: `curl -sI https://events.example.edu | grep -iE 'strict|content-security|x-frame'`

## Database (MySQL 8.4)
- [ ] Dedicated app user with only `SELECT, INSERT, UPDATE, DELETE` on `campus_events.*`
- [ ] Separate migration user (adds `CREATE, ALTER, DROP, INDEX, REFERENCES`) used only during deploy
- [ ] MySQL not reachable from the internet (private network / firewall)
- [ ] Automated daily backups, encrypted, kept off-server; **restore tested** at least once per term

## Release steps
```bash
php artisan down --retry=60
git fetch --tags && git checkout vX.Y.Z
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force          # take a DB backup first
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan up
```
- [ ] `composer audit` and `npm audit` clean (or justified in SECURITY-REVIEW.md)
- [ ] `php artisan test` passed in CI for this tag
- [ ] Smoke test: home page, login, register for an event, organizer edit

## Rollback
1. `php artisan down`
2. `git checkout <previous tag>` then `composer install --no-dev --optimize-autoloader && npm ci && npm run build`
3. If the release ran migrations: `php artisan migrate:rollback --step=<n>` **or** restore the pre-deploy backup if the migration was destructive
4. `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. `php artisan up`, re-run the smoke test, record the incident with the correlation IDs from the logs

## Logging and monitoring
- [ ] Logs contain IDs + correlation ID only (no passwords, tokens, session IDs, request bodies)
- [ ] Log files not web-accessible; rotated (`daily`, 14 days)
- [ ] Alert on spikes of 5xx and `auth.throttled`
