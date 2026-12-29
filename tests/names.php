<?php
// Aliases, and parameters and properties without a type.
function check(string $what, mixed $got, mixed $want): void {
    if ($got !== $want) { echo "FAIL $what: ", var_export($got, true), "\n"; exit(1); }
}

check('alias', types_double(4), 8);
check('alias default', types_double(), 2);
check('alias named', types_double(value: 3), 6);
check('original', Types\twice(5), 10);
check('after aliases', Types\half(5), 2);
$f = new ReflectionFunction('types_double');
check('alias name', $f->getName(), 'types_double');
check('alias parameter', (string) $f->getParameters()[0]->getType(), 'int');
check('alias not deprecated', $f->isDeprecated(), false);
check('deprecated alias', (new ReflectionFunction('types_old_twice'))->isDeprecated(), true);
check('original not deprecated', (new ReflectionFunction('Types\twice'))->isDeprecated(), false);
$warnings = [];
set_error_handler(function (int $n, string $text) use (&$warnings) { $warnings[] = $text; return true; });
check('deprecated call', types_old_twice(2), 4);
restore_error_handler();
check('warning', str_contains($warnings[0] ?? '', 'types_old_twice'), true);
try { types_double([]); } catch (TypeError $e) {
    check('trace', $e->getTrace()[0]['function'], 'types_double');
    check('message', str_starts_with($e->getMessage(), 'types_double(): Argument #1'), true);
}

check('class alias', class_exists('Types\OldLabeled'), true);
check('class alias of an enum', enum_exists('types_old_level'), true);
check('instanceof', new Types\Labeled instanceof Types\OldLabeled, true);
check('method through the alias', (new Types\OldLabeled)->level(), 1);

$params = (new ReflectionFunction('Types\untyped'))->getParameters();
check('no types', array_filter($params, fn ($p) => $p->hasType()), []);
$x = 1;
check('untyped call', Types\untyped([], new stdClass, $x, null, STDIN), '5');
check('untyped reference', $x, 7);
check('untyped default', $params[1]->getDefaultValue(), 'x');
check('untyped one', Types\untyped(null), '3');

$e = new Types\Faulty();
check('message default', $e->getMessage(), 'Unknown error');
check('code default', $e->getCode(), 42);
check('message given', (new Types\Faulty('no'))->getMessage(), 'no');
check('property type', (new ReflectionProperty(Types\Faulty::class, 'message'))->getType(), null);
$o = new Types\Untyped_;
check('default null', $o->value, null);
check('default array', $o->list, []);
foreach ([1, 'a', 1.5, [], new stdClass] as $v) { $o->value = $v; check('each value', $o->value, $v); }
$o->put(5);
check('set int', $o->value, 5);
$o->put([]);
check('set string', $o->value, 'other');
unset($o->value);
$o->put(6);
check('after unset', $o->value, 6);
check('static', (new ReflectionClass(Types\Untyped_::class))->getStaticPropertyValue('count'), 1);

echo "ok\n";
