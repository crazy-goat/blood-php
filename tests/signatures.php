<?php
// The functions in the namespace Types have the same signatures as these functions in PHP.
namespace Plain;
function numbers(int $a = 0, int $b = -9223372036854775807, float $c = 3, float $d = .5, float $e = -1.5E-3, float $f = 1e+20, float $g = NAN): string { return ''; }
function words(BOOL $a = TRUE, ?bool $b = Null, string $c = '', string $d = 'a\nb\'\\', ): string { return ''; }
function escapes(string $a = "\n\t\r\v\e\f\\\$\"", string $b = "\101\x41\x4a!\q\60", string $c = "żółć"): string { return ''; }
function bytes(string $a = "\xff\x80\377\0\X41\$", float $b = 9223372036854775808): string { return $a; }

function describe(string $function): array {
    $f = new \ReflectionFunction($function);
    $result = [(string) $f->getReturnType(), $f->getNumberOfRequiredParameters()];
    // serialize() shows each bit of a float.
    foreach ($f->getParameters() as $p) $result[] = [$p->getName(), (string) $p->getType(), $p->isOptional(), serialize($p->getDefaultValue())];
    return $result;
}
/** The values that a function gets, in the format of types_scalar(). */
function values(string $function): string {
    $out = '';
    foreach ((new \ReflectionFunction($function))->getParameters() as $p) $out .= match (true) {
        is_null($v = $p->getDefaultValue()) => 'null;', is_int($v) => "int $v;", is_bool($v) => 'bool ' . ($v ? 'true' : 'false') . ';',
        is_float($v) => sprintf('float %u;', unpack('q', pack('d', $v))[1]), is_string($v) => 'string ' . strlen($v) . ' ' . $v . ';' };
    return $out;
}
foreach (['numbers', 'words', 'escapes', 'bytes'] as $f) {
    [$got, $want] = [describe("Types\\$f"), describe("Plain\\$f")];
    if ($got !== $want) { echo "FAIL reflection of $f\n"; var_dump($got, $want); exit(1); }
    if ($f === 'bytes') continue; // It gives back its first argument.
    [$got, $want] = ["Types\\$f"(), values("Plain\\$f")];
    if ($got !== $want) { echo "FAIL default values of $f\n"; var_dump($got, $want); exit(1); }
}
// PHP itself reads the default value of an argument that the caller leaves out.
foreach ([[], ['b' => 1.0]] as $arguments) {
    [$got, $want] = [\Types\bytes(...$arguments), bytes(...$arguments)];
    if ($got !== $want) { echo 'FAIL bytes: ', bin2hex($got), ' and not ', bin2hex($want), "\n"; exit(1); }
}
echo "signatures OK\n";
