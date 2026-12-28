#!/usr/bin/env bash
# Prepare a fresh worktree: `blood lint` and `blood test` need this generated file.
set -euo pipefail

cd "$(git rev-parse --show-toplevel)"
cat pkg/php/versions/8.4.blood.in pkg/php/threads/nts.blood.in > pkg/php/php_version.blood
