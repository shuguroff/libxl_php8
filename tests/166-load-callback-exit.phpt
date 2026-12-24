--TEST--
exit() inside a load callback lets LibXL finish and keeps the book usable
--SKIPIF--
<?php if (!extension_loaded('excel') || LIBXL_VERSION < 0x05030000) die('skip LibXL 5.3+ required'); ?>
--FILE--
<?php
$source = new ExcelBook(null, null, true);
$sheet = $source->addSheet('Progress');
for ($i = 1; $i <= 200; $i++) $sheet->write($i, 1, "Row $i");
$data = $source->save();

$book = new ExcelBook(null, null, true);
$book->setLoadCallback(function () { echo "exit\n"; exit(0); }, 128);
register_shutdown_function(function () use ($book, $data) {
    echo "shutdown\n";
    var_dump($book->sheetCount(), $book->getSheet(0)->name());
    $book->setLoadCallback(null);
    var_dump($book->load($data));
});
$book->load($data);
echo "not reached\n";
?>
--EXPECTF--
exit
shutdown
int(1)
string(8) "Progress"
bool(true)
