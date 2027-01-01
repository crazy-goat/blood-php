# Elements and foreach

An object can work as an array: `$object[$key]`, `isset`, `unset` and `foreach`. Give one function for the elements and one for the steps of a loop.

```blood
struct Numbers { list: Vec<i64> }

fn numbers_class(mut c: php.Class) needs { php.Php } {
    c.native<Numbers>()
    c.method("__construct()") { this, _args =>
        this.set_native(Numbers { list: Vec.new<i64>() })
        .Null
    }
    c.elements(numbers_element)
    c.iterate { this, at =>
        let .Some(found) = number_at(this, at) else { return .Failed(.Thrown) }
        let .Some(n) = found else { return .End }
        at += 1
        .Entry(.Int(at - 1), .Int(n))
    }
}

/// The number at the position. The inner `.None` is the end, and the outer one is an exception.
fn number_at(this: php.Ref, at: i64) -> Option<Option<i64>> needs { php.Php } {
    this.with_native { (mut numbers: Numbers) -> Option<i64> =>
        if at < 0 || at >= numbers.list.len().to_i64() { .None } else { .Some(numbers.list[at.cast_unsigned()]) }
    }
}

fn numbers_element(this: php.Ref, move element: php.Element) -> php.Value needs { php.Php } {
    match element {
        .Get(key) => {
            if !(key is .Int(_)) { return php.throw_new("TypeError", "The key must be an int") }
            let .Some(found) = number_at(this, key.int()) else { return .Thrown }
            let .Some(n) = found else { return php.throw_new("OutOfBoundsException", "No such number") }
            .Int(n)
        }
        .Has(key) => {
            if !(key is .Int(_)) { return .Bool(false) }
            let .Some(found) = number_at(this, key.int()) else { return .Thrown }
            .Bool(found is .Some(_))
        }
        .Set(key, value) => {
            if !(key is .Null) || !(value is .Int(_)) { return php.throw_new("TypeError", "Use $$numbers[] = with an int") }
            let n = value.int()
            let .Some(_) = this.with_native { (mut numbers: Numbers) -> () => numbers.list.push(n) } else { return .Thrown }
            .Null
        }
        .Unset(_) => .Error("You cannot remove a number"),
    }
}
```

```blood
m.class("Demo\\Numbers", numbers_class)
```

```php
$numbers = new Demo\Numbers;
$numbers[] = 10;
$numbers[] = 20;
echo $numbers[1], ' ', $numbers[9] ?? 'none', "\n"; // 20 none
foreach ($numbers as $i => $n) echo "$i: $n\n";     // 0: 10, then 1: 20
echo array_sum(iterator_to_array($numbers)), "\n";  // 30
```

An object is a `php.Ref`, so read its [properties](objects.md) or its [Blood value](native-data.md) with `with_native`. The code belongs to the class, so it can read private properties. A class can have one of the two functions, or both.

## Elements

`c.elements` gets the object and a `php.Element`:

| Element | In PHP | Result |
| --- | --- | --- |
| `.Get(key)` | `$object[$key]` | the value |
| `.Has(key)` | `isset($object[$key])`, and before the `.Get` for `empty` and `??` | a bool |
| `.Set(key, value)` | `$object[$key] = $value` | `.Null` |
| `.Unset(key)` | `unset($object[$key])` | `.Null` |

- A result with a different type gives an `Error` in PHP.
- The key can have each type. PHP does not change `"1"` to `1`, as it does for an array.
- For `$object[] = $value`, the key is `.Null`. `$object[null] = $value` is the same for your code.
- `$object[$key] += 1` uses `.Get` and then `.Set`.
- As with `ArrayAccess`, `$object[$key][] = 1` and `$object[$key]++` change only a copy, and PHP shows a notice. To let PHP change the value, give a [`.Reference`](functions.md#functions-that-return-a-reference) from `.Get`, for example from `this.property_reference("items")`.
- Write `move` before the element in a closure: `c.elements { this, move element => ... }`. Then you can keep the value without a copy.

The class gets the interface `ArrayAccess` and its four methods. They run the same function. Do not add them.

## Steps of a loop

`c.iterate` gets the object and the position, which is an `i64`. The position is 0 at the start of each loop. Change it for the next step. Give a `php.Step`:

- `.Entry(key, value)` is the next element. The key can have each type.
- `.End` ends the loop. PHP does not ask again until the next loop starts.
- `.Failed(value)` gives an error to PHP, for example `.Failed(.Error("..."))`. After a call that gave `.None`, use `.Failed(.Thrown)`.

Each loop has its own position, so two loops with the same object can run at the same time. The position does not need to be a number of an element: it can be an offset in a text, for example. If one number is not sufficient, write the method `getIterator` of [`IteratorAggregate`](inheritance.md#interfaces) in place of `c.iterate`.

If PHP code changes the object in the loop, your code sees the change in the next step.

The class gets the interface `IteratorAggregate` and the method `getIterator`, which gives an `InternalIterator` of PHP. So `iterator_to_array`, `yield from`, `[...$object]` and the iterators of SPL work.

`foreach` by reference (`foreach ($object as &$value)`) throws an `Error`.

## Child classes

- A child class, in PHP or in Blood, has the elements and the steps of its parent.
- If a child class has its own method, such as `offsetGet` or `getIterator`, PHP calls it. It can call the method of the parent with `parent::offsetGet($key)`.
- A child class in Blood can replace each of the two functions.
- A class with one of them cannot extend a class of PHP that has its own data, such as `Exception` or `ArrayObject`.

## Speed

PHP runs the function directly and not through the methods. For a small function, on an Apple silicon Mac with PHP 8.6, in the test extension `types`:

| Use | With the function | With methods of the class |
| --- | --- | --- |
| `$object[$key]` | about 250 ns | about 610 ns |
| One step of `foreach` with a key | about 320 ns | about 1410 ns, with the five methods of `Iterator` |

An array of PHP is much faster. If PHP code reads each element many times, give an array.
