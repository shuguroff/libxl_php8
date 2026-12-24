--TEST--
Rich string runs keep fractional font sizes after reloading
--SKIPIF--
<?php if (!extension_loaded('excel') || LIBXL_VERSION < 0x05030000) die('skip LibXL 5.3+ required'); ?>
--FILE--
<?php
foreach ([false, true] as $xlsx) {
    $book = new ExcelBook(null, null, $xlsx);
    $sheet = $book->addSheet('Rich');
    $rich = $book->addRichString();
    $small = $rich->addFont();
    $small->size(12.5);
    $rich->addText('Hello ', $small);
    $large = $rich->addFont();
    $large->size(20);
    $rich->addText('World', $large);
    $sheet->writeRichStr(1, 0, $rich);

    $copy = new ExcelBook(null, null, $xlsx);
    var_dump($copy->load($book->save()));
    $read = $copy->getSheet(0)->readRichStr(1, 0);
    for ($i = 0; $i < $read->textSize(); $i++) {
        $run = $read->getText($i);
        var_dump($run['text'], $run['font']->size());
    }
}
?>
--EXPECT--
bool(true)
string(6) "Hello "
float(12.5)
string(5) "World"
int(20)
bool(true)
string(6) "Hello "
float(12.5)
string(5) "World"
int(20)
