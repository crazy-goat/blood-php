#!/bin/sh
# Builds the extension. There is no C source; the C compiler only links.
#   ./build.sh                   for this machine and its PHP (8.5 or 8.6, NTS, 64-bit)
#   ./build.sh 8.5 linux-x86_64  only out/libhello.a, for a different machine
#   ./build.sh link              only the last step, with an existing out/libhello.a
set -e
cd "$(dirname "$0")"
mkdir -p out

link() {
    if [ "$(uname)" = Darwin ]; then
        clang -bundle -undefined dynamic_lookup -Wl,-u,_get_module -Wl,-exported_symbol,_get_module out/libhello.a -o out/blood_hello.so
    else
        cc -shared -Wl,-u,get_module -Wl,--version-script=exports.map out/libhello.a -lm -o out/blood_hello.so
    fi
}

if [ "$1" = link ]; then link; exit; fi
php=${1:-$(php-config --version | cut -d. -f1,2)}
if [ ! -f "versions/$php.blood" ]; then echo "PHP $php: no versions/$php.blood" >&2; exit 1; fi
cp "versions/$php.blood" pkg/hello/php_version.blood
case "$2" in
    "") blood build hello --emit staticlib -o out/libhello.a; link ;;
    linux-x86_64) blood build hello --emit staticlib --target x86_64-unknown-linux-gnu -o out/libhello.a ;;
    *) echo "Unknown target $2" >&2; exit 1 ;;
esac
