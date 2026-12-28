<?php
// Compares the constants of blood_types with the values in pkg/types.
$want = ['Types\Sub\OLD_ONE' => 1, 'TYPES_MARKED' => 'value', 'TYPES_INT' => PHP_INT_MIN, 'TYPES_FLOAT' => -0.5, 'TYPES_TRUE' => true, 'TYPES_FALSE' => false, 'TYPES_NULL' => null, 'Types\Deep\TEXT' => "a\0ż", 'TYPES_EMPTY' => ''];
$lists = ['Types\LIST_OF' => 7, 'TYPES_NO_ITEMS' => 0];
$got = get_defined_constants(true)['blood_types'];
// tests/modern.php checks the arrays.
if (array_map('count', array_intersect_key($got, $lists)) !== $lists) { echo "FAIL arrays\n"; exit(1); }
$got = array_diff_key($got, $lists);
if ($got !== $want) { echo "FAIL list\n"; var_dump($got); exit(1); }
foreach ($want as $name => $value) if (@constant($name) !== $value) { echo "FAIL $name\n"; exit(1); }
if (\Types\Deep\TEXT !== "a\0ż" || TYPES_INT !== PHP_INT_MIN) { echo "FAIL direct use\n"; exit(1); }
if (@define('TYPES_INT', 1) !== false || TYPES_INT !== PHP_INT_MIN) { echo "FAIL new definition\n"; exit(1); }
echo count($want), " constants OK\n";
