#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"
composer install --prefer-dist --no-interaction
rm -rf build/vendor
vendor/bin/php-scoper add-prefix --config=scoper.inc.php --output-dir=build/vendor --force
cp composer.json build/composer.json
composer config --working-dir=build autoloader-suffix Oleg4cyRequestGuardScoped
composer config --working-dir=build --unset require-dev.humbug/php-scoper
composer dump-autoload --working-dir=build --no-dev --classmap-authoritative --no-interaction
