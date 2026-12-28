# Objects

An object stays in PHP memory. Your function gets a `php.Ref` for it, in all kinds of functions. This function changes a date and gives a new object back:

```blood
fn next_day(mut args: php.Args) -> php.Value needs { php.Php } {
    let .Some(.Ref(day)) = args.ref(0).call("modify", [.Str(std.bytes.of_str("+1 day"))]) else { return .Thrown }
    .Ref(day)
}
```

```blood
m.function("demo_next_day(DateTimeImmutable day): DateTimeImmutable", next_day)
```

## Types

| Type | Accepts |
| --- | --- |
| `object` | All objects |
| `DateTimeInterface`, `App\User` | Objects of this class, or of a class that extends or implements it |
| `iterable` | Arrays and `Traversable` objects |
| `self` | Only in a class: objects of this class |
| `parent` | Only in a class: objects of the parent class |
| `Countable&Traversable` | Objects that have all of these classes and interfaces. In a union: `(Countable&Traversable)\|null` |
| `static` | Only for a result of a method: objects of this class |
| `mixed` | All values, also objects and resources |

You can use these types in unions, for example `?DateTime` or `Countable|int`. Write the full name of a class, because there is no `use`.

Do not write a backslash before a type of PHP, such as `int` or `self`. If the first letter of a class name is small and the name has no namespace, write a backslash before it: `\stdClass`. Because of this rule, PHP can show an error for a wrong name such as `strin`.

If a class does not exist, PHP does not load it for the check. No object agrees with this type then.

## Use an object

`o` is a `php.Ref`:

| Operation | Blood | PHP |
| --- | --- | --- |
| Read a property | `o.property("name")` | `$o->name` |
| Change a property | `o.set_property("name", value)` | `$o->name = $value` |
| Check a property | `o.has_property("name")` | `isset($o->name)` |
| Remove a property | `o.unset_property("name")` | `unset($o->name)` |
| Call a method | `o.call("name", arguments)` | `$o->name(...)` |
| Check the class | `o.is_a("Countable")` | `$o instanceof Countable` |
| Name of the class | `o.class_name()` | `$o::class` |
| Is it an object | `o.is_object()` | `is_object($o)` |

```blood
fn full_name(mut args: php.Args) -> php.Value needs { php.Php } {
    let user = args.ref(0)
    let .Some(first) = user.property("first") else { return .Thrown }
    let .Some(last) = user.property("last") else { return .Thrown }
    if !user.set_property("greeted", .Bool(true)) { return .Thrown }
    .Str(std.bytes.of_str("${std.text.from_utf8_lossy(first.bytes())} ${std.text.from_utf8_lossy(last.bytes())}"))
}
```

```blood
m.function("demo_full_name(object user): string", full_name)
```

- `__get`, `__set`, `__call` and the other special methods work. Warnings are as in PHP.
- After an exception, `property`, `has_property` and `call` give `.None`, and `set_property` and `unset_property` give `false`. Then return `.Thrown`.
- `property` copies a string or an array. `property_direct` gives a [`php.Ref`](large-values.md) for it.
- `o.method("name")` gives a callable for [named arguments and references](calls.md#php-functions).
- A function sees only public properties. A method of your class also sees the private properties of its own class.
- `o.call` follows the rules for a callback. For example, `"Base::name"` calls the method of the parent class, but PHP reports that this is deprecated.
- If the PHP code that calls your function can call a private method, your function can also call it. This is the rule of PHP for callbacks.

## Make an object

```blood
fn date(mut args: php.Args) -> php.Value needs { php.Php } {
    let .Some(day) = php.new_object("DateTimeImmutable", [.Str(args.bytes(0).to_vec())]) else { return .Thrown }
    .Ref(day)
}
```

```blood
m.function("demo_date(string text): DateTimeImmutable", date)
```

`php.new_object` loads the class if this is necessary. If the class does not exist or the constructor throws, it gives `.None`. Then return `.Thrown`.

As in PHP, a class without a constructor ignores the arguments. A constructor that is not public throws `Error`.

## How long an object is valid

An object is valid until your function ends, also if PHP code removes its last variable. Do not keep a `php.Ref` after the end of your function.

If you read or make many objects in one call, the package keeps all of them until the end of your function.
