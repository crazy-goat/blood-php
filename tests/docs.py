#!/usr/bin/env python3
"""Builds the Blood examples from the documentation as one extension and calls them.

It makes the package pkg/demo, as docs/first-extension.md says, and removes it at the end.
"""

import os
import re
import shutil
import subprocess
import sys
import textwrap

os.chdir(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))


def blocks(page, language):
    text = open(page, encoding="utf-8").read()
    found = re.findall(rf"^ *```{language}\n(.*?)^ *```", text, re.S | re.M)
    return [textwrap.dedent(block) for block in found]


if os.path.exists("pkg/demo"):
    sys.exit("pkg/demo exists; move it away first")

package, extension, groups = blocks("docs/first-extension.md", "blood")
readme = blocks("README.md", "blood")[0]
functions = blocks("docs/functions.md", "blood")
calls = blocks("docs/calls.md", "blood")
extension = extension.replace("fn describe(mut m: php.Module)", "fn describe(mut m: php.Module) needs { php.Php }")
last = extension.index("\n}", extension.index("fn describe")) + 1
large = blocks("docs/large-values.md", "blood")
objects = blocks("docs/objects.md", "blood")
exceptions = blocks("docs/exceptions.md", "blood")
inherit = blocks("docs/inheritance.md", "blood")
enums = blocks("docs/enums.md", "blood")
settings = blocks("docs/settings.md", "blood")
state = blocks("docs/state.md", "blood")
native = blocks("docs/native-data.md", "blood")
operators = blocks("docs/operators.md", "blood")
elements = blocks("docs/elements.md", "blood")
attributes = blocks("docs/attributes.md", "blood")
resources = blocks("docs/resources.md", "blood")
streams = blocks("docs/streams.md", "blood")
head, tail = extension[:last], extension[last:]
added = (
    "    m.group(numbers)\n"
    '    m.function("demo_double(int n): int", double)\n'
    '    m.function("demo_squares(array a): array", squares)\n'
    '    m.function("demo_kind(int|string|null v): string", kind)\n'
    + textwrap.indent(large[1] + large[3] + objects[1] + objects[3] + objects[5] + exceptions[1] + exceptions[3], "    ")
    + textwrap.indent('m.class("Demo\\\\WordList", word_list)\n' + inherit[2] + inherit[5] + inherit[6], "    ")
    + textwrap.indent(settings[0] + settings[1] + settings[3] + settings[4] + settings[5] + inherit[7], "    ")
    + textwrap.indent(state[1] + state[2] + state[4], "    ")
    + textwrap.indent(operators[1] + elements[1] + native[1] + native[3] + 'm.class("Demo\\\\Copies") { c =>\n' + native[4] + "}\n", "    ")
    + textwrap.indent(
        enums[1]
        + enums[3]
        + 'm.class("Demo\\\\Job", job)\n'
        + attributes[0]
        + resources[1]
        + resources[2]
        + streams[1]
        + streams[3]
        + streams[5],
        "    ",
    )
    + textwrap.indent(functions[2] + functions[4] + functions[9] + calls[1] + calls[3] + calls[6] + calls[8] + calls[10], "    ")
    + '    m.class("Demo\\\\Counter", counter)\n'
    + '    m.class("Demo\\\\Ticket", ticket)\n'
    + '    m.class("final Demo\\\\HttpError", http_error)\n'
    + '    m.class("Demo\\\\Account", account)\n'
    + textwrap.indent("".join(blocks("docs/constants.md", "blood")), "    ")
)
parts = [
    head,
    added,
    tail,
    readme[readme.index("fn double") :],
    groups[groups.index("fn numbers") :],
    functions[0],
    functions[1],
    functions[3],
    functions[8],
    calls[0],
    calls[2],
    calls[4],
    calls[5],
    calls[7],
    calls[9],
    large[0],
    large[2],
    objects[0],
    objects[2],
    objects[4],
    exceptions[0],
    exceptions[2],
    inherit[0],
    inherit[1],
    inherit[3],
    inherit[4],
    enums[0],
    enums[2],
    enums[4],
    settings[2],
    state[0],
    state[3],
    native[0],
    operators[0],
    elements[0],
    native[2],
    resources[0],
    streams[0],
    streams[2],
    streams[4],
    *blocks("docs/arrays.md", "blood"),
    *blocks("docs/classes.md", "blood"),
    *blocks("docs/php-versions.md", "blood"),
]
# A mistake in the description must stop PHP with a message.
broken_starts = {
    'm.function("demo_repeat(strin text): string", repeat)': (
        '"demo_repeat(strin text): string": the package does not know the type strin here; for a class, write \\strin'
    ),
    'm.class("Broken", broken)': 'class Broken: "n()": the result type is missing',
    "let _ = php.new_ref()": "Blood trap: assertion_failed in php:php.current_call",
    'm.constant("DEMO_CALL", .Callable(php.function("strlen")))': (
        '"DEMO_CALL": a constant must be null, a bool, a number, a string or an array of them'
    ),
    "assert false": "Blood trap: assertion_failed in demo:demo.describe at ",
    'm.exception("Bad", "")': '"Bad": an exception class must have a parent',
    'm.class("final abstract Bad", counter)': '"final abstract Bad": abstract and final are not possible together',
    'm.class("Bad Name", counter)': '"Bad Name": unexpected text: Name',
    'm.exception("Demo\\\\Bad", "No\\\\Parent")': "class Demo\\Bad: PHP has no exception class No\\Parent that a class can extend",
    'm.exception("Bad", "Throwable")': "class Bad: PHP has no exception class Throwable that a class can extend",
    'm.exception("Bad", "stdClass")': "class Bad: PHP has no exception class stdClass that a class can extend",
}
for member, cause in {
    'abstract_method("f(): int")': '"f": a class with an abstract method must be abstract',
    'abstract_method("private f(): int")': '"private f(): int": the modifier private is not possible here',
    'method("static f(): int", add)': '"static f(): int": the modifier static is not possible here',
    'method("final private f(): int", add)': '"final private f(): int": a private method cannot be final',
    'property("readonly int a = 1")': '"readonly int a = 1": a readonly property cannot have a default value',
    'property("static int a")': '"static int a": the modifier static is not possible here',
    'static_property("readonly int a")': '"readonly int a": the modifier readonly is not possible here',
    'constant("final private A", .Null)': '"final private A": a private constant cannot be final',
    'constant("Class", .Null)': '"Class": a constant cannot have the name class',
    'constant("A", .Array(php.Array { items: [php.Entry { key: .Int(0), value: .Callable(php.function("strlen")) }] }))': (
        '"A": a constant must be null, a bool, a number, a string or an array of them'
    ),
    'constant("int A", .Null)': '"int A": the value has a different type',
    'constant("int|string A", .Float(1.0))': '"int|string A": the value has a different type',
    'constant("self A", .Null)': '"self A": the value has a different type',
    'constant("callable A", .Null)': '"callable A": a constant cannot have the type callable',
    'constant("int A B", .Int(1))': '"int A B": unexpected text: B',
    'constant("?parent A", .Null)': '"A": the class has no parent',
    'property("final private int a")': '"final private int a": a private property cannot be final',
    'property("private protected(set) int a")': ('"private protected(set) int a": a write cannot have a weaker visibility than a read'),
    'property("private(get) int a")': '"private(get) int a": write private(set) for the visibility of a write',
    'method("f(self|Bad a): int", add)': '"f": a type in self|Bad is redundant',
    'method("f((self&Countable)|\\\\bad a): int", add)': '"f": a type in self&Countable|bad is redundant',
    'method("f(): self&Bad", add)': '"f": the type Bad is redundant',
    'property("?parent a")': '"a": the class has no parent',
    'extends("")': '"extends": the name of the parent is missing',
}.items():
    broken_starts[f'm.class("Bad") {{ c => c.{member} }}'] = f"class Bad: {cause}"
# A class and its child.
for parent, child, cause in (
    (
        'constant("?int A", .Int(1))',
        'constant("string A", .Str(Vec.new<u8>()))',
        "the constant A has a type that the parent does not allow",
    ),
    ('constant("int A", .Int(1))', 'constant("A", .Int(1))', "the constant A has a type that the parent does not allow"),
    ('constant("final int A", .Int(1))', 'constant("int A", .Int(1))', "the constant A of the parent is final"),
    ('property("final int a")', 'property("int a")', "the property a of the parent cannot change"),
    ('property("private(set) int a")', 'property("int a")', "the property a of the parent cannot change"),
    (
        'property("protected(set) int a")',
        'property("private(set) int a")',
        "the property a has a stricter visibility for a write than in the parent",
    ),
    ('property("int a")', 'property("protected(set) int a")', "the property a has a stricter visibility for a write than in the parent"),
    ('method("f(): int", add)', 'abstract_method("static f(): int")', "the method f of the parent is not abstract"),
):
    code = f"""m.class("Base") {{ c => c.{parent} }}
    m.class("abstract Child") {{ c =>
        c.extends("Base")
        c.{child}
    }}"""
    broken_starts[code] = f"class Child: {cause}"
broken_starts['m.class("readonly Bad") { c => c.static_property("int a") }'] = (
    'class Bad: "int a": a readonly class cannot have a static property'
)
broken_starts['m.class("readonly Bad") { c => c.extends("Exception") }'] = (
    "class Bad: only one of the class and its parent Exception is readonly"
)
broken_starts['m.class("Bad") { c => c.extends("Countable") }'] = "class Bad: PHP has no class Countable that a class can extend"
broken_starts['m.class("Bad") { c => c.extends("Closure") }'] = "class Bad: PHP has no class Closure that a class can extend"
broken_starts['m.class("Bad") { c => c.implements("stdClass") }'] = "class Bad: PHP has no interface stdClass"
broken_starts['m.class("Bad") { c => c.implements("Countable") }'] = (
    "class Bad: the abstract method count of a parent or an interface is missing"
)
broken_starts['m.interface("Bad") { c => c.extends("Exception") }'] = "class Bad: PHP has no interface Exception"
broken_starts['m.interface("Bad") { c => c.property("int a") }'] = 'class Bad: "int a": an interface cannot have a property'
broken_starts['m.interface("Bad") { c => c.method("f(): int", add) }'] = (
    'class Bad: "f(): int": an interface can have only abstract methods'
)
broken_starts['m.interface("Bad") { c => c.constant("private A", .Null) }'] = (
    'class Bad: "private A": a constant of an interface must be public'
)
broken_starts['m.interface("Bad") { c => c.implements("Countable") }'] = (
    'class Bad: "Countable": an interface cannot implement; use extends'
)
broken_starts[
    """m.class("Bad") { c =>
        c.extends("Exception")
        c.property("string message")
    }"""
] = "class Bad: the property message has a different type than in the parent"
broken_starts[
    """m.class("Bad") { c =>
        c.property("int a")
        c.static_property("int a")
    }"""
] = 'class Bad: "int a": the class already has this property'
broken_starts[
    """m.class("Bad") { c =>
        c.constant("A", .Null)
        c.constant("private A", .Null)
    }"""
] = 'class Bad: "private A": the class already has this constant'
broken_starts[
    """m.class("Bad") { c =>
        c.implements("Countable")
        c.implements("\\\\countable")
    }"""
] = 'class Bad: "\\countable": the class already has this interface'
broken_starts[
    """m.class("Base") { c => c.constant("final A", .Null) }
    m.class("Bad") { c =>
        c.extends("Base")
        c.constant("A", .Null)
    }"""
] = "class Bad: the constant A of the parent is final"
broken_starts[
    """m.class("Base") { c => c.constant("A", .Null) }
    m.class("Bad") { c =>
        c.extends("Base")
        c.constant("protected A", .Null)
    }"""
] = "class Bad: the constant A has a stricter visibility than in the parent"
broken_starts[
    """m.class("abstract Base") { c =>
        c.extends("Exception")
        c.abstract_method("f(): int")
    }
    m.exception("Bad", "Base")"""
] = "class Bad: the abstract method f of a parent or an interface is missing"
for old, new, cause in (
    ("int a", "protected int a", "has a stricter visibility than in the parent"),
    ("int a", "?int a", "has a different type than in the parent"),
    ("?self a", "?self a", "has a different type than in the parent"),
    ("int a", "readonly int a", "is readonly only in the class or only in the parent"),
):
    broken_starts[
        f"""m.class("Base") {{ c => c.property("{old}") }}
    m.class("Bad") {{ c =>
        c.extends("Base")
        c.property("{new}")
    }}"""
    ] = f"class Bad: the property a {cause}"
broken_starts[
    """m.class("Base") { c => c.property("int a") }
    m.class("Bad") { c =>
        c.extends("Base")
        c.static_property("int a")
    }"""
] = "class Bad: the property a is static only in the class or only in the parent"
for line, cause in (
    ('m.add_enum("Bad: float") { c => c.add_case("A") }', '"Bad: float": the values of an enum are int or string'),
    ('m.add_enum("Bad") { c => c.add_case_value("A", .Int(1)) }', '"A": the value of the case does not have the type of the enum'),
    ('m.add_enum("Bad: int") { c => c.add_case("A") }', '"A": the value of the case does not have the type of the enum'),
    ('m.class("Bad") { c => c.add_case("A") }', '"A": only an enum can have a case'),
    ('m.add_enum("Bad") { c => c.property("int a") }', '"int a": an enum cannot have a property'),
    ('m.add_enum("Bad") { c => c.static_property("int a") }', '"int a": an enum cannot have a property'),
    ('m.add_enum("Bad") { c => c.extends("Exception") }', '"Exception": an enum cannot have a parent'),
    ('m.add_enum("Bad") { c => c.abstract_method("f(): int") }', '"f(): int": an enum cannot have an abstract method'),
    ('m.add_enum("Bad") { c => c.implements("Countable") }', "the abstract method count of a parent or an interface is missing"),
    ('m.add_enum("Bad") { c => c.add_case("Class") }', '"Class": a constant cannot have the name class'),
    ('m.add_enum("Bad") { c => c.add_case("A B") }', '"A B": unexpected text: B'),
    ('m.add_enum(": int") { c => c.add_case_value("A", .Int(1)) }', '": int": the name is missing'),
    ('m.add_enum("Bad") { c => c.implements("Serializable") }', '"Serializable": an enum cannot implement this interface'),
    ('m.add_enum("Bad") { c => c.implements("\\\\UnitEnum") }', '"\\UnitEnum": an enum cannot implement this interface'),
    ('m.add_enum("Bad") { c => c.method("__get(string n): int", add) }', '"__get(string n): int": an enum cannot have the method __get'),
    ('m.add_enum("Bad") { c => c.method("CASES(): int", add) }', '"CASES(): int": an enum cannot have the method CASES'),
    (
        'm.add_enum("Bad: int") { c => c.static_method("tryfrom(): int", double) }',
        '"tryfrom(): int": an enum cannot have the method tryfrom',
    ),
):
    broken_starts[line] = cause if cause.startswith('"Bad: ') or cause.startswith('": ') else f"class Bad: {cause}"
for kind, first, second, cause in (
    (": int", 'c.add_case_value("A", .Int(1))', 'c.add_case_value("B", .Int(1))', '"B": the case A has the same value'),
    (
        ": string",
        'c.add_case_value("A", .Str(Vec.new<u8>()))',
        'c.add_case_value("B", .Str(Vec.new<u8>()))',
        '"B": the case A has the same value',
    ),
    ("", 'c.add_case("A")', 'c.add_case("A")', '"A": the enum already has this case'),
    ("", 'c.add_case("A")', 'c.constant("A", .Int(1))', '"A": the enum already has this case'),
):
    broken_starts[
        f"""m.add_enum("Bad{kind}") {{ c =>
        {first}
        {second}
    }}"""
    ] = f"class Bad: {cause}"
for line, cause in (
    ('m.setting("", .Int(1))', '"": the name of the setting is missing'),
    ('m.setting("user bad", .Int(1))', '"user bad": the name of a setting has only letters, digits and the characters _ . -'),
    ('m.setting("demo.limit", .Int(1))', '"demo.limit": the extension already has this setting'),
    ('m.setting("bad", .Null)', '"bad": a setting is an int, a float, a bool or a string'),
    ('m.setting("bad", .Float(std.f64.NAN))', '"bad": a setting cannot be NAN or INF'),
    ('m.checked_setting("bad", .Int(0)) { value => value.int() > 0 }', '"bad": the check refuses the default value'),
    ('m.interface("Bad") { c => c.compare { _a, _b => .Equal } }', 'class Bad: "compare": only a class can have this'),
    (
        'm.class("Bad") { c =>\n c.casts { _a, _b => .None }\n c.casts { _a, _b => .None }\n }',
        'class Bad: "casts": the class already has this',
    ),
    (
        'm.class("Bad") { c =>\n c.elements { _a, move _b => .Null }\n c.method("offsetGet(mixed offset): mixed") { _a, _b => .Null }\n }',
        'class Bad: "offsetGet(mixed offset): mixed": the class already has this method',
    ),
    (
        'm.class("Bad") { c =>\n c.extends("ArrayObject")\n c.operators { _o, _a, _b => .None }\n }',
        "class Bad: the parent ArrayObject has its own data",
    ),
    ('m.stream_protocol("a b", "Demo\\\\Dictionary")', '"a b": a protocol has two or more characters: small letters, digits, +, - and .'),
    ('m.stream_protocol("d", "Demo\\\\Dictionary")', '"d": a protocol has two or more characters: small letters, digits, +, - and .'),
    ('m.stream_protocol("Demo", "Demo\\\\Dictionary")', '"Demo": a protocol has two or more characters: small letters, digits, +, - and .'),
    ('m.stream_protocol("demo-count", "Demo\\\\Dictionary")', '"demo-count": the extension already has this protocol'),
    ('m.stream_filter("", "Demo\\\\Upper")', '"": the name of the stream filter is not correct'),
    ('m.stream_filter("demo.upper", "Demo\\\\Upper")', '"demo.upper": the extension already has this stream filter'),
    ('m.stream_filter("bad", "Demo\\\\Dictionary")', '"bad": the class Demo\\Dictionary must extend php_user_filter'),
    ('m.stream_protocol("bad", "Demo\\\\No")', '"bad": the extension has no class Demo\\No'),
    ('m.remote_stream_protocol("bad", "Demo\\\\Suit")', '"bad": PHP cannot make an object of Demo\\Suit'),
    ('m.resource<i64>("")', '"resource": the name of the resource type is missing'),
    ('m.resource<i64>("a\\0b")', '"resource": the name of the resource type has a zero byte'),
    ('m.resource<i64>("demo note")', '"demo note": the extension already has this resource type'),
    ('m.class("Bad") { c => c.property("resource a") }', 'class Bad: "resource a": a property cannot have the type resource; write mixed'),
    ('m.interface("Bad") { c => c.native<i64>() }', 'class Bad: "native": only a class can have a native value'),
    ('m.add_enum("Bad") { c => c.native<i64>() }', 'class Bad: "native": only a class can have a native value'),
    (
        """m.class("Bad") { c =>
        c.native<i64>()
        c.native<i64>()
    }""",
        'class Bad: "native": the class already has a native value',
    ),
    (
        """m.class("Bad") { c =>
        c.extends("Exception")
        c.native<i64>()
    }""",
        "class Bad: the parent Exception has its own data, so the class cannot have a native value, operators, compare, casts, elements or iterate",
    ),
    (
        """m.class("Bad") { c =>
        c.extends("Demo\\\\Dictionary")
        c.native<i64>()
    }""",
        "class Bad: the parent Demo\\Dictionary already has a native value",
    ),
    ('m.class("Self", counter)', '"Self": PHP reserves the name Self'),
    ('m.interface("Demo\\\\String") { _c => }', '"Demo\\String": PHP reserves the name Demo\\String'),
    ('m.add_enum("int") { c => c.add_case("A") }', '"int": PHP reserves the name int'),
    ('m.exception("List", "Exception")', '"List": PHP reserves the name List'),
    ('m.class("exception", counter)', "class exception: PHP already has a class with this name"),
    ('m.interface("Demo\\\\COUNTER") { _c => }', "class Demo\\COUNTER: PHP already has a class with this name"),
    ('m.function("__construct()", double)', '"__construct()": the result type is missing'),
    ('m.constant("1a", .Null)', '"1a": the name is missing'),
    ('m.constant("Demo\\\\\\\\A", .Null)', '"Demo\\\\A": the name Demo\\\\A is not correct'),
    ('m.constant("A B", .Null)', '"A B": unexpected text: B'),
    ('m.constant("Demo\\\\True", .Null)', '"Demo\\True": PHP reserves the name Demo\\True'),
    (
        """m.interface("Demo\\\\Old") { c => c.extends("Serializable") }
    m.add_enum("Bad") { c =>
        c.implements("Demo\\\\Old")
        c.add_case("A")
    }""",
        "class Bad: an enum cannot implement Serializable",
    ),
    ("m.on_request_start() { => }", '"on_request_start": the extension already has this function'),
    ('m.setting("memory_limit", .Int(1))', "a different extension already has one of the settings"),
):
    broken_starts[line] = cause
for line, cause in (
    ('m.function("#[Deprecated demo_bad(): int", double)', '"#[Deprecated demo_bad(): int": "," or "]" is missing after an attribute'),
    (
        'm.function("#[NoDiscard] demo_bad(): void", double)',
        '"#[NoDiscard] demo_bad(): void": a function without a result cannot have the attribute NoDiscard',
    ),
    (
        'm.class("Bad") { c => c.method("#[NoDiscard] __construct()", add) }',
        'class Bad: "#[NoDiscard] __construct()": a function without a result cannot have the attribute NoDiscard',
    ),
    ('m.function("#[SensitiveParameter] demo_bad(): int", double)', "demo_bad: the attribute SensitiveParameter is not possible here"),
    (
        'm.function("demo_bad(#[SensitiveParameter] #[SensitiveParameter] int a): int", double)',
        "demo_bad: the attribute SensitiveParameter is possible only one time",
    ),
    ('m.class("#[SensitiveParameter] Bad") { _c => }', "class Bad: the attribute SensitiveParameter is not possible here"),
    ('m.class("Bad") { c => c.property("#[Demo\\\\Route(\'a\')] int a") }', "class Bad: a: the attribute Demo\\Route is not possible here"),
    (
        'm.class("Bad") { c => c.static_property("#[SensitiveParameter] int a") }',
        "class Bad: a: the attribute SensitiveParameter is not possible here",
    ),
    (
        'm.class("Bad") { c => c.constant("#[SensitiveParameter] A", .Null) }',
        "class Bad: A: the attribute SensitiveParameter is not possible here",
    ),
    (
        'm.class("Bad") { c => c.method("#[SensitiveParameter] f(): int", add) }',
        "class Bad: f: the attribute SensitiveParameter is not possible here",
    ),
    (
        'm.add_enum("Bad") { c => c.add_case("#[SensitiveParameter] A") }',
        "class Bad: A: the attribute SensitiveParameter is not possible here",
    ),
    (
        'm.class("Bad") { c => c.property("#[Later] int a") }\n    m.class("#[Attribute(Attribute::TARGET_METHOD)] Later") { _c => }',
        "class Bad: a: the attribute Later is not possible here",
    ),
    ('m.class("#[A(a\\\\b: 1)] Bad") { _c => }', '"#[A(a\\b: 1)] Bad": the name a\\b is not correct'),
    (
        'm.class("Bad") { c => c.property("private #[A] int a") }',
        'class Bad: "private #[A] int a": the attributes must be before the modifiers',
    ),
    ('m.class("#[Deprecated] Bad") { _c => }', 'class Bad: "Bad": a class cannot have the attribute Deprecated'),
    (
        "m.class(\"#[Attribute('a')] Bad\") { _c => }",
        'class Bad: "Bad": the argument of Attribute must be its constants, such as Attribute::TARGET_CLASS',
    ),
    ('m.class("#[Attribute] abstract Bad") { _c => }', 'class Bad: "Bad": only a class that is not abstract can be an attribute'),
    (
        'm.class("#[AllowDynamicProperties] readonly Bad") { _c => }',
        'class Bad: "Bad": only a class that is not readonly can have the attribute AllowDynamicProperties',
    ),
):
    broken_starts[line] = cause
# PHP does not refuse these clearly: it removes all methods, continues without the extension, or only warns.
broken_starts['m.class("Bad") { c =>\n c.method("m(): int", add)\n c.method("M(): int", add)\n }'] = (
    'class Bad: "M(): int": the class already has this method'
)
broken_starts['m.function("bad_f(): int", double)\n    m.function("BAD_F(): int", double)'] = (
    '"BAD_F(): int": the extension already has this function'
)
broken_starts['m.constant("Bad\\\\A", .Null)\n    m.constant("bad\\\\A", .Null)'] = '"bad\\A": the extension already has this constant'
test = r"""
echo demo_repeat("ab", 3), demo_repeat("x"), " ", demo_double(21), demo_twice(4), " ", json_encode(demo_squares([1, 2, 3])), " ";
$c = new Demo\Counter(5); $c->step = 2; echo $c->add(), " ";
try { demo_repeat("a", -1); } catch (ValueError $e) { echo $e->getMessage(), " "; }
"""
test += "echo DEMO_LIMIT, ' ', \\Demo\\VERSION;"
test += "echo ' ', demo_kind(null), demo_kind('1'), demo_split('AB', $p), json_encode($p), demo_sum(1, 2, 3);"
test += "echo json_encode(demo_map(fn($x) => $x * 10, [1, 2])), demo_upper('a');"
test += "echo @demo_old_double(4);"
test += "demo_print_line('z');"
test += "class Label extends Demo\\Maker {} echo get_class(Label::make());"
test += "echo demo_total([1, 2, 3]), json_encode(demo_words(['a'], 1));"
test += "$u = (object) ['first' => 'Ada', 'last' => 'L'];"
test += "echo demo_next_day(demo_date('2020-01-31'))->format('Ymd'), demo_full_name($u), $u->greeted;"
test += "echo demo_withdraw(5, 2); try { demo_withdraw(1, 2); } catch (Demo\\NoMoney $e) { echo $e->getMessage(); }"
test += "try { demo_read_config('{'); } catch (InvalidArgumentException $e) { echo $e->getCode(), get_class($e->getPrevious()); }"
test += "Demo\\Ticket::next(); echo Demo\\Ticket::PREFIX, Demo\\Ticket::next()->number;"
test += "$e = new Demo\\HttpError('gone', 410); echo $e->getMessage(), $e->status();"
test += "$w = (new Demo\\WordList)->add('one')->add('two'); echo count($w); foreach ($w as $word) echo $word;"
test += "$s = new Demo\\Square; $s->side = 3; echo $s->describe(), $s->area(), $s instanceof Demo\\HasArea, $s::UNIT;"
want = "abababxx 428 [1,4,9] 7 demo_repeat(): Argument #2 ($times) must be greater than or equal to 0 100 1.2 nullstring2[65,66]6[10,20]A"
want += "8z\nLabel"
want += '6{"0":"a","1":0,"last":true}'
want += "20200201Ada L13The balance is too low10JsonExceptionT-2gone4102onetwoshape has 5 letters91cm"
test += (
    "echo Demo\\Suit::from('H')->label(), demo_other_suit(Demo\\Suit::Hearts)->name, count(Demo\\Direction::cases()), Demo\\Suit::COUNT;"
)
test += "echo (Demo\\Job::DEFAULT_SUIT)->name;"
want += "the suit HeartsSpades22Hearts"
test += "echo demo_greet('Ada'), ini_get('demo.limit'); ini_set('demo.limit', '2');"
test += "try { demo_greet('Ada'); } catch (ValueError $e) { echo $e->getMessage(); }"
want += "Hello Ada100demo_greet(): Argument #1 ($name) is too long"
test += "echo demo_next_number(), demo_next_number();"
want += "12"
test += "echo demo_color_count();"
want += "3"
test += "$d = new Demo\\Dictionary('a b'); $d->add('c'); echo $d->size(), demo_dictionary_total($d, new Demo\\Dictionary('x'));"
test += "clone new Demo\\Copies; try { clone $d; } catch (Error $e) { echo $e->getMessage(); }"
want += "34Trying to clone an uncloneable object of class Demo\\Dictionary"
test += "$s = new Demo\\Money(150) + new Demo\\Money(50); echo $s, json_encode($s > new Demo\\Money(199));"
want += "200 centstrue"
test += blocks("docs/elements.md", "php")[0]
want += "20 none\n0: 10\n1: 20\n30\n"
test += "$m = new ReflectionMethod('Demo\\Users', 'list'); echo $m->getAttributes(Demo\\Route::class)[0]->newInstance()->path;"
test += "echo json_encode(demo_login('Ada', 'long password'));"
test += "echo (new ReflectionClassConstant('Demo\\Users', 'MAX'))->getAttributes()[0]->getArguments()[0];"
want += "/users/listtrueuse Demo\\LIMIT"
test += "echo json_encode(DEMO_SIZES), (new Demo\\Account)->balance();"
want += '{"small":1,"large":10}0'
test += blocks("docs/resources.md", "php")[0]
want += "2 demo note\nUnknown\n"
test += blocks("docs/streams.md", "php")[0]
want += "line 1\nline 2\nline 3\nline 1,line 2,"
test += blocks("docs/streams.md", "php")[1] + "fclose($file);" + blocks("docs/functions.md", "php")[-1]
want += "HELLOTEXTred1"
test += "echo demo_first_line(fopen('demo-count://9', 'r'));"
want += "line 1\n"
os.makedirs("pkg/demo")
try:
    with open("pkg/demo/package.blood", "w", encoding="utf-8") as f:
        f.write(package)
    with open("pkg/demo/demo.blood", "w", encoding="utf-8") as f:
        f.write("\n".join(parts))
    # This builds many small extensions. tests/run.sh checks the optimization.
    os.environ["LTO"] = "off"
    subprocess.run(["sh", "pkg/php/build.sh", "demo"], check=True)
    # The documentation has a Blood test too.
    subprocess.run(["blood", "test"], check=True, stdout=subprocess.DEVNULL)
    php = [os.environ.get("PHP", "php"), "-n", "-d", f"extension={os.getcwd()}/out/demo.so", "-r", test]
    got = subprocess.run(php, check=True, capture_output=True, text=True).stdout
    broken_class = 'fn broken(mut c: php.Class) { c.method("n()", add) }\n'
    version = int(subprocess.run([php[0], "-n", "-r", "echo PHP_VERSION_ID;"], check=True, capture_output=True, text=True).stdout)
    # PHP has the target of an attribute for a global constant from version 8.5.
    if version < 80500:
        line = 'm.class("#[Attribute(Attribute::TARGET_CONSTANT)] Bad") { _c => }'
        broken_starts[line] = '"#[Attribute(Attribute::TARGET_CONSTANT)] Bad": Attribute::TARGET_CONSTANT needs PHP 8.5'
    for line, cause in broken_starts.items():
        # PHP 8.2 has no types for constants.
        if version < 80300 and cause.endswith("has a type that the parent does not allow"):
            continue
        with open("pkg/demo/demo.blood", "w", encoding="utf-8") as f:
            f.write("\n".join([head, added, f"    {line}\n", *parts[2:], broken_class]))
        subprocess.run(["sh", "pkg/php/build.sh", "demo"], check=True, stdout=subprocess.DEVNULL)
        start = subprocess.run(php, capture_output=True, text=True)
        output = start.stdout + start.stderr
        message = re.escape(f"Fatal error: The extension did not start: {cause}")
        # An older PHP stops first at the feature that it does not have.
        if version < 80400 and 'property("final ' in line:
            message = r"Fatal error: The extension did not start: class \w+: \"final .*\": a final property needs PHP 8\.4"
        elif version < 80400 and re.search(r'property\("[a-z ]+\(set\) ', line):
            message = r"Fatal error: The extension did not start: class \w+: \".*\(set\) .*\": a visibility for a write needs PHP 8\.4"
        if start.returncode <= 0 or not re.search(message, output):
            sys.exit(f"FAIL  start with {line}: status {start.returncode}\n{output}")
    # PHP itself refuses these methods.
    for method, cause in (
        ("static __get(string n): int", "Method Bad::__get() cannot be static"),
        ("static __construct()", "Method Bad::__construct() cannot be static"),
        ("__callStatic(string n, array a): int", "Method Bad::__callStatic() must be static"),
    ):
        line = f"""    m.class("abstract Bad") {{ c => c.abstract_method("{method}") }}\n"""
        with open("pkg/demo/demo.blood", "w", encoding="utf-8") as f:
            f.write("\n".join([head, added, line, *parts[2:]]))
        subprocess.run(["sh", "pkg/php/build.sh", "demo"], check=True, stdout=subprocess.DEVNULL)
        start = subprocess.run(php, capture_output=True, text=True)
        if start.returncode == 0 or cause not in start.stdout + start.stderr:
            sys.exit(f"FAIL  {method}: status {start.returncode}\n{start.stdout}{start.stderr}")
    # PHP itself shows the problem with a missing extension.
    with open("pkg/demo/demo.blood", "w", encoding="utf-8") as f:
        f.write("\n".join([head, added, '    m.depends("missing")\n', *parts[2:]]))
    subprocess.run(["sh", "pkg/php/build.sh", "demo"], check=True, stdout=subprocess.DEVNULL)
    start = subprocess.run(php, capture_output=True, text=True)
    if 'because required module "missing" is not loaded' not in start.stdout + start.stderr:
        sys.exit(f"FAIL  missing extension: status {start.returncode}\n{start.stdout}{start.stderr}")
    # PHP keeps the functions. A call must not run them.
    call = "try { demo_repeat('a'); } catch (Error $e) { echo $e->getMessage(); }"
    start = subprocess.run([*php[:-1], call], capture_output=True, text=True)
    if start.returncode != 0 or not re.search(r"The extension \S+ did not start$", start.stdout):
        sys.exit(f"FAIL  call without a required extension: status {start.returncode}\n{start.stdout}{start.stderr}")
    # PHP keeps its own constant, and the attribute must not go to it.
    with open("pkg/demo/demo.blood", "w", encoding="utf-8") as f:
        f.write("\n".join([head, added, '    m.constant("#[Demo\\\\Mark] E_ALL", .Int(1))\n', *parts[2:]]))
    subprocess.run(["sh", "pkg/php/build.sh", "demo"], check=True, stdout=subprocess.DEVNULL)
    php[-1] = "echo E_ALL > 1 ? 'kept' : 'changed', PHP_VERSION_ID < 80500 ? 0 : count((new ReflectionConstant('E_ALL'))->getAttributes());"
    start = subprocess.run(php, capture_output=True, text=True)
    if "Constant E_ALL already defined" not in start.stdout + start.stderr or not start.stdout.endswith("kept0"):
        sys.exit(f"FAIL  constant of PHP: status {start.returncode}\n{start.stdout}{start.stderr}")
    print("ok    errors at the start")
finally:
    shutil.rmtree("pkg/demo")
if got != want:
    sys.exit(f"FAIL  docs\ngot:  {got}\nwant: {want}")

broken = []
for folder in (".", "docs"):
    for page in sorted(os.listdir(folder)):
        if page.endswith(".md"):
            for link in re.findall(r"\]\(([^)#]+)", open(os.path.join(folder, page), encoding="utf-8").read()):
                if "://" not in link and not os.path.exists(os.path.join(folder, link)):
                    broken.append(f"{folder}/{page}: {link}")
if broken:
    sys.exit("FAIL  links\n" + "\n".join(broken))
print("ok    docs")
