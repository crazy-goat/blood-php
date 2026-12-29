<?php
require_once __DIR__ . '/child.php';
// Settings and phpinfo(). The output must be the same as for the extension in C.
$names = array_keys(ini_get_all('blood_types'));
print_r(ini_get_all('blood_types'));
foreach ($names as $name) {
    foreach (['7', '-2', '0', '2K', '0x10', '1.5', 'on', 'off', 'yes', 'abc', 'abcd', '1 x', '', "a\0b", '99999999999999999999', 5, true, false, null] as $value) {
        echo $name, ' ', json_encode($value), ': ';
        var_dump(ini_set($name, $value), ini_get($name));
    }
    ini_restore($name);
    var_dump(ini_get($name));
}
ini_set('blood_types.int', '3');
(new ReflectionExtension('blood_types'))->info();
print_r((new ReflectionExtension('blood_types'))->getINIEntries());

// The start of a process, with settings from php.ini.
$folder = getenv('OUT') . '/test';
$ini = tempnam($folder, 'ini');
file_put_contents($ini, "blood_types.int = 5M\nblood_types.bool = off\nblood_types.float = 1e3\nblood_types.text = \"new\"\nblood_types.system = changed\nblood_types.positive = -4\nblood_types.short = long text\nblood_types.folder = 12\nblood_types.empty\n");
$run = escapeshellarg(PHP_BINARY) . ' -d display_errors=1 -d html_errors=0 -d log_errors=0 -d ' . escapeshellarg('extension=' . getenv('EXTENSION'));
echo shell_exec("$run -c " . escapeshellarg($ini) . script('print_r(ini_get_all("blood_types", false));') . ' 2>&1');
echo shell_exec("$run -n -d blood_types.int=abc -d blood_types.short=xy -d blood_types.positive=1Q --ri blood_types 2>&1");
unlink($ini);

// The values in Blood. The extension in C does not have these functions.
if (function_exists('Types\settings')) {
    $check = function (mixed $got, mixed $want, string $what) { if ($got !== $want) { echo "FAIL $what: "; var_dump($got); exit(1); } };
    ini_restore('blood_types.int');
    $check(Types\settings(), [100, 0.5, true, false, 'a <b> text', '', -1, 'fixed', 5, 'abc'], 'defaults');
    foreach (['2K' => 2048, '0x10' => 16, '-1' => -1, 'abc' => 0, '' => 0, '1G' => 1 << 30] as $text => $n) { @ini_set('blood_types.int', $text); $check(Types\settings()[0], $n, "int $text"); }
    foreach (['1.5' => 1.5, '-2e3' => -2000.0, 'x' => 0.0, '7' => 7.0] as $text => $x) { ini_set('blood_types.float', $text); $check(Types\settings()[1], $x, "float $text"); }
    foreach (['on' => true, 'yes' => true, 'TRUE' => true, '1' => true, 'off' => false, '' => false, 'no' => false, '0' => false] as $text => $b) { ini_set('blood_types.bool', $text); $check(Types\settings()[2], $b, "bool $text"); }
    ini_set('blood_types.text', "ż\0x"); $check(Types\settings()[4], "ż\0x", 'text');
    // A check that traps refuses the value and shows a warning.
    $check([@ini_set('blood_types.short', 'trap'), ini_get('blood_types.short'), preg_match('/^The check of the setting blood_types.short failed: Blood trap: assertion_failed in types:types.settings/', error_get_last()['message'])], [false, 'abc', 1], 'a check that traps');
    $out = shell_exec("$run -n -d blood_types.short=trap" . script('echo ini_get("blood_types.short"), "\nend";') . ' 2>&1');
    $check([str_contains($out, 'Warning: The check of the setting blood_types.short failed: Blood trap'), str_ends_with($out, "abc\nend")], [true, true], "a trap at the start: $out");
    ini_set('precision', '9'); $check(Types\setting_int('precision'), 9, 'a setting of PHP');
    $check([Types\has_setting('precision'), Types\has_setting('no.setting'), Types\has_setting('')], [true, false, false], 'has_setting');
    try { Types\setting_int('no.setting'); $check(1, 0, 'unknown setting'); } catch (Error $e) { $check(str_contains($e->getMessage(), 'Blood trap: assertion_failed'), true, 'unknown setting'); }
}
