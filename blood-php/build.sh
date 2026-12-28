#!/bin/sh
# Builds out/blood_hello.so for the PHP that php-config describes.
#   ./build.sh                    for this machine
#   ./build.sh lib linux-x86_64   only out/libhello.a and out/hello.h, for a different machine
#   ./build.sh link               only the C part, with an existing out/libhello.a and out/hello.h
set -e
cd "$(dirname "$0")"
mkdir -p out

link() {
    if [ "$(uname)" = Darwin ]; then
        clang -O2 -bundle -undefined dynamic_lookup $(php-config --includes) -Iout ext.c out/libhello.a -o out/blood_hello.so
    else
        cc -O2 -shared -fPIC $(php-config --includes) -Iout ext.c out/libhello.a -lm -o out/blood_hello.so
    fi
}

case "$1 $2" in
    " ") blood build hello --emit staticlib --emit-header out/hello.h -o out/libhello.a; link ;;
    "lib linux-x86_64") blood build hello --emit staticlib --target x86_64-unknown-linux-gnu --emit-header out/hello.h -o out/libhello.a ;;
    "link ") link ;;
    *) echo "Unknown arguments: $*" >&2; exit 1 ;;
esac
