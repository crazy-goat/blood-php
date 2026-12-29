# Enums

This enum has a `string` value for each case, a constant and a method:

```blood
fn suit(mut c: php.Class) needs { php.Php } {
    c.add_case_value("Hearts", .Str(std.bytes.of_str("H")))
    c.add_case_value("Spades", .Str(std.bytes.of_str("S")))
    c.constant("COUNT", .Int(2))
    c.method("label(): string", suit_label)
}

fn suit_label(mut this: php.Object, mut _args: php.Args) -> php.Value needs { php.Php } {
    let .Some(name) = this.object().property("name") else { return .Thrown }
    .Str(std.bytes.of_str("the suit ${std.text.from_utf8_lossy(name.bytes())}"))
}
```

```blood
m.add_enum("Demo\\Suit: string", suit)
m.add_enum("Demo\\Direction") { c =>
    c.add_case("Up")
    c.add_case("Down")
}
```

- The values are `string` or `int`. For an enum without values, write only the name and use `c.add_case(name)`.
- PHP adds `cases()`. An enum with values also has `from()` and `tryFrom()`.
- An enum can have constants, methods and static methods. `c.implements(name)` adds an [interface](inheritance.md).
- As in PHP, an enum cannot have a parent, properties, or special methods such as `__construct`. An enum with values cannot have its own `from()`.
- If the description has an error, such as two cases with the same value, PHP does not start and shows the cause.

## Use a case

A case is an object, so your function gets a `php.Ref`. This also works for the enums of PHP code.

```blood
fn other_suit(mut args: php.Args) -> php.Value needs { php.Php } {
    let .Some(value) = args.ref(0).property("value") else { return .Thrown }
    let other = if value.bytes() == std.bytes.of_str("H") { "Spades" } else { "Hearts" }
    let .Some(found) = php.enum_case("Demo\\Suit", other) else { return .Thrown }
    .Ref(found)
}
```

```blood
m.function("demo_other_suit(\\Demo\\Suit suit): \\Demo\\Suit", other_suit)
```

| Operation | Blood | PHP |
| --- | --- | --- |
| Name of a case | `e.property("name")` | `$e->name` |
| Value of a case | `e.property("value")` | `$e->value` |
| Case with a name | `php.enum_case("Demo\\Suit", "Hearts")` | `Demo\Suit::Hearts` |
| Case with a value | `php.call("Demo\\Suit::from", [value])` | `Demo\Suit::from($value)` |
| Is it an enum | `e.is_a("UnitEnum")` | `$e instanceof UnitEnum` |
| Does it have values | `e.is_a("BackedEnum")` | `$e instanceof BackedEnum` |

- To compare two cases of the same enum, compare their names.
- If the enum or the case does not exist, or the name is a different constant, `php.enum_case` gives `.None` and PHP has an exception. Then return `.Thrown`.

## A case as a class constant

`c.constant_of` gives a constant the value of a case:

```blood
fn job(mut c: php.Class) {
    c.constant_of("Demo\\Suit DEFAULT_SUIT", "Demo\\Suit::Hearts")
}
```

Then `Demo\Job::DEFAULT_SUIT === Demo\Suit::Hearts` is true, also in a child class. See [constants of a class](classes.md#a-constant-with-the-value-of-a-different-constant).

## Limits

- PHP 8.3 can clone a case of an enum from an extension, and the copy is not `===` to the case. This is an error in PHP 8.3 and also occurs with `Random\IntervalBoundary`. The other versions throw an `Error`.
