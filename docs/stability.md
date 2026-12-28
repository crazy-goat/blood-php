# Stable parts and version numbers

The package follows [Semantic Versioning](https://semver.org/). From version 1.0.0, an update of your extension to a new minor or patch version needs no change in your code.

## What is stable

- The public functions and types of the package `php` that these pages describe.
- The form of the signatures, for example `"repeat(string text, int times = 2): string"`.
- The two entry functions of an extension: `get_module` and `php_ext_describe`.
- The arguments and the environment variables of `pkg/php/build.sh` on the page [Build](build.md).

## What can change in each version

- Functions and files that these pages do not describe. The folder `pkg/php/versions` is an example.
- The text of error messages.
- The speed and the use of memory.
- The packages `hello`, `money`, `search` and `types`. They are examples and tests.

## PHP versions

A new minor version can add a PHP version. It can also remove a PHP version, but only after the PHP project ended its support. The [changelog](../CHANGELOG.md) shows both. See [PHP versions](php-versions.md) for the dates.

## Blood versions

Blood has no stable version yet. Each version of this package works with one version of Blood, which is on the page [Your first extension](first-extension.md#before-you-start). For a different version of Blood, use a version of the package that supports it.

An extension that you built continues to work. PHP does not need Blood to load it.
