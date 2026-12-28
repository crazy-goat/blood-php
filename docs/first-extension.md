# Your first extension

This page makes an extension with one function.

## Before you start

You need these programs:

- [Blood](https://github.com/anomalyco/blood) 0.0.25
- PHP 8.2 or newer, with `php-config`
- `clang` on macOS, or `cc` on Linux

## Steps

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
   pub fn get_module() -> Option<std.ffi.MutPtr<u8>> {
       provide { php.Runtime, std.Unsafe } { php.load(describe) }
   }

   fn describe() -> php.Module {
       let m = php.module("blood_demo", "0.1.0")
       m.function("demo_repeat(string text, int times = 2): string", repeat)
       m
   }

   fn repeat(mut args: php.Args) -> php.Value {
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

## What the code does

- PHP calls `get_module` one time, when it loads the extension. `describe` returns the module with its functions.
- `m.function` adds one PHP function. The first argument is its signature, as in PHP. The second argument is the Blood function that runs.
- PHP checks the arguments before `repeat` runs. A wrong type throws `TypeError`.

## Use your own workspace

Copy the folder `pkg/php` into your workspace. Blood does not accept `std.Unsafe` in a downloaded package, so `php` must be a member of your workspace.

Next: [Functions](functions.md).
