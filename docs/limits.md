# Limits

- For the limits of classes and enums, see [Classes](classes.md#limits) and [Enums](enums.md#limits).
- If a method with an intersection type replaces a method of a parent class, the start of PHP does not compare the two types. For an interface, PHP compares them.
- A parameter with the type `callable` cannot be by reference.
- A Blood value cannot keep a PHP value, so a class has no `get_gc` handler. Keep PHP values in a [property](classes.md#properties): PHP then finds cycles itself.
- An object works as an array and in `foreach` only through the methods of `ArrayAccess`, `Iterator` and `IteratorAggregate`. See [issue 120](https://github.com/crazy-goat/blood-php/issues/120).
- An extension cannot observe the calls of all functions, as a profiler does. See [issue 121](https://github.com/crazy-goat/blood-php/issues/121).
- An extension cannot add a transport for sockets, such as `ssl://`. PHP has no class for this, and a transport in C uses many private structures of PHP. Use a [stream protocol](streams.md), and open the socket with `php.call("stream_socket_client", ...)`.
- PHP before 8.2.20 and before 8.3.8 can stop with `zend_mm_heap corrupted` if it uses opcache, and a class or an interface in PHP code inherits a constant with an attribute, or a constant from [`constant_of`](classes.md#a-constant-with-the-value-of-a-different-constant), from a class or an interface of an extension. This is a [defect of PHP](https://github.com/php/php-src/issues/14109), also for extensions in C. Ubuntu 24.04 has PHP 8.3.6. Use a newer PHP, or do not use such a constant. In a class, you can also make the constant `private` or the class `final`.
- Windows and macOS on Intel are not supported.
- The CI tests only Linux. On Alpine Linux (musl), it tests only PHP 8.4 NTS. Run `tests/run.sh` on macOS before a release.
- PHP cannot interrupt a call to an extension. If a call continues for more than 2 seconds after `max_execution_time`, PHP stops the process. The setting `hard_timeout` changes these 2 seconds. This is also true for extensions in C.
- PHP code that a Blood function calls cannot start, resume or suspend a [fiber](calls.md#fibers). After a fatal error in such code, the shutdown functions of the request cannot do it either.
- The memory that Blood uses does not count for `memory_limit`.
- If a value that the package copies to PHP memory is too large for `memory_limit`, PHP gives its usual fatal error and runs the shutdown functions, as for `str_repeat`. For example, with `memory_limit=8M`, a result of 50 MB gives `Allowed memory size of 8388608 bytes exhausted`. If `disable_functions` has `str_repeat`, PHP gets an `Error` in place of the fatal error. If code catches it, a property or a state that got the value has an empty string or an empty array.
- The current PHP releases also have a hard memory limit: two times `memory_limit`, or `memory_limit` + 1 GB if `memory_limit` is more than 1 GB. Above it, PHP prints one line and ends the process with status 137. No shutdown function and no `on_request_end` runs. The package does not check a value of less than 16 KB. So this can still occur if one call copies very many small values one by one, for example with `push` on a `php.Ref`.

## Speed

A call to an extension in Blood costs more than a call to an extension in C, because the package copies the arguments. For a method, it also copies all properties of the object. For large values, use a [direct function](large-values.md). `describe` runs for each call. On an Apple silicon Mac, with PHP 8.6, a call to a small function takes:

| Extension | One call |
| --- | --- |
| 1 function | about 115 ns |
| 3 functions and an array constant with 1000 elements, in `m.once` | about 115 ns |
| 100 functions and 50 string constants, in `m.once` | about 165 ns for the first function, 180 ns for the last one |
| 100 functions in groups of 10 | about 125 ns for the first function, 140 ns for the last one |
| 1000 functions in groups of 25 | about 165 ns for the first function, 175 ns for the last one |
| 1 function and 100 string constants, outside `m.once` | about 1040 ns |
| 1 function and an array constant with 1000 elements, outside `m.once` | about 6500 ns |

Put [constants](constants.md) in a `m.once` block. Then they cost nothing during a call. A function that PHP does not call costs about 1 ns for each call, and a class costs less than 1 ns. In an extension with many functions, put them in [groups](first-extension.md#many-functions). Then a call runs only the group of its function. A signature that you build with string interpolation costs much more, because `describe` builds it for each call:

```blood
// Fast: a call only counts this function.
m.function("twice(int value): int", twice)
// Slow: each call of a function in the same group builds this text.
m.function("$prefix(int value): int", twice)
```

An operator, a comparison and a cast also run only the group of their class. A request hook, a change of a setting, the end of a resource, and the start and the end of a shared value run all of `describe`. The test extension `types` has many functions, classes and built signatures. Without groups, a call took about 3.0 µs. With groups, a call takes about 0.17 µs, and a comparison of two objects takes about 0.19 µs. `sort()` of 20,000 objects takes about 56 ms. In an extension with one class and one function, it takes about 43 ms.

Use an extension for work that takes much longer than the call itself.
