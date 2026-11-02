#!/usr/bin/env bash
# Once baji.artoghrul.com resolves to the box: add it to the TLS cert.
set -euo pipefail
ENV=/Users/artorash/dev/fullstack-projects/fermachi/backend/.env.server
grep '^SUDO_PASSWORD=' "$ENV" | cut -d= -f2- | ssh forge@204.168.247.249 'sudo -S -p "" bash -c "certbot certonly --webroot -w /var/www/letsencrypt --cert-name baji-web -d baji.artoghrul.com -d baji.204-168-247-249.sslip.io --expand --non-interactive --agree-tos --register-unsafely-without-email 2>&1 | tail -2 && nginx -t 2>&1 | tail -1 && systemctl reload nginx"'
curl -s -o /dev/null -w "https://baji.artoghrul.com %{http_code}\n" https://baji.artoghrul.com/az
