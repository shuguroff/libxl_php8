--TEST--
LibXL 5.3 methods match the compiled API
--SKIPIF--
<?php if (!extension_loaded('excel')) die('skip excel extension not loaded'); ?>
--FILE--
<?php
$v53 = LIBXL_VERSION >= 0x05030000;
var_dump(method_exists('ExcelBook', 'setLoadCallback') === $v53);
var_dump(method_exists('ExcelSheet', 'rowOutlineLevel') === $v53);
var_dump(method_exists('ExcelSheet', 'colOutlineLevel') === $v53);
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
