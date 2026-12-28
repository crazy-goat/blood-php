#!/bin/sh
# Builds a PHP extension from a Blood package. There is no C source; the C compiler only links.
# Run it in the workspace folder. PACKAGE is the package that exports get_module.
#   pkg/php/build.sh PACKAGE                    for this machine and its PHP
#   pkg/php/build.sh PACKAGE 8.5 linux-x86_64   only out/libPACKAGE.a, for a different machine
#   pkg/php/build.sh PACKAGE link               only the last step, with an existing out/libPACKAGE.a
set -e
lib=$(dirname "$0")
package=${1:?usage: build.sh PACKAGE [PHP_VERSION TARGET | link]}
mkdir -p out

link() {
    if [ "$(uname)" = Darwin ]; then
        clang -bundle -undefined dynamic_lookup -Wl,-u,_get_module -Wl,-exported_symbol,_get_module "out/lib$package.a" -o "out/$package.so"
    else
        cc -shared -Wl,-u,get_module -Wl,--version-script="$lib/exports.map" "out/lib$package.a" -lm -o "out/$package.so"
    fi
}

if [ "$2" = link ]; then link; exit; fi
php=${2:-$(php-config --version | cut -d. -f1,2)}
if [ ! -f "$lib/versions/$php.blood.in" ]; then echo "PHP $php: no $lib/versions/$php.blood.in" >&2; exit 1; fi
cp "$lib/versions/$php.blood.in" "$lib/php_version.blood"
case "$3" in
    "") blood build "$package" --emit staticlib -o "out/lib$package.a"; link ;;
    linux-x86_64) blood build "$package" --emit staticlib --target x86_64-unknown-linux-gnu -o "out/lib$package.a" ;;
    *) echo "Unknown target $3" >&2; exit 1 ;;
esac
