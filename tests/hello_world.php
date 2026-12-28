<?php
// The example pkg/hello.
echo blood_hello(), ' ', blood_hello('Ada'), ' ', blood_hello(name: 'żółw'), "\n";
var_dump(blood_hello("\xff\0") === "Hello, \xff\0!");
