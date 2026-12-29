# Requests and values that stay

## Keep a value for one request

Blood code keeps no data between two calls, except [in an object](native-data.md) and in a [shared value](#keep-a-blood-value-for-the-life-of-the-process). To keep a PHP value until the end of the request, give it to PHP:

```blood
fn next_number(mut _args: php.Args) -> php.Value needs { php.Php } {
    let number = if php.state("number") is .Some(old) { old.int() + 1 } else { 1 }
    php.set_state("number", .Int(number))
    .Int(number)
}
```

```blood
m.function("demo_next_number(): int", next_number)
```

| Function | Result |
| --- | --- |
| `php.state(name)` | The value, or `.None` |
| `php.state_direct(name)` | The same, but a string or an array stays in PHP memory, as a [`php.Ref`](large-values.md) |
| `php.set_state(name, value)` | Keeps the value |
| `php.unset_state(name)` | Removes the value |

- The value can be of each type, also an object or a closure. The object lives as long as the value.
- The next request starts without values. PHP removes them also after `exit` and a fatal error.
- Each extension has its own names. In a thread-safe PHP (ZTS), each thread has its own values.
- Use these functions only while PHP calls your function, or in `on_request_start` and `on_request_end`.

## Start and end

```blood
m.on_request_start() { => php.set_state("started", .Bool(true)) }
```

| Function | Runs | Can use |
| --- | --- | --- |
| `m.on_start` | One time, when the process starts | [Settings](settings.md) |
| `m.on_request_start` | Before the code of the page | Settings, values, calls to PHP |
| `m.on_request_end` | After the page, the shutdown functions and the destructors, also after `exit` and a fatal error | Settings, values, calls to PHP |
| `m.on_end` | When a process ends | Settings |

- PHP-FPM starts one time and then makes its workers. So `on_start` runs one time for all workers. But `on_end` runs in the main process and in each worker that ends normally, for example after `pm.max_requests`. Do not remove things in `on_end` that the workers share, such as a file from `on_start`.
- Text that `on_request_start` or `on_request_end` prints goes to the browser, before or after the page. This breaks JSON and downloads, so write messages to a log.
- If the code traps or an exception stays, PHP shows a warning and continues.
- A signal such as `SIGKILL` stops the process without `on_request_end` and `on_end`.
- `exit` in `on_request_start` does not stop the page. PHP removes the `exit` without a message and runs the page.

Do not refuse a request in `on_request_start`, for example for a check of access. Do the check in PHP code that runs before each page. Set [`auto_prepend_file`](https://www.php.net/manual/en/ini.core.php#ini.auto-prepend-file) in `php.ini` to a file such as this one, where `demo_allowed` is a function of your extension:

```php
<?php
if (!demo_allowed()) {
    http_response_code(403);
    exit;
}
```

`exit` in this file stops the request before the page. A `.user.ini` or `.htaccess` file can change the setting, unless the server configuration sets it with `php_admin_value`.

## Keep a Blood value for the life of the process

A shared value is a Blood value that all requests of a process use, such as a table that the extension loads one time. PHP code cannot see it.

```blood
struct Table { words: Vec<str> }

fn load_table() -> Table { Table { words: std.text.split("red green blue", " ") } }

fn color_count(mut _args: php.Args) -> php.Value needs { php.Php } {
    let .Some(count) = php.with_shared<Table, i64>("table") { (mut table: Table) -> i64 => table.words.len().to_i64() } else { return .Thrown }
    .Int(count)
}
```

```blood
m.shared<Table>("table") { => load_table() }
m.function("demo_color_count(): int", color_count)
```

- `m.shared<Table>(name, make)` adds a value of the type `Table`. An extension can have 32 shared values.
- `make` runs at the first `with_shared`, not when PHP starts. PHP-FPM makes its workers with `fork` after the start, so each worker makes its own value, and `make` can open a connection. **Exception:** if the script of `opcache.preload` uses the value, all workers get a copy of the same value. Do not use a value with a connection in that script.
- `php.with_shared<Table, R>(name) { ... }` runs code with the value, without a copy. Write the type of the value and of the result, as in the example. It gives `.None` after an exception.
- In a thread-safe PHP (ZTS), each thread has its own value.
- Only one call can use the value at a time. If your code calls PHP in `with_shared`, and PHP needs the same value, the second `with_shared` throws an `Error`.
- If `make` or the code in `with_shared` traps, or a fatal error stops it, the value is lost. After a trap, the next use runs `make` again. After a fatal error, this works from the next request: until then, `with_shared` throws an `Error`. So changes to the value are gone, and the memory of the lost value stays in use until the process ends.
- If `make` calls PHP and gets an exception, the value does not stay.
- Do not keep a `php.Ref` or a `php.Callable` in the value. They are valid only until your function ends.
- The memory of the value does not count for `memory_limit`.
- Use `with_shared` only while PHP calls your function, or in `on_request_start` and `on_request_end`.
