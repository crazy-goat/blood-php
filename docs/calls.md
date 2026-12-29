# Calls to PHP

A Blood function can call PHP functions and callbacks. Such a function has `needs { php.Php }`.

## Callbacks

Use the type `callable` in the signature:

```blood
fn map(mut args: php.Args) -> php.Value needs { php.Php } {
    let out = php.Array.new()
    for item in args.array(1).items {
        let .Int(n) = item.value else { return .BadArg { arg: 1u32, message: "must contain only int values" } }
        let .Some(result) = args.callable(0).call([.Int(n)]) else { return .Thrown }
        out.push(result)
    }
    .Array(out)
}
```

```blood
m.function("demo_map(callable f, array list): array", map)
```

`describe` also needs `php.Php` then:

```text
fn describe(mut m: php.Module) needs { php.Php } {
```

```php
print_r(demo_map(fn($x) => $x * 10, [1, 2]));
```

PHP checks the callback before your function runs. For a wrong callback, it throws `TypeError` with the usual message.

A callable is valid until your function ends.

For `"Class::method"` and `["Class", "method"]` with a public static method, the extension looks for the method one time. Then these calls take about the same time as calls of a closure. For each other callable, PHP checks it in each call.

### Fibers

A fiber can call your extension. But PHP code that your extension calls cannot start, resume or suspend a fiber. PHP then throws a `FiberError`: "Cannot switch fibers in current execution context". This is also true for operators, hooks and all other code of the extension.

The reason is the way that Blood ends a call after a [trap](errors.md#traps). It goes to the call that started last. With a different fiber, this can be the wrong call.

## PHP functions

`php.call` calls a function or a static method by its name:

```blood
fn upper(mut args: php.Args) -> php.Value needs { php.Php } {
    let .Some(result) = php.call("strtoupper", [.Str(args.bytes(0).to_vec())]) else { return .Thrown }
    .Str(result.bytes().to_vec())
}
```

```blood
m.function("demo_upper(string text): string", upper)
```

`php.function("name")` gives a callable for more kinds of calls:

| Call | Use |
| --- | --- |
| `f.call(arguments)` | A normal call |
| `f.call_named(arguments, named)` | `named` is a `php.Array`. Its keys are the names of the parameters. |
| `f.call_refs(mut arguments)` | For functions that change their arguments, such as `sort` and `preg_match`. `arguments` gets the new values. |

PHP converts the arguments as in a file without `strict_types`. A result that is an [object](objects.md) or a resource is a `.Ref`.

## Exceptions

If the PHP code throws, the call gives `.None`. Then return `.Thrown`, and the caller gets the exception. To catch it, see [Exceptions](exceptions.md).

If your function does not stop, more calls to PHP also give `.None`. The caller still gets the exception, and not your result.

## The end of a request

If the PHP code calls `exit`, the call gives `.None`. Return `.Thrown`, as for an exception. PHP then ends the request.

After most fatal errors, for example a time limit, PHP does not come back to your function. It ends the request, and the next request works. But the memory that your function used stays in use until the process ends. In our test with a list of 1000 numbers, this was about 160 KB for each fatal error. Because of this, set `pm.max_requests` in PHP-FPM.

After a memory limit error, PHP can come back. The call then gives `.None`.

## Tests without PHP

In a Blood test, provide your own layer for `php.Php`:

```blood
layer FakePhp: php.Php {
    fn call(_target: php.Callable, mut args: Vec<php.Data>, _named: php.Array, _refs: bool, _direct: bool) -> Option<php.Data> {
        .Some(.Int(args[0].int() * 2))
    }
}

test "map calls the function for each item" {
    provide { FakePhp } {
        let list = php.Array.new()
        list.push(.Int(4))
        let args = php.args([.Callable(php.function("any")), .Array(list)])
        let .Array(out) = map(mut args) else {
            assert false
            return
        }
        assert out.items[0].value.int() == 8
    }
}
```

## Warnings, notices and deprecations

`php.warning`, `php.notice` and `php.deprecated` show a message as a function of PHP does. PHP adds the name of your function, the file and the line:

```blood
fn old_double(mut args: php.Args) -> php.Value needs { php.Php } {
    if !php.deprecated("Use demo_double") { return .Thrown }
    .Int(args.int(0) * 2)
}
```

```blood
m.function("demo_old_double(int n): int", old_double)
```

```text
Deprecated: demo_old_double(): Use demo_double in page.php on line 3
```

An error handler in PHP code can throw or call `exit`. Then the function gives false. Return `.Thrown`, as after a call. The text ends at the first zero byte.

## Output

`php.write` writes bytes as `echo` does. The bytes go through the output buffers of PHP, and PHP does not copy them first:

```blood
fn print_line(mut args: php.Args) -> php.Value needs { php.Php } {
    if !php.write(args.bytes(0)) { return .Thrown }
    if !php.write(std.bytes.of_str("\n").view_of()) { return .Thrown }
    .Null
}
```

```blood
m.function("demo_print_line(string text): void", print_line)
```

A callback of `ob_start` can throw or call `exit`. Then `php.write` gives false. Return `.Thrown`.

If the client disconnects, PHP ends the request inside `php.write`, as after a fatal error. See [The end of a request](#the-end-of-a-request).

Use `php.write` while PHP calls your function, or in `on_request_start` and `on_request_end`. In `on_start` there is no request, so it traps.

## The called class

`php.called_class()` gives the class for `static::` in PHP. In a static method, this is the class that PHP code used, which can be a child class. In a normal method, it is the class of the object:

```blood
fn maker(mut c: php.Class) needs { php.Php } {
    c.static_method("make(): static", make_self)
}

fn make_self(mut _args: php.Args) -> php.Value needs { php.Php } {
    let .Some(object) = php.new_object(php.called_class(), []) else { return .Thrown }
    .Ref(object)
}
```

```blood
m.class("Demo\\Maker", maker)
```

```php
class Label extends Demo\Maker {}
echo get_class(Label::make()); // Label
```

A function has no class, so `php.called_class()` traps there. It also traps in the code of `operators`, `compare` and `casts`.
