# Stable parts and version numbers

The package follows [Semantic Versioning](https://semver.org/). The number of a version has three parts: major, minor and patch.

| Version | When you must change your code |
| --- | --- |
| Before 1.0.0 | A new minor version, such as 0.2.0, can need a change. A new patch version, such as 0.1.1, needs no change. |
| From 1.0.0 | Only a new major version, such as 2.0.0, can need a change. |

These rules are for the parts of the package in the next section. A [new version of Blood](#blood-versions) has its own rule. The [changelog](../CHANGELOG.md) shows each change that you must make.

## What the rules include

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

A new version of Blood can change the language, so your own Blood code can also need a change. Thus the package uses a new version of Blood only in a new minor or major version, also from 1.0.0.

An extension that you built continues to work. PHP does not need Blood to load it.
