# Build

Run this command in the workspace folder. `demo` is the name of the package that exports `get_module`:

```bash
sh pkg/php/build.sh demo
```

The result is `out/demo.so`. Blood compiles the code, and needs Clang 16 or newer for this. The C compiler only links it.

The build uses link-time optimization, which makes the extension faster. But the build then takes more time, mostly on Linux: about 8 seconds and not 2 for a small extension. During development, set `LTO=off`:

```bash
LTO=off sh pkg/php/build.sh demo
```

If the linker cannot read the output of your Clang, `build.sh` shows a message and builds without this optimization. On Linux, Blood needs `ld.lld` from the package `lld` for it. Without `ld.lld`, Blood builds without this optimization and shows no message.

To use a different PHP, set `PHP_CONFIG`:

```bash
PHP_CONFIG=/opt/homebrew/opt/php@8.4/bin/php-config sh pkg/php/build.sh demo
```

Only one build of a project runs at a time. A second build shows a message and waits for the first one. For example, this gives two correct libraries:

```bash
OUT=out/8.2 sh pkg/php/build.sh demo 8.2 linux-x86_64 &
OUT=out/8.4 sh pkg/php/build.sh demo 8.4 linux-x86_64 &
wait
```

## Load the extension

Add this line to `php.ini`, with the full path:

```ini
extension=/path/to/demo.so
```

If PHP does not find the function, look at the startup messages:

```bash
php -d display_startup_errors=1 -d extension=/path/to/demo.so -m
```

## Build for a different machine

Blood can compile for Linux on macOS. The last step needs a linker on Linux.

1. Compile. Give the PHP version and the target. Add `-zts` to the version for a thread-safe PHP:

   ```bash
   sh pkg/php/build.sh demo 8.4 linux-x86_64
   ```

   The targets are `linux-x86_64` and `linux-arm64` for Linux with glibc, and `linux-musl-x86_64` and `linux-musl-arm64` for Alpine Linux (musl). For Alpine in Docker, see [the Dockerfile for Alpine](own-project.md#alpine-linux).

2. Copy the project folder, with `out/libdemo.a`, to the Linux machine.
3. Link there:

   ```bash
   sh pkg/php/build.sh demo link
   ```

## Processors

On x86-64, Blood uses the instructions of the level `x86-64-v3` (AVX2). The extension does not work on an older processor. To support all processors, set `BLOOD_CPU=generic` when you build.
