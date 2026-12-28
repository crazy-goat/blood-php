# Resources

A resource is an old kind of PHP value, such as the result of `fopen`. An extension can have its own resource types. Each resource keeps a Blood value.

For new code, use a [class with a Blood value](native-data.md). PHP itself replaces its resources with classes. Use resources if your functions must work as in an old extension in C.

```blood
struct Note { lines: Vec<str> }

fn note_open(mut args: php.Args) -> php.Value needs { php.Php } {
    .Ref(php.new_resource("demo note", Note { lines: [std.text.from_utf8_lossy(args.bytes(0))] }))
}

fn note_add(mut args: php.Args) -> php.Value needs { php.Php } {
    let line = std.text.from_utf8_lossy(args.bytes(1))
    let .Some(count) = args.ref(0).with_resource("demo note") { (mut note: Note) -> i64 =>
        note.lines.push(line.clone())
        note.lines.len().to_i64()
    } else { return .Thrown }
    .Int(count)
}

fn note_close(mut args: php.Args) -> php.Value needs { php.Php } {
    if args.ref(0).close_resource("demo note") { .Null } else { .Thrown }
}
```

```blood
m.resource<Note>("demo note")
m.function("demo_note_open(string line): resource", note_open)
m.function("demo_note_add(resource note, string line): int", note_add)
m.function("demo_note_close(resource note): void", note_close)
```

```php
$note = demo_note_open('first');
echo demo_note_add($note, 'second'), ' ', get_resource_type($note), "\n"; // 2 demo note
demo_note_close($note);
echo get_resource_type($note), "\n"; // Unknown
```

- `m.resource<Note>("demo note")` adds a resource type. PHP shows its name in `get_resource_type` and in errors. The name must be the same in all calls.
- `php.new_resource` makes a resource. The type of the value must be the one from `m.resource`.
- `with_resource` runs code with the value, and gives the result of the code. Write the type of the value and of the result, as in the example.
- `close_resource` frees the value at once, as `fclose`. PHP then shows `resource (closed)`.
- `ref.is_resource()` tells whether a `php.Ref` is a resource, open or closed.

## The type `resource`

PHP code cannot write the type `resource`, but a signature of the package can: `resource`, `?resource` or `resource|string|false`. For a different value, PHP gets a `TypeError`. Reflection shows a parameter or a result without a type, as for an extension in C.

A property cannot have this type, and it is not possible together with a class. Write `mixed` there.

## Errors

`with_resource` gives `.None`, and `close_resource` gives `false`, after an exception:

- The resource has a different type, or it is closed: `TypeError`, with the same text as in an extension in C.
- The value is in use: `Error`. While `with_resource` runs, nothing else can use or close the resource. If your code calls PHP there, take what you need out of the value first.
- The code in `with_resource` made a trap earlier. Then the value is lost, and each use gives this `Error`. The memory of the value stays in use until the process ends.

## The end of a resource

PHP frees the value one time: after the last use of the resource, after `close_resource`, or at the end of the request, also after `exit` and most fatal errors.

There is one exception. If your code in `with_resource` calls PHP, and a fatal error such as a time limit stops the request there, the value is lost. Then the code of `m.resource_with_end` does not run, and PHP shows no warning about the value. In PHP-FPM, the memory of the value and its connections stay in use until the worker ends. To prevent this, take what you need out of the value first, and then call PHP. A trap in `with_resource` has the same effect.

To run code before this, for example to close a connection, use `m.resource_with_end`:

```blood
m.resource_with_end("demo log") { (mut note: Note) -> () => note.lines.clear() }
```

This code cannot call PHP. It does not run for a lost value. If it traps, PHP shows a warning, and the memory of the value stays in use until the process ends.

## Limits

- Do not keep a `php.Ref` or a `php.Callable` in the value. They are valid only until your function ends.
- A resource cannot stay for the next request. Persistent resources, such as the result of `pfsockopen`, are not possible yet.
- For `fread`, `fgets` and similar functions, PHP needs a stream and not only a resource. An extension cannot make its own streams yet.
