# Exceptions

## Throw an exception

```blood
fn withdraw(mut args: php.Args) -> php.Value needs { php.Php } {
    if args.int(1) > args.int(0) { return php.throw_new("Demo\\NoMoney", "The balance is too low") }
    .Int(args.int(0) - args.int(1))
}
```

```blood
m.exception("Demo\\NoMoney", "RuntimeException")
m.function("demo_withdraw(int balance, int amount): int", withdraw)
```

`php.throw_new` gives a value. Always return it from your function.

For a code, a previous exception or a constructor with different parameters, make the object yourself. Then return `.Throw(object)`:

```blood
fn read_config(mut args: php.Args) -> php.Value needs { php.Php } {
    if php.call("json_decode", [.Str(args.bytes(0).to_vec()), .Bool(true), .Int(512), .Int(4194304)]) is .Some(_) { return .Bool(true) }
    let .Some(cause) = php.caught() else { return .Thrown }
    if !cause.is_a("JsonException") { return .Throw(cause) }
    let message = std.bytes.of_str("The configuration is not correct")
    let .Some(e) = php.new_object("InvalidArgumentException", [.Str(message), .Int(10), .Ref(cause)]) else { return .Thrown }
    .Throw(e)
}
```

```blood
m.function("demo_read_config(string json): bool", read_config)
```

For simple errors, use `.BadArg` and `.Error`. See [Errors](errors.md).

If a function throws, PHP does not get its result. The [references](functions.md#references) and the properties of `this` do not change.

## Catch an exception

If PHP code throws, a call gives `.None`. Then `php.caught()` takes the exception, as `catch` in PHP. The example above shows this. The exception is an [object](objects.md): check its class with `is_a`, and read it with `call("getMessage", [])`.

After `php.caught()`, your function can continue and call PHP again. Without it, the exception waits, all calls to PHP give `.None`, and the caller gets the exception.

To give the same exception to the caller, return `.Throw(e)`. Its place and its trace stay the same.

`php.caught()` gives `.None` if there is no exception. It also gives `.None` after `exit`, because no code can catch `exit`. Because of this, always return `.Thrown` in this case.

A trap in Blood is not an exception inside your function. You cannot catch it there. PHP code gets it as an `Error`.

## Exception classes

`m.exception(name, parent)` adds an exception class. PHP code can catch it, make objects of it and extend it.

- The parent is an exception class of PHP, such as `RuntimeException`, or a class that you added before.
- The class has the constructor and the methods of its parent. To add your own, see [Classes](classes.md#exception-classes-with-methods).
- If the parent does not exist, PHP does not start and shows the cause. For a class of a different extension, see [`m.depends`](inheritance.md#classes-of-a-different-extension).
