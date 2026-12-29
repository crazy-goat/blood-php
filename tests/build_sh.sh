#!/bin/sh
# Tests of build.sh with false programs for `blood`, `cc`, `uname`, `nm` and `php-config`.
set -e
cd "$(dirname "$0")/.."
# A folder with a comma and a space, as an absolute path.
dir=${OUT:-out}/build-sh
rm -rf "$dir" && mkdir -p "$dir/a,b c/bin" "$dir/a,b c/include/main"
dir=$(cd "$dir/a,b c" && pwd)
cp -R pkg/php "$dir/php"
rm -rf "$dir/php/.build-lock"
fail() { cat "$dir/log"; echo "FAIL  build.sh: $1"; exit 1; }
tool() { cat > "$dir/bin/$1"; chmod +x "$dir/bin/$1"; }
tool blood <<'END'
#!/bin/sh
for last; do :; done
: > "$last"
END
tool uname <<'END'
#!/bin/sh
echo Linux
END
tool nm <<'END'
#!/bin/sh
echo "0 T get_module"
END
# As the C compiler: it splits the value of -Wl, at each comma, and the linker must find its version script.
tool cc <<'END'
#!/bin/sh
echo link >> "$DIR/links"
[ -z "$BROKEN" ] || { echo "true error" >&2; exit 1; }
args=$(for a; do case "$a" in (-Xlinker) ;; (-Wl,*) printf '%s\n' "${a#-Wl,}" | tr , '\n' ;; (*) printf '%s\n' "$a" ;; esac; done)
script=$(printf '%s\n' "$args" | sed -n 's/^--version-script=//p; /^--version-script$/{n;p;}')
[ -f "$script" ] || { echo "cannot open linker script file $script" >&2; exit 1; }
for out; do :; done
: > "$out"
END
tool php-config <<'END'
#!/bin/sh
case "$1" in
    --version) echo 8.4.0 ;;
    --include-dir) echo "$DIR/include" ;;
    --extension-dir) echo /usr/lib/php/20240924 ;;
esac
END
build() {
    rm -f "$dir/links"
    status=0
    DIR="$dir" PATH="$dir/bin:$PATH" PHP_CONFIG=php-config OUT="$dir/out" sh "$dir/php/build.sh" hello > "$dir/log" 2>&1 || status=$?
}
header() { echo "#define ZEND_DEBUG $1" > "$dir/include/main/php_config.h"; }

header 0
build
[ "$status" = 0 ] || fail "the link in a folder with a comma and a space"

header 1
: > "$dir/out/hello.so"
build
if [ "$status" = 0 ] || ! grep -q "debug builds of PHP are not supported" "$dir/log"; then fail "a debug build of PHP"; fi
[ ! -e "$dir/out/hello.so" ] || fail "a failed build leaves the old hello.so"

header 0
BROKEN=1 LTO=off build
if [ "$status" = 0 ] || [ "$(cat "$dir/log")" != "true error" ] || [ "$(wc -l < "$dir/links")" -ne 1 ]; then
    fail "a failed link with LTO=off"
fi
BROKEN=1 LTO=full build
message="build.sh: the link failed; trying again without link-time optimization"
if [ "$status" = 0 ] || [ "$(wc -l < "$dir/links")" -ne 2 ] || ! grep -qx "$message" "$dir/log"; then
    fail "a failed link with link-time optimization"
fi
echo "ok    build.sh"
