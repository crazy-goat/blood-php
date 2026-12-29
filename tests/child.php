<?php
/** The end of a command that runs `$code` in a new PHP process. It has the options of tests/run.sh for the JIT compiler. */
function script(string $code): string
{
    static $n = 0;
    // opcache does not cache the code of `php -r`, so the code must be in a file.
    $file = getenv('OUT') . '/test/child-' . getmypid() . '-' . $n++ . '.php';
    if (file_put_contents($file, "<?php $code") === false) { echo "FAIL no file $file\n"; exit(1); }
    return ' ' . getenv('PHP_FLAGS') . ' ' . escapeshellarg($file);
}
