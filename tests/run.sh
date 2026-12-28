#!/bin/sh
# Builds the example extensions and the types extension, and runs all tests at the same time.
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
    for p in hello money search types; do sh pkg/php/build.sh $p; done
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

# The JIT compiler depends on the types of results. Skips PHP without the JIT compiler.
jit() {
    found=
    for load in "" "-d zend_extension=opcache"; do
        flags="$load -d opcache.enable=1 -d opcache.enable_cli=1 -d opcache.jit_buffer_size=64M -d opcache.jit=$1"
        # shellcheck disable=SC2086
        [ "$("$php" -n $flags -r 'echo (opcache_get_status()["jit"]["on"] ?? false) ? "yes" : "no";' 2>/dev/null)" = yes ] && { found=1; break; }
    done
    [ -n "$found" ] || { echo "skip  jit $1: this PHP has no JIT compiler"; return; }
    types="$(cd "$OUT" && pwd)/types.so"; oracle="$(cd "$OUT" && pwd)/test/oracle.so"; to="$OUT/test/jit-$1"
    # shellcheck disable=SC2086
    if EXTENSION="$types" "$php" -n $flags -d extension="$types" tests/handlers.php > "$to.txt" 2>&1 &&
        "$php" -n $flags -d extension="$types" tests/operators.php > "$to-operators.txt" 2>&1 &&
        "$php" -n $flags -d extension="$oracle" tests/operators.php > "$to-operators.oracle" 2>&1 &&
        cmp "$to-operators.txt" "$to-operators.oracle"
    then echo "ok    jit $1"; else fail "jit $1" "jit-$1*.txt"; fi
}

jit tracing &
jit function &
compare arguments hello &
compare types types &
compare settings types &
compare operators types &
compare resources types &
for t in hello hello_world levenshtein; do check $t hello & done
for t in money search; do check $t $t & done
for t in types_errors arrays classes constants signatures intersections modern parameters calls refs objects exceptions members inherit enums state native resource_values streams handlers attributes array_memory; do check $t types & done
if [ -n "$fpm" ]; then for p in load load-opcache interrupted memory; do fpm $p & done; fi
wait
[ ! -f "$OUT/test/failed" ]
