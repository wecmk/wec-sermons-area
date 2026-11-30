# VPS Provisioning & Migration Guide (Ubuntu 22.04 — Nginx + PHP-FPM + Non-Root Deploy)

This guide transitions your Iomart Ubuntu 22.04 VPS (1 vCPU, 943 MB RAM) from Apache `mod_php` + `root` deploys to **Nginx + dedicated PHP-FPM pool running as `members`** with zero `root`/`chmod` during GitHub Actions deploys.

---

## Step 0 — Take an Iomart Snapshot / Backup

Before making changes on the VPS, take a full VM snapshot/backup in your Iomart control panel and note your current SSL certificate paths from Apache:

```bash
grep -rn "SSLCertificate" /etc/apache2/sites-enabled/
```

---

## Step 1 — Create the Locked-Down `members` User

Run as `root` on the VPS:

```bash
# Create unprivileged site/deploy user whose home directory is the web root base
useradd --home-dir /data/web/members.wecmk.org --shell /bin/bash --user-group members

# Allow Nginx (www-data) to read static files in public/ and connect to the PHP-FPM socket
usermod -aG members www-data

# Prepare shared & releases structure
mkdir -p /data/web/members.wecmk.org/{shared/var/log,releases,logs,media,.ssh}

# Copy existing production secrets into shared/ (only readable by members, NOT www-data)
cp /data/web/members.wecmk.org/project/.env.prod.local /data/web/members.wecmk.org/shared/.env.prod.local
cp /data/web/members.wecmk.org/project/config/secrets/prod/prod.decrypt.private.php /data/web/members.wecmk.org/shared/prod.decrypt.private.php

# Set clean ownership & permissions ONCE (never needed again on future deploys)
chown -R members:members /data/web/members.wecmk.org
chmod 750 /data/web/members.wecmk.org /data/web/members.wecmk.org/releases /data/web/members.wecmk.org/logs /data/web/members.wecmk.org/media
chmod 700 /data/web/members.wecmk.org/shared
chmod 600 /data/web/members.wecmk.org/shared/.env.prod.local /data/web/members.wecmk.org/shared/prod.decrypt.private.php

# Lock .ssh to root so PHP-FPM (running as members) can never modify SSH keys
chown root:root /data/web/members.wecmk.org/.ssh
chmod 755 /data/web/members.wecmk.org/.ssh
```

---

## Step 2 — Generate a Dedicated SSH Deploy Key for GitHub Actions

Generate an Ed25519 keypair (either on your local machine or on the VPS) specifically for GitHub Actions:

```bash
ssh-keygen -t ed25519 -C "github-actions-wec-members" -f ~/.ssh/wec_members_deploy -N ""
```

1. Add the **public** key (`wec_members_deploy.pub`) to `/data/web/members.wecmk.org/.ssh/authorized_keys` on the VPS with restricted SSH options:
   ```
   # Prefix the key line in authorized_keys with:
   no-port-forwarding,no-X11-forwarding,no-agent-forwarding,no-pty ssh-ed25519 AAAA... github-actions-wec-members
   ```
   Keep `authorized_keys` owned by `root` (OpenSSH permits `root`-owned `authorized_keys`, preventing PHP from adding or editing SSH keys):
   ```bash
   chown root:root /data/web/members.wecmk.org/.ssh/authorized_keys
   chmod 644 /data/web/members.wecmk.org/.ssh/authorized_keys
   ```
2. Add a drop-in SSH hardening file `/etc/ssh/sshd_config.d/99-members.conf`:
   ```sshdconfig
   Match User members
       PasswordAuthentication no
       PubkeyAuthentication yes
       AllowTcpForwarding no
       X11Forwarding no
       PermitTunnel no
   ```
   Test and reload SSH:
   ```bash
   sshd -t && systemctl reload ssh
   ```
3. Add these **GitHub Repository Secrets** in `wecmk/wec-sermons-area` → *Settings → Secrets and variables → Actions*:
   - `VPS_HOST`: your VPS hostname or IP (e.g. `members.wecmk.org`)
   - `VPS_USER`: `members`
   - `VPS_SSH_KEY`: contents of the private key (`wec_members_deploy`)
   - `VPS_PORT`: `22` (or your custom SSH port)

---

## Step 3 — Switch from Apache `mod_php` to Nginx + PHP-FPM

Run as `root` on the VPS (add `ppa:ondrej/php` first on Ubuntu 22.04 if PHP 8.4 packages are not yet configured):

```bash
add-apt-repository -y ppa:ondrej/php
apt update
apt install -y nginx php8.4-fpm php8.4-{cli,ctype,curl,gd,iconv,intl,mbstring,mysql,opcache,sodium,xml,zip} rsync
```

1. Copy the PHP-FPM pool config (`server-setup/php-fpm/members.wecmk.org.conf`) to:
   `/etc/php/8.4/fpm/pool.d/members.wecmk.org.conf`
   (Optional: disable the default `www.conf` pool if no other sites use it to save RAM: `mv /etc/php/8.4/fpm/pool.d/www.conf /etc/php/8.4/fpm/pool.d/www.conf.disabled`)
2. Copy the Nginx vhost (`server-setup/nginx/members.wecmk.org.conf`) to:
   `/etc/nginx/sites-available/members.wecmk.org.conf`
   Update `ssl_certificate` / `ssl_certificate_key` to match the paths you noted in Step 0 (e.g., `/etc/letsencrypt/live/members.wecmk.org/fullchain.pem` and `privkey.pem`).
3. Enable the site and test configs:
   ```bash
   ln -sfn /etc/nginx/sites-available/members.wecmk.org.conf /etc/nginx/sites-enabled/members.wecmk.org.conf
   rm -f /etc/nginx/sites-enabled/default
   php-fpm8.4 -t
   nginx -t
   ```
4. Back up the old in-place `project` directory (so `/data/web/members.wecmk.org/project` can become a symlink on first deploy):
   ```bash
   mv /data/web/members.wecmk.org/project /data/web/members.wecmk.org/project.pre-migration-bak
   ln -sfn /data/web/members.wecmk.org/project.pre-migration-bak /data/web/members.wecmk.org/project
   chown -h members:members /data/web/members.wecmk.org/project
   ```
5. Switch over from Apache to Nginx + PHP-FPM (brief <2s switchover):
   ```bash
   systemctl stop apache2
   systemctl disable apache2
   systemctl enable --now php8.4-fpm
   systemctl enable --now nginx
   ```
6. Verify `https://members.wecmk.org` loads cleanly. If using Certbot, switch its renewal hook from Apache to Nginx (`certbot renew --dry-run` after installing `python3-certbot-nginx`).

---

## Step 4 — Re-Enable Google OAuth2 Cron as `members`

Install the cron job under `members` (same user as PHP-FPM, so log/cache permissions never conflict):

```bash
crontab -u members -e
```

Add:

```cron
*/30 * * * * cd /data/web/members.wecmk.org/project && APP_ENV=prod php bin/console app:renewoauth2 >> /data/web/members.wecmk.org/shared/var/log/crontab.log 2>&1
```

> **Important Google Cloud Console check**: Ensure your Google Cloud OAuth Consent Screen publishing status is set to **"In production"** (not **"Testing"**), otherwise Google automatically expires refresh tokens after 7 days regardless of renewal. Once deployed, visit `/connect/google` once to store a fresh refresh token; after that, tokens renew silently without prompting again.

---

## Instant Rollback (If Ever Needed)

Because the last 3 releases are kept under `/data/web/members.wecmk.org/releases/`, rolling back as `members` takes 1 second:

```bash
ln -sfn /data/web/members.wecmk.org/releases/<previous-sha> /data/web/members.wecmk.org/project
```
