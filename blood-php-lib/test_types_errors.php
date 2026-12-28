<?php
// Results that do not agree with the declared type, and memory use. There is no C version of this.
foreach ([['types_wrong_result', true], ['types_null_result', null]] as [$f, $v])
    try { var_dump($f($v)); echo "FAIL\n"; } catch (Error $e) { echo $f, ': ', $e->getMessage(), "\n"; }
var_dump(types_null_result(true));
$run = function () { for ($i = 0; $i < 100000; $i++) { types_optional("a$i"); types_optional('a', t: "t$i"); types_string("s$i"); try { types_int("x$i"); } catch (TypeError) {} } };
$run(); $m = memory_get_usage(); $run(); echo 'memory growth: ', memory_get_usage() - $m, " bytes\n";
