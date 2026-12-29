<?php
// Aliases.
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

echo "ok\n";
