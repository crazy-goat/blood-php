# blood-php

`php` is a [Blood](https://github.com/anomalyco/blood) package for PHP extensions. You write the extension in Blood, with no C source.
You describe your functions and classes. The package reads the arguments, checks the types and gives the results to PHP.

The result is a normal PHP extension. You load it with `extension=`. It does not use PHP FFI.

This project is an experiment. Do not use it in production.

## Supported versions

| Item | Tested | Not tested |
| --- | --- | --- |
| Blood | 0.0.25 | other versions |
| PHP | 8.5 and 8.6, NTS, 64-bit | ZTS |
| macOS on arm64 | PHP 8.6 | PHP 8.5 |
| Linux on x86-64 | PHP 8.5, built on macOS and linked on Linux | PHP 8.6, a full build on Linux |

PHP refuses to load an extension that you built for a different PHP version. Build one file for each PHP version.

## Requirements

- Blood
- `php-config`, for a build with the PHP version of your machine
- `clang` on macOS, or `cc` on Linux. The compiler only links the extension.
- Python 3, only for the PHP-FPM tests

## Write an extension

1. Clone this repository and open its folder.
2. Make the file `pkg/demo/package.blood`:

   ```blood
   /// My first PHP extension.
   Package {
       name: "demo"
       caps: []
       deps: [Dep { name: "php", allow_ffi: true }]
       ffi: .Some { value: Ffi { symbols: ["get_module"] } }
   }
   ```

3. Make the file `pkg/demo/demo.blood`:

   ```blood
   namespace demo

   @export("get_module")
   pub fn get_module() -> std.ffi.MutPtr<u8> {
       let m = php.module("blood_demo", "0.1.0")
       m.function("demo_repeat", [php.string("text"), php.int_or("times", 2)], .Str, repeat)
       provide { php.Runtime, std.Unsafe } { m.register() }
   }

   fn repeat(args: php.Args) -> php.Value {
       if args.int(1) < 0 { return .BadArg { arg: 1u32, message: "must be greater than or equal to 0" } }
       let out = Vec.new<u8>()
       for _ in 0..args.int(1) {
           for b in args.bytes(0) { out.push(b) }
       }
       .Str(out)
   }
   ```

4. Build the extension:

   ```bash
   sh pkg/php/build.sh demo
   ```

5. Call the function:

   ```bash
   php -d extension="$PWD/out/demo.so" -r 'echo demo_repeat("ab", 3), "\n";'
   ```

   PHP prints `ababab`.

To use the package in your own workspace, copy the folder `pkg/php`. Blood refuses `std.Unsafe` in a downloaded package, so the folder must be a member of your workspace.

[`pkg/hello`](pkg/hello) is a small example. [`pkg/types`](pkg/types) uses all types, arrays and classes.

## Parameters and results

| PHP type | Parameter | Optional parameter | Read the argument | Result type | Result value |
| --- | --- | --- | --- | --- | --- |
| `int` | `php.int("n")` | `php.int_or("n", 1)` | `args.int(0)` | `.Int` | `.Int(5)` |
| `float` | `php.float("x")` | `php.float_or("x", 1.5)` | `args.float(0)` | `.Float` | `.Float(0.5)` |
| `bool` | `php.bool("b")` | `php.bool_or("b", true)` | `args.bool(0)` | `.Bool` | `.Bool(true)` |
| `string` | `php.string("s")` | `php.string_or("s", "x")` | `args.bytes(0)` | `.Str` | `.Str(bytes)` |
| `array` | `php.array("a")` | `php.array_or_empty("a")` | `args.array(0)` | `.Array` | `.Array(array)` |
| `void` | | | | `.Void` | `.Null` |

- Arguments have numbers from 0.
- A PHP string can hold any bytes, so Blood gets it as bytes and not as text.
- `php.int("n").nullable()` also accepts `null`. `php.int("n").or_null()` is optional and has the default value `null`.
- Use `args.is_null(0)` before you read an argument that can be `null`.
- The result types `.MaybeInt`, `.MaybeFloat`, `.MaybeBool`, `.MaybeStr` and `.MaybeArray` also accept `.Null`.

### Arrays

`php.Array` is a copy of the PHP array. A change does not reach the array of the caller.

```blood
fn squares(args: php.Args) -> php.Value {
    let out = php.Array.new()
    for e in args.array(0).items { out.push(.Int(e.value.int() * e.value.int())) }
    .Array(out)
}
```

Use `push`, `set` and `set_int` to add values. Use `get` and `get_int` to find a value. An array can hold `null`, `bool`, `int`, `float`, `string` and other arrays, but not objects.

## Classes

```blood
fn counter() -> php.Class {
    let c = php.class("Demo\\Counter")
    c.private_property(php.int_or("count", 0))
    c.property(php.int_or("step", 1))
    c.constructor([php.int_or("start", 0)], construct)
    c.method("add", [], .Int, add)
    c
}

fn construct(mut this: php.Object, args: php.Args) -> php.Value {
    this.set(0, .Int(args.int(0)))
    .Null
}

fn add(mut this: php.Object, _args: php.Args) -> php.Value {
    this.set(0, .Int(this.int(0) + this.int(1)))
    .Int(this.int(0))
}
```

Add the class in `get_module` with `m.class(counter())`. Use `static_method` for a static method. Its function gets only `args`.

- Properties have numbers from 0, in the order in which you add them.
- The state of an object is in its PHP properties. Because of this, `clone`, `serialize` and `var_dump` work.
- `this` is a copy of the properties. The package writes the changed properties to PHP after the method. If the method gives an error, the object does not change.
- A class is always `final` and does not allow dynamic properties.

## Errors

| Blood | PHP |
| --- | --- |
| `.BadArg { arg: 0u32, message: "must not be empty" }` | `ValueError`, with the names of the function and the argument |
| `.Error("The file is not valid")` | `Error` with your message |
| A trap, for example a failed `assert` or an integer overflow | `Error` with the message `Blood trap` |

PHP continues after a trap, but the memory of that call stays in use until the process ends. Use `.BadArg` and `.Error` for problems that you expect.

## Limits

- Inheritance, interfaces, and objects as arguments or results are not supported.
- A call is slower than a call to a C extension. The package copies all arguments. For a method, it also copies all properties of the object.
- PHP cannot interrupt a call to an extension. If a call continues for more than 2 seconds after `max_execution_time`, PHP stops the process. The setting `hard_timeout` changes these 2 seconds. This is also true for C extensions.
- PHP-FPM workers keep the memory of traps. Set `pm.max_requests`, so that PHP-FPM starts new workers from time to time.

## Build for Linux on macOS

1. Build the library on macOS:

   ```bash
   sh pkg/php/build.sh demo 8.5 linux-x86_64
   ```

2. Copy the project folder, with `out/libdemo.a`, to the Linux machine.
3. Link the extension on Linux:

   ```bash
   sh pkg/php/build.sh demo link
   ```

## Tests

Run all tests:

```bash
tests/run.sh
```

To include the PHP-FPM tests, give the path of `php-fpm`:

```bash
tests/run.sh /opt/homebrew/sbin/php-fpm
```

If you run `blood lint` or `blood test` directly in a new clone, first run `pkg/php/build.sh`. It makes the file `pkg/php/php_version.blood`.

## Folders

| Folder | Content |
| --- | --- |
| `pkg/php` | The `php` package and its build script |
| `pkg/php/versions` | The differences between PHP versions |
| `pkg/hello` | A small example extension |
| `pkg/types` | An extension for the tests |
| `tests` | The tests |
| `experiments/with-c` | The first version, with a thin C layer. It made `hello.expected` and `arguments.expected`. |
| `experiments/without-library` | The same extension in Blood only, before the `php` package |
