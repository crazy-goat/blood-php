<?php
var_dump(blood_count_byte("banana", ord("a")), blood_reverse("Blood"), blood_reverse(""), strlen(blood_reverse(str_repeat("x", 5000000))));
try { blood_count_byte("a", 300); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
