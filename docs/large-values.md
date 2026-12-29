# Large strings and arrays

The package copies each string and array argument to Blood memory. For small values, this is fast. For large values, use a direct function: the values stay in PHP memory, and your function gets a `php.Ref`.

```blood
fn total(mut args: php.Args) -> php.Value needs { php.Php } {
    let total: i64 = 0
    let position: u64 = 0
    while args.ref(0).next(mut position) is .Some(item) {
        let .Int(n) = item.value else { return .BadArg { arg: 1u32, message: "must contain only int values" } }
        total += n
    }
    .Int(total)
}
```

```blood
m.direct_function("demo_total(array numbers): int", total)
```

For classes, use `c.direct_method` and `c.direct_static_method`. In a direct method, the strings and arrays in the properties are also a `php.Ref`: read them with `this.ref(0)`.

`null`, `bool`, `int`, `float` and callables are the same in both kinds of functions. In a direct function, `args.bytes` and `args.array` trap, because there is no copy. Use `args.ref`.

## Read a value

| Operation | Blood |
| --- | --- |
| Type | `r.is_string()`, `r.is_array()` |
| Number of bytes or elements | `r.len()` |
| Copy of a string | `r.bytes()` |
| Copy of a part of a string | `r.part(from, to)`, without the byte at `to` |
| One element | `r.get("name")`, `r.get_int(5)` |
| All elements in order | `r.next(mut position)`, `position` starts at 0 |
| Copy of a value | `r.to_data()` |

`get` and `get_int` use the hash table of PHP, so they are fast for an array of any size.

An element that is a string or an array is also a `php.Ref`. To use it in a function that needs copies, call `to_data`.

An [object](objects.md) or a resource is also a `php.Ref`.

## Make and change an array

```blood
fn words(mut args: php.Args) -> php.Value needs { php.Php } {
    let out = args.ref(0)
    for i in 0..args.int(1) { out = out.push(.Int(i)) }
    .Ref(out.set("last", .Bool(true)))
}
```

```blood
m.direct_function("demo_words(array list, int count): array", words)
```

`push`, `set` and `set_int` give the changed array. Always use this result, and not the old `php.Ref`. To start with an empty array, use `php.new_ref()`.

The array of the caller does not change. The first change makes a copy of the array, as in PHP. The next changes use this copy.

There is one difference from PHP: if an element is a reference, `set` replaces the element. It does not change the variable.

You can give a `php.Ref` back with `.Ref(r)`, also with `args.set` and `this.set`.

## Calls to PHP

You can pass `.Ref(r)` to a PHP function without a copy. `f.call` copies a result that is a string or an array. `f.call_direct` gives a `php.Ref` for it.

`f.call_refs` copies the values that PHP changed.

## How long a value is valid

A `php.Ref` is valid until your function ends, also if a callback changes the variable. The package keeps the value for this time. Do not keep a `php.Ref` after the end of your function, for example in [`m.shared`](state.md). The same is true for a `php.Callable`. The package does not check this: a use of a kept value reads memory that PHP freed, and PHP can crash. Keep a copy, such as `r.bytes()` or `r.to_data()`.

Only the package makes a `php.Ref` or a `php.Callable`. Their fields are private, so code cannot make one from numbers.

If you read many strings and arrays from an array that your function made, the package keeps each of them until the end.

## Speed

On an Apple silicon Mac:

| Work | With copies | Direct | PHP |
| --- | --- | --- | --- |
| Get a string of 1 MB and give it back | 50 µs | 3 µs | |
| Find one key in 100,000 elements | 1,500 µs | 3.5 µs | |
| Build a new array from 100,000 strings | 5,400 µs | 1,300 µs | 340 µs (`array_reverse`) |
| Call a callback for 100,000 elements | 7,500 µs | 6,000 µs | 1,600 µs (`array_map`) |

These tests use an extension with many functions. Its smallest call takes 3.2 µs.

In a direct function, one call of a callback takes about 60 ns for a closure and about 55 ns for a public static method, such as `"Class::method"` or `["Class", "method"]`.

If your function reads all elements and computes with them, a direct function does not always help. Measure it.
