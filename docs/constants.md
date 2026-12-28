# Constants

`m.constant(name, value)` adds a global constant:

```blood
m.constant("DEMO_LIMIT", .Int(100))
m.constant("Demo\\VERSION", .Str(std.bytes.of_str("1.2")))
```

In PHP:

```php
echo DEMO_LIMIT, " ", \Demo\VERSION, "\n";
```

| PHP type | Value |
| --- | --- |
| `int` | `.Int(100)` |
| `float` | `.Float(0.5)` |
| `bool` | `.Bool(true)` |
| `string` | `.Str(std.bytes.of_str("text"))` |
| `null` | `.Null` |

The value cannot be an array. The name follows the rules of PHP code. So `true`, `Demo\true` and `list` are not possible, but `Demo\list` is.

PHP makes the constants one time, when the process starts. If a different extension already has a constant with the same name, PHP shows a warning and keeps the first one.
