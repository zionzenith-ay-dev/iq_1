# IQSkool — VPS Setup Guide (single server)

> Owner: DevOps/SRE · Last reviewed: 2026-11-18 · Status: Current
> Purpose: run the full platform (except GPUs) on one Ubuntu 24.04 VPS — for small deployments, pilots or a Nigerian data centre. Related: [deployment.md](./deployment.md)

## 1. Size

Minimum 4 vCPU, 8 GB RAM, 160 GB SSD for a pilot of ~2,000 learners. AI features need a separate GPU server (or stay off).

## 2. Install

```bash
sudo apt update && sudo apt -y upgrade
```

```bash
sudo apt -y install nginx redis-server supervisor unzip git ufw fail2ban php8.3-fpm php8.3-cli php8.3-mysql php8.3-redis php8.3-intl php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-opcache
```

Install MariaDB 11.8 from the MariaDB repository (`mariadb_repo_setup --mariadb-server-version=11.8`), then:

```bash
sudo mariadb-secure-installation
```

## 3. Firewall and hardening

```bash
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
```

SSH keys only (disable password login), fail2ban on, unattended security upgrades on, MariaDB bound to localhost.

## 4. App

Create `/srv/iqskool/{releases,shared}`, deploy as in [deployment.md §3](./deployment.md), set `shared/.env`, run migrations and seeds.

## 5. Nginx site

```nginx
server {
    listen 443 ssl http2;
    server_name iqskool.example;
    root /srv/iqskool/current/public;
    location ~ /[._] { return 404; }    # partials and dotfiles
    location = /sitemap.xml { rewrite ^ /sitemap.xml.php last; }
    location / { try_files $uri @php; }
    location @php {                      # clean URLs always go through PHP-FPM (never serve .php as static)
        if (-f $document_root$uri.php)       { rewrite ^ $uri.php last; }
        if (-f $document_root$uri/index.php) { rewrite ^ $uri/index.php last; }
        return 404;
    }
    location ~ \.php$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
    location /ws { proxy_pass http://127.0.0.1:8090; proxy_http_version 1.1; proxy_set_header Upgrade $http_upgrade; proxy_set_header Connection "upgrade"; }
}
```

TLS with Let's Encrypt (`certbot --nginx`) or Cloudflare origin certificates.

## 6. Workers and realtime

Copy `services/supervisor/iqskool.conf` to `/etc/supervisor/conf.d/` (outbox relay, notifications, grading, realtime on port 8090), then `sudo supervisorctl reread && sudo supervisorctl update`. Add cron jobs from [deployment.md §7](./deployment.md).

## 7. Backups

Nightly `mariabackup` to an encrypted off-site bucket; monthly restore test on a spare VPS.

## 8. Checks

`/status` returns OK; sign-in works; a WebSocket chess game connects; `supervisorctl status` shows all programs running.
