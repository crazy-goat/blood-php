<?php
// Optional and conflicting extensions, and has_extension.
require_once __DIR__ . '/child.php';

function equal(string $what, mixed $got, mixed $want): void { if ($got !== $want) { echo "FAIL $what: "; var_dump($got); exit(1); } }

$folder = dirname(getenv('EXTENSION'));
function run(string $code, array $names = ['blood_types'], string $options = ''): string {
    global $folder;
    $files = ['blood_types' => 'types', 'blood_hello' => 'hello', 'blood_money' => 'money'];
    $load = '';
    foreach ($names as $name) { $load .= ' -d ' . escapeshellarg("extension=$folder/$files[$name].so"); }
    return (string) shell_exec(escapeshellarg(PHP_BINARY) . " -n -d display_errors=0 -d log_errors=1 -d error_log= $options$load" . script($code) . ' 2>&1');
}

// An optional extension starts first, in both orders of php.ini.
equal('dependencies', (new ReflectionExtension('blood_types'))->getDependencies(), ['spl' => 'Required', 'blood_hello' => 'Optional', 'blood_money' => 'Conflicts']);
equal('not there', [Types\has_extension('SPL'), Types\has_extension('blood_hello'), Types\has_extension('')], [true, false, false]);
foreach ([['blood_types', 'blood_hello'], ['blood_hello', 'blood_types']] as $names) {
    $out = run('$all = get_loaded_extensions(); echo array_search("blood_hello", $all) < array_search("blood_types", $all) ? "first " : "last ", (int) Types\has_extension("Blood_Hello");', $names);
    equal('optional ' . implode(' ', $names), $out, 'first 1');
}
// With a conflicting extension, the functions do not run, in both orders.
foreach ([['blood_types', 'blood_money'], ['blood_money', 'blood_types']] as $names) {
    $out = run('try { var_dump(function_exists("Types\\\\settings") ? Types\\settings() : "none"); } catch (Error $e) { echo $e->getMessage(), "\n"; } var_dump(ini_get("blood_types.int")); phpinfo(INFO_MODULES); echo "end";', $names);
    equal('conflict ' . implode(' ', $names), [
        str_contains($out, 'Cannot load module "blood_types" because conflicting module "blood_money" is already loaded'),
        str_contains($out, $names[0] === 'blood_types' ? 'The extension blood_types did not start' : 'string(4) "none"'),
        str_contains($out, 'bool(false)'), str_ends_with($out, 'end'),
    ], [true, true, true, true]);
}
