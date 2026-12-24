--TEST--
LibXL licensed version vs trial version test
--INI--
date.timezone=America/Toronto
--SKIPIF--
<?php include __DIR__ . '/skipif_license.inc'; ?>
<?php if (!extension_loaded("excel") || !ExcelBook::requiresKey()) print "skip"; ?>
--FILE--
<?php 
    $data = array("foo");
    
    $x = new ExcelBook('bar', 'baz');
	$s = $x->addSheet("Sheet1");
	var_dump($s->writeRow(1, $data));
	var_dump($s->readRow(0));
    
	$x = new ExcelBook();
	$s = $x->addSheet("Sheet1");
	var_dump($s->writeRow(1, $data));
	var_dump($s->readRow(0));
    
    $x = new ExcelBook(null, null);
    $s = $x->addSheet("Sheet1");
	var_dump($s->writeRow(1, $data));
	var_dump($s->readRow(0));
    
    $x = new ExcelBook(ini_get('excel.license_name'), ini_get('excel.license_key'));
    $s = $x->addSheet("Sheet1");
	var_dump($s->writeRow(1, $data));
	var_dump($s->readRow(0));

	echo "OK\n";
?>
--EXPECTF--
bool(true)
array(1) {
  [0]=>
  string(%d) "Created by LibXL trial version%s. Please buy the LibXL full version for removing this message."
}
bool(true)
array(1) {
  [0]=>
  string(0) ""
}
bool(true)
array(1) {
  [0]=>
  string(0) ""
}
bool(true)
array(1) {
  [0]=>
  string(0) ""
}
OK
