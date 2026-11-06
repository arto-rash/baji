#!/usr/bin/env bash
# Renew or expand the TLS cert. baji.az is the site; www, baji.artoghrul.com and the
# sslip name redirect to it (nginx: /etc/nginx/sites-available/guests). DNS is on Cloudflare.
set -euo pipefail
ENV=/Users/artorash/dev/fullstack-projects/fermachi/backend/.env.server
grep '^SUDO_PASSWORD=' "$ENV" | cut -d= -f2- | ssh forge@204.168.247.249 'sudo -S -p "" bash -c "certbot certonly --webroot -w /var/www/letsencrypt --cert-name baji-web -d baji.az -d www.baji.az -d baji.artoghrul.com -d baji.204-168-247-249.sslip.io --expand --non-interactive --agree-tos --register-unsafely-without-email 2>&1 | tail -2 && nginx -t 2>&1 | tail -1 && systemctl reload nginx"'
curl -s -o /dev/null -w "https://baji.az %{http_code}\n" https://baji.az/
