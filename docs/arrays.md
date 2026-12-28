# Arrays

`php.Array` is a copy of a PHP array. A change does not reach the array of the caller.

```blood
fn squares(mut args: php.Args) -> php.Value {
    let out = php.Array.new()
    for e in args.array(0).items { out.push(.Int(e.value.int() * e.value.int())) }
    .Array(out)
}
```

| Operation | Blood | PHP |
| --- | --- | --- |
| Number of elements | `a.len()` | `count($a)` |
| Add with the next key | `a.push(value)` | `$a[] = $value` |
| Set an int key | `a.set_int(5, value)` | `$a[5] = $value` |
| Set a string key | `a.set("name", value)` | `$a["name"] = $value` |
| Find an int key | `a.get_int(5)` | `$a[5] ?? null` |
| Find a string key | `a.get("name")` | `$a["name"] ?? null` |

As in PHP, a decimal string key such as `"12"` becomes the int key `12`.

There are two differences from PHP:

- If you set a key two times, `a.len()` and `a.items` contain both elements until PHP gets the array. PHP then keeps the last value.
- After a first negative key `n`, the next key is `n + 1`, as in PHP 8.3 and later. PHP 8.2 uses `0` in some cases.

`get` and `get_int` look at each element. For a large array, use a [direct function](large-values.md).

An array can hold `null`, `bool`, `int`, `float`, `string` and other arrays. An array with an object throws `TypeError`. An array can have 256 levels.
