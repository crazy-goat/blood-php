# blood-php

Write PHP extensions in [Blood](https://github.com/anomalyco/blood), with no C source.

```blood
namespace demo

@export("get_module")
pub fn get_module() -> Option<std.ffi.MutPtr<u8>> {
    provide { php.Runtime, std.Unsafe } { php.load(describe) }
}

fn describe() -> php.Module {
    let m = php.module("blood_demo", "0.1.0")
    m.function("demo_double", [php.int("n")], .Int, double)
    m
}

fn double(args: php.Args) -> php.Value { .Int(args.int(0) * 2) }
```

```bash
sh pkg/php/build.sh demo
php -d extension="$PWD/out/demo.so" -r 'echo demo_double(21), "\n";'
```

The result is a normal PHP extension. It does not use PHP FFI.

- PHP 8.2, 8.3, 8.4, 8.5 and 8.6, NTS and ZTS
- Linux on x86-64 and arm64, macOS on Apple silicon
- Functions, arrays and simple classes. The [roadmap](ROADMAP.md) shows what comes next.

This project is young. The API can change before version 1.0.

## Documentation

- [Your first extension](docs/first-extension.md)
- [All pages](docs/README.md)
- Examples: [`pkg/hello`](pkg/hello), [`pkg/types`](pkg/types)

## License

[MIT](LICENSE)
