#!/bin/sh
# Prints the Docker image for a PHP variant, for example 8.4-nts or 8.4-zts. It needs Docker.
# With -alpine at the end, it builds an Alpine image with a C compiler, and prints its name.
# For PHP 8.6, the tag X.Y-cli is ZTS.
set -e
variant=${1:?usage: php-image.sh X.Y-nts[-alpine]|X.Y-zts[-alpine]}
alpine=
case "$variant" in
    *-alpine) alpine=-alpine; variant=${variant%-alpine} ;;
esac
version=${variant%-*}
case "$variant" in
    8.6-nts) image=php:$version-nts$alpine; want=0 ;;
    *-nts) image=php:$version-cli$alpine; want=0 ;;
    *-zts) image=php:$version-zts$alpine; want=1 ;;
    *) echo "php-image.sh: unknown variant $variant" >&2; exit 1 ;;
esac
if [ "$(docker run --rm "$image" php -r 'echo (int) PHP_ZTS;')" != "$want" ]; then
    echo "php-image.sh: $image is not $variant" >&2
    exit 1
fi
if [ -n "$alpine" ]; then
    printf 'FROM %s\nRUN apk add --no-cache gcc musl-dev\n' "$image" | docker build -q -t "blood-php-test:$variant-alpine" - > /dev/null
    image=blood-php-test:$variant-alpine
fi
echo "$image"
