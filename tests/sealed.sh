#!/bin/sh
# Code outside of the package `php` must not make a `php.Ref` or a `php.Callable` from numbers, or change one.
set -e
cd "$(dirname "$0")/.."
dir=${OUT:-out}/sealed
rm -rf "$dir" && mkdir -p "$dir/pkg/forge"
cp -R pkg/php "$dir/pkg/php"
cat pkg/php/versions/8.4.blood.in pkg/php/threads/nts.blood.in > "$dir/pkg/php/php_version.blood"
echo 'Workspace { members: ["pkg/*"] }' > "$dir/workspace.blood"
cat > "$dir/pkg/forge/package.blood" <<'PACKAGE'
Package {
    name: "forge"
    caps: []
    deps: [Dep { name: "php", allow_ffi: true }]
}
PACKAGE
cd "$dir"
reject() {
    printf 'namespace forge\n\npub fn forge(r: php.Ref) -> php.Ref {\n    %s\n}\n' "$1" > pkg/forge/forge.blood
    if blood lint > lint.txt 2>&1 || ! grep -qE 'privacy_violation|sealed_field' lint.txt; then
        cat lint.txt
        echo "FAIL  sealed: this code is not rejected: $1"
        exit 1
    fi
}
reject 'php.Ref { value: 4096u64, type_: 776u32, own: false }'
reject 'let c = php.Callable { name: .None, value: 4096u64, type_: 776u32 }
    r'
reject 'let out = r
    out.value = 4096u64
    out'
echo "ok    sealed"
