# Inheritance and interfaces

## Interfaces

This class works with `count()` and `foreach`:

```blood
fn word_list(mut c: php.Class) needs { php.Php } {
    c.implements("Countable")
    c.implements("IteratorAggregate")
    c.property("private array words = []")
    c.method("add(string word): static", add_word)
    c.method("count(): int", count_words)
    c.method("getIterator(): \\Iterator", word_iterator)
}

fn add_word(mut this: php.Object, mut args: php.Args) -> php.Value {
    let words = this.array(0).to_owned()
    words.push(.Str(args.bytes(0).to_vec()))
    this.set(0, .Array(words))
    .Ref(this.object())
}

fn count_words(mut this: php.Object, mut _args: php.Args) -> php.Value { .Int(this.array(0).len().to_i64()) }

fn word_iterator(mut this: php.Object, mut _args: php.Args) -> php.Value needs { php.Php } {
    let .Some(out) = php.new_object("ArrayIterator", [.Array(this.array(0).to_owned())]) else { return .Thrown }
    .Ref(out)
}
```

- `c.implements(name)` adds one interface. It is an interface of PHP, or one that you added before.
- The signatures of the methods must agree with the interface, as in PHP.
- For `$object[...]` and `foreach`, one [function](elements.md) is faster than the methods of `ArrayAccess` and `Iterator` in a class of an extension.
- If a method is missing, PHP does not start and shows its name. An `abstract` class can leave methods to its children.

## Your own interfaces

```blood
fn has_area(mut c: php.Class) {
    c.constant("UNIT", .Str(std.bytes.of_str("cm")))
    c.abstract_method("area(): float")
}
```

```blood
m.interface("Demo\\HasArea", has_area)
```

- An interface has only constants and abstract methods. A method can be `static`: `"static make(): static"`.
- `c.extends(name)` in an interface adds a parent interface. You can use it more than one time.
- A signature can use the interface as a type: `"demo_area(\\Demo\\HasArea shape): float"`.

## A parent class

```blood
fn square(mut c: php.Class) needs { php.Php } {
    c.extends("Demo\\Shape")
    c.implements("Demo\\HasArea")
    c.property("int side = 1")
    c.method("area(): float", square_area)
    c.method("describe(): string", describe_square)
}

fn square_area(mut this: php.Object, mut _args: php.Args) -> php.Value { .Float((this.int(0) * this.int(0)).to_f64()) }

fn describe_square(mut this: php.Object, mut _args: php.Args) -> php.Value needs { php.Php } {
    let .Some(name) = this.object().property("name") else { return .Thrown }
    let .Some(old) = this.call_parent("describe", []) else { return .Thrown }
    .Str(std.bytes.of_str("${std.text.from_utf8_lossy(name.bytes())} ${std.text.from_utf8_lossy(old.bytes())}"))
}
```

```blood
fn shape(mut c: php.Class) {
    c.property("protected string name = 'shape'")
    c.method("describe(): string", describe_shape)
}

fn describe_shape(mut this: php.Object, mut _args: php.Args) -> php.Value { .Str(std.bytes.of_str("has ${this.bytes(0).len()} letters")) }
```

```blood
m.class("Demo\\Shape", shape)
m.class("Demo\\Square", square)
```

- `c.extends(name)` sets the parent. It is a class of PHP, or one that you added before, and it is not `final`.
- `this` has only the properties that the class itself adds, with numbers from 0. For a property of the parent, use `this.object().property(name)` and `this.object().set_property(name, value)`.
- A class can declare a constant or a property of its parent again. The rules of PHP apply: the visibility is not stricter, and a property has the same type. A constant can have fewer types than the one of the parent. PHP 8.2 has no types for constants, so there the start does not compare them.
- `this.call_parent(name, args)` calls the method of the parent, as `parent::name()` in PHP.
- As in PHP, a constructor does not call the constructor of the parent. Use `this.call_parent("__construct", args)`.
- A child of `stdClass` accepts dynamic properties.

## Classes of a different extension

PHP must start the extension of a parent or an interface first. Tell PHP about it in `describe`:

```blood
m.depends("spl")
```

Then the order in `php.ini` is not important. If the extension is missing, PHP shows a warning and does not start your extension. Its classes, constants and settings do not exist. PHP keeps its functions, so `function_exists` gives `true`, but each call throws `Error` with the message "The extension NAME did not start".

## Optional extensions and conflicts

```blood
m.optional("redis")
m.conflicts("old_demo")
```

- `m.optional` means: PHP starts that extension before yours if it is there. Your extension also starts without it. `php.has_extension("redis")` tells you if PHP has it. Call it only in a function or a hook, not in `describe`. PHP can load that extension after the start of yours. Then `describe` adds different functions in a call than at the start, and PHP runs the wrong function without a message.
- `m.conflicts` means: the two extensions cannot run together. PHP shows the warning "Cannot load module" and does not start your extension, in both orders in `php.ini`. If PHP loads the other extension first, your functions do not exist. If PHP loads it later, PHP keeps them and each call throws `Error`, as for a missing required extension.
- If PHP loads the other extension later, `extension_loaded` and `php.has_extension` still give `true` for your extension, although it did not start.
- Both do not work for an extension that `php.ini` loads with `zend_extension`, such as Xdebug. PHP adds it after the check, so your extension starts and PHP shows no warning. An extension in C has the same limit.
- `ReflectionExtension::getDependencies()` shows `Optional` and `Conflicts`.
