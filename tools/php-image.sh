#!/bin/sh
# Prints the Docker image for a PHP variant, for example 8.4-nts or 8.4-zts. It needs Docker.
# The official 8.6 images are all ZTS, so this script builds PHP 8.6 NTS from the source in the image.
set -e
variant=${1:?usage: php-image.sh X.Y-nts|X.Y-zts}
version=${variant%-*}
case "$variant" in
    8.6-nts)
        image=blood-php-nts:$version
        docker build -q -t "$image" - > /dev/null << EOF
FROM php:$version-zts
RUN docker-php-source extract && cd /usr/src/php \\
    && ./configure --disable-all --disable-cgi --disable-phpdbg --prefix=/opt/nts > /dev/null \\
    && make -s -j"\$(nproc)" > /dev/null 2>&1 && make -s install > /dev/null \\
    && docker-php-source delete
ENV PATH=/opt/nts/bin:\$PATH
EOF
        want=0 ;;
    *-nts) image=php:$version-cli; want=0 ;;
    *-zts) image=php:$version-zts; want=1 ;;
    *) echo "php-image.sh: unknown variant $variant" >&2; exit 1 ;;
esac
if [ "$(docker run --rm "$image" php -r 'echo (int) PHP_ZTS;')" != "$want" ]; then
    echo "php-image.sh: $image is not $variant" >&2
    exit 1
fi
echo "$image"
