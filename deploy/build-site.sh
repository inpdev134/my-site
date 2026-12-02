#!/bin/sh
set -eu

cd /site
export CONTENT_ROOT=/site
mkdir -p public
find public -mindepth 1 -delete
rm -rf .build

# Контент из локальной MySQL -> config.toml + content/*.md (источник истины — БД).
python3 /usr/local/bin/content-export.py

zola build --output-dir .build
python3 /usr/local/bin/minify_html.py .build
cp -a .build/. public/
rm -rf .build

set -- -type f \( -name '*.html' -o -name '*.css' -o -name '*.txt' -o -name '*.xml' -o -name '*.svg' -o -name '*.json' \)
find public "$@" -print0 | xargs -0 -r gzip -9 -k -f
find public "$@" -print0 | xargs -0 -r brotli -q 11 -k -f

echo "built $(find public -type f | wc -l) files"
