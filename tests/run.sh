#!/bin/sh
# Builds the hello and types extensions and runs all tests at the same time.
#   tests/run.sh             all tests
#   tests/run.sh PHP_FPM     also the PHP-FPM tests, with this php-fpm program
#   tests/run.sh --no-build  first argument: use the extensions that are already in out/
set -e
cd "$(dirname "$0")/.."
if [ "$1" = --no-build ]; then shift; else
    sh pkg/php/build.sh hello
    sh pkg/php/build.sh types
    blood lint
    blood test | tail -1
fi
rm -rf out/test && mkdir -p out/test

# Runs a test and writes its result. With an .expected file, the output must be the same.
check() {
    if php -n -d extension="$PWD/out/$2.so" "tests/$1.php" > "out/test/$1.txt" 2> "out/test/$1.err" &&
        { [ ! -f "tests/$1.expected" ] || cmp "out/test/$1.txt" "tests/$1.expected"; }
    then echo "ok    $1"; else echo "FAIL  $1: see out/test/$1.txt"; touch out/test/failed; fi
}
fpm() {
    if python3 tests/fpm/run.py "$2" "out/test/fpm-$1" "$1" > "out/test/fpm-$1.txt" 2>&1
    then echo "ok    fpm $1"; else echo "FAIL  fpm $1: see out/test/fpm-$1.txt"; touch out/test/failed; fi
}

for t in hello arguments levenshtein; do check $t hello & done
for t in types types_errors arrays classes; do check $t types & done
if [ -n "$1" ]; then for p in load load-opcache interrupted memory; do fpm $p "$1" & done; fi
wait
[ ! -f out/test/failed ]
