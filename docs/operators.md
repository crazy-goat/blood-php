# Operators, comparison and casts

A class can say what `+`, `==` or `(int)` do for its objects. PHP code cannot do this, but an extension can.

```blood
fn money(mut c: php.Class) needs { php.Php } {
    c.property("readonly int cents")
    c.method("__construct(int cents)", money_start)
    c.operators(money_operator)
    c.compare { left, right =>
        let .Some(a) = cents(left) else { return .Unordered }
        let .Some(b) = cents(right) else { return .Unordered }
        if a < b { .Less } else if a > b { .Greater } else { .Equal }
    }
    c.casts { this, to =>
        let .Some(n) = cents(.Ref(this)) else { return .None }
        match to {
            .Bool => .Some(.Bool(n != 0)),
            .String => .Some(.Str(std.bytes.of_str("$n cents"))),
            _ => .None,
        }
    }
}

fn money_start(mut this: php.Object, mut args: php.Args) -> php.Value {
    this.set(0, .Int(args.int(0)))
    .Null
}

fn cents(value: php.Data) -> Option<i64> needs { php.Php } {
    let .Ref(object) = value else { return .None }
    if !object.is_a("Demo\\Money") { return .None }
    let .Some(n) = object.property("cents") else { return .None }
    .Some(n.int())
}

fn money_operator(op: php.Operator, left: php.Data, right: php.Data) -> Option<php.Value> needs { php.Php } {
    let .Some(a) = cents(left) else { return .None }
    let .Some(b) = cents(right) else { return .None }
    let total = match op {
        .Add => a + b,
        .Subtract => a - b,
        _ => { return .None }
    }
    let .Some(made) = php.new_object("Demo\\Money", [.Int(total)]) else { return .Some(.Thrown) }
    .Some(.Ref(made))
}
```

```blood
m.class("Demo\\Money", money)
```

```php
$sum = new Demo\Money(150) + new Demo\Money(50); // 200 cents
$sum > new Demo\Money(199);                      // true
echo $sum;                                       // 200 cents
```

The values in your code are as in a [function](functions.md). An object is a `php.Ref`, so read its [properties](objects.md) or its [Blood value](native-data.md) with `with_native`. The code belongs to the class, so it can read private properties.

## Operators

`c.operators` gets the operator and both sides. The object can be on the left or on the right side, or on both.

| Operator | In PHP |
| --- | --- |
| `.Add`, `.Subtract`, `.Multiply`, `.Divide`, `.Modulo`, `.Power` | `+`, `-`, `*`, `/`, `%`, `**` |
| `.Concat` | `.` |
| `.ShiftLeft`, `.ShiftRight` | `<<`, `>>` |
| `.BitAnd`, `.BitOr`, `.BitXor` | `&`, `\|`, `^` |
| `.BitNot` | `~`. The right side is `.Null`. |
| `.BoolXor` | `xor` |

- PHP uses the same code for `+=` and similar operators. `$a++` adds 1, `$a--` subtracts 1, and `-$a` multiplies by -1.
- PHP limits the type of the result. The JIT compiler of PHP depends on it, so the library checks it. After a wrong type, PHP gets an `Error`.

  | Operator | Result |
  | --- | --- |
  | `.Add`, `.Subtract`, `.Multiply`, `.Divide`, `.Power` | an object, a float, an int or false. If the other side is a float, the result cannot be an int. |
  | `.Modulo`, `.ShiftLeft`, `.ShiftRight`, `.BitAnd`, `.BitOr`, `.BitXor` | an object, an int or false |
  | `.BitNot` | an object or an int |
  | `.Concat` | a string |
  | `.BoolXor` | a bool |

- For `$a++` and `$a--`, the result must be an object. `$a += 1` and `$a -= 1` have the same rule, because they are the same for your code.
- An object from an operator must be a new object, which nothing else has. You cannot give the object from the left side or an enum case. Also, do not change the object on the left side, because other variables can have the same object.
- With `.None`, PHP continues without your code. Usually, PHP throws a `TypeError`. PHP can also convert the object with your casts, for example for `.`.
- Do not change the variable on the left side in this code. If your code changes it and then gives `.None` for `$a++`, `$a--` or `$a += 1`, PHP gets an `Error`.
- PHP usually converts the object in `"a $b"` with a cast to `string`. But with `opcache.jit=function`, PHP can use `.Concat`. Give the same text in both.
- If both sides have the same class and your code gives `.None`, PHP can run your code two times.

## Comparison

`c.compare` gives a `php.Order`: `.Less`, `.Equal`, `.Greater`, `.Unordered`, `.Default` or `.Failed(value)`.

- PHP uses it for `==`, `!=`, `<`, `<=`, `>`, `>=` and `<=>`, and in functions such as `sort`, `max` and `in_array`. It does not use it for `===`.
- PHP can swap the sides, because it runs `$a > $b` as `$b < $a`.
- PHP does not run your code if both sides are the same object. Then they are equal.
- If both sides are objects, PHP asks only the class of the object on the left side.
- `.Unordered` is for values that have no order. Then `==`, `<` and `>` are all false.
- `.Default` compares as PHP does without your code: the properties of two objects, or the object after a cast.
- `.Failed` gives an error to PHP, for example `.Failed(.Error("..."))`.

## Casts

`c.casts` gets the object and the type that PHP needs: `.Int`, `.Float`, `.Bool`, `.String` or `.Number`. For `.Number`, give an int or a float.

- The result must have this type. Else PHP gets an `Error`.
- With `.None`, PHP continues without your code. Then `.String` calls `__toString`, `.Bool` is true, and a number is 1 with a warning.
- Without `__toString`, the object is not a `Stringable`. For a parameter with the type `string`, PHP uses your cast too.
- `(array)` always gives the properties.
- Do not change the variable with the object in this code, for example in a PHP function that you call. If your code then gives `.None`, PHP usually gets an `Error`. But if a different variable has the object, PHP can crash, also with an extension in C. The `Error` can also come when the object is still there, for example for `(int) $GLOBALS['a']`.

## Errors and child classes

- Give `.Error`, `.Throw` or `.Thrown` as the value to throw an exception. A trap becomes an `Error`. After an error in `$a += 1`, `$a` keeps its old value.
- A child class, in PHP or in Blood, has the operators, the comparison and the casts of its parent. A child class in Blood can replace each of them.
- A class with one of them cannot extend a class of PHP that has its own data, such as `Exception` or `ArrayObject`.
