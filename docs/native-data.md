# Blood values in objects

An object can keep a Blood value, such as a parsed document or a buffer. The methods use the value without a copy, and PHP code cannot see it.

```blood
struct Words { list: Vec<str> }

fn dictionary(mut c: php.Class) needs { php.Php } {
    c.native<Words>()
    c.method("__construct(string text)", dictionary_start)
    c.method("add(string word): void", dictionary_add)
    c.method("size(): int", dictionary_size)
}

fn dictionary_start(mut this: php.Object, mut args: php.Args) -> php.Value needs { php.Php } {
    let text = std.text.from_utf8_lossy(args.bytes(0))
    this.set_native(Words { list: std.text.split(text, " ") })
    .Null
}

fn dictionary_add(mut this: php.Object, mut args: php.Args) -> php.Value needs { php.Php } {
    let word = std.text.from_utf8_lossy(args.bytes(0))
    this.with_native { (mut words: Words) -> () => words.list.push(word.clone()) }
    .Null
}

fn dictionary_size(mut this: php.Object, mut _args: php.Args) -> php.Value needs { php.Php } {
    .Int(this.with_native { (mut words: Words) -> i64 => words.list.len().to_i64() })
}
```

```blood
m.class("Demo\\Dictionary", dictionary)
```

- `c.native<Words>()` gives each object of the class space for one value of the type `Words`.
- `this.set_native(value)` sets the value at once. A second call replaces the value.
- `this.with_native { ... }` runs code with the value and gives the result of the code. Write the type of the value and of the result, as in the example.
- PHP frees the value together with the object, also after `exit`, a fatal error, or an error in the constructor.
- The memory of the value does not count for `memory_limit`.

## Objects without a value

An object has no value if its constructor did not call `set_native`. This also occurs if a child class does not call `parent::__construct`. Then a method throws an `Error`, and your code does not run. The exceptions are the constructor and `__unserialize`, which can set the value, and `__destruct`, which PHP skips.

## One use at a time

While `with_native` runs, nothing else can use the value. If your code calls PHP in `with_native`, and PHP calls a method that needs the same value, the second `with_native` traps and PHP gets an `Error`. To prevent this, take what you need out of the value first, and then call PHP.

If the code in `with_native` traps, or PHP stops it with a fatal error, the object loses its value. Later uses give an `Error`. The memory of the value stays in use until the process ends.

This is intentional. A trap can stop your code between two changes, so the value can be incomplete. To use or to free such a value is not safe. A lost value cannot come back, and `set_native` also gives an `Error` for this object. Thus:

- Check the arguments before `with_native`, and return `.BadArg` or `.Error` for a wrong value. See [Errors](errors.md). An exception keeps the value.
- In PHP code, make a new object after an `Error` from a trap.

Do not keep a `php.Ref` or a `php.Callable` in the value. They are valid only until your function ends. Keep PHP values in a [property](classes.md#properties).

## Other objects

For an object from an argument or from `php.new_object`, use the same functions of `php.Ref`:

```blood
fn dictionary_total(mut args: php.Args) -> php.Value needs { php.Php } {
    let total = 0
    for i in 0..args.len() {
        let .Some(size) = args.ref(i).with_native { (mut words: Words) -> i64 => words.list.len().to_i64() } else { return .Thrown }
        total += size
    }
    .Int(total)
}
```

```blood
m.function("demo_dictionary_total(\\Demo\\Dictionary ...$$all): int", dictionary_total)
```

`with_native` gives `.None` after an exception: the object has no value, the value has a different type, or a different call uses it. `ref.set_native(value)` gives `false` after an exception.

## `clone`, `serialize` and `==`

- PHP cannot clone the object. To permit it, use `c.native_with_clone` in place of `c.native`, and make the value of the new object. This code cannot call PHP. If it traps, PHP gets an `Error`, and the old object also loses its value. The memory of the value stays in use until the process ends. So check for problems before `clone`, and do not trap in this code.

  ```blood
  c.native_with_clone { (words: Words) -> Words => Words { list: words.list.clone() } }
  ```

- PHP cannot serialize the object. To permit it, add the methods `__serialize` and `__unserialize`. `__unserialize` must call `set_native`.
- `==` and `var_dump` use only the properties. So two objects with different values can be equal for `==`. To compare the values, use [`c.compare`](operators.md#comparison).

## Child classes

A child class, in PHP or in Blood, has the value of its parent and can use the methods of the parent. A child class cannot have a second value. Also, a class with a value cannot extend a class of PHP that has its own data, such as `Exception` or `ArrayObject`.
