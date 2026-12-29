#!/bin/sh
# Two builds at the same time must give a library for their own PHP version. Also, the lock of a stopped
# build must not block the next build. A false `blood` program makes the two builds run at the same time.
set -e
cd "$(dirname "$0")/.."
dir=${OUT:-out}/build-lock
rm -rf "$dir" && mkdir -p "$dir/bin"
dir=$(cd "$dir" && pwd)
# A copy of the package, so that this test does not change php_version.blood of other builds.
cp -R pkg/php "$dir/php"
rm -rf "$dir/php/.build-lock"
# The false program waits, and then writes the file that it compiles to the output file.
cat > "$dir/bin/blood" <<'END'
#!/bin/sh
for last; do :; done
sleep 1
cat "$LIB/php_version.blood" > "$last"
END
chmod +x "$dir/bin/blood"
build() { PATH="$dir/bin:$PATH" LIB="$dir/php" OUT="$dir/$1" sh "$dir/php/build.sh" hello "$1" linux-x86_64; }

# The lock of a build that was killed: the owner does not run.
sh -c : & dead=$!
wait "$dead"
mkdir "$dir/php/.build-lock" && : > "$dir/php/.build-lock/$dead"

build 8.2 & first=$!
build 8.6 & second=$!
wait "$first"
wait "$second"
for v in 8.2 8.6; do
    cat "pkg/php/versions/$v.blood.in" pkg/php/threads/nts.blood.in | cmp - "$dir/$v/libhello.a" ||
        { echo "FAIL  build lock: the library for PHP $v has a different version"; exit 1; }
done
[ ! -e "$dir/php/.build-lock" ] || { echo "FAIL  build lock: the lock is still there"; exit 1; }
echo "ok    build lock"
