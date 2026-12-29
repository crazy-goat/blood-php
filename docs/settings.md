# Settings and phpinfo

## Add settings

```blood
m.setting("demo.greeting", .Str(std.bytes.of_str("Hello")))
m.checked_setting("demo.limit", .Int(100)) { value => value.int() > 0 }
m.setting("system demo.log", .Bool(false))
```

The user changes them in `php.ini`, with `php -d demo.limit=5`, or with `ini_set`:

```ini
demo.greeting = "Good morning"
demo.limit = 2K
```

The default value gives the type: `.Int`, `.Float`, `.Bool` or `.Str`. A word before the name says where the setting can change:

| Name | `php.ini`, `php -d`, a PHP-FPM pool | `.user.ini` | `ini_set` |
| --- | --- | --- | --- |
| `"demo.limit"` | yes | yes | yes |
| `"perdir demo.limit"` | yes | yes | no |
| `"system demo.limit"` | yes | no | no |

- In a PHP-FPM pool, `php_value` and `php_admin_value` change each setting. `ini_set` cannot change a setting from `php_admin_value`.
- Start the names with the name of your extension and a dot.
- PHP shows a warning for an `int` that is not a number, and uses the number at its start, or 0.
- If the check of `m.checked_setting` gives `false`, `ini_set` gives `false` and the old value stays. At the start, PHP uses the default value and shows no message.
- If the check traps, PHP also refuses the value, and shows a warning with the cause.
- PHP can run the check before the first request. So the check gets only the value, and must not call PHP. Do not use `php.warning` there: if an error handler of PHP code throws, the script ends with a fatal error.

## Run code after a change

Add the setting first. Then `m.on_change` runs your code with each new value that PHP accepts:

```blood
m.on_change("demo.greeting") { value =>
    if value.bytes().len() > 100 { let _ = php.warning("demo.greeting is long") }
}
```

- PHP runs it at the start, for `ini_set` and `ini_restore`, and at the end of a request, when PHP restores the value. This is the same as for an extension in C.
- It gets the new value. `php.setting_int` and the other functions still give the old value at that time.
- It can call PHP only during `ini_set` and `ini_restore`. In a request end or at the start, a call to PHP is a trap: PHP shows the warning "on_change failed". This also applies to `php.with_shared` and `php.set_state`.
- PHP keeps the new value also after a trap.

## Read settings

```blood
fn greet(mut args: php.Args) -> php.Value needs { php.Php } {
    let name = args.bytes(0)
    if name.len().to_i64() > php.setting_int("demo.limit") { return .BadArg { arg: 0u32, message: "is too long" } }
    let out = php.setting_bytes("demo.greeting")
    out.push(32u8)
    for b in name { out.push(b) }
    .Str(out)
}
```

```blood
m.function("demo_greet(string name): string", greet)
```

| Function | Result |
| --- | --- |
| `php.setting_int(name)` | `i64`. `2K` is 2048 |
| `php.setting_float(name)` | `f64` |
| `php.setting_bool(name)` | `bool`. `1`, `on`, `yes` and `true` are true |
| `php.setting_bytes(name)` | `Vec<u8>` |
| `php.has_setting(name)` | Whether the setting exists |

These functions read each setting, also the ones of PHP, such as `memory_limit`. If the setting does not exist, they trap, and PHP gets an `Error`.

## phpinfo

`phpinfo()` and `php --ri` show the version of your extension and its settings. You can add more lines:

```blood
m.info("Library", "demo 2.1")
```

The text is fixed when PHP starts. For values of this moment, use `m.on_info`. It runs each time PHP shows the section, and it can call PHP:

```blood
m.on_info { info => info.row("Memory limit", "${php.setting_int("memory_limit")}") }
```

`describe` builds the arguments of `m.setting` and `m.info` again for each call. If a value needs work, for example a string, add it in a [`m.once` block](constants.md): `m.once { o => o.info("Library", "demo 2.1") }`. A setting with a check cannot be in the block.
