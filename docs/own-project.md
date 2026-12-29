# Use the package in your own project

This page makes a project with your extension, builds it for each PHP version, and installs it in a Docker image.

Blood does not permit a downloaded package to use the memory of PHP. So your project has a copy of the folder `pkg/php`.

## Make the project

1. Make an empty folder and go into it:

   ```bash
   mkdir my-extension
   cd my-extension
   ```

2. Copy the package. For a release, use its tag in place of `main`:

   ```bash
   git clone --depth 1 --branch main https://github.com/crazy-goat/blood-php blood-php
   mkdir pkg
   cp -R blood-php/pkg/php pkg/php
   rm -rf blood-php
   ```

3. Make the file `workspace.blood`:

   ```blood
   Workspace { members: ["pkg/*"] }
   ```

4. Make the file `.gitignore`:

   ```text
   out/
   pkg/php/php_version.blood
   ```

5. Make the folder `pkg/demo` with the two files from [Your first extension](first-extension.md).
6. Build the extension for the PHP on your machine, and call its function:

   ```bash
   sh pkg/php/build.sh demo
   php -d extension="$PWD/out/demo.so" -r 'echo demo_repeat("ab"), "\n";'
   ```

Put all files in Git, also `pkg/php`. The license of the package is in `pkg/php/LICENSE`. Keep it there.

## Update the package

1. Read the [changelog](../CHANGELOG.md).
2. Remove the folder `pkg/php`.
3. Do step 2 of the section above again, without `mkdir pkg`.
4. Build and test your extension.

Do not change files in `pkg/php`, because an update removes your changes.

## A test

Make the file `tests/demo.php`:

```php
<?php
if (demo_repeat('ab', 3) !== 'ababab') { echo "demo_repeat is wrong\n"; exit(1); }
echo "OK\n";
```

Check all your code, run your Blood tests and then run this test:

```bash
blood lint
blood test
php -d extension="$PWD/out/demo.so" tests/demo.php
```

`build.sh` checks only the code that the extension uses, so `blood lint` can find errors after a good build. `blood lint` and `blood test` need the file `pkg/php/php_version.blood`, which `build.sh` makes. So run `build.sh` first.

## Build for each PHP version in Docker

Make the file `Dockerfile`:

```dockerfile
ARG PHP=8.4-cli

FROM php:${PHP} AS build
ARG BLOOD=0.0.25
# Blood needs Clang 16 or newer.
RUN apt-get update -q && apt-get install -qy --no-install-recommends clang lld
RUN curl -fsSL --retry 5 --retry-all-errors -o /blood.sh https://blood-lang.org/install.sh \
    && sh /blood.sh --version "$BLOOD"
ENV PATH="/root/.blood/bin:${PATH}"
WORKDIR /src
COPY . .
# The extension must also work on a processor without AVX2.
ENV BLOOD_CPU=generic
RUN sh pkg/php/build.sh demo \
    && blood lint && blood test \
    && php -d extension=/src/out/demo.so tests/demo.php \
    && mkdir /files && cp out/demo.so /files/

# Only the extension, for a download.
FROM scratch AS files
COPY --from=build /files/ /

# PHP with the extension.
FROM php:${PHP}
COPY --from=files /demo.so /demo.so
RUN mv /demo.so "$(php-config --extension-dir)/" && docker-php-ext-enable demo
```

Make the file `.dockerignore`:

```text
.git
out
```

Build an image and use the extension:

```bash
docker build -t my-php --build-arg PHP=8.4-cli .
docker run --rm my-php php -r 'echo demo_repeat("ab"), "\n";'
```

- `PHP` is a tag of the [official PHP image](https://hub.docker.com/_/php), such as `8.3-fpm` or `8.5-zts`. Use a tag with Debian 13 (`trixie`), which is the default. The tags with `bookworm` have an older Clang. For the tags with `alpine`, use [the Dockerfile for Alpine](#alpine-linux).
- The build stops if `blood lint`, `blood test` or the test fails. So the GitHub Actions job below also runs them.
- An extension works only with one PHP version, and only with NTS or ZTS. So build it for each image that you use. See [PHP versions](php-versions.md).

To get only the file `demo.so`, use the stage `files`:

```bash
docker build --target files --output out/8.4 --build-arg PHP=8.4-cli .
```

This command needs BuildKit, which is part of the current Docker versions.

## Alpine Linux

Alpine uses the C library musl. Blood compiles the code on Debian, and Alpine links it and runs the test. Make the file `Dockerfile.alpine`:

```dockerfile
ARG PHP=8.4-cli-alpine

FROM php:${PHP} AS php
RUN php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION, PHP_ZTS ? "-zts" : "";' > /version

FROM debian:trixie-slim AS compile
ARG BLOOD=0.0.25
RUN apt-get update -q && apt-get install -qy --no-install-recommends ca-certificates clang curl lld
RUN curl -fsSL --retry 5 --retry-all-errors -o /blood.sh https://blood-lang.org/install.sh \
    && sh /blood.sh --version "$BLOOD"
ENV PATH="/root/.blood/bin:${PATH}"
WORKDIR /src
COPY . .
COPY --from=php /version /version
# The extension must also work on a processor without AVX2.
ENV BLOOD_CPU=generic
RUN arch=$(uname -m | sed 's/aarch64/arm64/') \
    && sh pkg/php/build.sh demo "$(cat /version)" "linux-musl-$arch" \
    && blood lint && blood test

FROM php:${PHP} AS build
RUN apk add --no-cache gcc musl-dev
WORKDIR /src
COPY --from=compile /src .
RUN sh pkg/php/build.sh demo link \
    && php -d extension=/src/out/demo.so tests/demo.php \
    && mkdir /files && cp out/demo.so /files/

# Only the extension, for a download.
FROM scratch AS files
COPY --from=build /files/ /

# PHP with the extension.
FROM php:${PHP}
COPY --from=files /demo.so /demo.so
RUN mv /demo.so "$(php-config --extension-dir)/" && docker-php-ext-enable demo
```

To build an image or only the file, use the commands of the section above with `-f Dockerfile.alpine` and a tag with `alpine`. For example:

```bash
docker build -f Dockerfile.alpine -t my-php --build-arg PHP=8.4-cli-alpine .
```

A file from this build is for Alpine only.

## Build in GitHub Actions

Make the file `.github/workflows/build.yml`:

```yaml
name: Build
on: [push, pull_request]
permissions:
  contents: read
jobs:
  build:
    strategy:
      matrix:
        php: ['8.2-cli', '8.3-cli', '8.4-cli', '8.5-cli', '8.6-nts', '8.2-zts', '8.3-zts', '8.4-zts', '8.5-zts', '8.6-zts']
        os: [ubuntu-24.04, ubuntu-24.04-arm]
    runs-on: ${{ matrix.os }}
    steps:
      - uses: actions/checkout@v7
      - run: docker build --target files --output out --build-arg "PHP=${{ matrix.php }}" .
      - uses: actions/upload-artifact@v7
        with:
          name: demo-${{ matrix.php }}-${{ matrix.os }}
          path: out/demo.so
```

For PHP 8.6, the tag `8.6-nts` gives NTS. The tag `8.6-cli` gives ZTS.
