#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

DEST="frontend/public/images/steam"
mkdir -p "$DEST"

TEMP=$(mktemp -d)
trap 'rm -rf "$TEMP"' EXIT

for ID in 1086940 292030 1091500 1245620
do
    for TYPE in header library_hero
    do
        URL="https://cdn.akamai.steamstatic.com/steam/apps/$ID/$TYPE.jpg"

        curl -fLsS --max-time 30 \
            "$URL" -o "$TEMP/source.jpg" || continue

        WIDTH=460
        QUALITY=80

        if [ "$TYPE" = "library_hero" ]; then
            WIDTH=1000
            QUALITY=78
        fi

        cwebp -quiet \
            -q "$QUALITY" \
            -resize "$WIDTH" 0 \
            "$TEMP/source.jpg" \
            -o "$DEST/$ID-$TYPE.webp"

        echo "Gotowe: $ID-$TYPE.webp"
    done
done
