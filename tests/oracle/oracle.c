/* The functions of pkg/hello and the scalar functions of pkg/types, written in C with the macros of
 * PHP. The tests compare the Blood extensions with this one, because messages differ between PHP
 * versions. It is one module, so load it in place of both extensions. */
#include "php.h"
#include "zend_smart_str.h"
#include "ext/standard/info.h"
#include "zend_exceptions.h"
#include <inttypes.h>

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_count_byte, 0, 2, IS_LONG, 0)
ZEND_ARG_TYPE_INFO(0, data, IS_STRING, 0) ZEND_ARG_TYPE_INFO(0, byte, IS_LONG, 0) ZEND_END_ARG_INFO()

PHP_FUNCTION(blood_count_byte)
{
    zend_string *data;
    zend_long byte, n = 0;
    ZEND_PARSE_PARAMETERS_START(2, 2) Z_PARAM_STR(data) Z_PARAM_LONG(byte) ZEND_PARSE_PARAMETERS_END();
    if (byte < 0 || byte > 255) {
        zend_argument_value_error(2, "must be between 0 and 255");
        RETURN_THROWS();
    }
    for (size_t i = 0; i < ZSTR_LEN(data); i++) n += (unsigned char) ZSTR_VAL(data)[i] == byte;
    RETURN_LONG(n);
}

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_reverse, 0, 1, IS_STRING, 0) ZEND_ARG_TYPE_INFO(0, data, IS_STRING, 0) ZEND_END_ARG_INFO()

PHP_FUNCTION(blood_reverse)
{
    zend_string *data, *out;
    ZEND_PARSE_PARAMETERS_START(1, 1) Z_PARAM_STR(data) ZEND_PARSE_PARAMETERS_END();
    out = zend_string_alloc(ZSTR_LEN(data), 0);
    for (size_t i = 0; i < ZSTR_LEN(data); i++) ZSTR_VAL(out)[i] = ZSTR_VAL(data)[ZSTR_LEN(data) - 1 - i];
    ZSTR_VAL(out)[ZSTR_LEN(data)] = 0;
    RETURN_NEW_STR(out);
}

/* Only for short, valid texts and for bytes that no UTF-8 text contains. */
static int codepoints(zend_string *s, uint32_t *out)
{
    int n = 0;
    for (size_t i = 0; i < ZSTR_LEN(s) && n < 64; n++) {
        unsigned char c = ZSTR_VAL(s)[i];
        int len = c < 0x80 ? 1 : c < 0xe0 ? 2 : c < 0xf0 ? 3 : 4;
        if (c >= 0xf8) return -1;
        out[n] = 0;
        while (len-- && i < ZSTR_LEN(s)) out[n] = out[n] << 8 | (unsigned char) ZSTR_VAL(s)[i++];
    }
    return n;
}

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_levenshtein, 0, 2, IS_LONG, 0)
ZEND_ARG_TYPE_INFO(0, a, IS_STRING, 0) ZEND_ARG_TYPE_INFO(0, b, IS_STRING, 0) ZEND_END_ARG_INFO()

PHP_FUNCTION(blood_levenshtein)
{
    zend_string *a, *b;
    uint32_t x[64], y[64];
    int d[65][65], n, m;
    ZEND_PARSE_PARAMETERS_START(2, 2) Z_PARAM_STR(a) Z_PARAM_STR(b) ZEND_PARSE_PARAMETERS_END();
    if ((n = codepoints(a, x)) < 0) { zend_argument_value_error(1, "must be valid UTF-8"); RETURN_THROWS(); }
    if ((m = codepoints(b, y)) < 0) { zend_argument_value_error(2, "must be valid UTF-8"); RETURN_THROWS(); }
    for (int i = 0; i <= n; i++) for (int j = 0; j <= m; j++)
        d[i][j] = !i ? j : !j ? i : MIN(MIN(d[i - 1][j], d[i][j - 1]) + 1, d[i - 1][j - 1] + (x[i - 1] != y[j - 1]));
    RETURN_LONG(d[n][m]);
}

static void add_long(smart_str *out, zend_long v, bool null) { if (null) smart_str_appends(out, "null;"); else smart_str_append_printf(out, "int " ZEND_LONG_FMT ";", v); }
static void add_double(smart_str *out, double v, bool null)
{
    uint64_t bits;
    char text[32];
    memcpy(&bits, &v, 8);
    snprintf(text, sizeof(text), "float %" PRIu64 ";", bits);
    smart_str_appends(out, null ? "null;" : text);
}
static void add_bool(smart_str *out, bool v, bool null) { smart_str_appends(out, null ? "null;" : v ? "bool true;" : "bool false;"); }
static void add_str(smart_str *out, zend_string *v)
{
    if (!v) { smart_str_appends(out, "null;"); return; }
    smart_str_append_printf(out, "string %zu ", ZSTR_LEN(v));
    smart_str_append(out, v);
    smart_str_appendc(out, ';');
}

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_scalar, 0, 4, IS_STRING, 0)
ZEND_ARG_TYPE_INFO(0, i, IS_LONG, 0) ZEND_ARG_TYPE_INFO(0, f, IS_DOUBLE, 0) ZEND_ARG_TYPE_INFO(0, b, _IS_BOOL, 0) ZEND_ARG_TYPE_INFO(0, s, IS_STRING, 0) ZEND_END_ARG_INFO()

PHP_FUNCTION(types_scalar)
{
    zend_long i; double f; bool b; zend_string *s; smart_str out = {0};
    ZEND_PARSE_PARAMETERS_START(4, 4) Z_PARAM_LONG(i) Z_PARAM_DOUBLE(f) Z_PARAM_BOOL(b) Z_PARAM_STR(s) ZEND_PARSE_PARAMETERS_END();
    add_long(&out, i, 0); add_double(&out, f, 0); add_bool(&out, b, 0); add_str(&out, s);
    RETURN_STR(smart_str_extract(&out));
}

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_maybe, 0, 4, IS_STRING, 0)
ZEND_ARG_TYPE_INFO(0, i, IS_LONG, 1) ZEND_ARG_TYPE_INFO(0, f, IS_DOUBLE, 1) ZEND_ARG_TYPE_INFO(0, b, _IS_BOOL, 1) ZEND_ARG_TYPE_INFO(0, s, IS_STRING, 1) ZEND_END_ARG_INFO()

PHP_FUNCTION(types_maybe)
{
    zend_long i; double f; bool b, in, fn, bn; zend_string *s; smart_str out = {0};
    ZEND_PARSE_PARAMETERS_START(4, 4) Z_PARAM_LONG_OR_NULL(i, in) Z_PARAM_DOUBLE_OR_NULL(f, fn) Z_PARAM_BOOL_OR_NULL(b, bn) Z_PARAM_STR_OR_NULL(s) ZEND_PARSE_PARAMETERS_END();
    add_long(&out, i, in); add_double(&out, f, fn); add_bool(&out, b, bn); add_str(&out, s);
    RETURN_STR(smart_str_extract(&out));
}

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_optional, 0, 1, IS_STRING, 0)
ZEND_ARG_TYPE_INFO(0, first, IS_STRING, 0)
ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, i, IS_LONG, 0, "-5")
ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, f, IS_DOUBLE, 0, "2.0")
ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, b, _IS_BOOL, 0, "true")
ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, n, IS_STRING, 1, "null")
ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, t, IS_STRING, 0, "'it\\'s \\\\ ok'")
ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, m, IS_LONG, 1, "7") ZEND_END_ARG_INFO()

PHP_FUNCTION(types_optional)
{
    zend_string *first, *n = NULL, *t = NULL; zend_long i = -5, m = 7; double f = 2.0; bool b = 1, mn = 0; smart_str out = {0};
    ZEND_PARSE_PARAMETERS_START(1, 7) Z_PARAM_STR(first) Z_PARAM_OPTIONAL Z_PARAM_LONG(i) Z_PARAM_DOUBLE(f) Z_PARAM_BOOL(b) Z_PARAM_STR_OR_NULL(n) Z_PARAM_STR(t) Z_PARAM_LONG_OR_NULL(m, mn) ZEND_PARSE_PARAMETERS_END();
    add_str(&out, first); add_long(&out, i, 0); add_double(&out, f, 0); add_bool(&out, b, 0); add_str(&out, n);
    if (t) add_str(&out, t); else smart_str_appends(&out, "string 9 it's \\ ok;");
    add_long(&out, m, mn);
    RETURN_STR(smart_str_extract(&out));
}

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_special, 0, 0, IS_STRING, 0)
ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, i, IS_LONG, 0, "PHP_INT_MIN")
ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, f, IS_DOUBLE, 0, "-INF")
ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, s, IS_STRING, 0, "\"\\$a\\x00b\"")
ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, last, IS_LONG, 0, "0") ZEND_END_ARG_INFO()

PHP_FUNCTION(types_special)
{
    zend_long i = ZEND_LONG_MIN, last = 0; double f = -ZEND_INFINITY; zend_string *s = NULL; smart_str out = {0};
    ZEND_PARSE_PARAMETERS_START(0, 4) Z_PARAM_OPTIONAL Z_PARAM_LONG(i) Z_PARAM_DOUBLE(f) Z_PARAM_STR(s) Z_PARAM_LONG(last) ZEND_PARSE_PARAMETERS_END();
    add_long(&out, i, 0); add_double(&out, f, 0);
    if (s) add_str(&out, s); else smart_str_appendl(&out, "string 4 $a\0b;", 14);
    add_long(&out, last, 0);
    RETURN_STR(smart_str_extract(&out));
}

#define SAME(name, code, declare, parse, give) \
    ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_##name, 0, 1, code, 1) ZEND_ARG_TYPE_INFO(0, v, code, 1) ZEND_END_ARG_INFO() \
    PHP_FUNCTION(name) { declare; ZEND_PARSE_PARAMETERS_START(1, 1) parse ZEND_PARSE_PARAMETERS_END(); give; }
SAME(types_int, IS_LONG, zend_long v; bool null, Z_PARAM_LONG_OR_NULL(v, null), if (null) RETURN_NULL(); RETURN_LONG(v))
SAME(types_float, IS_DOUBLE, double v; bool null, Z_PARAM_DOUBLE_OR_NULL(v, null), if (null) RETURN_NULL(); RETURN_DOUBLE(v))
SAME(types_bool, _IS_BOOL, bool v; bool null, Z_PARAM_BOOL_OR_NULL(v, null), if (null) RETURN_NULL(); RETURN_BOOL(v))
SAME(types_string, IS_STRING, zend_string *v, Z_PARAM_STR_OR_NULL(v), if (!v) RETURN_NULL(); RETURN_STR_COPY(v))

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_void, 0, 0, IS_VOID, 0) ZEND_END_ARG_INFO()
PHP_FUNCTION(types_void) { ZEND_PARSE_PARAMETERS_NONE(); }

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_types_report, 0, 2, _IS_BOOL, 0)
ZEND_ARG_TYPE_INFO(0, level, IS_LONG, 0) ZEND_ARG_TYPE_INFO(0, text, IS_STRING, 0) ZEND_END_ARG_INFO()
PHP_FUNCTION(types_report)
{
    zend_long level; zend_string *text;
    ZEND_PARSE_PARAMETERS_START(2, 2) Z_PARAM_LONG(level) Z_PARAM_STR(text) ZEND_PARSE_PARAMETERS_END();
    php_error_docref(NULL, level, "%s", ZSTR_VAL(text));
    if (EG(exception)) RETURN_THROWS();
    RETURN_TRUE;
}

static PHP_INI_MH(number) { zend_ini_parse_quantity_warn(new_value, entry->name); return SUCCESS; }
/* Without a function, ini_restore() does nothing. */
static PHP_INI_MH(any) { return SUCCESS; }
static PHP_INI_MH(positive) { return zend_ini_parse_quantity_warn(new_value, entry->name) > 0 ? SUCCESS : FAILURE; }
static PHP_INI_MH(shorter) { return ZSTR_LEN(new_value) <= 3 ? SUCCESS : FAILURE; }

PHP_INI_BEGIN()
    PHP_INI_ENTRY("blood_types.int", "100", PHP_INI_ALL, number)
    PHP_INI_ENTRY("blood_types.float", "0.5", PHP_INI_ALL, any)
    PHP_INI_ENTRY_EX("blood_types.bool", "1", PHP_INI_ALL, any, zend_ini_boolean_displayer_cb)
    PHP_INI_ENTRY_EX("blood_types.off", "0", PHP_INI_ALL, any, zend_ini_boolean_displayer_cb)
    PHP_INI_ENTRY("blood_types.text", "a <b> text", PHP_INI_ALL, any)
    PHP_INI_ENTRY("blood_types.empty", "", PHP_INI_ALL, any)
    PHP_INI_ENTRY("blood_types.folder", "-1", PHP_INI_PERDIR | PHP_INI_SYSTEM, number)
    PHP_INI_ENTRY("blood_types.system", "fixed", PHP_INI_SYSTEM, any)
    PHP_INI_ENTRY("blood_types.positive", "5", PHP_INI_ALL, positive)
    PHP_INI_ENTRY("blood_types.short", "abc", PHP_INI_ALL, shorter)
    PHP_INI_ENTRY("blood_types.watched", "", PHP_INI_ALL, any)
    PHP_INI_ENTRY("blood_types.hooks", "", PHP_INI_ALL, any)
PHP_INI_END()

/* Types\Amount: a number with operators, compare and casts. pkg/types/handlers.blood has the same class. */
static zend_class_entry *amount_ce;
static zend_object_handlers amount_handlers;

static zend_long amount_of(zend_object *o) { zval space; return Z_LVAL_P(zend_read_property(amount_ce, o, "n", 1, 1, &space)); }

PHP_METHOD(Amount, __construct) {
    zend_long n;
    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l", &n) == FAILURE) RETURN_THROWS();
    zend_update_property_long(amount_ce, Z_OBJ_P(ZEND_THIS), "n", 1, n);
}
ZEND_BEGIN_ARG_INFO_EX(amount_args, 0, 0, 1) ZEND_ARG_TYPE_INFO(0, n, IS_LONG, 0) ZEND_END_ARG_INFO()
static const zend_function_entry amount_methods[] = { PHP_ME(Amount, __construct, amount_args, ZEND_ACC_PUBLIC) PHP_FE_END };

static bool amount_side(zval *v, zend_long *out) {
    if (Z_TYPE_P(v) == IS_LONG) { *out = Z_LVAL_P(v); return true; }
    if (Z_TYPE_P(v) == IS_OBJECT && instanceof_function(Z_OBJCE_P(v), amount_ce)) { *out = amount_of(Z_OBJ_P(v)); return true; }
    return false;
}
static zend_result amount_operation(uint8_t op, zval *result, zval *a, zval *b) {
    zend_long x, y = 0, r;
    zval out, old;
    /* `!` in a constant expression has no b. */
    if (op == ZEND_BOOL_NOT) return FAILURE;
    if (!amount_side(a, &x) || (op != ZEND_BW_NOT && !amount_side(b, &y))) return FAILURE;
    switch (op) {
        case ZEND_ADD: r = x + y; break;
        case ZEND_SUB: r = x - y; break;
        case ZEND_MUL: r = x * y; break;
        case ZEND_DIV: return FAILURE;
        case ZEND_MOD:
            if (y == 0) { zend_throw_exception(zend_ce_division_by_zero_error, "no zero", 0); if (result != a) ZVAL_UNDEF(result); return SUCCESS; }
            r = x % y; break;
        case ZEND_SL: r = x * 2 + y; break;
        case ZEND_SR: r = x / 2 - y; break;
        case ZEND_BW_OR: r = x | y; break;
        case ZEND_BW_AND: r = x & y; break;
        case ZEND_BW_XOR: r = x ^ y; break;
        case ZEND_POW: r = x * 100 + y; break;
        case ZEND_BW_NOT: r = -x - 1; break;
        case ZEND_CONCAT: ZVAL_STR(&out, strpprintf(0, "%lld~%lld", (long long) x, (long long) y)); goto done;
        case ZEND_BOOL_XOR: ZVAL_BOOL(&out, (x != 0) != (y != 0)); goto done;
        default: return FAILURE;
    }
    object_init_ex(&out, amount_ce);
    zend_update_property_long(amount_ce, Z_OBJ(out), "n", 1, r);
done:
    ZVAL_COPY_VALUE(&old, a);
    ZVAL_COPY_VALUE(result, &out);
    if (result == a) zval_ptr_dtor(&old);
    return SUCCESS;
}
static int amount_compare(zval *a, zval *b) {
    zend_long x, y;
    if (Z_TYPE_P(a) == IS_NULL || Z_TYPE_P(b) == IS_NULL) return ZEND_UNCOMPARABLE;
    if (!amount_side(a, &x) || !amount_side(b, &y)) return zend_std_compare_objects(a, b);
    return x < y ? -1 : x > y;
}
static zend_result amount_cast(zend_object *o, zval *out, int type) {
    zend_long n = amount_of(o);
    switch (type) {
        case IS_LONG: case _IS_NUMBER: ZVAL_LONG(out, n); return SUCCESS;
        case IS_DOUBLE: ZVAL_DOUBLE(out, n + 0.5); return SUCCESS;
        case _IS_BOOL: ZVAL_BOOL(out, n > 0); return SUCCESS;
        case IS_STRING: if (n < 0) return zend_std_cast_object_tostring(o, out, type); ZVAL_STR(out, strpprintf(0, "#%lld", (long long) n)); return SUCCESS;
    }
    return FAILURE;
}
static zend_object *amount_create(zend_class_entry *ce) {
    zend_object *o = zend_objects_new(ce);
    object_properties_init(o, ce);
    o->handlers = &amount_handlers;
    return o;
}
static void amount_register(void) {
    zend_class_entry ce;
    zval zero;
    INIT_CLASS_ENTRY(ce, "Types\\Amount", amount_methods);
    amount_ce = zend_register_internal_class(&ce);
    amount_ce->ce_flags |= ZEND_ACC_NO_DYNAMIC_PROPERTIES;
    amount_ce->create_object = amount_create;
    ZVAL_LONG(&zero, 0);
    zend_declare_typed_property(amount_ce, zend_string_init_interned("n", 1, 1), &zero, ZEND_ACC_PUBLIC, NULL, (zend_type) ZEND_TYPE_INIT_CODE(IS_LONG, 0, 0));
    memcpy(&amount_handlers, &std_object_handlers, sizeof(zend_object_handlers));
    amount_handlers.do_operation = amount_operation;
    amount_handlers.compare = amount_compare;
    amount_handlers.cast_object = amount_cast;
}

/* The same resources as in pkg/types/resources.blood. */
static int le_text, le_number;
static void text_end(zend_resource *r) { zend_string_release((zend_string *) r->ptr); }
ZEND_BEGIN_ARG_INFO_EX(ai_text_open, 0, 0, 1) ZEND_ARG_TYPE_INFO(0, text, IS_STRING, 0) ZEND_END_ARG_INFO()
ZEND_BEGIN_ARG_INFO_EX(ai_text_file, 0, 0, 1) ZEND_ARG_INFO(0, file) ZEND_END_ARG_INFO()
ZEND_BEGIN_ARG_INFO_EX(ai_text_maybe, 0, 0, 0) ZEND_ARG_INFO_WITH_DEFAULT_VALUE(0, file, "null") ZEND_END_ARG_INFO()
ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_text_read, 0, 1, IS_STRING, 0) ZEND_ARG_INFO(0, file) ZEND_END_ARG_INFO()
ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(ai_text_close, 0, 1, IS_VOID, 0) ZEND_ARG_INFO(0, file) ZEND_END_ARG_INFO()
ZEND_BEGIN_ARG_INFO_EX(ai_number_open, 0, 0, 0) ZEND_END_ARG_INFO()
PHP_FUNCTION(text_open)
{
    zend_string *s;
    ZEND_PARSE_PARAMETERS_START(1, 1) Z_PARAM_STR(s) ZEND_PARSE_PARAMETERS_END();
    RETURN_RES(zend_register_resource(zend_string_copy(s), le_text));
}
PHP_FUNCTION(number_open) { ZEND_PARSE_PARAMETERS_NONE(); RETURN_RES(zend_register_resource(NULL, le_number)); }
PHP_FUNCTION(text_read)
{
    zval *z; zend_string *s;
    ZEND_PARSE_PARAMETERS_START(1, 1) Z_PARAM_RESOURCE(z) ZEND_PARSE_PARAMETERS_END();
    if (!(s = zend_fetch_resource(Z_RES_P(z), "types text", le_text))) RETURN_THROWS();
    RETURN_STR_COPY(s);
}
PHP_FUNCTION(text_close)
{
    zval *z;
    ZEND_PARSE_PARAMETERS_START(1, 1) Z_PARAM_RESOURCE(z) ZEND_PARSE_PARAMETERS_END();
    if (!zend_fetch_resource(Z_RES_P(z), "types text", le_text)) RETURN_THROWS();
    zend_list_close(Z_RES_P(z));
}
PHP_FUNCTION(text_same)
{
    zval *z = NULL;
    ZEND_PARSE_PARAMETERS_START(0, 1) Z_PARAM_OPTIONAL Z_PARAM_RESOURCE_OR_NULL(z) ZEND_PARSE_PARAMETERS_END();
    if (z) RETURN_COPY(z);
}

PHP_MINIT_FUNCTION(oracle) { REGISTER_INI_ENTRIES(); amount_register();
    le_text = zend_register_list_destructors_ex(text_end, NULL, "types text", module_number);
    le_number = zend_register_list_destructors_ex(NULL, NULL, "types number", module_number);
    return SUCCESS; }
PHP_MSHUTDOWN_FUNCTION(oracle) { UNREGISTER_INI_ENTRIES(); return SUCCESS; }
PHP_MINFO_FUNCTION(oracle)
{
    php_info_print_table_start();
    php_info_print_table_header(2, "blood_types support", "enabled");
    php_info_print_table_row(2, "Version", "0.1.0");
    php_info_print_table_row(2, "Library", "Blood & PHP 100%");
    php_info_print_table_end();
    DISPLAY_INI_ENTRIES();
}

static const zend_function_entry functions[] = {
    PHP_FE(blood_count_byte, ai_count_byte) PHP_FE(blood_reverse, ai_reverse) PHP_FE(blood_levenshtein, ai_levenshtein)
    PHP_FE(types_scalar, ai_scalar) PHP_FE(types_maybe, ai_maybe) PHP_FE(types_optional, ai_optional) PHP_FE(types_special, ai_special)
    PHP_FE(types_int, ai_types_int) PHP_FE(types_float, ai_types_float) PHP_FE(types_bool, ai_types_bool) PHP_FE(types_string, ai_types_string)
    PHP_FE(types_void, ai_void) PHP_FE(types_report, ai_types_report)
    ZEND_NS_NAMED_FE("Types", text_open, ZEND_FN(text_open), ai_text_open) ZEND_NS_NAMED_FE("Types", text_read, ZEND_FN(text_read), ai_text_read)
    ZEND_NS_NAMED_FE("Types", text_close, ZEND_FN(text_close), ai_text_close) ZEND_NS_NAMED_FE("Types", text_same, ZEND_FN(text_same), ai_text_maybe)
    ZEND_NS_NAMED_FE("Types", number_open, ZEND_FN(number_open), ai_number_open) PHP_FE_END
};

/* The name appears in the reflection output of the types test. */
zend_module_entry oracle_module_entry = { STANDARD_MODULE_HEADER, "blood_types", functions, PHP_MINIT(oracle), PHP_MSHUTDOWN(oracle), NULL, NULL, PHP_MINFO(oracle), "0.1.0", STANDARD_MODULE_PROPERTIES };

#ifdef ZTS
ZEND_TSRMLS_CACHE_DEFINE()
#endif
ZEND_GET_MODULE(oracle)
