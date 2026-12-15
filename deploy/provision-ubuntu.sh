#!/usr/bin/env bash
# Prepares a NEW, empty Ubuntu 24.04 server for WordPress: Apache, MySQL, PHP, certbot, firewall, swap.
# Run once, as root, before setup-server.sh. Do not run it on a server that already hosts sites.
set -euo pipefail
export DEBIAN_FRONTEND=noninteractive

[ "$(id -u)" = 0 ] || { echo "Run this as root."; exit 1; }
if [ -d /var/www ] && [ -n "$(ls -A /var/www 2>/dev/null | grep -v '^html$')" ]; then echo "/var/www already has sites. Stopping."; exit 1; fi

apt-get update -y
apt-get upgrade -y
apt-get install -y apache2 mysql-server php libapache2-mod-php php-mysql php-curl php-gd php-mbstring php-xml php-zip php-intl php-imagick \
  certbot python3-certbot-apache unzip curl git ufw fail2ban

# Swap file as a safety buffer on small servers.
if [ -z "$(swapon --show --noheadings)" ]; then
  fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile >/dev/null && swapon /swapfile
  echo '/swapfile none swap sw 0 0' >> /etc/fstab
  echo 'vm.swappiness=10' > /etc/sysctl.d/99-swap.conf && sysctl -p /etc/sysctl.d/99-swap.conf >/dev/null
fi

# Lower MySQL memory use so a 1-2 GB server stays healthy.
cat > /etc/mysql/conf.d/lotus.cnf <<'CNF'
[mysqld]
performance_schema = OFF
innodb_buffer_pool_size = 128M
max_connections = 40
CNF
systemctl restart mysql

# Hide the Apache version, enable useful modules.
sed -i 's/^ServerTokens .*/ServerTokens Prod/;s/^ServerSignature .*/ServerSignature Off/' /etc/apache2/conf-available/security.conf
a2enmod rewrite headers expires deflate >/dev/null
a2dissite 000-default >/dev/null 2>&1 || true

# Firewall: SSH and web only.
ufw allow OpenSSH >/dev/null
ufw allow 'Apache Full' >/dev/null
ufw --force enable >/dev/null

systemctl enable --now apache2 mysql fail2ban
systemctl reload apache2
echo "Server ready. Next: bash /opt/lotus/deploy/setup-server.sh"
