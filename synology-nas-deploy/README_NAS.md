# Synology NAS Quick Deployment Package

This folder contains all production configuration files and pull-deployment scripts needed to host, rebuild, and auto-update the Fishing Logbook application on Synology NAS (`tapedeck`) using **DSM 7.2+ Container Manager**, **DSM Reverse Proxy**, and **DSM Task Scheduler**.

---

## Folder Contents

| File | Description |
|---|---|
| `docker-compose.yml` | Synology Container Manager Docker Compose configuration (`nginx:1.30.7-alpine` on `127.0.0.1:8085`, PHP 8.3.37-FPM `app` + `worker` + `scheduler`, MySQL 8.0) |
| `Dockerfile.nas` | Custom PHP 8.3.37-FPM Alpine container with GD, PDO, ZIP, Composer, `mariadb-client`/`mariadb-connector-c`, and hardened PHP security ini |
| `Dockerfile` | Copy of `Dockerfile.nas` for compatibility |
| `nginx.conf` | Web server configuration with HTTPS header forwarding |
| `.env.nas` | Production environment configuration template (placeholders only) |
| `update_nas.sh` | Main deploy script (defaults to `origin/production`, handles infra rebuilds/Nginx reload, Composer, pre-migration backup, migrations, caches, and `www-data` permissions) |
| `poll_nas_deploy.sh` | Idempotent DSM Task Scheduler polling wrapper (locking, silent no-op checks, rotating timestamped logs) |
| `SYNOLOGY_NAS_DEPLOYMENT.md` | Full deployment, DSM Task Scheduler setup, rollback, and security decommission guide |
| `README_NAS.md` | Quick instructions |

---

## 3-Step Quick Rebuild on Synology NAS

1. **Copy/Upload Files to NAS**:
   Copy all files from this `synology-nas-deploy/` folder (along with your application code folders: `app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, `storage`, `vendor`) into `/volume1/docker/fishinglog/`.

2. **Set `.env` File**:
   Rename `.env.nas` to `.env` inside `/volume1/docker/fishinglog/` and populate your production `APP_KEY` and `DB_PASSWORD`.

3. **Deploy via Container Manager**:
   - Open Synology **Container Manager > Project**.
   - Create/Rebuild project using `/volume1/docker/fishinglog`.
   - Open Container Terminal (`/bin/sh`) and run:
     ```bash
     composer install --no-dev --optimize-autoloader --no-interaction
     php artisan key:generate --force
     php artisan migrate --force
     php artisan storage:link
     php artisan config:clear
     chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
     find /var/www/html/storage /var/www/html/bootstrap/cache -type d -exec chmod 775 {} +
     find /var/www/html/storage /var/www/html/bootstrap/cache -type f -exec chmod 664 {} +
     ```

---

## Automated Pull Deployment (Zero Inbound SSH)

Instead of inbound SSH from GitHub Actions, CI tests `master` and fast-forwards `origin/production`, while Synology **DSM Task Scheduler** polls every 2–5 minutes:

```bash
/bin/bash /volume1/docker/fishinglog/synology-nas-deploy/poll_nas_deploy.sh
```

- Logs: `/volume1/docker/fishinglog/storage/logs/nas-deploy.log` (auto-rotates at 5 MiB, keeps 3 archives)
- Manual update: `bash /volume1/docker/fishinglog/synology-nas-deploy/update_nas.sh [branch]`
- Full setup, rollback procedure, and post-cutover security decommission checklist: see [`SYNOLOGY_NAS_DEPLOYMENT.md`](./SYNOLOGY_NAS_DEPLOYMENT.md#9-automated-test-gated-pull-deployment-dsm-task-scheduler).
