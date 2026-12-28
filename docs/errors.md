# Errors

| Blood | PHP |
| --- | --- |
| `.BadArg { arg: 0u32, message: "must not be empty" }` | `ValueError`, with the names of the function and the argument |
| `.Error("The file is not valid")` | `Error` with your message |
| A trap | `Error` with the message `Blood trap` |

Use `.BadArg` and `.Error` for problems that you expect.

## Traps

Blood stops a function with a trap if the code has a defect. Examples are a failed `assert`, an integer overflow, and an index outside a list.

A trap does not stop PHP. PHP gets an `Error` that it can catch, and then continues. But the memory of that call stays in use until the process ends. In the tests, one trap costs about 0.5 KB.

For PHP-FPM, set `pm.max_requests`, so that PHP-FPM starts new workers from time to time.
