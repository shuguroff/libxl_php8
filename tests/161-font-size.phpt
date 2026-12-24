--TEST--
Fractional font sizes survive XLS and XLSX round trips
--SKIPIF--
<?php if (!extension_loaded('excel') || LIBXL_VERSION < 0x05030000) die('skip LibXL 5.3+ required'); ?>
--FILE--
<?php
foreach ([false, true] as $xlsx) {
    $book = new ExcelBook(null, null, $xlsx);
    $sheet = $book->addSheet('Fonts');
    $book->setDefaultFont('Arial', 20);
    var_dump($book->getDefaultFont()['font_size']);
    $book->setDefaultFont('Arial', 11.5);
    $font = $book->addFont();
    var_dump($font->size(10), $font->size(12.5));
    var_dump($font->size(NAN), $book->setDefaultFont('Arial', INF));
    var_dump($font->size(0.5), $font->size(409.5), $font->size(408.5), $font->size(12.5));
    var_dump($book->setDefaultFont('Arial', 0.5), $book->setDefaultFont('Arial', 1e300), $book->getDefaultFont()['font_size']);
    $format = $book->addFormat();
    $format->setFont($font);
    $sheet->write(1, 0, 'test', $format);
    $copy = new ExcelBook(null, null, $xlsx);
    var_dump($copy->load($book->save()));
    var_dump($copy->getDefaultFont()['font_size']);
    var_dump($copy->getSheet(0)->cellFormat(1, 0)->getFont()->size());
}
?>
--EXPECT--
int(20)
int(10)
float(12.5)
bool(false)
bool(false)
bool(false)
bool(false)
float(408.5)
float(12.5)
bool(false)
bool(false)
float(11.5)
bool(true)
float(11.5)
float(12.5)
int(20)
int(10)
float(12.5)
bool(false)
bool(false)
bool(false)
bool(false)
float(408.5)
float(12.5)
bool(false)
bool(false)
float(11.5)
bool(true)
float(11.5)
float(12.5)
