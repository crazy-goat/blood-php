#!/bin/sh
# Builds the hello and types extensions and runs all tests at the same time.
#   tests/run.sh             all tests
#   tests/run.sh PHP_FPM     also the PHP-FPM tests, with this php-fpm program
#   tests/run.sh --no-build  first argument: use the extensions that are already in the output folder
# Set PHP, PHP_CONFIG, CC or OUT to use different programs or a different output folder.
set -e
cd "$(dirname "$0")/.."
export OUT="${OUT:-out}"
php=${PHP:-php}
config=${PHP_CONFIG:-php-config}
if [ "$1" = --no-build ]; then shift; else
    sh pkg/php/build.sh hello
    sh pkg/php/build.sh types
    blood lint
    blood test | tail -1
fi
rm -rf "$OUT/test" && mkdir -p "$OUT/test"
# shellcheck disable=SC2046
if [ "$(uname)" = Darwin ]; then set -- "$1" -bundle -undefined dynamic_lookup; else set -- "$1" -shared -fPIC; fi
fpm=$1; shift
# shellcheck disable=SC2046
${CC:-cc} "$@" -w -O1 -DCOMPILE_DL_ORACLE $("$config" --includes) tests/oracle/oracle.c -o "$OUT/test/oracle.so"

fail() { echo "FAIL  $1: see $OUT/test/$2"; touch "$OUT/test/failed"; }
run() { EXTENSION="$(cd "$OUT" && pwd)/$1.so" TYPES_EXTENSION="$(cd "$OUT" && pwd)/types.so" "$php" -n -d extension="$(cd "$OUT" && pwd)/$1.so" "tests/$2.php"; }

# The exit status must be 0. With an .expected file, the output must be the same.
check() {
    if run "$2" "$1" > "$OUT/test/$1.txt" 2> "$OUT/test/$1.err" &&
        { [ ! -f "tests/$1.expected" ] || cmp "$OUT/test/$1.txt" "tests/$1.expected"; }
    then echo "ok    $1"; else fail "$1" "$1.txt"; fi
}
# The output must be the same as with the extension in C.
compare() {
    run test/oracle "$1" > "$OUT/test/$1.oracle" 2>&1
    if run "$2" "$1" > "$OUT/test/$1.txt" 2>&1 && cmp "$OUT/test/$1.txt" "$OUT/test/$1.oracle"
    then echo "ok    $1"; else fail "$1" "$1.txt and $1.oracle"; fi
}
fpm() {
    if python3 tests/fpm/run.py "$fpm" "$OUT/test/fpm-$1" "$1" > "$OUT/test/fpm-$1.txt" 2>&1
    then echo "ok    fpm $1"; else fail "fpm $1" "fpm-$1.txt"; fi
}

compare arguments hello &
compare types types &
compare settings types &
compare operators types &
for t in hello levenshtein; do check $t hello & done
for t in types_errors arrays classes constants signatures parameters calls refs objects exceptions members inherit enums state native handlers array_memory; do check $t types & done
if [ -n "$fpm" ]; then for p in load load-opcache interrupted memory; do fpm $p & done; fi
wait
[ ! -f "$OUT/test/failed" ]
