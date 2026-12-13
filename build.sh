#!/usr/bin/env bash
# Makes the two ZIP files that are uploaded in WordPress admin.
set -euo pipefail
cd "$(dirname "$0")"
rm -rf dist && mkdir dist
(cd wp-content/themes  && zip -qr ../../dist/lotus-invest-theme.zip lotus-invest)
(cd wp-content/plugins && zip -qr ../../dist/lotus-projects-plugin.zip lotus-projects)
ls -lh dist
