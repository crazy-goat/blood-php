#!/bin/sh
# Builds a PHP extension from a Blood package. There is no C source; the C compiler only links.
# Run it in the workspace folder. PACKAGE is the package that exports get_module.
#   pkg/php/build.sh PACKAGE                        for this machine and its PHP
#   pkg/php/build.sh PACKAGE 8.4 linux-x86_64       only out/libPACKAGE.a, for a different machine
#   pkg/php/build.sh PACKAGE 8.4-zts linux-arm64    the same for a thread-safe (ZTS) PHP
#   pkg/php/build.sh PACKAGE link                   only the last step, with an existing out/libPACKAGE.a
# Set PHP_CONFIG to use a different php-config, OUT to use a different output folder, and LTO=off for a faster build.
set -e
lib=$(dirname "$0")
package=${1:?usage: build.sh PACKAGE [PHP_VERSION[-zts] TARGET | link]}
out=${OUT:-out}
lto=${LTO:-full}
mkdir -p "$out"

fail() { echo "build.sh: $1" >&2; exit 1; }

link() {
    if [ "$(uname)" = Darwin ]; then
        clang -bundle -undefined dynamic_lookup -Wl,-u,_get_module -Wl,-exported_symbol,_get_module "$out/lib$package.a" -o "$out/$package.so"
    else
        cc -shared -Wl,-u,get_module -Wl,--version-script="$lib/exports.map" "$out/lib$package.a" -lm -o "$out/$package.so"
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
    # The folder name shows how PHP was built, for example no-debug-zts-20250925.
    case "$(basename "$("$config" --extension-dir)")" in
        debug-*) fail "debug builds of PHP are not supported" ;;
    esac
    if grep -q '^#define ZTS 1' "$("$config" --include-dir)/main/php_config.h"; then threads=zts; else threads=nts; fi
fi
[ -f "$lib/versions/$php.blood.in" ] || fail "PHP $php is not supported; see $lib/versions"
case "$3" in
    "") target= ;;
    linux-x86_64) target=x86_64-unknown-linux-gnu ;;
    linux-arm64) target=aarch64-unknown-linux-gnu ;;
    *) fail "unknown target $3" ;;
esac

cat "$lib/versions/$php.blood.in" "$lib/threads/$threads.blood.in" > "$lib/php_version.blood"
if [ -z "$target" ]; then
    blood build "$package" --emit staticlib --lto "$lto" -o "$out/lib$package.a"
    if ! link || ! exports; then
        echo "build.sh: the linker cannot use the link-time optimization of this Clang; building without it" >&2
        blood build "$package" --emit staticlib -o "$out/lib$package.a"
        link
        exports || fail "$out/$package.so has no function get_module"
    fi
else
    blood build "$package" --emit staticlib --lto "$lto" --target "$target" -o "$out/lib$package.a"
fi
