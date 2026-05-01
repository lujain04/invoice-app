#!/bin/sh
set -e

mkdir -p var
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console app:seed --no-interaction
php bin/console app:generate-samples --no-interaction 2>/dev/null || true

exec php -S 0.0.0.0:8000 -t public
