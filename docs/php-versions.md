# PHP versions

The `php` package supports each PHP version that gets fixes from the PHP project, also if it gets only security fixes.

| PHP | Support on 28 December 2026 | End of support |
| --- | --- | --- |
| 8.2 | security fixes | 31 December 2026 |
| 8.3 | security fixes | 31 December 2027 |
| 8.4 | bug fixes | 31 December 2028 |
| 8.5 | bug fixes | 31 December 2029 |
| 8.6 | bug fixes | 31 December 2030 |

The dates come from [php.net](https://www.php.net/supported-versions.php).

## One file for each PHP

An extension works only with the PHP version that you built it for. For example, an extension for PHP 8.4 does not load in PHP 8.5. This is a rule of PHP.

PHP also has two kinds:

- **NTS** (not thread-safe) is the usual kind, for example for PHP-FPM.
- **ZTS** (thread-safe) is for servers that run PHP in threads, for example FrankenPHP.

An extension for NTS does not load in ZTS. This command shows the kind of your PHP:

```bash
php -r 'echo PHP_ZTS ? "ZTS" : "NTS", "\n";'
```

`pkg/php/build.sh` finds the version and the kind with `php-config`. You do not change the source of your extension.

Debug builds of PHP are not supported.

## One source for all versions

Some features need a new PHP, for example `private(set)`. `php.PHP_VERSION` is the version that you build for: `80400` for PHP 8.4. Use it to describe a class for each version:

```blood
fn account(mut c: php.Class) {
    c.property(if php.PHP_VERSION >= 80400u32 { "private(set) int balance = 0" } else { "private int balance = 0" })
    c.method("balance(): int") { this, _args => .Int(this.int(0)) }
}
```

## Where the differences are

| File | Content |
| --- | --- |
| `pkg/php/versions/X.Y.blood.in` | Sizes and positions in the structures of one PHP version |
| `pkg/php/threads/nts.blood.in`, `zts.blood.in` | Access to the global data of PHP |
| `pkg/php/zend.blood` | Everything that is the same in all versions |

`build.sh` joins one file of each kind into `pkg/php/php_version.blood`.

Do not edit the files in `versions`. The program `tools/abi/version.c` makes them from the header files of PHP. It also contains a check for each position that `zend.blood` uses. If a PHP version changes one of these positions, the program does not compile.

## Add a PHP version

1. Add the version to the lists in `tools/abi/generate.sh` and `tests/matrix.sh`.
2. Make the new file:

   ```bash
   tools/abi/generate.sh
   ```

3. If the compiler reports a failed check, move that position from `zend.blood` to `tools/abi/version.c`.
4. Run the tests on all versions:

   ```bash
   tests/matrix.sh
   ```

5. Add the version to the table on this page.
