# Roadmap

The goal: an extension in Blood can use all features of PHP that an extension in C can use.

The steps go from the easiest to the most difficult. Each step is one change. A step is done when:

1. The code works on all supported PHP versions, NTS and ZTS.
2. Tests compare it with PHP itself or with an extension in C.
3. A page in `docs/` describes it, with an example that the tests build.

| Step | Feature | State |
| --- | --- | --- |
| 1 | PHP 8.2, 8.3, 8.4, 8.5 and 8.6, NTS and ZTS, x86-64 and arm64 | done |
| 2 | Public repository, license, CI for all PHP versions | done |
| 3 | Clear errors: the function name and the cause in place of `Blood trap` | done |
| 4 | Constants of a module | done |
| 5 | Functions described with a PHP signature: `"repeat(string text, int times = 2): string"` | done |
| 6 | Union types, `mixed`, by-reference and variadic parameters | done |
| 7 | Calls from Blood to PHP functions and callables, unknown named arguments | done |
| 8 | PHP values without a copy: large strings and arrays | done |
| 9 | Objects as arguments and results: properties, methods, `new` | done |
| 10 | Exceptions: throw any class, catch, exception classes of the module | done |
| 11 | Classes: constants, static properties, readonly, protected, abstract | done |
| 12 | Interfaces, inheritance, `Countable`, `ArrayAccess`, `IteratorAggregate` | done |
| 13 | Enums | done |
| 14 | INI settings and `phpinfo()` | done |
| 15 | Start and end of the process and of a request, state for one request | done |
| 16 | Native data in an object, with cleanup | done |
| 17 | Object handlers: operators, comparison, casts, `clone` | done |
| 18 | Attributes | done |
| 19 | Resources | done |
| 20 | Streams | done |
| 21 | Long tests, rules for new versions, documentation for the first release | done |
| 22 | `$object[$key]` and `foreach` without methods | done |

The [issues](https://github.com/crazy-goat/blood-php/issues) show the work that comes next. The [examples](docs/examples.md) show functions, a class and a practical extension.
