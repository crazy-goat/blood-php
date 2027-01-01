/* Prints pkg/php/versions/X.Y.blood.in for the PHP headers that compile this file.
 * tools/abi/generate.sh runs it. The other offsets are in pkg/php/zend.blood; the checks at the end
 * make sure that they are correct for this PHP version. */
#include "php.h"
#include "zend_globals.h"
#include "zend_attributes.h"
#include <stdio.h>

#define U32(name, value) printf("const %s: u32 = %luu32\n", name, (unsigned long)(value))
#define U64(name, value) printf("const %s: u64 = %zu\n", name, (size_t)(value))
#define SAME(what, value) _Static_assert((what) == (value), #what)

SAME(offsetof(zend_fcall_info_cache, function_handler), 0);
SAME(offsetof(zend_fcall_info_cache, called_scope), 16);
_Static_assert(sizeof(zend_fcall_info_cache) <= 40, "CALL_CACHE_SIZE");
SAME(sizeof(zval), 16);
SAME(offsetof(zval, value), 0);
SAME(offsetof(zval, u1), 8);
SAME(sizeof(zend_ast_ref), 8);
SAME(sizeof(zend_ast_zval), 24);
SAME(offsetof(zend_ast_zval, val), 8);
SAME(ZEND_AST_CONSTANT, 65);
SAME(ZEND_ACC_HAS_AST_CONSTANTS, 16777216);
SAME(ZEND_ACC_IMMUTABLE, 128);
SAME(offsetof(zend_class_entry, type), 0);
SAME(sizeof(((zend_class_entry *) 0)->mutable_data__ptr), 8);
SAME(ZEND_INTERNAL_CLASS, 1);
SAME(MODULE_TEMPORARY, 2);
SAME(offsetof(zend_module_entry, type), 140);
SAME(ZEND_COMPILE_PRELOAD, 32768);
SAME(ZEND_COMPILE_IGNORE_OBSERVER, 262144);
SAME(CONST_OWNED, 8);
SAME(sizeof(((zend_compiler_globals *) 0)->compiler_options), 4);
SAME(sizeof(zend_module_entry), 168);
SAME(offsetof(zend_module_entry, size), 0);
SAME(offsetof(zend_module_entry, zend_api), 4);
SAME(offsetof(zend_module_entry, zts), 9);
SAME(offsetof(zend_module_entry, name), 32);
SAME(offsetof(zend_module_entry, functions), 40);
SAME(offsetof(zend_module_entry, module_startup_func), 48);
SAME(offsetof(zend_module_entry, version), 88);
SAME(offsetof(zend_module_entry, module_shutdown_func), 56);
SAME(offsetof(zend_module_entry, info_func), 80);
SAME(offsetof(zend_module_entry, request_startup_func), 64);
SAME(offsetof(zend_module_entry, request_shutdown_func), 72);
SAME(offsetof(zend_module_entry, globals_size), 96);
SAME(offsetof(zend_module_entry, globals_ctor), 112);
SAME(offsetof(zend_module_entry, globals_dtor), 120);
#ifdef ZTS
SAME(offsetof(zend_module_entry, globals_id_ptr), 104);
SAME(sizeof(ts_rsrc_id), 4);
SAME(TSRM_UNSHUFFLE_RSRC_ID(1), 0);
#else
SAME(offsetof(zend_module_entry, globals_ptr), 104);
#endif
SAME(offsetof(zend_function, type), 0);
SAME(ZEND_INTERNAL_FUNCTION, 1);
SAME(sizeof(zend_execute_data), 80);
_Static_assert(sizeof(zend_function) <= 512, "the module globals have 512 bytes for a zend_function");
SAME(sizeof(zend_ini_entry_def), 64);
SAME(offsetof(zend_ini_entry_def, name), 0);
SAME(offsetof(zend_ini_entry_def, on_modify), 8);
SAME(offsetof(zend_ini_entry_def, mh_arg1), 16);
SAME(offsetof(zend_ini_entry_def, value), 40);
SAME(offsetof(zend_ini_entry_def, displayer), 48);
SAME(offsetof(zend_ini_entry_def, value_length), 56);
SAME(offsetof(zend_ini_entry_def, name_length), 60);
SAME(offsetof(zend_ini_entry_def, modifiable), 62);
SAME(offsetof(zend_ini_entry, name), 0);
SAME(ZEND_INI_ALL, 7);
SAME(ZEND_INI_PERDIR | ZEND_INI_SYSTEM, 6);
SAME(ZEND_INI_SYSTEM, 4);
SAME(E_WARNING, 2);
SAME(offsetof(zend_resource, ptr), 24);
SAME(sizeof(((zend_resource *) 0)->type), 4);
SAME(IS_RESOURCE, 9);
SAME(IS_RESOURCE_EX, 265);
/* The package keeps a type with `resource` in the last four bytes of a zend_type. */
SAME(offsetof(zend_internal_arg_info, type) + offsetof(zend_type, type_mask), 16);
SAME(offsetof(zend_internal_arg_info, default_value), 24);
SAME(offsetof(zend_module_entry, module_number), 152);
SAME(offsetof(zend_module_entry, build_id), 160);
SAME(offsetof(zend_function_entry, fname), 0);
SAME(offsetof(zend_function_entry, handler), 8);
SAME(offsetof(zend_function_entry, arg_info), 16);
SAME(offsetof(zend_function_entry, num_args), 24);
SAME(sizeof(zend_internal_arg_info), 32);
SAME(offsetof(zend_internal_arg_info, name), 0);
SAME(offsetof(zend_internal_function_info, required_num_args), 0);
SAME(offsetof(zend_internal_arg_info, type) + offsetof(zend_type, type_mask), 16);
SAME(offsetof(zend_internal_arg_info, default_value), 24);
SAME(sizeof(zend_type), 16);
SAME(offsetof(zend_type, ptr), 0);
SAME(offsetof(zend_type, type_mask), 8);
SAME(ZEND_CALL_FRAME_SLOT, 5);
SAME(offsetof(zend_execute_data, return_value), 16);
SAME(offsetof(zend_execute_data, func), 24);
SAME(offsetof(zend_execute_data, This), 32);
SAME(offsetof(zend_execute_data, This.u1.type_info), 40);
SAME(offsetof(zend_execute_data, This.u2.num_args), 44);
SAME(ZEND_CALL_HAS_EXTRA_NAMED_PARAMS, 134217728);
SAME(offsetof(zend_execute_data, prev_execute_data), 48);
SAME(offsetof(zend_function, common.fn_flags), 4);
SAME(offsetof(zend_function, common.function_name), 8);
SAME(offsetof(zend_function, common.scope), 16);
SAME(offsetof(zend_class_entry, name), 8);
SAME(offsetof(zend_class_entry, parent), 16);
SAME(offsetof(HashTable, nTableMask), 12);
SAME(offsetof(HashTable, arData), 16);
SAME(sizeof(Bucket), 32);
SAME(offsetof(Bucket, val.u2.next), 12);
SAME(offsetof(Bucket, h), 16);
SAME(offsetof(Bucket, key), 24);
SAME(HT_INVALID_IDX, 4294967295);
SAME(offsetof(zend_property_info, offset), 0);
SAME(offsetof(zend_property_info, flags), 4);
SAME(offsetof(zend_property_info, name), 8);
SAME(offsetof(zend_property_info, ce), 32);
SAME(_IS_ERROR, 15);
SAME(offsetof(zend_reference, sources), 24);
SAME(_ZEND_ARG_INFO_FLAGS(1, 0, 0), 33554432);
SAME(offsetof(zend_property_info, type), 40);
SAME(_ZEND_TYPE_LIST_BIT, 4194304);
#ifdef ZEND_ACC_VIRTUAL
SAME(ZEND_ACC_VIRTUAL, 512);
SAME(ZEND_PROPERTY_HOOK_GET, 0);
#endif
SAME(offsetof(zend_class_constant, value.u2.constant_flags), 12);
SAME(sizeof(zend_module_dep), 32);
SAME(offsetof(zend_module_dep, type), 24);
SAME(MODULE_DEP_REQUIRED, 1);
SAME(MODULE_DEP_CONFLICTS, 2);
SAME(MODULE_DEP_OPTIONAL, 3);
SAME(ZEND_INI_STAGE_STARTUP, 1);
SAME(ZEND_INI_STAGE_SHUTDOWN, 2);
SAME(ZEND_INI_STAGE_RUNTIME, 16);
SAME(offsetof(zend_module_entry, deps), 24);
SAME(offsetof(zend_class_entry, ce_flags), 28);
SAME(offsetof(zend_object, properties_table), 40);
SAME(sizeof(zend_object), 56);
SAME(sizeof(((zend_class_entry *)0)->default_properties_count), 4);
SAME(offsetof(zend_object_handlers, offset), 0);
SAME(offsetof(zend_object_handlers, free_obj), 8);
SAME(offsetof(zend_object_handlers, clone_obj), 24);
SAME(ZEND_ACC_NOT_SERIALIZABLE, 536870912);
SAME(offsetof(zend_class_entry, type), 0);
SAME(ZEND_INTERNAL_CLASS, 1);
SAME(ZEND_ADD, 1);
SAME(ZEND_SUB, 2);
SAME(ZEND_MUL, 3);
SAME(ZEND_DIV, 4);
SAME(ZEND_MOD, 5);
SAME(ZEND_SL, 6);
SAME(ZEND_SR, 7);
SAME(ZEND_CONCAT, 8);
SAME(ZEND_BW_OR, 9);
SAME(ZEND_BW_AND, 10);
SAME(ZEND_BW_XOR, 11);
SAME(ZEND_POW, 12);
SAME(ZEND_BW_NOT, 13);
SAME(ZEND_BOOL_XOR, 15);
SAME(_IS_BOOL, 18);
SAME(_IS_NUMBER, 19);
SAME(ZEND_UNCOMPARABLE, 1);
SAME(offsetof(zend_object, ce), 16);
SAME(offsetof(zend_object, handlers), 24);
SAME(ZEND_PROPERTY_ISSET, 0);
SAME(IS_OBJECT_EX, 776);
SAME(IS_OBJ_DESTRUCTOR_CALLED << GC_FLAGS_SHIFT, 256);
SAME(ZEND_ACC_INTERFACE, 1);
SAME(ZEND_ACC_TRAIT, 2);
SAME(ZEND_ACC_CHANGED, 8);
SAME(ZEND_ACC_DEPRECATED, 2048);
SAME(CONST_DEPRECATED, 4);
SAME(offsetof(zend_constant, value.u2.constant_flags), 12);
SAME(sizeof(zend_attribute_arg), 24);
SAME(offsetof(zend_attribute_arg, value), 8);
SAME(offsetof(zend_internal_attribute, flags), 8);
SAME(ZEND_ATTRIBUTE_PERSISTENT, 1);
SAME(ZEND_ATTRIBUTE_TARGET_CLASS, 1);
SAME(ZEND_ATTRIBUTE_TARGET_FUNCTION, 2);
SAME(ZEND_ATTRIBUTE_TARGET_METHOD, 4);
SAME(ZEND_ATTRIBUTE_TARGET_PROPERTY, 8);
SAME(ZEND_ATTRIBUTE_TARGET_CLASS_CONST, 16);
SAME(ZEND_ATTRIBUTE_TARGET_PARAMETER, 32);
SAME(ZEND_ATTRIBUTE_TARGET_ALL, ZEND_ATTRIBUTE_IS_REPEATABLE - 1);
SAME(ZEND_ACC_ALLOW_DYNAMIC_PROPERTIES, 32768);
SAME(offsetof(zend_string, gc.refcount), 0);
SAME(offsetof(zend_string, gc.u.type_info), 4);
SAME(offsetof(zend_string, h), 8);
SAME(offsetof(zend_string, len), 16);
SAME(offsetof(zend_string, val), 24);
SAME(offsetof(zend_reference, val), 8);
SAME(offsetof(zend_reference, sources), 24);
SAME(offsetof(HashTable, u.flags), 8);
SAME(offsetof(HashTable, arData), 16);
SAME(offsetof(HashTable, nNumUsed), 24);
SAME(offsetof(HashTable, nNumOfElements), 28);
SAME(HASH_FLAG_PACKED, 4);
SAME(sizeof(Bucket), 32);
SAME(offsetof(Bucket, val), 0);
SAME(offsetof(Bucket, h), 16);
SAME(offsetof(Bucket, key), 24);
SAME(offsetof(HashTable, nNextFreeElement), 40);
SAME(IS_STRING_EX, 262);
SAME(IS_ARRAY_EX, 775);
SAME(IS_UNDEF, 0);
SAME(IS_NULL, 1);
SAME(IS_FALSE, 2);
SAME(IS_TRUE, 3);
SAME(IS_LONG, 4);
SAME(IS_DOUBLE, 5);
SAME(IS_STRING, 6);
SAME(IS_ARRAY, 7);
SAME(sizeof(zend_array), 56);
SAME(GC_IMMUTABLE << GC_FLAGS_SHIFT, 64);
SAME(offsetof(zend_class_constant, ce), 32);
SAME(offsetof(zend_constant, value), 0);
#if PHP_VERSION_ID >= 80400
SAME(ZEND_ACC_PPP_SET_MASK, 7168);
SAME(ZEND_ACC_PUBLIC_SET, ZEND_ACC_PUBLIC << 10);
SAME(ZEND_ACC_PRIVATE_SET, ZEND_ACC_PRIVATE << 10);
#endif
SAME(IS_OBJECT, 8);
SAME(IS_REFERENCE, 10);
SAME(MAY_BE_OBJECT, 256);
SAME(MAY_BE_STATIC, 32768);
SAME(offsetof(zend_internal_arg_info, type), 8);
SAME(_ZEND_TYPE_MAY_BE_MASK, 262143);
SAME(_ZEND_TYPE_NAME_BIT, 16777216);
SAME(_ZEND_TYPE_LIST_BIT | _ZEND_TYPE_UNION_BIT, 4456448);
SAME(_ZEND_TYPE_ARENA_BIT, 1u << 20);
SAME(IS_STR_INTERNED << GC_FLAGS_SHIFT, 64);
SAME(_ZEND_TYPE_ITERABLE_BIT, 1u << 21);
SAME(offsetof(zend_type_list, types), 8);
SAME(_ZEND_TYPE_LIST_BIT | _ZEND_TYPE_INTERSECTION_BIT, 4718592);
SAME(offsetof(zend_arg_info, type), 8);
SAME(ZEND_FETCH_CLASS_NO_AUTOLOAD, 128);
SAME(GC_STRING, 22);
SAME(MAY_BE_NULL, 2);
SAME(MAY_BE_FALSE, 4);
SAME(MAY_BE_TRUE, 8);
SAME(MAY_BE_BOOL, 12);
SAME(MAY_BE_LONG, 16);
SAME(MAY_BE_DOUBLE, 32);
SAME(MAY_BE_STRING, 64);
SAME(MAY_BE_ARRAY, 128);
SAME(MAY_BE_VOID, 16384);
SAME(MAY_BE_NEVER, 131072);
SAME(MAY_BE_ANY, 1022);
SAME(MAY_BE_CALLABLE, 4096);
SAME(offsetof(zend_execute_data, extra_named_params), 72);
SAME(sizeof(zend_reference), 32);
SAME(GC_REFERENCE, 26);
SAME(IS_TYPE_REFCOUNTED << Z_TYPE_FLAGS_SHIFT, 256);
SAME(IS_CALLABLE_SUPPRESS_DEPRECATIONS, 2);
SAME(_ZEND_ARG_INFO_FLAGS(1, 0, 0), 33554432);
SAME(_ZEND_ARG_INFO_FLAGS(0, 1, 0), 134217728);
SAME(E_DEPRECATED, 8192);
SAME(E_CORE_ERROR, 16);
SAME(E_CORE_WARNING, 32);
SAME(CONST_PERSISTENT, 1);
SAME(ZEND_ACC_PUBLIC, 1);
SAME(ZEND_ACC_PROTECTED, 2);
SAME(ZEND_ACC_PRIVATE, 4);
SAME(ZEND_ACC_PPP_MASK, 7);
SAME(ZEND_ACC_ABSTRACT, 64);
SAME(ZEND_ACC_EXPLICIT_ABSTRACT_CLASS, 64);
SAME(ZEND_ACC_READONLY, 128);
SAME(ZEND_ACC_READONLY_CLASS, 65536);
SAME(BP_VAR_R, 0);
SAME(BP_VAR_W, 1);
SAME(BP_VAR_IS, 3);
SAME(offsetof(zend_object_iterator, data), 56);
SAME(offsetof(zend_object_iterator, funcs), 72);
SAME(sizeof(zend_object_iterator), 88);
SAME(offsetof(zend_object_iterator_funcs, dtor), 0);
SAME(offsetof(zend_object_iterator_funcs, valid), 8);
SAME(offsetof(zend_object_iterator_funcs, get_current_data), 16);
SAME(offsetof(zend_object_iterator_funcs, get_current_key), 24);
SAME(offsetof(zend_object_iterator_funcs, move_forward), 32);
SAME(offsetof(zend_object_iterator_funcs, rewind), 40);
SAME(offsetof(zend_object_iterator_funcs, invalidate_current), 48);
SAME(offsetof(zend_object_iterator_funcs, get_gc), 56);
SAME(sizeof(zend_object_iterator_funcs), 64);
SAME(ZEND_ACC_STATIC, 16);
SAME(ZEND_ACC_FINAL, 32);
SAME(ZEND_ACC_NO_DYNAMIC_PROPERTIES, 8192);
SAME(ZEND_ACC_STRICT_TYPES, 1U << 31);

int main(void)
{
    printf("namespace php\n\n");
    printf("// PHP %d.%d, 64-bit. Made by tools/abi/generate.sh. Do not edit this file.\n", PHP_MAJOR_VERSION, PHP_MINOR_VERSION);
    U32("ZEND_API", ZEND_MODULE_API_NO);
    printf("/// The PHP version of this build, without the last number: 80400 for PHP 8.4. Use it for a feature that an older PHP does not have.\n");
    printf("pub const PHP_VERSION: u32 = %du32\n", PHP_MAJOR_VERSION * 10000 + PHP_MINOR_VERSION * 100);
    U64("FUNCTION_SIZE", sizeof(zend_function_entry));
    U64("FUNCTION_FLAGS", offsetof(zend_function_entry, flags));
    printf("/// zend_internal_function.module\n");
    U64("FUNC_MODULE", offsetof(zend_internal_function, module));
    U64("CLASS_SIZE", sizeof(zend_class_entry));
    printf("/// zend_class_entry.info.internal.builtin_functions\n");
    U64("CLASS_FUNCTIONS", offsetof(zend_class_entry, info.internal.builtin_functions));
    printf("/// zend_class_entry.info.internal.module\n");
    U64("CLASS_MODULE", offsetof(zend_class_entry, info.internal.module));
    printf("/// zend_class_entry.function_table\n");
    U64("CLASS_METHODS", offsetof(zend_class_entry, function_table));
    printf("/// zend_class_entry.properties_info\n");
    U64("CLASS_PROPERTIES", offsetof(zend_class_entry, properties_info));
    printf("/// zend_class_entry.constants_table\n");
    U64("CLASS_CONSTANTS", offsetof(zend_class_entry, constants_table));
    printf("/// zend_compiler_globals.compiler_options\n");
    U64("GLOBALS_COMPILER_OPTIONS", offsetof(zend_compiler_globals, compiler_options));
    printf("/// zend_class_entry.mutable_data\n");
    U64("CLASS_MUTABLE", offsetof(zend_class_entry, mutable_data__ptr));
    printf("/// sizeof(zend_class_constant)\n");
    U64("CONSTANT_INFO_SIZE", sizeof(zend_class_constant));
    printf("/// zend_class_entry.num_hooked_props and zend_property_info.hooks, or 0 before PHP 8.4\n");
#if PHP_VERSION_ID >= 80400
    U64("CLASS_HOOKS", offsetof(zend_class_entry, num_hooked_props));
    U64("PROPERTY_INFO_HOOKS", offsetof(zend_property_info, hooks));
#else
    U64("CLASS_HOOKS", 0);
    U64("PROPERTY_INFO_HOOKS", 0);
#endif
    printf("/// The type of a zval with a reference.\n");
    U32("IS_REFERENCE_EX", IS_REFERENCE_EX);
    printf("/// The flag of a type with the text of class names.\n");
#if PHP_VERSION_ID >= 80300
    U32("TYPE_CLASS_TEXT", _ZEND_TYPE_LITERAL_NAME_BIT);
#else
    U32("TYPE_CLASS_TEXT", _ZEND_TYPE_NAME_BIT);
#endif
    printf("/// zend_executor_globals.exception\n");
    U64("GLOBALS_EXCEPTION", offsetof(zend_executor_globals, exception));
    printf("/// zend_object_handlers.has_property\n");
    U64("HANDLERS_HAS_PROPERTY", offsetof(zend_object_handlers, has_property));
    printf("/// zend_object_handlers.read_property\n");
    U64("HANDLERS_READ_PROPERTY", offsetof(zend_object_handlers, read_property));
    printf("/// zend_object_handlers.get_property_ptr_ptr\n");
    U64("HANDLERS_PROPERTY", offsetof(zend_object_handlers, get_property_ptr_ptr));
    printf("/// zend_object_handlers.get_constructor\n");
    U64("HANDLERS_CONSTRUCTOR", offsetof(zend_object_handlers, get_constructor));
    printf("/// zend_object_handlers.cast_object, do_operation and compare\n");
    U64("HANDLERS_CAST", offsetof(zend_object_handlers, cast_object));
    U64("HANDLERS_OPERATION", offsetof(zend_object_handlers, do_operation));
    U64("HANDLERS_COMPARE", offsetof(zend_object_handlers, compare));
    printf("/// zend_object_handlers.read_dimension, write_dimension, has_dimension and unset_dimension\n");
    U64("HANDLERS_READ_ELEMENT", offsetof(zend_object_handlers, read_dimension));
    U64("HANDLERS_WRITE_ELEMENT", offsetof(zend_object_handlers, write_dimension));
    U64("HANDLERS_HAS_ELEMENT", offsetof(zend_object_handlers, has_dimension));
    U64("HANDLERS_UNSET_ELEMENT", offsetof(zend_object_handlers, unset_dimension));
    printf("/// zend_class_entry.get_iterator\n");
    U64("CLASS_ITERATOR", offsetof(zend_class_entry, get_iterator));
    U64("HANDLERS_SIZE", sizeof(zend_object_handlers));
    printf("/// zend_class_entry.create_object and default_object_handlers, or 0 before PHP 8.3\n");
    U64("CLASS_CREATE", offsetof(zend_class_entry, create_object));
#if PHP_VERSION_ID >= 80300
    U64("CLASS_HANDLERS", offsetof(zend_class_entry, default_object_handlers));
#else
    U64("CLASS_HANDLERS", 0);
#endif
    U64("CLASS_PROPERTY_COUNT", offsetof(zend_class_entry, default_properties_count));
    U32("ACC_USE_GUARDS", ZEND_ACC_USE_GUARDS);
    printf("/// zend_compiler_globals.class_table\n");
    U64("GLOBALS_CLASSES", offsetof(zend_compiler_globals, class_table));
    printf("/// zend_compiler_globals.function_table and zend_executor_globals.zend_constants\n");
    U64("GLOBALS_FUNCTIONS", offsetof(zend_compiler_globals, function_table));
    U64("GLOBALS_CONSTANTS", offsetof(zend_executor_globals, zend_constants));
    printf("/// The attributes of a function, a class, a property, a class constant and, from PHP 8.5, a global constant.\n");
    U64("FUNC_ATTRIBUTES", offsetof(zend_internal_function, attributes));
    U64("FUNC_ARGS", offsetof(zend_internal_function, arg_info));
    printf("/// The size of an entry in FUNC_ARGS.\n");
    U64("FUNC_ARG_SIZE", sizeof(*((zend_internal_function *) 0)->arg_info));
    U64("CLASS_ATTRIBUTES", offsetof(zend_class_entry, attributes));
    U64("PROPERTY_INFO_ATTRIBUTES", offsetof(zend_property_info, attributes));
    U64("CONSTANT_INFO_ATTRIBUTES", offsetof(zend_class_constant, attributes));
    printf("/// zend_class_constant.type, or 0 before PHP 8.3.\n");
#if PHP_VERSION_ID >= 80300
    U64("CONSTANT_INFO_TYPE", offsetof(zend_class_constant, type));
#else
    U64("CONSTANT_INFO_TYPE", 0);
#endif
#ifdef ZEND_ATTRIBUTE_TARGET_CONST
    U64("GLOBAL_CONSTANT_ATTRIBUTES", offsetof(zend_constant, attributes));
    U32("TARGET_CONSTANT", ZEND_ATTRIBUTE_TARGET_CONST);
#else
    U64("GLOBAL_CONSTANT_ATTRIBUTES", 0);
    U32("TARGET_CONSTANT", 0);
#endif
    U32("TARGET_REPEATABLE", ZEND_ATTRIBUTE_IS_REPEATABLE);
    printf("/// zend_attribute.args\n");
    U64("ATTRIBUTE_ARGS", offsetof(zend_attribute, args));
    printf("/// A function with a result that the caller must use, or 0 before PHP 8.5.\n");
#ifdef ZEND_ACC_NODISCARD
    U32("ACC_NODISCARD", ZEND_ACC_NODISCARD);
#else
    U32("ACC_NODISCARD", 0);
#endif
    printf("/// zend_executor_globals.fake_scope\n");
    U64("GLOBALS_SCOPE", offsetof(zend_executor_globals, fake_scope));
    printf("/// zend_executor_globals.current_execute_data\n");
    U64("GLOBALS_CALL", offsetof(zend_executor_globals, current_execute_data));
    printf("\n/// PHP refuses the module if this is not the same text as its own.\n");
    printf("fn build_id(zts: bool) -> std.ffi.CStr {\n");
    printf("    if zts { c\"API%d,TS\" } else { c\"API%d,NTS\" }\n}\n", ZEND_MODULE_API_NO, ZEND_MODULE_API_NO);
    printf("\nextern service Version {\n    /// The type name for error messages, such as \"string\".\n");
    printf("    fn type_name(value: std.ffi.Ptr<u8>) -> std.ffi.Ptr<u8> = \"%s\";\n",
#if PHP_VERSION_ID >= 80300
        "zend_zval_value_name"
#else
        "zend_zval_type_name"
#endif
    );
    printf("    /// Adds a class constant. Before PHP 8.3, the C function does not have `type_`, and ignores it.\n");
    printf("    fn declare_constant(class: std.ffi.Ptr<u8>, name: std.ffi.Ptr<u8>, mut value: Zval, access: i32, doc: Option<std.ffi.Ptr<u8>>, move type_: ZendType) -> std.ffi.Ptr<u8> = \"%s\";\n",
#if PHP_VERSION_ID >= 80300
        "zend_declare_typed_class_constant"
#else
        "zend_declare_class_constant_ex"
#endif
    );
    printf("    /// Calls a zend_function. Before PHP 8.6, the C function does not have `used`, and ignores it.\n");
    printf("    fn call_known(function: std.ffi.Ptr<u8>, object: Option<std.ffi.Ptr<u8>>, class: std.ffi.Ptr<u8>, result: std.ffi.MutPtr<u8>, "
           "count: u32, params: std.ffi.Ptr<u8>, named: Option<std.ffi.Ptr<u8>>, used: u32) = \"%s\";\n",
#if PHP_VERSION_ID >= 80600
        "zend_call_known_function_ex"
#else
        "zend_call_known_function"
#endif
    );
    /* PHP 8.6 can keep a result in a place that must not have a reference. */
#if PHP_VERSION_ID >= 80600
    printf("    fn unwrap(call: std.ffi.Ptr<u8>, result: std.ffi.Ptr<u8>) = \"zend_return_unwrap_ref\";\n}\n");
    printf("\n/// Removes the reference from the result if the caller cannot have one.\n"
           "fn unwrap_result(call: u64, ret: u64) needs { Version, std.Unsafe } { Version.unwrap(std.ffi.Ptr.from_raw<u8>(call), std.ffi.Ptr.from_raw<u8>(ret)) }\n");
#else
    printf("}\n\n/// Only PHP 8.6 has callers that cannot have a reference.\nfn unwrap_result(_call: u64, _ret: u64) {}\n");
#endif
    return 0;
}
