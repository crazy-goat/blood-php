# Changelog

## [Unreleased]

### Added

- `c.elements` runs one function for `$object[$key]`, `isset`, `unset` and a write. `c.iterate` runs one function for each step of `foreach`. They are faster than the methods of `ArrayAccess` and `Iterator` in a class of an extension. See [Elements and foreach](docs/elements.md).

## [0.3.1] - 2026-12-31

### Fixed

- PHP with opcache does not stop with a segmentation fault if a class in PHP code inherits a constant from `c.constant_of` through a different class or interface in PHP code. Version 0.3.0 has this defect.
- A constant of an anonymous class can read a constant from `c.constant_of`, also with ZTS and in code that runs after the end of the request.

## [0.3.0] - 2026-12-31

### When you upgrade

- `php.Value` has the new case `.Reference`. Add it to each `match` on a `php.Value` that lists all cases.

### Added

- `c.constant_of` gives a class constant the value of a case of an enum or of a different constant.
- `m.group` adds functions and classes in a block that runs only for their calls. In an extension with many functions, a call is faster: with 1000 functions, it takes about 165 ns on an Apple silicon Mac.
- A function or a method with `&` before its name, such as `&item(string key): mixed`, returns a reference. `property_reference`, `static_property_reference`, `args.reference`, `element` and `new_reference` give a `php.Reference`.
- `m.stream_filter` adds a stream filter, and `php.filter_parts` changes its data.

### Changed

- A call is faster in an extension with many functions, also without groups: with 100 functions, about 170 ns in place of 230 ns for the last function on an Apple silicon Mac.
- A comparison, an operator and a cast of an object are faster. `sort()` of 20,000 objects takes less than half of the time: 43 ms on an Apple silicon Mac in an extension with one class.
- `property` and `is_a` of a `php.Ref` are faster for a property without a hook and for the exact name of the class.

### Fixed

- A result, an argument or a property that is much larger than `memory_limit` does not stop the PHP process with status 137. PHP gives its usual fatal error and runs the shutdown functions.
- With ZTS on Linux, a server that runs PHP in threads, such as FrankenPHP, does not stop with a segmentation fault at its end. The fault occurred after the end of the last request.

## [0.2.0] - 2026-12-29

### When you upgrade

These changes can need a change in your code:

- PHP does not start if two methods, functions or global constants of your extension have the same name.
- PHP before 8.5 does not start if your extension uses `Attribute::TARGET_CONSTANT`.
- Code that makes a `php.Ref` or a `php.Callable` from its fields does not compile.
- PHP code that your extension calls cannot switch fibers.
- Each call of a function throws `Error` if a required extension is missing.

### Added

- A parameter or a property can have no type, such as `demo_dump(value)`. A child of `Exception` can have its own default `message` and `code`.
- `m.alias` and `m.class_alias` add a second name for a function or a class.
- `m.once { o => ... }` adds constants, plain settings and `phpinfo()` lines only when PHP loads the extension. Calls do not build these values again.
- `php.warning`, `php.notice` and `php.deprecated` show a message as a function of PHP does.
- `php.write` writes output through the output buffers of PHP, as `echo`.
- `m.shared<T>` and `php.with_shared`: a Blood value that stays for the life of the process, or of the thread with ZTS, such as a cache or a table.
- `m.optional` and `m.conflicts` name extensions that start first if they exist, or cannot run together with yours. `php.has_extension` tells if PHP has one.
- `m.on_change` runs code after a setting changes. `m.on_info` adds lines of the moment to `phpinfo()`.
- `php.called_class` gives the class for `static::` in a method.
- The default value of a parameter can be a constant, a case of an enum, an array with elements or a simple expression, such as `int $flags = 1 | 2`.
- Alpine Linux (musl): the targets `linux-musl-x86_64` and `linux-musl-arm64` of `build.sh`, and a Dockerfile for Alpine in the guide.

### Changed

- The fields of `php.Ref` and `php.Callable` are private. Code outside of the package cannot make or change these values. Use the values that PHP gives you, `php.function` and `r.method`.
- PHP code that a Blood function calls cannot start, resume or suspend a fiber. PHP throws a `FiberError`.
- Calls are faster in an extension with many functions, methods and classes. With 100 functions, a call takes about half of the time.
- A call of a callback `"Class::method"` or `["Class", "method"]` with a public static method takes about half of the time, or two thirds for the array form.

### Fixed

- The documentation says that a result above the hard memory limit of PHP ends the process with status 137.
- A failed build of `build.sh` leaves no old `.so` file. The guides run `blood lint` and `blood test`.
- If the link fails, `build.sh` does not name a cause that it does not know. With `LTO=off`, it links one time.
- `build.sh` finds a debug build of PHP in each folder layout.
- `build.sh` links on Linux if the path of `pkg/php` has a comma.
- Two methods, functions or global constants with the same name stop the start of PHP with a message. Before, the class had no methods, or PHP only showed a warning.
- If a required extension is missing, a call of a function of your extension throws `Error`. Before, the function ran without the classes, constants and settings.
- `Attribute::TARGET_CONSTANT` stops the start of PHP before PHP 8.5 with a message. Before, it gave the value 0.
- The documentation says that `exit` in `on_request_start` does not stop the page.
- `!` on an object with operators in a constant expression, such as a default value of a parameter, does not crash PHP.
- A trap in Blood code does not crash PHP if a different fiber waits in a call to the extension.
- `tests/run.sh` stops if a test of `blood test` fails.
- The PHP-FPM tests with opcache load opcache on PHP 8.2 to 8.4, and stop if opcache is not on.
- Two builds at the same time give the correct extensions: the second build waits for the first one.
- A result or a property with the type `float` accepts an int, as in PHP.
- A result with the type `callable` accepts each value that PHP accepts as callable.

## [0.1.1] - 2026-12-29

### Added

- `this.read(i)` reads a property that has a `get` hook in a child class in PHP code (PHP 8.4).

### Changed

- `build.sh` uses the link-time optimization of Blood. A callback for each element of an array takes up to 28 % less time.
- `build.sh` stops if the extension has no function `get_module`.
- `LTO=off` builds without the link-time optimization, which is faster during development.

## [0.1.0] - 2026-12-29

The first release. The API can still change before version 1.0.0.

### Added

- Constants with a type, `"final int LIMIT"`, and constants with an array as the value, also global ones.
- `private(set)`, `protected(set)` and `final` for properties (PHP 8.4), and abstract static methods.
- `php.PHP_VERSION`, for a feature that only a new PHP has.
- Intersection types, such as `A&B` and `(A&B)|null`, and the types `parent` and `object|iterable`.
- Examples: the function `blood_hello` in `pkg/hello`, `pkg/money`, a class with operators, and `pkg/search`, a full-text index.
- Streams: `m.stream_protocol` and `m.remote_stream_protocol` connect a protocol such as `demo://` with a class of the extension.
- Resources with a Blood value: `m.resource`, `php.new_resource`, `with_resource` and `close_resource`. A signature can have the type `resource`.
- A guide to use the package in your own project, with Docker and GitHub Actions. The folder `pkg/php` contains its license.
- Attributes in signatures: `"demo_login(#[SensitiveParameter] string password): bool"`, also on classes, properties and constants. A class can be an attribute.
- Operators, comparison and casts for objects: `c.operators`, `c.compare` and `c.casts`.
- Blood values in objects: `c.native`, `c.native_with_clone`, `set_native` and `with_native`. PHP frees the value with the object.
- Values that stay for one request: `php.set_state` and `php.state`. `m.on_start`, `m.on_request_start`, `m.on_request_end` and `m.on_end` run code at the start and the end.
- Settings in `php.ini`: `m.setting`, `m.checked_setting`, and `php.setting_int` and similar functions. `phpinfo()` shows the version, the settings and the lines from `m.info`.
- Enums: `m.add_enum`, `c.add_case` and `c.add_case_value`. `php.enum_case` gives a case of any enum.
- Inheritance and interfaces: `c.extends` for all classes that are not final, `c.implements`, `m.interface`, and `m.depends` for the classes of a different extension.
- Classes: constants, static properties, `readonly` and `protected`, private and abstract methods, and `final`, `abstract` and `readonly` classes. An exception class can have properties and methods with `c.extends`.
- Exceptions: `php.throw_new` and `.Throw` throw any exception class, `php.caught` catches an exception of PHP code, and `m.exception` adds an exception class.
- Objects and resources: arguments, results, elements and properties. Blood can read and change properties, call methods, check classes and make objects with `php.new_object`.
- The types `object`, `iterable`, `self`, `static` and class names in signatures.
- `this.object()` gives the object of a method.
- Direct functions and methods: large strings and arrays stay in PHP memory, as a `php.Ref`.
- Calls to PHP: `php.call`, the type `callable`, named arguments and arguments by reference.
- Variadic parameters accept unknown named arguments: `args.named`.
- Union types, `mixed`, `null`, `true`, `false` and `never`.
- Parameters by reference, with `args.set`, and variadic parameters.
- PHP signatures describe functions, methods and properties: `m.function("repeat(string text, int times = 2): string", repeat)`.
- The `php` package: functions with `int`, `float`, `bool`, `string` and `array`, optional parameters, `null`, and simple classes. Array keys and destructors work as in PHP.
- PHP 8.2, 8.3, 8.4, 8.5 and 8.6, NTS and ZTS, on Linux (x86-64, arm64) and macOS (Apple silicon).
- Documentation in `docs/`, with [rules for new versions](https://github.com/crazy-goat/blood-php/blob/main/docs/stability.md).
- A mistake in the description of an extension, such as a wrong type, a reserved name or a class that already exists, stops the start of PHP with a message that shows the cause.
- Global constants: `m.constant`.
- A trap in Blood gives an `Error` with the PHP function, the cause and the place in the source. PHP continues.
