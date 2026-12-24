--TEST--
Font sizes outside Excel's 1..409 range are rejected
--SKIPIF--
<?php if (!extension_loaded('excel')) die('skip excel extension not loaded'); ?>
--FILE--
<?php
foreach ([false, true] as $xlsx) {
    $book = new ExcelBook(null, null, $xlsx);
    $font = $book->addFont();
    var_dump($font->size(409), $font->size(), $font->size(null));
    var_dump($font->size(0), $font->size(-1), $font->size(410), $font->size());
    $book->setDefaultFont('Arial', 12);
    var_dump($book->setDefaultFont('Arial', 0), $book->setDefaultFont('Arial', 410), $book->setDefaultFont('Arial', PHP_INT_MAX));
    var_dump($book->getDefaultFont()['font_size']);
    var_dump($book->setDefaultFont('Arial', 409), $book->getDefaultFont()['font_size']);
}
?>
--EXPECT--
int(409)
int(409)
int(409)
bool(false)
bool(false)
bool(false)
int(409)
bool(false)
bool(false)
bool(false)
int(12)
NULL
int(409)
int(409)
int(409)
int(409)
bool(false)
bool(false)
bool(false)
int(409)
bool(false)
bool(false)
bool(false)
int(12)
NULL
int(409)
