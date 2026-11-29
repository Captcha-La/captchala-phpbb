#!/usr/bin/env bash
# CaptchaLa — phpBB extension build script.
#
# Produces plugins/phpbb/release/phpbb-<version>.zip with the layout phpBB
# and the Customisation Database expect:
#
#   captchala/captcha/composer.json
#   captchala/captcha/ext.php
#   captchala/captcha/vendor/...      (CaptchaLa PHP SDK, production deps)
#
# Board owners unzip it into ext/ so the extension lands in
# ext/captchala/captcha/.
#
# The SDK comes from Packagist, or from a local checkout when
# CAPTCHALA_SDK_PATH is set (composer path repository, for pre-release
# builds). The build refuses a captchala-php older than 1.2.8.
#
#   ./build.sh
#   CAPTCHALA_SDK_PATH=/path/to/captchala-php ./build.sh
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
VERSION="${VERSION:-$(cat "$HERE/../VERSION" 2>/dev/null || sed -nE 's/.*"version": *"([^"]+)".*/\1/p' "$HERE/captchala/captcha/composer.json" | head -n1)}"
OUT_DIR="$HERE/release"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

rm -rf "$OUT_DIR"
mkdir -p "$OUT_DIR" "$STAGE/captchala"
cp -R "$HERE/captchala/captcha" "$STAGE/captchala/captcha"
rm -rf "$STAGE/captchala/captcha/vendor" "$STAGE/captchala/captcha/composer.lock"

(
    cd "$STAGE/captchala/captcha"
    if [[ -n "${CAPTCHALA_SDK_PATH:-}" ]]; then
        cp composer.json composer.json.orig
        composer config repositories.captchala-sdk \
            "{\"type\":\"path\",\"url\":\"${CAPTCHALA_SDK_PATH}\",\"options\":{\"symlink\":false,\"versions\":{\"captchala/captchala-php\":\"1.2.9\"}}}"
        composer update --no-dev --no-interaction --no-progress --optimize-autoloader
        mv composer.json.orig composer.json
    else
        composer update --no-dev --no-interaction --no-progress --optimize-autoloader
    fi
)
rm -f "$STAGE/captchala/captcha/composer.lock"
# Require captchala/captchala-php 1.2.8 or newer in the bundled vendor/.
SDK_VERSION="$(php -r '$i = require $argv[1]; echo ltrim($i["versions"]["captchala/captchala-php"]["pretty_version"] ?? "", "v");' "$STAGE/captchala/captcha/vendor/composer/installed.php")"
if ! php -r 'exit(version_compare($argv[1], "1.2.8", ">=") ? 0 : 1);' "$SDK_VERSION"; then
    echo "bundled captchala-php (${SDK_VERSION:-unknown}) is older than 1.2.8; aborting" >&2
    exit 1
fi
find "$STAGE/captchala/captcha/vendor" -mindepth 3 -maxdepth 3 \
    \( -name tests -o -name phpunit.xml -o -name phpunit.xml.dist -o -name composer.lock \) \
    -exec rm -rf {} +
# composer/installers is only needed when the extension itself is installed
# through Composer; the uploaded package does not need it.
rm -rf "$STAGE/captchala/captcha/vendor/composer/installers"
rm -f "$STAGE"/captchala/captcha/vendor/captchala/captchala-php/CHANGELOG*.md
find "$STAGE/captchala" -name '.*' -not -name '.' -prune -exec rm -rf {} +

( cd "$STAGE" && zip -qr "$OUT_DIR/phpbb-${VERSION}.zip" captchala )
echo "==> wrote $OUT_DIR/phpbb-${VERSION}.zip"
ls -lh "$OUT_DIR/phpbb-${VERSION}.zip"
