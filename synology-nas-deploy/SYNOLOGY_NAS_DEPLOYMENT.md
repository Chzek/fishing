# Comprehensive Synology NAS Deployment & Troubleshooting Guide

This guide documents the complete end-to-end production deployment process for hosting the **Fishing Logbook** application on a Synology NAS (`tapedeck`) using **DSM 7.2+ Container Manager**, **File Station**, **DSM Reverse Proxy**, and **DSM Task Scheduler**.

---

## Table of Contents
1. [Prerequisites & Router Setup](#1-prerequisites--router-setup)
2. [Deployment Package Files](#2-deployment-package-files)
3. [Uploading Codebase (ZIP & Extract Method)](#3-uploading-codebase-zip--extract-method)
4. [Container Manager Project Setup](#4-container-manager-project-setup)
5. [Reverse Proxy & SSL Setup](#5-reverse-proxy--ssl-setup)
6. [Initial App Setup & Permission Configuration](#6-initial-app-setup--permission-configuration)
7. [Troubleshooting & Common Fixes](#7-troubleshooting--common-fixes)
8. [Field Laptop Two-Way Synchronization](#8-field-laptop-two-way-synchronization)
9. [Automated Test-Gated Pull Deployment (DSM Task Scheduler)](#9-automated-test-gated-pull-deployment-dsm-task-scheduler)

---

## 1. Prerequisites & Router Setup

1. **Synology DSM 7.2+**: Ensure your Synology NAS is running DSM 7.2 or higher.
2. **Container Manager & Git**: Installed from Synology **Package Center**.
3. **DDNS & SSL Certificate**:
   - Configure Synology DDNS under **Control Panel > External Access > DDNS** (e.g., `fishinglog.chzek-safe.synology.me`).
   - Request a Let's Encrypt SSL certificate under **Control Panel > Security > Certificate**.
4. **Router Port Forwarding**:
   - Log into your router/gateway admin portal (e.g., UniFi Network).
   - Forward external port **443 (TCP)** to your Synology NAS local IP address on internal port **443 (TCP)**.
   - **No inbound SSH port forward is required** — deployments use outbound HTTPS polling from the NAS.

---

## 2. Deployment Package Files

The `synology-nas-deploy/` directory contains all required production configuration files and deployment scripts:

- **`docker-compose.yml`**: Configures `app` (PHP 8.3.37-FPM), `worker` (`queue:work` background worker), `scheduler` (`schedule:work` for nightly automated backups), `webserver` (`nginx:1.30.7-alpine` bound to `127.0.0.1:8085`), and `mysql` (MySQL 8.0).
- **`Dockerfile.nas`** (and `Dockerfile`): Custom Alpine PHP 8.3.37-FPM container with Composer, GD, PDO, ZIP, BCMath, `mariadb-client` + `mariadb-connector-c` (`mysqldump`), and security hardening (`session.upload_progress.enabled=Off`, `zend.exception_ignore_args=On`, `expose_php=Off`).
- **`nginx.conf`**: Hardened Nginx webserver config (front-controller-only PHP execution, static-only `/storage/`, HTTP security headers, `server_tokens off`, and `X-Forwarded-Proto` HTTPS forwarding).
- **`.env.nas`**: Production environment configuration template (placeholders only; never commit real secrets).
- **`update_nas.sh`**: Main NAS deployment script (fetches `origin/production` by default, rebuilds containers or reloads Nginx on infra diffs, runs Composer, pre-migration DB backup, migrations, cache clears, and permission hardening).
- **`poll_nas_deploy.sh`**: Idempotent DSM Task Scheduler polling wrapper with exclusive locking, silent no-op checks, and rotating timestamped logs.

---

## 3. Uploading Codebase (ZIP & Extract Method)

To avoid browser drag-and-drop file loss when uploading folders via File Station (initial bootstrap only; subsequent updates use Git):

1. **On your computer**, select the required application directories:
   - `app/`
   - `bootstrap/`
   - `config/`
   - `database/`
   - `public/`
   - `resources/`
   - `routes/`
   - `storage/`
   - `vendor/` (or run `composer install` inside container)
   - `artisan`

2. Compress these into a single archive: **`project.zip`**.

3. In **File Station**, navigate to `/docker/fishinglog/`.
4. Upload `project.zip` and copy all files from `synology-nas-deploy/` into `/docker/fishinglog/`.
5. Right-click `project.zip` → **Extract** → **Extract to current location**.
6. Rename `.env.nas` to `.env` and set production `APP_KEY` and `DB_PASSWORD`.

---

## 4. Container Manager Project Setup

1. Open Synology **Container Manager**.
2. Go to the **Project** tab and click **Create**.
3. Fill in settings:
   - **Project Name**: `fishinglog`
   - **Path**: `/docker/fishinglog`
   - **Source**: Select *Use existing docker-compose.yml*.
4. Click **Next** → **Done**.
5. Wait for containers (`fishinglog_app`, `fishinglog_worker`, `fishinglog_scheduler`, `fishinglog_web`, `fishinglog_db`) to show status **Healthy / Running**.

---

## 5. Reverse Proxy & SSL Setup

1. Open **Synology Control Panel > Login Portal > Advanced** tab → click **Reverse Proxy**.
2. Click **Create**:
   - **Reverse Proxy Name**: `Fishing Logbook`
   - **Source**:
     - Protocol: `HTTPS`
     - Hostname: `fishinglog.chzek-safe.synology.me`
     - Port: `443`
   - **Destination**:
     - Protocol: `HTTP`
     - Hostname: `localhost` (or `127.0.0.1`)
     - Port: **`8085`** *(Crucial: Must be port 8085, NOT port 80)*
3. Save the entry.
4. Go to **Control Panel > Security > Certificate** tab → click **Settings**.
5. Assign your Let's Encrypt certificate to `fishinglog.chzek-safe.synology.me` and click **OK**.

---

## 6. Initial App Setup & Permission Configuration

1. In **Container Manager**, go to the **Container** tab.
2. Select `fishinglog_app` → **Action > Open Terminal** (or Terminal tab).
3. Click **Create** → **Launch with command** → type **`/bin/sh`**.
4. Run the initialization commands:

```bash
composer install --no-dev --optimize-autoloader --no-interaction
# Important: Ensure APP_KEY in .env matches your laptop's APP_KEY so signed URLs / invitations validate on both machines
php artisan migrate --force
php artisan storage:link
php artisan config:clear
php artisan view:clear
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
find /var/www/html/storage /var/www/html/bootstrap/cache -type d -exec chmod 775 {} +
find /var/www/html/storage /var/www/html/bootstrap/cache -type f -exec chmod 664 {} +
```

---

## 7. Troubleshooting & Common Fixes

### A. Mixed Content Error (CSS/JS assets fail to load over HTTPS)
- **Cause**: Synology Reverse Proxy terminates SSL on port 443 and forwards HTTP to container.
- **Fix**:
  1. Ensure `nginx.conf` passes `fastcgi_param HTTP_X_FORWARDED_PROTO $http_x_forwarded_proto;`.
  2. Ensure `AppServiceProvider.php` forces HTTPS:
     ```php
     if (request()->server('HTTP_X_FORWARDED_PROTO') === 'https' || str_starts_with(config('app.url'), 'https://')) {
         URL::forceScheme('https');
     }
     ```
  3. Ensure `.env` has `APP_URL=https://fishinglog.chzek-safe.synology.me` and `ASSET_URL=https://fishinglog.chzek-safe.synology.me`.

### B. "Your website is not set up yet" Page
- **Cause**: Reverse Proxy destination port set to `80` (Synology Web Station).
- **Fix**: Change Reverse Proxy destination port to **`8085`**.

### C. `groupadd: invalid group ID 'sail'` Build Error
- **Cause**: Container Manager used Sail dev Dockerfile instead of `Dockerfile.nas`.
- **Fix**: Replace `docker-compose.yml` with `synology-nas-deploy/docker-compose.yml` pointing to `dockerfile: Dockerfile.nas`.

### D. `UnexpectedValueException: Permission denied` on Storage
- **Cause**: Container PHP-FPM workers (`www-data`) lack write permissions on `storage/` or `bootstrap/cache/` (often after running commands as `root`).
- **Fix**: Run inside `fishinglog_app`:
  ```bash
  chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
  find /var/www/html/storage /var/www/html/bootstrap/cache -type d -exec chmod 775 {} +
  find /var/www/html/storage /var/www/html/bootstrap/cache -type f -exec chmod 664 {} +
  ```
  *(This avoids world-writable `777` permissions while allowing both `www-data` inside PHP-FPM and `root` via DSM Task Scheduler to write cleanly.)*

---

## 8. Field Laptop Two-Way Synchronization

The app includes an automated two-way Outbox sync engine (`sync:nas`) between your field laptop and NAS server.

1. **Laptop `.env` configuration**:
   ```env
   NAS_URL=https://fishinglog.chzek-safe.synology.me
   NAS_API_TOKEN=your_admin_api_token_here
   ```
2. **Execute sync from laptop**:
   ```bash
   ./vendor/bin/sail artisan sync:nas
   ```
   Or click **Sync Now with NAS** in the laptop web app interface.

---

## 9. Automated Test-Gated Pull Deployment (DSM Task Scheduler)

Deployments use a **zero-inbound-SSH, pull-based** pipeline:

1. Pushing to `master` triggers `.github/workflows/deploy-synology.yml` on GitHub Actions.
2. The `test` job runs the full PHPUnit test suite on **PHP 8.3** with MySQL 8.0.
3. Only after `test` succeeds, the `promote` job uses the built-in `GITHUB_TOKEN` (`permissions: contents: write`) to fast-forward `refs/heads/production` to the tested commit. Pushing to `production` does **not** re-trigger the workflow.
4. On `tapedeck`, **Synology DSM Task Scheduler** runs `synology-nas-deploy/poll_nas_deploy.sh` every 2–5 minutes:
   - Acquires an exclusive lock (`flock` with atomic `mkdir` fallback and `EXIT` trap) so overlapping runs never race.
   - Runs `git fetch origin production` and compares local `HEAD` against `origin/production`; exits `0` silently when unchanged.
   - When a new commit is found, calls `synology-nas-deploy/update_nas.sh`, which:
     - Rebuilds/recreates containers (`docker compose up -d --build`) whenever `Dockerfile.nas`, `Dockerfile`, or `docker-compose.yml` changes.
     - Validates and reloads Nginx (`nginx -t && nginx -s reload`) whenever `nginx.conf` changes.
     - Runs `composer install --no-dev --optimize-autoloader --no-interaction`, `php artisan optimize:clear`, pre-migration `php artisan backup:run --only-db --disable-notifications`, `php artisan migrate --force`, `storage:link`, cache clears, and `www-data` `775`/`664` permission hardening.
   - Writes timestamped output to a size-bounded rotating log at `/volume1/docker/fishinglog/storage/logs/nas-deploy.log` (rotates at 5 MiB, keeping up to 3 archives).

### A. One-Time NAS Repository Verification

Because `Chzek/fishing` is currently a **public** GitHub repository, the NAS fetches `https://github.com/Chzek/fishing.git` over HTTPS with **no credentials required**.

Verify the repository on `tapedeck` (via local LAN SSH or DSM terminal) once before enabling the scheduled task:

```bash
cd /volume1/docker/fishinglog
git remote -v
# Should point to https://github.com/Chzek/fishing.git
```

> **If you ever make `Chzek/fishing` private:**
> 1. Create a GitHub **Fine-Grained Personal Access Token** scoped **only** to `Chzek/fishing` with **Repository permissions → Contents: Read-only**.
> 2. Store it locally on `tapedeck` in a root-only (`0600`) Git credential file (never commit it to Git):
>    ```bash
>    git config --global credential.helper 'store --file=/root/.git-credentials-fishing'
>    printf 'https://x-access-token:<YOUR_READ_ONLY_PAT>@github.com\n' > /root/.git-credentials-fishing
>    chmod 600 /root/.git-credentials-fishing
>    ```

### B. Configure Synology DSM Task Scheduler

1. In Synology DSM, open **Control Panel > Task Scheduler**.
2. Click **Create > Scheduled Task > User-defined script**.
3. **General** tab:
   - **Task**: `Fishing Logbook Auto-Deploy`
   - **User**: `root`
   - **Enabled**: Checked
4. **Schedule** tab:
   - Select **Run on the following days** → **Daily**.
   - **First run time**: `00:00`
   - **Frequency**: **Every 5 minutes** *(or every 2 minutes if you want faster cutovers)*
   - **Last run time**: `23:55`
5. **Task Settings** tab:
   - *(Optional, recommended)* Check **Send run details by email** and check **Send run details only when the script terminates abnormally**. Because `poll_nas_deploy.sh` exits `0` with no output when unchanged, you will only receive an email if a deployment fails.
   - Under **Run command → User-defined script**, enter:
     ```bash
     /bin/bash /volume1/docker/fishinglog/synology-nas-deploy/poll_nas_deploy.sh
     ```
6. Click **OK** to save.
7. Select `Fishing Logbook Auto-Deploy` and click **Run** once to verify execution.

### C. Log Inspection & Manual Execution

Inspect deployment logs directly on `tapedeck` (or via File Station at `/docker/fishinglog/storage/logs/nas-deploy.log`):

```bash
# View recent deployment activity
tail -n 100 /volume1/docker/fishinglog/storage/logs/nas-deploy.log

# Follow live output during a deploy
tail -f /volume1/docker/fishinglog/storage/logs/nas-deploy.log

# Check rotated log archives (up to .1, .2, .3 at 5 MiB each)
ls -lh /volume1/docker/fishinglog/storage/logs/nas-deploy.log*

# Manually run update_nas.sh against production (or override with another branch)
bash /volume1/docker/fishinglog/synology-nas-deploy/update_nas.sh
bash /volume1/docker/fishinglog/synology-nas-deploy/update_nas.sh master
```

### D. Quick Rollback Procedure

If a newly deployed commit introduces a bug on `tapedeck`, roll back by pointing `origin/production` back to the last known-good commit from your workstation:

1. Find the previous known-good commit SHA:
   ```bash
   git fetch origin production
   git log --oneline origin/production -n 10
   ```
2. Move the `production` branch back to that commit:
   ```bash
   git push --force-with-lease origin <KNOWN_GOOD_SHA>:refs/heads/production
   ```
3. Within 2–5 minutes (or immediately if you click **Run** on the DSM task), `poll_nas_deploy.sh` detects `HEAD != origin/production`, resets to `<KNOWN_GOOD_SHA>`, rebuilds/reloads infra if needed, runs `composer install`, and clears caches.
   - *(Note: Subsequent pushes to `master` will still fast-forward cleanly because `<KNOWN_GOOD_SHA>` is an ancestor of `master`.)*
4. **If the rolled-back release included a destructive database migration**, also roll back or restore the database on `tapedeck`:
   ```bash
   # Option 1: Roll back the last migration batch
   docker exec fishinglog_app php artisan migrate:rollback --step=1 --force

   # Option 2: Inspect pre-migration backups created automatically before every deploy
   ls -lh /volume1/docker/fishinglog/storage/app/backups/
   ```

### E. Post-Cutover Security Decommission Checklist

Complete these steps **in order** once the pull-based deployment is live:

- [ ] **1. End-to-End Verification**: Push a commit to `master`, confirm GitHub Actions `test` and `promote` jobs pass, confirm `origin/production` advances, and confirm `tapedeck` auto-deploys cleanly:
  ```bash
  tail -n 60 /volume1/docker/fishinglog/storage/logs/nas-deploy.log
  docker exec fishinglog_app php -v   # Confirm PHP 8.3.37
  ```
- [ ] **2. Delete Legacy GitHub Actions Secrets**: In GitHub (**Settings > Secrets and variables > Actions**), remove:
  - `NAS_HOST`
  - `NAS_PORT`
  - `NAS_USER`
  - `NAS_SSH_KEY`
  - `NAS_PROJECT_PATH`
- [ ] **3. Remove `github-deploy` Admin Account on Synology DSM**: Open **Control Panel > User & Group > User**, disable or delete the `github-deploy` administrator account (and remove its SSH key / home directory if unused).
- [ ] **4. Close Inbound SSH Port Forward on UniFi Gateway**: Delete the `Synology - GitHub - SSH` (port `3022`) port forwarding rule in UniFi Network.
