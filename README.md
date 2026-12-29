# blood-php

Write PHP extensions in [Blood](https://github.com/anomalyco/blood), with no C source.

```blood
namespace demo

@export("get_module")
pub fn get_module() -> Option<std.ffi.MutPtr<u8>> {
    provide { php.Runtime, std.Unsafe } { php.load() }
}

@c_fn("php_ext_describe")
fn entry(call: u64, ret: u64) -> u64 {
    provide { std.Unsafe } { provide { php.Host } { php.run(call, ret, describe) } }
}

fn describe(mut m: php.Module) {
    m.extension("blood_demo", "0.1.0")
    m.function("demo_double(int n): int", double)
}

fn double(mut args: php.Args) -> php.Value { .Int(args.int(0) * 2) }
```

```bash
sh pkg/php/build.sh demo
php -d extension="$PWD/out/demo.so" -r 'echo demo_double(21), "\n";'
```

The result is a normal PHP extension. It does not use PHP FFI.

- PHP 8.2, 8.3, 8.4, 8.5 and 8.6, NTS and ZTS
- Linux (glibc, and musl such as Alpine) on x86-64 and arm64, macOS on Apple silicon
- Functions, arrays, classes, interfaces, enums, attributes, operators, exceptions, settings and calls to PHP.

The [limits](docs/limits.md) show what does not work. The package has no version 1.0 yet, so a new minor version can change the API. The page [Stable parts and version numbers](docs/stability.md) shows what can change in a new version.

## Documentation

- [Your first extension](docs/first-extension.md)
- [Use the package in your own project](docs/own-project.md)
- [All pages](docs/README.md)
- [Examples](docs/examples.md): functions, a class, a full-text index

## License

[MIT](LICENSE)
