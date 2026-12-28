# Streams

An extension can add a protocol, such as `demo-count://`. Then `fopen`, `file_get_contents`, `include`, `copy` and other functions for files can use it.

A class of the extension does the work. It has the same methods as a [streamWrapper](https://www.php.net/manual/en/class.streamwrapper.php) class in PHP code. PHP makes a new object for each stream.

```blood
struct Counter { next: i64, last: i64 }

fn count_stream(mut c: php.Class) needs { php.Php } {
    c.property("mixed context = null")
    c.native<Counter>()
    c.method("__construct()") { this, _args =>
        this.set_native(Counter { next: 1, last: 0 })
        .Null
    }
    c.method("stream_open(string path, string mode, int options, ?string &opened_path): bool", count_open)
    c.method("stream_read(int count): string") { this, _args =>
        .Str(this.with_native { (mut counter: Counter) -> Vec<u8> =>
            if counter.next > counter.last { return Vec.new<u8>() }
            counter.next += 1
            std.bytes.of_str("line ${counter.next - 1}\n")
        })
    }
    c.method("stream_eof(): bool") { this, _args => .Bool(this.with_native { (mut counter: Counter) -> bool => counter.next > counter.last }) }
    c.method("stream_stat(): array") { _this, _args => .Array(php.Array.new()) }
}

fn count_open(mut this: php.Object, mut args: php.Args) -> php.Value needs { php.Php } {
    let path = std.text.from_utf8_lossy(args.bytes(0))
    let parts = std.text.split(path, "://")
    let .Some(.Int(last)) = php.call("intval", [.Str(std.bytes.of_str(parts[1]))]) else { return .Thrown }
    this.with_native { (mut counter: Counter) -> () => counter.last = last }
    .Bool(last > 0)
}
```

```blood
m.class("Demo\\CountStream", count_stream)
m.stream_protocol("demo-count", "Demo\\CountStream")
```

```php
echo file_get_contents('demo-count://3'); // three lines
foreach (file('demo-count://2', FILE_IGNORE_NEW_LINES) as $line) echo $line, ',';
```

- `m.stream_protocol(name, class)` connects the protocol with a class of this extension. The name has two or more characters: small letters, digits, `+`, `-` and `.`. PHP code can also write the name in capital letters. The order of the class and the protocol is not important.
- The class needs the property `mixed context = null`. PHP puts the stream context or `null` there. Without the property, PHP reports a dynamic property as deprecated.
- Keep the state of the stream in a [Blood value](native-data.md), as in the example. Set it in the constructor.
- If a method is missing, only the functions that need it fail, with a warning from PHP. For example, `unlink` needs the method `unlink`, and `file_exists` and `SplFileObject` need `url_stat`. `copy` also needs `url_stat`, and `include` needs `stream_set_option`. Without them, `copy` and `include` work, but PHP shows a warning.
- `stream_read` must not give more bytes than PHP asked for, usually 8192. PHP ignores the other bytes and shows a warning.
- An exception or a trap in a method goes to the PHP code that uses the stream.

## Data from a different machine

If the data comes from a different machine, use `m.remote_stream_protocol`. Then PHP uses its settings: `allow_url_fopen` must be on for `fopen`, and `allow_url_include` must be on for `include`. This prevents that PHP runs code from the network. With `m.stream_protocol`, `include` always works.

## Streams in functions

A stream is a [resource](resources.md). To use a stream in Blood, call the PHP functions:

```blood
fn first_line(mut args: php.Args) -> php.Value needs { php.Php } {
    let .Some(line) = php.call("fgets", [args.items[0].clone()]) else { return .Thrown }
    if line is .Str(bytes) { .Str(bytes.clone()) } else { .Bool(false) }
}
```

```blood
m.function("demo_first_line(resource stream): string|false", first_line)
```

A function can also open a stream with `php.call("fopen", ...)` and return it with the result type `resource|false`.

## Limits

- PHP forgets the protocols at the end of a request, so the package registers them at the start of each request. If `disable_functions` has `stream_wrapper_register`, this fails, and PHP shows a warning in each request. The other code of the extension continues.
- If a different extension or PHP already has the protocol, PHP keeps the old one and shows a warning.
- `on_request_start` and PHP code can use a protocol only after its registration. So put `m.stream_protocol` before `m.on_request_start`.
- As for a class in PHP code, `stream_select` and `proc_open` need the method `stream_cast`, which must give a real stream.
- Stream filters and transports, such as `ssl://`, are not possible in Blood. PHP code can register a class of the extension as a filter with `stream_filter_register`, if it extends `php_user_filter`.
