#!/bin/sh
# Builds a PHP extension from a Blood package. There is no C source; the C compiler only links.
# Run it in the workspace folder. PACKAGE is the package that exports get_module.
#   pkg/php/build.sh PACKAGE                        for this machine and its PHP
#   pkg/php/build.sh PACKAGE 8.4 linux-x86_64       only out/libPACKAGE.a, for a different machine
#   pkg/php/build.sh PACKAGE 8.4-zts linux-arm64    the same for a thread-safe (ZTS) PHP
#   pkg/php/build.sh PACKAGE 8.4 linux-musl-x86_64  the same for Alpine Linux (musl); also linux-musl-arm64
#   pkg/php/build.sh PACKAGE link                   only the last step, with an existing out/libPACKAGE.a
# Set PHP_CONFIG to use a different php-config, OUT to use a different output folder, and LTO=off for a faster build.
set -e
lib=$(dirname "$0")
package=${1:?usage: build.sh PACKAGE [PHP_VERSION[-zts] TARGET | link]}
out=${OUT:-out}
lto=${LTO:-full}
waiting=
mkdir -p "$out"
# After a failed build, no old extension stays for a test to use. A build for a different machine makes no extension.
[ -n "$3" ] || rm -f "$out/$package.so"

fail() { echo "build.sh: $1" >&2; exit 1; }

link() {
    if [ "$(uname)" = Darwin ]; then
        clang -bundle -undefined dynamic_lookup -Wl,-u,_get_module -Wl,-exported_symbol,_get_module "$out/lib$package.a" -o "$out/$package.so"
    else
        # nodelete: the library stays in memory until the process ends. Blood has a function that runs at the end of each
        # thread, and with ZTS a thread can end after PHP closed the extension.
        cc -shared -Wl,-u,get_module -Wl,-z,nodelete -Xlinker --version-script -Xlinker "$lib/exports.map" "$out/lib$package.a" -lm -o "$out/$package.so"
    fi
}

# A linker that cannot read the output of a different Clang gives an empty extension with no error.
exports() {
    if [ "$(uname)" = Darwin ]; then nm -gU "$out/$package.so"; else nm -D --defined-only "$out/$package.so"; fi | grep -q 'get_module$'
}

if [ "$2" = link ]; then
    link
    exports || fail "$out/$package.so has no function get_module"
    exit
fi
if [ -n "$2" ]; then
    php=${2%-zts}
    if [ "$php" = "$2" ]; then threads=nts; else threads=zts; fi
else
    config=${PHP_CONFIG:-php-config}
    command -v "$config" > /dev/null || fail "$config not found; install the PHP development files or set PHP_CONFIG"
    php=$("$config" --version | cut -d. -f1,2)
    header=$("$config" --include-dir)/main/php_config.h
    if grep -q '^#define ZEND_DEBUG 1' "$header"; then fail "debug builds of PHP are not supported"; fi
    if grep -q '^#define ZTS 1' "$header"; then threads=zts; else threads=nts; fi
fi
[ -f "$lib/versions/$php.blood.in" ] || fail "PHP $php is not supported; see $lib/versions"
case "$3" in
    "") target= ;;
    linux-x86_64) target=x86_64-unknown-linux-gnu ;;
    linux-arm64) target=aarch64-unknown-linux-gnu ;;
    linux-musl-x86_64) target=x86_64-unknown-linux-musl ;;
    linux-musl-arm64) target=aarch64-unknown-linux-musl ;;
    *) fail "unknown target $3" ;;
esac

# All builds write the file php_version.blood, so only one build can run at a time. The lock is a folder with
# one file, which has the process ID of its owner as the name. A lock of a stopped build is removed.
lock=$lib/.build-lock
empty=0
until mkdir "$lock" 2> /dev/null && : > "$lock/$$"; do
    [ -d "$lock" ] || { [ -w "$lib" ] || fail "cannot make $lock"; continue; }
    owner=$(ls "$lock" 2> /dev/null) || owner=
    if [ -n "$owner" ] && ! kill -0 "$owner" 2> /dev/null; then
        # Only one of the waiting builds can remove the file, so only one removes the folder.
        rm "$lock/$owner" 2> /dev/null && rmdir "$lock"
        continue
    fi
    # A build that stopped before it made its file leaves an empty folder.
    if [ -z "$owner" ]; then empty=$((empty + 1)); else empty=0; fi
    [ "$empty" -lt 5 ] || rmdir "$lock" 2> /dev/null || true
    [ -n "$waiting" ] || echo "build.sh: waiting for a different build; the lock is $lock" >&2
    waiting=1
    sleep 1
done
trap 'rm -f "$lock/$$"; rmdir "$lock" 2> /dev/null || true' EXIT
trap 'exit 130' HUP INT TERM

cat "$lib/versions/$php.blood.in" "$lib/threads/$threads.blood.in" > "$lib/php_version.blood"
if [ -z "$target" ]; then
    blood build "$package" --emit staticlib --lto "$lto" -o "$out/lib$package.a"
    if [ "$lto" = off ]; then
        link
    elif ! link || ! exports; then
        echo "build.sh: the link failed; trying again without link-time optimization" >&2
        blood build "$package" --emit staticlib -o "$out/lib$package.a"
        link
    fi
    exports || fail "$out/$package.so has no function get_module"
else
    blood build "$package" --emit staticlib --lto "$lto" --target "$target" -o "$out/lib$package.a"
fi
