#!/bin/sh
# Runs the tests on all supported PHP versions, NTS and ZTS, in the PHP images from tools/php-image.sh.
#   tests/matrix.sh                    all versions
#   tests/matrix.sh 8.3-nts 8.4-zts    only these variants
#   tests/matrix.sh 8.4-nts-alpine     on Alpine Linux (musl)
# With ZTS, it also runs the extensions in the threads of FrankenPHP (tests/threads/run.php).
# For 8.2-nts to 8.5-nts and 8.6-zts, it also runs the PHP-FPM tests (tests/fpm/run.py).
# It needs Docker. Blood builds the libraries here; the container links and tests them.
set -e
cd "$(dirname "$0")/.."
rm -f out/matrix-failed
tags=${*:-8.2-nts 8.2-zts 8.3-nts 8.3-zts 8.4-nts 8.4-zts 8.5-nts 8.5-zts 8.6-nts 8.6-zts}
case "$(docker version --format '{{.Server.Arch}}')" in
    arm64) arch=arm64 ;;
    amd64) arch=x86_64 ;;
    *) echo "Unknown Docker processor" >&2; exit 1 ;;
esac
threads() {
    case "$1" in
        *-zts) image=dunglas/frankenphp:1-php${1%-zts} ;;
        *-zts-alpine) image=dunglas/frankenphp:1-php${1%-zts-alpine}-alpine ;;
        *) return 0 ;;
    esac
    docker run --rm -u "$(id -u):$(id -g)" -e OUT="out/$1" -v "$PWD:/src" -w /src "$image" php tests/threads/run.php
}
# The official PHP-FPM image is NTS, but ZTS for PHP 8.6. The other variants and Alpine have no PHP-FPM tests.
fpm_image() {
    case "$1" in
        8.6-zts) echo "php:8.6-fpm" ;;
        8.6-nts | *-zts | *-alpine) ;;
        *-nts) echo "php:${1%-nts}-fpm" ;;
    esac
}
fpm() {
    [ -n "$(fpm_image "$1")" ] || return 0
    # shellcheck disable=SC2016
    docker run --rm -u "$(id -u):$(id -g)" -e OUT="out/$1" -v "$PWD:/src" -w /src "blood-php-test:$1-fpm" sh -c '
        work=$(mktemp -d)
        for p in load load-opcache interrupted memory; do
            { if python3 -B tests/fpm/run.py php-fpm "$work/$p" "$p" > "$work/$p.txt" 2>&1
              then echo "ok    fpm $p"; else echo "FAIL  fpm $p"; touch "$work/failed"; fi; } &
        done
        wait
        cat "$work"/*.txt
        [ ! -f "$work/failed" ]'
}
# Blood uses one build folder, so the builds run one after the other.
for tag in $tags; do
    mkdir -p "out/$tag"
    tools/php-image.sh "$tag" > "out/$tag/image"
    fpm_image=$(fpm_image "$tag")
    if [ -n "$fpm_image" ]; then
        printf 'FROM %s\nRUN apt-get update -q && apt-get install -qy --no-install-recommends procps python3\n' "$fpm_image" | docker build -q -t "blood-php-test:$tag-fpm" - > /dev/null
    fi
    case "$tag" in
        *-alpine) target=linux-musl-$arch ;;
        *) target=linux-$arch ;;
    esac
    version=${tag%-alpine}
    for p in hello money search types; do OUT=out/$tag sh pkg/php/build.sh $p "${version%-nts}" "$target" > /dev/null; done
done
for tag in $tags; do
    (
        # shellcheck disable=SC2016
        if docker run --rm -u "$(id -u):$(id -g)" -e OUT="out/$tag" -v "$PWD:/src" -w /src "$(cat "out/$tag/image")" sh -c \
            'for p in hello money search types; do sh pkg/php/build.sh $p link || exit 1; done; tests/run.sh --no-build' > "out/$tag/log.txt" 2>&1 && threads "$tag" >> "out/$tag/log.txt" 2>&1 && fpm "$tag" >> "out/$tag/log.txt" 2>&1
        then echo "ok    PHP $tag"; sed -n "s/^ok    fpm /ok    PHP $tag, PHP-FPM: /p" "out/$tag/log.txt"; else echo "FAIL  PHP $tag: see out/$tag/log.txt"; touch out/matrix-failed; fi
    ) &
done
wait
[ ! -f out/matrix-failed ]
