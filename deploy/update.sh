#!/usr/bin/env bash
# Pulls the latest code from GitHub and copies the theme and plugin into the site. Run as root.
set -euo pipefail
REPO="$(cd "$(dirname "$0")/.." && pwd)"
DIR="${DIR:-/var/www/lotus}"
[ -f "$DIR/wp-config.php" ] || { echo "No WordPress in $DIR. Run setup-server.sh first."; exit 1; }
git -C "$REPO" pull --ff-only
for part in plugins/lotus-projects themes/lotus-invest; do
  rm -rf "${DIR:?}/wp-content/$part"
  cp -r "$REPO/wp-content/$part" "$DIR/wp-content/$part"
  chown -R www-data:www-data "$DIR/wp-content/$part"
done
echo "Updated."
