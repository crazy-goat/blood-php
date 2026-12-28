# Classes

```blood
fn counter() -> php.Class {
    let c = php.class("Demo\\Counter")
    c.private_property(php.int_or("count", 0))
    c.property(php.int_or("step", 1))
    c.constructor([php.int_or("start", 0)], construct)
    c.method("add", [], .Int, add)
    c
}

fn construct(mut this: php.Object, args: php.Args) -> php.Value {
    this.set(0, .Int(args.int(0)))
    .Null
}

fn add(mut this: php.Object, _args: php.Args) -> php.Value {
    this.set(0, .Int(this.int(0) + this.int(1)))
    .Int(this.int(0))
}
```

Add the class in `describe` with `m.class(counter())`.

## Properties

You describe a property like a parameter. Properties have numbers from 0, in the order in which you add them.

- Read a property with `this.int(0)`, `this.float(0)`, `this.bool(0)`, `this.bytes(0)` or `this.array(0)`.
- Change a property with `this.set(0, value)`.
- A property without a default value has no value at first. Use `this.is_set(0)` before you read it.

The state of an object is in its PHP properties. Because of this, `clone`, `serialize` and `var_dump` work.

`this` is a copy of the properties. The package writes the changed properties to PHP after the method. If the method gives an error, the object does not change.

PHP can refuse a new value, for example if the property is a reference to a property with a different type. Then PHP throws `TypeError`, and the properties with a lower number can have their new values.

## Methods

- `c.method` adds a public method.
- `c.static_method` adds a public static method. Its function gets only `args`.
- Methods with special names, such as `__toString`, work as in PHP.

A class is always `final` and does not allow dynamic properties. Inheritance and interfaces come later. See the [roadmap](../ROADMAP.md).
