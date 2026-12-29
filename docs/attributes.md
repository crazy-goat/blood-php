# Attributes

Write an attribute as in PHP, at the start of a signature or of a parameter:

```blood
m.class("#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)] final Demo\\Route") { c =>
    c.property("string path = ''")
    c.method("__construct(string path)") { this, args =>
        this.set(0, .Str(args.bytes(0).to_vec()))
        .Null
    }
}
m.class("#[Demo\\Route('/users')] Demo\\Users") { c =>
    c.constant("#[Deprecated('use Demo\\\\LIMIT')] MAX", .Int(10))
    c.method("#[Demo\\Route(path: '/users/list')] list(): int") { _this, _args => .Int(3) }
}
m.function("demo_login(string user, #[SensitiveParameter] string password): bool") { args =>
    .Bool(args.bytes(1).len() > 8)
}
```

PHP code reads them with reflection:

```php
$method = new ReflectionMethod('Demo\Users', 'list');
echo $method->getAttributes(Demo\Route::class)[0]->newInstance()->path;   // /users/list
```

## Where an attribute can be

| Place | Example |
| --- | --- |
| Function | `m.function("#[Deprecated] demo_old(): int", old)` |
| Method | `c.method("#[Name] final list(): int", list)` |
| Parameter | `"demo_login(#[SensitiveParameter] string password): bool"` |
| Class, interface | `m.class("#[Name] final Demo\\Users", users)` |
| Enum | `m.add_enum("#[Name] Demo\\Suit: string", suit)` |
| Property | `c.property("#[Name] private int count = 0")` |
| Class constant, case of an enum | `c.constant("#[Name] LIMIT", .Int(3))` |
| Global constant | `m.constant("#[Name] DEMO_LIMIT", .Int(3))` |

- Write more attributes as `#[A, B]` or `#[A] #[B]`. Attributes are always before words such as `final` and `static`.
- An argument is `null`, a bool, a number or a string. It can have a name: `#[Name(1, path: '/users')]`.
- In a Blood string, write `\\` for one `\`. In a string of an attribute, PHP also needs `\\` for one `\`, so write `\\\\`.
- The name of a class is complete. A signature has no `use` and no namespace.

## Your own attribute class

A class with `#[Attribute]` is an attribute. The argument gives the places where it is possible: `Attribute::TARGET_CLASS`, `TARGET_FUNCTION`, `TARGET_METHOD`, `TARGET_PROPERTY`, `TARGET_CLASS_CONSTANT`, `TARGET_PARAMETER`, `TARGET_CONSTANT` (only with PHP 8.5 and later) and `TARGET_ALL`. Join them with `|`. With `Attribute::IS_REPEATABLE`, one place can have the attribute more than one time.

PHP checks these places when it compiles the PHP code. For an attribute class in PHP code, it checks them only in `newInstance()`.

## Attributes with an effect

| Attribute | Effect | From PHP |
| --- | --- | --- |
| `SensitiveParameter` | A stack trace does not show the argument | 8.2 |
| `AllowDynamicProperties` | Objects of the class accept unknown properties. Without it, they throw an `Error`. | 8.2 |
| `Deprecated` on a function or a method | A call gives a deprecation message | 8.2 |
| `Deprecated` on a class constant | A use gives a deprecation message | 8.3 |
| `Deprecated` on a case of an enum | A use gives a deprecation message | 8.4 |
| `Deprecated` on a global constant | A use gives a deprecation message | 8.2 |
| `NoDiscard` | A call without a use of the result gives a warning | 8.5 |

- `Deprecated('use demo_new', since: '2.0')` adds the text to the message from PHP 8.4. For a global constant, it adds the text from PHP 8.5.
- For an extension, the messages have the level `E_DEPRECATED` or `E_WARNING`. PHP code gives `E_USER_DEPRECATED` or `E_USER_WARNING`.
- In an older PHP version, the attribute has no effect, but reflection shows it.

## Errors and limits

- If an attribute is not correct, PHP does not start and shows the cause. The package checks the places of the attributes of PHP, of this extension and of all extensions that started before.
- The package does not check `Override`: use it only for a method that a parent or an interface has. `DelayedTargetValidation` has no effect here.
- PHP makes the object only in `newInstance()`. Until then, it does not check that the class exists or that the arguments are correct.
- Global constants have attributes from PHP 8.5. An older version ignores them, but `Deprecated` has its effect.
- PHP 8.2 ZTS loses the names of the arguments for a function: `#[Name(path: '/users')]` becomes `#[Name('/users')]`. This is a defect of PHP, which PHP 8.3 does not have. Methods and classes keep the names.
- An argument cannot be a constant, a case of an enum or an array. `Attribute` accepts its own constants.
