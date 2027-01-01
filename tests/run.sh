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
    sh tests/build_lock.sh
    sh tests/build_sh.sh
    sh tests/sealed.sh
    for p in hello money search types; do sh pkg/php/build.sh $p; done
    blood lint
    # Not `blood test | tail -1`: the status of a pipe is the status of its last command.
    mkdir -p "$OUT"
    blood test > "$OUT/blood-test.txt" || { cat "$OUT/blood-test.txt"; exit 1; }
    tail -1 "$OUT/blood-test.txt"
fi
rm -rf "$OUT/test" && mkdir -p "$OUT/test"
# shellcheck disable=SC2046
if [ "$(uname)" = Darwin ]; then set -- "$1" -bundle -undefined dynamic_lookup; else set -- "$1" -shared -fPIC; fi
fpm=$1; shift
# shellcheck disable=SC2046
${CC:-cc} "$@" -w -O1 -DCOMPILE_DL_ORACLE $("$config" --includes) tests/oracle/oracle.c -o "$OUT/test/oracle.so"

# The options for PHP, and the start of the names of the output files. The function jit changes them.
flags='' label=''
# Shows the end of the output files, because the files of a CI job are lost. One printf, because the tests run at the same time.
fail() {
    touch "$OUT/test/failed"
    printf '%s\n' "$(echo "FAIL  $1: see $OUT/test/$2"; tail -n 20 "$OUT/test/$3".* 2>&1 | cut -c 1-500 | sed 's/^/      /')"
}
# shellcheck disable=SC2086
run() { PHP_FLAGS="$flags" EXTENSION="$(cd "$OUT" && pwd)/$1.so" TYPES_EXTENSION="$(cd "$OUT" && pwd)/types.so" "$php" -n $flags -d extension="$(cd "$OUT" && pwd)/$1.so" "tests/$2.php"; }

# The exit status must be 0. With an .expected file, the output must be the same.
check() {
    to="$OUT/test/$label$1"
    if run "$2" "$1" > "$to.txt" 2> "$to.err" && { [ ! -f "tests/$1.expected" ] || cmp "$to.txt" "tests/$1.expected"; }
    then echo "ok    $label$1"; else fail "$label$1" "$label$1.txt" "$label$1"; fi
}
# The output must be the same as with the extension in C.
compare() {
    to="$OUT/test/$label$1"
    # Both are in the condition: with `set -e`, a crash of the first one ends this function with no message.
    if run test/oracle "$1" > "$to.oracle" 2>&1 && run "$2" "$1" > "$to.txt" 2>&1 && cmp "$to.txt" "$to.oracle"
    then echo "ok    $label$1"; else fail "$label$1" "$label$1.txt and $label$1.oracle" "$label$1"; fi
}
fpm() {
    if python3 tests/fpm/run.py "$fpm" "$OUT/test/fpm-$1" "$1" > "$OUT/test/fpm-$1.txt" 2>&1
    then echo "ok    fpm $1"; else fail "fpm $1" "fpm-$1.txt" "fpm-$1"; fi
}

all() {
    compare arguments hello &
    compare types types &
    compare settings types &
    compare operators types &
    compare resources types &
    for t in hello hello_world levenshtein; do check $t hello & done
    for t in money search; do check $t $t & done
    for t in types_errors arrays classes constants signatures intersections modern parameters calls refs objects exceptions members inherit enums state native resource_values streams filters references handlers fibers attributes array_memory shared names class_constants dependencies changes memory_limit elements; do check $t types & done
    wait
}

# All tests again with the JIT compiler. It compiles code after 2 runs, so that it compiles most of the tests.
# Skips PHP without the JIT compiler.
jit() {
    for load in "" "-d zend_extension=opcache"; do
        flags="$load -d opcache.enable=1 -d opcache.enable_cli=1 -d opcache.jit_buffer_size=64M -d opcache.jit=$1"
        # Without this, opcache does not use a file that is less than 2 seconds old.
        flags="$flags -d opcache.file_update_protection=0"
        for limit in loop func return side_exit; do flags="$flags -d opcache.jit_hot_$limit=2"; done
        # shellcheck disable=SC2086
        [ "$("$php" -n $flags -r 'echo (opcache_get_status()["jit"]["on"] ?? false) ? "yes" : "no";' 2>/dev/null)" = yes ] || continue
        label="jit-$1-"
        all
        return
    done
    echo "skip  jit $1: this PHP has no JIT compiler"
}

all
# One after the other, because the tests use much CPU.
jit tracing
jit function
if [ -n "$fpm" ]; then for p in load load-opcache interrupted memory; do fpm $p & done; fi
wait
[ ! -f "$OUT/test/failed" ]
