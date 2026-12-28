#!/bin/sh
# Prints the Docker image for a PHP variant, for example 8.4-nts or 8.4-zts. It needs Docker.
# For PHP 8.6, the tag X.Y-cli is ZTS.
set -e
variant=${1:?usage: php-image.sh X.Y-nts|X.Y-zts}
version=${variant%-*}
case "$variant" in
    8.6-nts) image=php:$version-nts; want=0 ;;
    *-nts) image=php:$version-cli; want=0 ;;
    *-zts) image=php:$version-zts; want=1 ;;
    *) echo "php-image.sh: unknown variant $variant" >&2; exit 1 ;;
esac
if [ "$(docker run --rm "$image" php -r 'echo (int) PHP_ZTS;')" != "$want" ]; then
    echo "php-image.sh: $image is not $variant" >&2
    exit 1
fi
echo "$image"
