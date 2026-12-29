# Limits

- For the limits of classes and enums, see [Classes](classes.md#limits) and [Enums](enums.md#limits).
- If a method with an intersection type replaces a method of a parent class, the start of PHP does not compare the two types. For an interface, PHP compares them.
- A function cannot return a reference. A parameter with the type `callable` cannot be by reference.
- PHP before 8.2.20 and before 8.3.8 can stop with `zend_mm_heap corrupted` if it uses opcache, and a class or an interface in PHP code inherits a constant with an attribute from a class or an interface of an extension. This is a [defect of PHP](https://github.com/php/php-src/issues/14109), also for extensions in C. Ubuntu 24.04 has PHP 8.3.6. Use a newer PHP, or do not give the constant an attribute. In a class, you can also make the constant `private` or the class `final`.
- Windows and macOS on Intel are not supported.
- The CI tests only Linux. Run `tests/run.sh` on macOS before a release.
- PHP cannot interrupt a call to an extension. If a call continues for more than 2 seconds after `max_execution_time`, PHP stops the process. The setting `hard_timeout` changes these 2 seconds. This is also true for extensions in C.
- PHP code that a Blood function calls cannot start, resume or suspend a [fiber](calls.md#fibers).
- The memory that Blood uses does not count for `memory_limit`.

## Speed

A call to an extension in Blood costs more than a call to an extension in C, because the package copies the arguments. For a method, it also copies all properties of the object. For large values, use a [direct function](large-values.md). On an Apple silicon Mac, a call to a small function takes about 125 ns in an extension with 3 functions, and about 400 ns in an extension with 100 functions and 50 constants. The reason is that `describe` runs for each call.

Use an extension for work that takes much longer than the call itself.
