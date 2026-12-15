#!/usr/bin/env bash
# Creates a NEW, separate WordPress for the test subdomain on an Ubuntu + Apache server.
# It does not touch any existing site or database. Run once, as root.
set -euo pipefail

DOMAIN="${DOMAIN:-lotus.fragmentgroup.co}"
DIR="/var/www/lotus"
REPO="$(cd "$(dirname "$0")/.." && pwd)"
DB="lotus_wp"
CONF="/etc/apache2/sites-available/$DOMAIN.conf"

[ "$(id -u)" = 0 ] || { echo "Run this as root."; exit 1; }
[ -d "$REPO/wp-content/themes/lotus-invest" ] || { echo "Run this from a copy of the GitHub repository."; exit 1; }
[ ! -e "$DIR" ] || { echo "$DIR already exists. Stopping so nothing is overwritten."; exit 1; }
[ ! -e "$CONF" ] || { echo "$CONF already exists. Stopping."; exit 1; }

# MySQL as root: by socket, or with the password file of the DigitalOcean WordPress image.
if ! mysql -e 'SELECT 1' >/dev/null 2>&1; then
  . /root/.digitalocean_password
  export MYSQL_PWD="$root_mysql_password"
fi
if [ -n "$(mysql -N -e "SHOW DATABASES LIKE '$DB'")" ]; then echo "Database $DB already exists. Stopping."; exit 1; fi

read -rp  "Admin email for the new site: " EMAIL
read -rp  "Admin username: " ADMIN
read -rsp "Admin password (12+ characters, not shown): " PASS; echo
[ "${#PASS}" -ge 12 ] || { echo "Password is too short."; exit 1; }

DBPASS="$(openssl rand -hex 18)"
mysql <<SQL
CREATE DATABASE $DB CHARACTER SET utf8mb4;
CREATE USER '$DB'@'localhost' IDENTIFIED BY '$DBPASS';
GRANT ALL PRIVILEGES ON $DB.* TO '$DB'@'localhost';
SQL
unset MYSQL_PWD

WP=/usr/local/bin/wp
if ! command -v wp >/dev/null; then
  curl -fsSL -o "$WP" https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
  chmod +x "$WP"
fi
WP="$(command -v wp)"

mkdir -p "$DIR"
"$WP" --allow-root --path="$DIR" core download
"$WP" --allow-root --path="$DIR" config create --dbname="$DB" --dbuser="$DB" --dbpass="$DBPASS"
"$WP" --allow-root --path="$DIR" core install --url="http://$DOMAIN" --title="Lotus Invest Group" \
  --admin_user="$ADMIN" --admin_password="$PASS" --admin_email="$EMAIL" --skip-email
"$WP" --allow-root --path="$DIR" option update blog_public 0   # test site: keep it out of search engines
# Remove the default sample content WordPress creates (Hello world, Sample Page, draft Privacy Policy).
"$WP" --allow-root --path="$DIR" post delete $("$WP" --allow-root --path="$DIR" post list --post_type=post,page --format=ids) --force || true
"$WP" --allow-root --path="$DIR" rewrite structure '/%postname%/'

cat > "$DIR/.htaccess" <<'HT'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress

<IfModule mod_php.c>
php_value upload_max_filesize 64M
php_value post_max_size 64M
php_value max_execution_time 600
php_value memory_limit 256M
</IfModule>
HT
# Theme, plugin and starting content from this repository.
cp -r "$REPO/wp-content/plugins/lotus-projects" "$DIR/wp-content/plugins/"
cp -r "$REPO/wp-content/themes/lotus-invest" "$DIR/wp-content/themes/"
"$WP" --allow-root --path="$DIR" plugin activate lotus-projects
"$WP" --allow-root --path="$DIR" theme activate lotus-invest
"$WP" --allow-root --path="$DIR" eval 'require_once WP_PLUGIN_DIR . "/lotus-projects/inc/import.php"; $r = lp_import(); if (is_wp_error($r)) { echo $r->get_error_message(), PHP_EOL; exit(1); } echo "Lotus Living imported.", PHP_EOL;'
chown -R www-data:www-data "$DIR"

cat > "$CONF" <<APACHE
<VirtualHost *:80>
    ServerName $DOMAIN
    DocumentRoot $DIR
    <Directory $DIR>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/lotus-error.log
    CustomLog \${APACHE_LOG_DIR}/lotus-access.log combined
</VirtualHost>
APACHE
a2enmod rewrite >/dev/null
a2ensite "$DOMAIN" >/dev/null
if ! apache2ctl configtest; then a2dissite "$DOMAIN" >/dev/null; echo "Apache config failed; new site disabled."; exit 1; fi
systemctl reload apache2

if command -v certbot >/dev/null && certbot --apache -d "$DOMAIN" --redirect; then
  "$WP" --allow-root --path="$DIR" option update home "https://$DOMAIN"
  "$WP" --allow-root --path="$DIR" option update siteurl "https://$DOMAIN"
  SCHEME=https
else
  echo "HTTPS certificate not installed. You can run: certbot --apache -d $DOMAIN"
  SCHEME=http
fi
echo
echo "Done. Log in at $SCHEME://$DOMAIN/wp-admin"
