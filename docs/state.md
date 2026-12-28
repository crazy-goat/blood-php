# Requests and values that stay

## Keep a value for one request

Blood code keeps no data between two calls, except [in an object](native-data.md). To keep a value until the end of the request, give it to PHP:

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
