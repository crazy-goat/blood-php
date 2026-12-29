# Constants

`o.constant(name, value)` in a `m.once` block adds a global constant:

```blood
m.once { o =>
    o.constant("DEMO_LIMIT", .Int(100))
    o.constant("Demo\\VERSION", .Str(std.bytes.of_str("1.2")))
}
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
| `array` | `.Array(list)` |

The name follows the rules of PHP code. So `true`, `Demo\true` and `list` are not possible, but `Demo\list` is.

The block of `m.once` runs only when PHP loads the extension. `m.constant(name, value)` also works outside the block. But then `describe` builds the value again for each call, which costs time for a string or an array. In the block, you can use `constant`, `setting` and `info`.

PHP makes the constants one time, when the process starts. If a different extension already has a constant with the same name, PHP shows a warning and keeps the first one.

## Arrays

An array can contain all these values, also other arrays:

```blood
m.once { o =>
    let sizes = php.Array.new()
    sizes.set("small", .Int(1))
    sizes.set("large", .Int(10))
    o.constant("DEMO_SIZES", .Array(sizes))
}
```

All requests use the same array. PHP makes a copy when code changes it. [Arrays](arrays.md) shows how to make an array.
