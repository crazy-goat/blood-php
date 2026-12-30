# Your first extension

This page makes an extension with one function.

## Before you start

You need these programs:

- [Blood](https://github.com/anomalyco/blood) 0.0.25
- PHP 8.2 or newer, with `php-config`
- Clang 16 or newer. On macOS, it is in the command line tools of Xcode. On Debian and Ubuntu, install the packages `clang` and `lld`. Debian 12, Ubuntu 22.04 and older versions have an older Clang. For them, get a newer one from [apt.llvm.org](https://apt.llvm.org).

## Steps

1. Clone this repository and open its folder.
2. Make the file `pkg/demo/package.blood`:

   ```blood
   /// My first PHP extension.
   Package {
       name: "demo"
       caps: []
       deps: [Dep { name: "php", allow_ffi: true }]
       ffi: .Some { value: Ffi { symbols: ["get_module", "php_ext_describe"] } }
   }
   ```

3. Make the file `pkg/demo/demo.blood`:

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
       m.function("demo_repeat(string text, int times = 2): string", repeat)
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

6. Check all your code:

   ```bash
   blood lint
   ```

   `build.sh` checks only the code that the extension uses. So `blood lint` can find errors after a good build.

## What the code does

- `get_module` and `entry` are the same in each extension. Copy them.
- `describe` adds the functions of the extension. It runs one time when PHP loads the extension, and one time for each call.
- `m.extension` sets the name and the version of the extension.
- `m.function` adds one PHP function. The first argument is its signature, as in PHP. The second argument is the Blood function that runs.
- PHP checks the arguments before `repeat` runs. A wrong type throws `TypeError`.

## Rules for `describe`

`describe` runs for each call, but then the package runs only the function that PHP calls. Because of this:

- Add the same functions in the same order each time.
- Do not do slow work in `describe`. Each function costs about 1 ns for each call on an Apple silicon Mac. A signature that you build with string interpolation costs much more.
- Put constants in a [`m.once` block](constants.md). It runs only when PHP loads the extension.
- In an extension with many functions, put them in groups.

## Many functions

`m.group` adds functions and classes in a block. During a call, the package runs only the block that has the function or the class of the call:

```blood
fn describe(mut m: php.Module) {
    m.extension("blood_demo", "0.1.0")
    m.group(texts)
    m.group(numbers)
}

fn texts(mut m: php.Module) {
    m.function("demo_repeat(string text, int times = 2): string", repeat)
}

fn numbers(mut m: php.Module) {
    m.function("demo_twice(int value): int", twice)
}

fn twice(mut args: php.Args) -> php.Value { .Int(args.int(0) * 2) }
```

A call of `demo_repeat` does not run `numbers`. PHP does not see the groups: they do not change the names.

- Put about 10 to 25 functions in each group. Then a call takes almost the same time in a small and in a large extension.
- A group can have classes, and also constants, settings and hooks. A change of a setting, a hook, the end of a resource, and the start and the end of a shared value run all the groups.
- A group cannot be in a different group.
- A block that calls PHP needs `needs { php.Php }`, as other functions. Write it as `m.group { m => texts(mut m) }`.

## Use your own workspace

Copy the folder `pkg/php` into your workspace. Blood does not accept `std.Unsafe` in a downloaded package, so `php` must be a member of your workspace.

Next: [Functions](functions.md).
