# blood-php

A Blood package for PHP extensions with no C source. Read the issues on GitHub for the next step and `docs/` for the behaviour. `ROADMAP.md` shows the steps that are done.

## Commands

```bash
sh pkg/php/build.sh hello        # build one extension for the local PHP
tests/run.sh                     # all tests with the local PHP
tests/run.sh "$(command -v php-fpm)"   # also PHP-FPM
tests/matrix.sh                  # all PHP versions, NTS and ZTS (Docker)
tests/docs.py                    # build the examples from the documentation
tests/project.py                 # follow docs/own-project.md in an empty folder
tools/abi/generate.sh --check    # version files against the PHP headers (Docker)
bin/lint.sh                      # blood lint, shellcheck, ruff, php -l
```

`blood lint` and `blood test` need `pkg/php/php_version.blood`. `build.sh` and `bin/lint.sh` make it.

## Rules

- Do one issue in one change: code, tests, documentation, `CHANGELOG.md`.
- Everything must work on all supported PHP versions, NTS and ZTS. Run `tests/matrix.sh`.
- Do not edit `pkg/php/versions/*`. Change `tools/abi/version.c` and run `tools/abi/generate.sh`.
- Each fixed position in `zend.blood` needs a `SAME` check in `tools/abi/version.c`.
- Compare the behaviour with PHP or with `tests/oracle`. Do not write expected output from memory.
- Write the documentation in Simplified Technical English (ASD-STE100).
