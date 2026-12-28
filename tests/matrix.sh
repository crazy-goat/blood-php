#!/bin/sh
# Runs the tests on all supported PHP versions, NTS and ZTS, in the official PHP images.
#   tests/matrix.sh                    all versions
#   tests/matrix.sh 8.3-cli 8.4-zts    only these image tags
# It needs Docker. Blood builds the libraries here; the container links and tests them.
set -e
cd "$(dirname "$0")/.."
rm -f out/matrix-failed
tags=${*:-8.2-cli 8.2-zts 8.3-cli 8.3-zts 8.4-cli 8.4-zts 8.5-cli 8.5-zts 8.6-cli 8.6-zts}
case "$(docker version --format '{{.Server.Arch}}')" in
    arm64) target=linux-arm64 ;;
    amd64) target=linux-x86_64 ;;
    *) echo "Unknown Docker processor" >&2; exit 1 ;;
esac
# Blood uses one build folder, so the builds run one after the other.
for tag in $tags; do
    # An image name does not always show if PHP is thread-safe, so ask PHP.
    kind=$(docker run --rm "php:$tag" php -r 'echo PHP_ZTS ? "-zts" : "";')
    for p in hello types; do OUT=out/$tag sh pkg/php/build.sh $p "${tag%%-*}$kind" "$target" > /dev/null; done
done
for tag in $tags; do
    (
        # shellcheck disable=SC2016
        if docker run --rm -u "$(id -u):$(id -g)" -e OUT="out/$tag" -v "$PWD:/src" -w /src "php:$tag" sh -c \
            'for p in hello types; do sh pkg/php/build.sh $p link || exit 1; done; tests/run.sh --no-build' > "out/$tag/log.txt" 2>&1
        then echo "ok    PHP $tag"; else echo "FAIL  PHP $tag: see out/$tag/log.txt"; touch out/matrix-failed; fi
    ) &
done
wait
[ ! -f out/matrix-failed ]
