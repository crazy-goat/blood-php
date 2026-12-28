# Classes

```blood
fn counter(mut c: php.Class) {
    c.property("private int count = 0")
    c.property("int step = 1")
    c.method("__construct(int start = 0)", construct)
    c.method("add(): int", add)
}

fn construct(mut this: php.Object, mut args: php.Args) -> php.Value {
    this.set(0, .Int(args.int(0)))
    .Null
}

fn add(mut this: php.Object, mut _args: php.Args) -> php.Value {
    this.set(0, .Int(this.int(0) + this.int(1)))
    .Int(this.int(0))
}
```

Add the class in `describe` with `m.class("Demo\\Counter", counter)`.

## Properties

You describe a property as in PHP, without `$`: `"private ?string label = null"`. A property without `private` is public. A property can have a [union type](functions.md#union-types). It can also have a class, for example `"private ?self next = null"`. See [Objects](objects.md). Properties have numbers from 0, in the order in which you add them.

- Read a property with `this.int(0)`, `this.float(0)`, `this.bool(0)`, `this.bytes(0)` or `this.array(0)`. For an object, use `this.ref(0)`.
- Change a property with `this.set(0, value)`.
- A property without a default value has no value at first. Use `this.is_set(0)` before you read it.

The state of an object is in its PHP properties. Because of this, `clone`, `serialize` and `var_dump` work.

`this` is a copy of the properties. The package writes the changed properties to PHP after the method. If the method gives an error, the object does not change.

`this.object()` is the object itself, as a `php.Ref`. Use it to give `$this` back: `.Ref(this.object())`.

If a method [calls PHP](calls.md), the PHP code sees the old values, and `this` does not see new values from the PHP code. To see and change the current values, use `this.object().property("count")` and `this.object().set_property("count", value)`. If you also use `this.set` for the same property, the value of `this.set` is the last one.

PHP can refuse a new value, for example if the property is a reference to a property with a different type. Then PHP throws `TypeError`, and the properties with a lower number can have their new values.

## Methods

- `c.method` adds a public method. Its [signature](functions.md) is as in PHP.
- `__construct` and `__destruct` have no result type. Their functions give `.Null` or an error.
- `c.static_method` adds a public static method. Its function gets only `args`.
- Methods with special names, such as `__toString`, work as in PHP.

A class is always `final` and does not allow dynamic properties. Inheritance and interfaces come later. See the [roadmap](../ROADMAP.md).
