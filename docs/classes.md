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

PHP code cannot declare a class with the name of a type, such as `self` or `Demo\Int`, a word of PHP, such as `list`, or a name that another class has. The package refuses these names too. With a namespace, a word of PHP is possible: `Demo\List`.

As in PHP, `final`, `abstract` and `readonly` can be before the name: `m.class("final Demo\\Counter", counter)`. PHP code can extend a class that is not `final`.

## Properties

You describe a property as in PHP, without `$`: `"private ?string label = null"`. A property without `private` or `protected` is public. A property can have a [union type](functions.md#union-types). It can also have a class, for example `"private ?self next = null"`. See [Objects](objects.md). Properties have numbers from 0, in the order in which you add them.

- Read a property with `this.int(0)`, `this.float(0)`, `this.bool(0)`, `this.bytes(0)` or `this.array(0)`. For an object, use `this.ref(0)`.
- Change a property with `this.set(0, value)`.
- A property without a default value has no value at first. Use `this.is_set(0)` before you read it.

A property can have no type, for example `"protected message = 'Unknown error'"`. It accepts each value, and its default value is `null` if you give none. A `readonly` property must have a type. So a child of `Exception` can have its own default `message` and `code`.

From PHP 8.4, a property can be `final`, and can have a stricter visibility for a write: `"private(set) int count = 0"` or `"protected private(set) int count = 0"`. A static property can be `final` from PHP 8.4, and can have a stricter visibility for a write from PHP 8.5. An older PHP does not start, and shows which version it needs. See [One source for all versions](php-versions.md#one-source-for-all-versions).

A `readonly` property gets its value one time, usually in the constructor: `"readonly string name"`. If a method sets it again, PHP throws `Error`.

The state of an object is in its PHP properties. Because of this, `clone`, `serialize` and `var_dump` work. An object can also keep a [Blood value](native-data.md).

`this` is a copy of the properties. The package writes the changed properties to PHP after the method. If the method gives an error, the object does not change.

`this.object()` is the object itself, as a `php.Ref`. Use it to give `$this` back: `.Ref(this.object())`.

If a method [calls PHP](calls.md), the PHP code sees the old values, and `this` does not see new values from the PHP code. To see and change the current values, use `this.object().property("count")` and `this.object().set_property("count", value)`. If you also use `this.set` for the same property, the value of `this.set` is the last one.

PHP can refuse a new value, for example if the property is a reference to a property with a different type. Then PHP throws `TypeError`, and the properties with a lower number can have their new values.

## Methods

- `c.method` adds a method. Its [signature](functions.md) is as in PHP, and can start with `private`, `protected` or `final`.
- `__construct` and `__destruct` have no result type. Their functions give `.Null` or an error.
- `c.static_method` adds a static method. Its function gets only `args`. Do not write `static` in the signature.
- `c.abstract_method("area(): float")` adds a method that a child class must have. The class must be `abstract`. The method can be `static`: `"static make(): static"`.
- Methods with special names, such as `__toString`, work as in PHP.

To call a method that a child class can change, use `this.object().call("area", [])`. This also works for private and protected methods.

## Constants and static properties

```blood
fn ticket(mut c: php.Class) needs { php.Php } {
    c.constant("PREFIX", .Str(std.bytes.of_str("T-")))
    c.constant("protected LIMIT", .Int(2))
    c.static_property("private int last = 0")
    c.property("readonly int number")
    c.method("private __construct(int number)", ticket_start)
    c.static_method("next(): self", next_ticket)
}

fn ticket_start(mut this: php.Object, mut args: php.Args) -> php.Value {
    this.set(0, .Int(args.int(0)))
    .Null
}

fn next_ticket(mut _args: php.Args) -> php.Value needs { php.Php } {
    let .Some(last) = php.static_property("Demo\\Ticket", "last") else { return .Thrown }
    let number = last.int() + 1
    if !php.set_static_property("Demo\\Ticket", "last", .Int(number)) { return .Thrown }
    let .Some(made) = php.new_object("Demo\\Ticket", [.Int(number)]) else { return .Thrown }
    .Ref(made)
}
```

- A constant is `null`, a bool, a number, a string or an [array](constants.md#arrays). It can be `private`, `protected` and `final`.
- A constant can have a type: `c.constant("final protected ?int LIMIT", .Int(2))`. The value must have this type. PHP 8.2 has no types for constants. There, the package checks the value, but PHP does not see the type.
- `php.static_property(class, name)` reads a static property, and `php.set_static_property` changes it at once. They also work for classes in PHP code. A method can use the private static properties of its class. `php.static_property_direct` does not copy a string or an array.
- PHP sets the static properties to their default values again for each request.
- A method can make an object with the private constructor of its class.

### A constant with the value of a different constant

`c.constant_of(signature, name)` gives a constant the value of a case of an enum, of a constant of a class or of a global constant:

```php
// c.constant_of("Demo\\Suit DEFAULT_SUIT", "Demo\\Suit::Hearts")
Demo\Job::DEFAULT_SUIT === Demo\Suit::Hearts; // true
```

- Write the full name. `self::NAME` is a constant of the same class. Operators and arrays are not possible.
- PHP finds the value at the first use in each request. If the other constant does not exist, or the value has a different type, PHP throws an `Error` at that moment, also for `new` with this class. PHP 8.2 does not check the type.
- An extension that uses `constant_of` cannot start with `dl()`. Load it in `php.ini`.
- PHP before 8.2.20 and before 8.3.8 can stop if it uses opcache and a class in PHP code inherits such a constant. See [Limits](limits.md).
- With ZTS, a constant of an anonymous class must not read such a constant of its parent or interface, as in `new class extends Demo\Job { const X = self::DEFAULT_SUIT; }`. Without a file in the cache of opcache, PHP can stop in a later request. Without ZTS, this has a problem only in code that runs after the end of the request, such as `stream_close` of a stream wrapper: PHP can end with a segmentation fault after the last request. Give the class a name. See [issue 117](https://github.com/crazy-goat/blood-php/issues/117).
- The script of `opcache.preload` can declare child classes, but it must not read such a constant through a child class. Then PHP can stop in a later request.

## Exception classes with methods

`c.extends` sets the parent. With an exception class as the parent, the class is an exception class. For other parents, see [Inheritance and interfaces](inheritance.md).

```blood
fn http_error(mut c: php.Class) needs { php.Php } {
    c.extends("RuntimeException")
    c.property("private int status = 500")
    c.method("__construct(string message, int status = 500)", http_error_start)
    c.method("status(): int", http_error_status)
}

fn http_error_start(mut this: php.Object, mut args: php.Args) -> php.Value needs { php.Php } {
    if this.call_parent("__construct", [.Str(args.bytes(0).to_vec())]) is .None { return .Thrown }
    this.set(0, .Int(args.int(1)))
    .Null
}

fn http_error_status(mut this: php.Object, mut _args: php.Args) -> php.Value { .Int(this.int(0)) }
```

`this.call_parent(name, args)` calls the method of the parent class, as `parent::name()` in PHP. It gives `.None` after an exception.

## Limits

- A class does not allow dynamic properties, except a child of `stdClass`.
- If a child class in PHP code adds a `get` hook to a property (PHP 8.4), `this` cannot read it, and PHP gets an `Error`. The reason is that `this` has a copy, and PHP runs a hook only when code reads the property. In a class that PHP code can extend in this way, use `this.read(i)`. It runs the hook and gives a copy of the value, or `.None` after an exception. The method needs `php.Php` then. In a direct method, a string or an array is a `Ref`. After `this.set(i, value)`, `this.read(i)` gives this value and runs no hook.
