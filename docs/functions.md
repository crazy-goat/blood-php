# Functions

`m.function(signature, run)` adds a PHP function. `run` is a Blood function that gets `php.Args` and gives a `php.Value`.

## Signatures

A signature has the syntax of PHP:

```text
repeat(string text, int times = 2): string
```

- Leave out the `$` before a name. In a Blood string, `$` has a special meaning. If you want to write it, write `$$text`.
- The result type is necessary. For a function without a result, write `: void`.
- The name of a function can have a namespace: `"Demo\\repeat(string text): string"`.
- Put optional parameters after the required ones.
- A parameter can be [by reference](#references) or [variadic](#variadic-parameters).
- A parameter can have no type, for example `"demo_dump(value)"`. It accepts each value, and reflection shows no type.

If a signature is wrong, PHP does not start. It shows the signature and the problem:

```text
Fatal error: The extension did not start: "demo_repeat(strin text): string": the package does not know the type strin here; for a class, write \strin
```

## Types

| PHP type | Read the argument | Result value | Default values |
| --- | --- | --- | --- |
| `int` | `args.int(0)` | `.Int(5)` | `5`, `-1`, `PHP_INT_MAX`, `PHP_INT_MIN` |
| `float` | `args.float(0)` | `.Float(0.5)` | `1.5`, `2`, `1e-3`, `INF`, `-INF`, `NAN` |
| `bool` | `args.bool(0)` | `.Bool(true)` | `true`, `false` |
| `string` | `args.bytes(0)` | `.Str(bytes)` | `'text'`, `"line\n"` |
| `array` | `args.array(0)` | `.Array(array)` | `[]` |
| `callable` | `args.callable(0)` | `.Callable(callable)` | |
| `object`, a class | `args.ref(0)` | `.Ref(object)` | |
| `resource` | `args.ref(0)` | `.Ref(resource)` | |
| `null` | | `.Null` | `null` |
| `void` | | `.Null` | |
| `never` | | an error | |

Arguments have numbers from 0. Write a literal number as a decimal number. For other default values, see [Constants as default values](#constants-as-default-values).

As in PHP, an `.Int` result is also a valid `float`. A `callable` result can be each value that PHP accepts as callable, for example `.Str` with a function name.

`true` and `false` are also types. Only a result can be `void` or `never`. For `callable`, see [Calls to PHP](calls.md). For classes, `iterable`, `self` and `static`, see [Objects](objects.md). For `resource`, see [Resources](resources.md).

PHP converts arguments with its usual rules. For example, `"12"` becomes `12` for an `int` parameter. With `declare(strict_types=1)`, PHP throws `TypeError`.

## Union types

A type can be a union, for example `int|string|null`. `mixed` accepts all types. Use `match` to find the type of the argument:

```blood
fn kind(mut args: php.Args) -> php.Value {
    let name = match args.items[0] {
        .Int(_) => "int",
        .Str(_) => "string",
        .Null => "null",
        _ => "other",
    }
    .Str(std.bytes.of_str(name))
}
```

An [object](objects.md) or a resource is a `.Ref`. An intersection type, such as `\Countable&\Traversable`, accepts only an object that has all of the classes. In a union, write it in parentheses, as in PHP: `(\Countable&\Traversable)|null`.

## Strings are bytes

A PHP string can hold any bytes, so Blood gets bytes and not text. To get text, use `std.text.from_utf8_lossy(args.bytes(0))`.

## Null

- `?int n` also accepts `null`. `?int n = null` is also optional.
- Use `args.is_null(0)` before you read an argument that can be `null`.
- A function with the result type `?int` can also give `.Null`.

## Optional parameters

Your function always gets all arguments, because the package adds the default values. Named arguments also work.

## References

Write `&` before the name of a parameter. `args.set` then changes the variable of the caller:

```blood
fn split(mut args: php.Args) -> php.Value {
    let parts = php.Array.new()
    for b in args.bytes(0) { parts.push(.Int(b.to_i64())) }
    let count = parts.len().to_i64()
    args.set(1, .Array(parts))
    .Int(count)
}
```

```blood
m.function("demo_split(string text, mixed &parts = null): int", split)
```

- PHP gets the new value after your function. If the function gives an error, the variable does not change.
- PHP checks the type only before the call. For a variable that has no value yet, use `mixed` or a type with `null`.
- If a typed property uses the variable, PHP checks the new value and can throw `TypeError`. The variables of the earlier parameters then keep their new values.

## Variadic parameters

The last parameter can accept any number of arguments. Write `...` before its name:

```blood
fn sum(mut args: php.Args) -> php.Value {
    let sum: i64 = 0
    for i in 0..args.len() { sum += args.int(i) }
    .Int(sum)
}
```

```blood
m.function("demo_sum(int ...numbers): int", sum)
```

`args.len()` is the number of all arguments. A variadic parameter can also be by reference: `mixed &...vars`.

If PHP code uses unknown names, for example `demo_sum(1, extra: 2)`, these arguments are in the array `args.named`. PHP checks their types too.

## Constants as default values

A default value can also be a constant, a case of an enum, an array with elements or a simple expression, as in PHP:

```blood
m.function("demo_list(int $$order = SORT_ASC, array $$keys = ['id'], Demo\\Level $$level = Demo\\Level::Low): array", list)
```

- Write the full name of a class or a constant. The text has no namespace and no `use`.
- A method can use `self::NAME`.
- These are not possible: a function call, `new`, `static::`, `? :`, `<=>`, `->`, `X['a']` and `...` in an array.
- PHP calculates the value in each call. The start of the extension only checks the syntax. An unknown constant gives an `Error` in the call, as in PHP.
- The default value of a property must be a literal.

## Aliases

`m.alias(alias, name)` adds a second name for a function. Add the function first. The attributes before `alias` are only for the second name:

```blood
m.function("demo_new(string text): string", run)
m.alias("#[Deprecated] demo_old", "demo_new")
```

`m.class_alias(alias, name)` adds a second name for a class, an interface or an enum, as `class_alias` in PHP:

```blood
m.class_alias("Demo\\OldName", "Demo\\NewName")
```

The first name is the new alias. This is the other order than in `class_alias` of PHP. If your extension has a function with the name of the alias, or PHP has a class with it, PHP does not start. If PHP has a function with that name, PHP shows a warning and continues without your extension.

A class of your extension cannot use an alias in `extends`. Use the first name.

## Functions that return a reference

Write `&` before the name of a function or a method. It can then return a variable of PHP, and the caller can change this variable:

```blood
fn settings(mut c: php.Class) needs { php.Php } {
    c.property("private array values = []")
    c.method("&item(string key): mixed") { this, args =>
        let .Some(values) = this.object().property_reference("values") else { return .Thrown }
        let .Some(item) = values.element(std.text.from_utf8_lossy(args.bytes(0))) else { return .Thrown }
        .Reference(item)
    }
}
```

```blood
m.class("Demo\\Settings", settings)
```

```php
$settings = new Demo\Settings();
$color = &$settings->item('color');
$color = 'red';
$settings->item('sizes')[] = 10;
echo $settings->item('color'), count($settings->item('sizes')); // red1
```

These functions give a `php.Reference`:

| Function | The same in PHP |
| --- | --- |
| `object.property_reference("name")` | `&$object->name` |
| `php.static_property_reference("Demo\\Settings", "count")` | `&Demo\Settings::$count` |
| `args.reference(0)` | the variable of the caller, for a parameter with `&` |
| `reference.element("key")`, `reference.element_int(5)` | `&$array['key']`, `&$array[5]` |
| `php.new_reference(value)` | a new variable |

- `reference.get()` reads the variable, and `reference.set(value)` changes it at once. For a large value, `reference.get_direct()` gives a [`php.Ref`](large-values.md).
- A missing element becomes `null`, and `null` becomes an array, as in PHP.
- A property with a type accepts only its types. PHP checks this for each change of the reference.
- With the result type `float`, an `int` in the variable becomes a `float`, as in PHP. If a property with a type uses the variable, the call gives an `Error`.
- A `readonly` property, and a property with a hook or from `__get`, has no reference. The function then gives `.None` after an `Error`.
- `property_reference` changes the property in PHP and not the copy in `this`. Do not use `this.set` for the same property.
- Do not use `args.set` and `args.reference` for the same argument.
- A reference is valid until your function ends. Do not keep it.
