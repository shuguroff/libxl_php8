--TEST--
ExcelBook/ExcelSheet: conditionalFormat/Formatting size and access (v5.1.0)
--SKIPIF--
<?php
if (!extension_loaded('excel')) die('skip excel extension not loaded');
if (!method_exists('ExcelBook', 'conditionalFormatSize')) die('skip ExcelBook::conditionalFormatSize() not available (LibXL < 5.1.0)');
?>
--FILE--
<?php
$book = new ExcelBook(null, null, true); // XLSX
$sheet = $book->addSheet('Sheet1');

// Initially no conditional formats/formattings
var_dump($book->conditionalFormatSize());

// Add a conditional format and formatting
$cf = $book->addConditionalFormat();
var_dump($cf instanceof ExcelConditionalFormat);

$cftg = $sheet->addConditionalFormatting(1, 5, 0, 3);
var_dump($cftg instanceof ExcelConditionalFormatting);

// Add a rule so the formatting is saved
$cftg->addRule(ExcelConditionalFormatting::CFORMAT_CONTAINSTEXT, $cf, '=A2="test"');

// Save and reload to verify persistence
$file = __DIR__ . '/154-book-sheet-condformat.xlsx';
$book->save($file);

$book2 = new ExcelBook(null, null, true);
$book2->loadFile($file);
$sheet2 = $book2->getSheet(0);

var_dump($book2->conditionalFormatSize() >= 1);
var_dump($book2->conditionalFormat(0) instanceof ExcelConditionalFormat);
var_dump($sheet2->conditionalFormattingSize() === 1);
var_dump($sheet2->conditionalFormatting(0) instanceof ExcelConditionalFormatting);

if (LIBXL_VERSION >= 0x05030000) {
    $book2->getSheet(0);
    $book2->getSheet(0);
    if ($sheet2->conditionalFormattingSize() !== 1) echo "duplicated formatting\n";
}
var_dump($sheet2->removeConditionalFormatting(0));
var_dump($sheet2->conditionalFormattingSize() === 0);
$book3 = new ExcelBook(null, null, true);
var_dump($book3->load($book2->save()));
var_dump($book3->getSheet(0)->conditionalFormattingSize() === 0);

unlink($file);
echo "OK\n";
?>
--CLEAN--
<?php @unlink(__DIR__ . '/154-book-sheet-condformat.xlsx'); ?>
--EXPECT--
int(0)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
OK
