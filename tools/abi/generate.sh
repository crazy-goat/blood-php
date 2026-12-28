#!/bin/sh
# Makes pkg/php/versions/X.Y.blood.in from the headers in the official PHP images.
#   tools/abi/generate.sh           write the files
#   tools/abi/generate.sh --check   fail if a file is not the same as the headers
# It needs Docker. NTS and ZTS must give the same file.
set -e
cd "$(dirname "$0")/../.."
out=$(mktemp -d "$PWD/out-abi.XXXXXX")
trap 'rm -rf "$out"' EXIT
# shellcheck disable=SC2016
compile='gcc -w $(php-config --includes) /abi/version.c -o /version && /version'
versions=${VERSIONS:-8.2 8.3 8.4 8.5 8.6}
for v in $versions; do
    for kind in nts zts; do
        image=$(tools/php-image.sh "$v-$kind")
        docker run --rm -v "$PWD/tools/abi:/abi:ro" "$image" sh -c "$compile" > "$out/$v-$kind" &
    done
done
wait
for v in $versions; do
    [ -s "$out/$v-nts" ] || { echo "PHP $v: the headers do not agree with tools/abi/version.c" >&2; exit 1; }
    cmp "$out/$v-nts" "$out/$v-zts"
    if [ "$1" = --check ]; then
        cmp "$out/$v-nts" "pkg/php/versions/$v.blood.in"
    else
        cp "$out/$v-nts" "pkg/php/versions/$v.blood.in"
    fi
    echo "ok    PHP $v"
done
