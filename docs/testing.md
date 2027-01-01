# Tests

| Command | What it does |
| --- | --- |
| `tests/run.sh` | Builds the extensions and runs all tests with your PHP |
| `tests/run.sh /path/to/php-fpm` | The same, and the PHP-FPM tests. They need Python 3. |
| `tests/matrix.sh` | Runs the tests on all PHP versions, NTS and ZTS. It needs Docker. |
| `tests/matrix.sh 8.3-nts` | The same for one version |
| `tests/matrix.sh 8.4-nts-alpine` | The same on Alpine Linux (musl) |
| `tests/matrix.sh 8.4-zts` | The same with ZTS. It also runs the tests with threads. |
| `python3 tests/docs.py` | Builds and calls the examples of the documentation. The CI runs it with PHP 8.3 and 8.6. |
| `tools/abi/generate.sh --check` | Compares the version files with the header files of PHP. It needs Docker. |

In a new clone, `blood lint` and `blood test` need the file `pkg/php/php_version.blood`. `pkg/php/build.sh` makes it.

## Tests with threads

For each ZTS version, `tests/matrix.sh` also starts `tests/threads/run.php` in the image of [FrankenPHP](https://frankenphp.dev/), a web server that runs PHP in threads. The server has 8 threads:

- The requests of one test wait for each other, so all 8 threads run at the same time. Each thread checks that its state, shared values, native values, resources and settings do not change.
- All threads run the other tests at the same time. Each answer must be the same as the output of the command line. Tests that start a process or print times are not in this list. No test measures the memory of the process here, because all threads use it.
- The server runs without opcache, with opcache and the JIT compiler, and with worker threads.
- At the end, the server must stop with status 0.

If the extensions for a version are in `out/8.4-zts`, this command runs only these tests. The last number is the number of rounds for each thread:

```bash
docker run --rm -e OUT=out/8.4-zts -v "$PWD:/src" -w /src dunglas/frankenphp:1-php8.4 php tests/threads/run.php 2000
```

## A long test

Before a release, run a long test with PHP-FPM. It checks each answer, that no worker stops, and that the memory does not grow by 1 MB or more:

```bash
tests/run.sh
python3 tests/fpm/run.py /path/to/php-fpm out/long load-opcache 2000000
```

The last number is the number of requests. The test first sends a quarter of this number to warm up.

On 31 December 2026, before version 0.3.1, this test passed with opcache on Linux x86-64 with PHP 8.2 NTS, 8.4 NTS and 8.6 ZTS. Each run had 625,000 requests and 4 workers. No answer was wrong, no worker stopped, and the memory of a worker grew by 64 KB at most. Versions 0.2.0 and 0.3.0 passed the same test.

## A test for wrong memory access

Before a release, run the tests of `types` under [valgrind](https://valgrind.org/):

```bash
USE_ZEND_ALLOC=0 ZEND_DONT_UNLOAD_MODULES=1 PHP_FLAGS="-d pcre.jit=0" OUT=out EXTENSION=$PWD/out/types.so TYPES_EXTENSION=$PWD/out/types.so \
    valgrind --trace-children=yes --leak-check=no php -n -d pcre.jit=0 -d extension=$PWD/out/types.so tests/calls.php
```

PHP does not use its own memory manager in this test. So the checks of `memory_limit` and of the process memory fail, and a test stops there. Remove `exit(1)` from a copy of the test to run all of it, and look only at the errors of valgrind.

On 31 December 2026, before version 0.3.1, valgrind found no error in the 35 tests of `types` with PHP 8.4 NTS on Linux x86-64. This run had no JIT compiler and no opcache.

## What the tests compare

- `tests/oracle` is the same extension in C, with the macros of PHP. `arguments`, `types`, `settings` and `operators` must give the same output in Blood and in C.
- `tests/docs.py` builds the examples from this documentation.
- `tests/project.py` follows [the guide for your own project](own-project.md) in an empty folder. With `--docker`, it builds the Docker image of the guide. This needs BuildKit.
- `calls` compares callbacks and calls from Blood with the same calls in PHP. It also ends requests in the middle of a call.
- `handlers` checks errors in operators, comparisons and casts, child classes, and the memory.
- `elements` compares `$object[$key]` and `foreach` with the same class in PHP, and checks child classes and errors.
- `tests/run.sh` runs all tests three times: without the JIT compiler of PHP, with `opcache.jit=tracing` and with `opcache.jit=function`. The names of the tests with the JIT compiler start with `jit-`. If PHP has no JIT compiler, `tests/run.sh` skips them. Some tests start a second PHP process with `tests/child.php`. This process has the same options for the JIT compiler.
- `fibers` checks that no fiber can change during a call, and that a trap in a fiber goes to the correct call.
- `attributes` compares the reflection of attributes with the same code in PHP, and checks the effects of the attributes of PHP.
- `resources` compares resources with the same resources in C. `resource_values` checks their Blood values: one use at a time, errors, the end of the request, and that the memory does not grow.
- `streams` compares a protocol for files in memory with the same class in PHP code.
- `native` checks Blood values in objects, also with `clone` and errors, and that the memory does not grow.
- `state` checks the values of a request, and the code at the start and the end, in separate processes.
- `intersections` compares intersection types, `parent` and `object|iterable` with the same types in PHP.
- `modern` compares constants with types and arrays, `private(set)`, `final` properties and abstract static methods with the same classes in PHP.
- `signatures` and `parameters` compare Blood with the same functions in PHP: types, conversions, references and errors.
- `money`, `search`, `hello` and `hello_world` test the [examples](examples.md).
- `arrays`, `classes` and `levenshtein` compare Blood with plain PHP code, also with random data.
- The PHP-FPM tests send many requests. They also stop calls in the middle, with a memory limit, a time limit, `exit` and a trap. `tests/matrix.sh` runs them with the official PHP-FPM image of each version. This image is NTS for PHP 8.2 to 8.5 and ZTS for PHP 8.6.
