#include "php.h"
#include "hello.h"

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_count, 0, 2, IS_LONG, 0)
    ZEND_ARG_TYPE_INFO(0, data, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO(0, byte, IS_LONG, 0)
ZEND_END_ARG_INFO()
ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_rev, 0, 1, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO(0, data, IS_STRING, 0)
ZEND_END_ARG_INFO()
ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_lev, 0, 2, IS_LONG, 0)
    ZEND_ARG_TYPE_INFO(0, a, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO(0, b, IS_STRING, 0)
ZEND_END_ARG_INFO()

/* A Blood function returns 0 after a trap. Call this directly after each Blood call. */
static bool blood_trapped(void) {
    if (blood_last_trap_code() == 0) return false;
    zend_throw_error(NULL, "Blood trap: %s", blood_last_trap_msg());
    return true;
}

PHP_FUNCTION(blood_count_byte) {
    zend_string *s; zend_long b;
    ZEND_PARSE_PARAMETERS_START(2, 2)
        Z_PARAM_STR(s)
        Z_PARAM_LONG(b)
    ZEND_PARSE_PARAMETERS_END();
    if (b < 0 || b > 255) { zend_argument_value_error(2, "must be between 0 and 255"); RETURN_THROWS(); }
    uint64_t n = hello_count_byte((const uint8_t *)ZSTR_VAL(s), ZSTR_LEN(s), (uint8_t)b);
    if (blood_trapped()) RETURN_THROWS();
    RETURN_LONG((zend_long)n);
}

PHP_FUNCTION(blood_reverse) {
    zend_string *s;
    ZEND_PARSE_PARAMETERS_START(1, 1)
        Z_PARAM_STR(s)
    ZEND_PARSE_PARAMETERS_END();
    zend_string *r = zend_string_alloc(ZSTR_LEN(s), 0);
    if (!hello_reverse((const uint8_t *)ZSTR_VAL(s), ZSTR_LEN(s), (uint8_t *)ZSTR_VAL(r), ZSTR_LEN(r))) {
        zend_string_efree(r);
        if (!blood_trapped()) zend_throw_error(NULL, "Blood call failed");
        RETURN_THROWS();
    }
    ZSTR_VAL(r)[ZSTR_LEN(r)] = 0;
    RETURN_NEW_STR(r);
}

PHP_FUNCTION(blood_levenshtein) {
    zend_string *a, *b;
    ZEND_PARSE_PARAMETERS_START(2, 2)
        Z_PARAM_STR(a)
        Z_PARAM_STR(b)
    ZEND_PARSE_PARAMETERS_END();
    int64_t d = hello_levenshtein((const uint8_t *)ZSTR_VAL(a), ZSTR_LEN(a), (const uint8_t *)ZSTR_VAL(b), ZSTR_LEN(b));
    if (blood_trapped()) RETURN_THROWS();
    if (d < 0) { zend_argument_value_error((uint32_t)-d, "must be valid UTF-8"); RETURN_THROWS(); }
    RETURN_LONG((zend_long)d);
}

static const zend_function_entry funcs[] = {
    PHP_FE(blood_count_byte, ai_count)
    PHP_FE(blood_reverse, ai_rev)
    PHP_FE(blood_levenshtein, ai_lev)
    PHP_FE_END
};
zend_module_entry hello_module_entry = {
    STANDARD_MODULE_HEADER, "blood_hello", funcs,
    NULL, NULL, NULL, NULL, NULL, "0.1.0", STANDARD_MODULE_PROPERTIES
};
ZEND_GET_MODULE(hello)
