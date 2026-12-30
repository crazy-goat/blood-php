#!/bin/sh
# Runs the tests on all supported PHP versions, NTS and ZTS, in the PHP images from tools/php-image.sh.
#   tests/matrix.sh                    all versions
#   tests/matrix.sh 8.3-nts 8.4-zts    only these variants
#   tests/matrix.sh 8.4-nts-alpine     on Alpine Linux (musl)
# With ZTS, it also runs the extensions in the threads of FrankenPHP (tests/threads/run.php).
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
# Blood uses one build folder, so the builds run one after the other.
for tag in $tags; do
    mkdir -p "out/$tag"
    tools/php-image.sh "$tag" > "out/$tag/image"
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
            'for p in hello money search types; do sh pkg/php/build.sh $p link || exit 1; done; tests/run.sh --no-build' > "out/$tag/log.txt" 2>&1 && threads "$tag" >> "out/$tag/log.txt" 2>&1
        then echo "ok    PHP $tag"; else echo "FAIL  PHP $tag: see out/$tag/log.txt"; touch out/matrix-failed; fi
    ) &
done
wait
[ ! -f out/matrix-failed ]
