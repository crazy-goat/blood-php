#!/bin/sh
# Checks all source files. Runs every step, also after a failure.
#   bin/lint.sh         check only
#   bin/lint.sh --fix   format the Python files first
cd "$(dirname "$0")/.." || exit 1
status=0
step() { echo "== $*"; "$@" || status=1; }

[ "$1" = --fix ] && step ruff format tests
# blood lint needs the generated file; any supported version is good.
[ -f pkg/php/php_version.blood ] || cat pkg/php/versions/8.4.blood.in pkg/php/threads/nts.blood.in > pkg/php/php_version.blood
step blood lint
step shellcheck bin/lint.sh bin/worktree-setup.sh pkg/php/build.sh tests/*.sh tools/abi/generate.sh tools/php-image.sh
step ruff check tests
step ruff format --check tests
for f in tests/*.php tests/fpm/*.php; do php -n -l "$f" > /dev/null || { echo "syntax error in $f"; status=1; }; done
exit $status
