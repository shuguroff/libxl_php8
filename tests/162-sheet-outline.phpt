--TEST--
Row and column outline levels before and after XLS/XLSX loading
--SKIPIF--
<?php if (!extension_loaded('excel') || LIBXL_VERSION < 0x05030000) die('skip LibXL 5.3+ required'); ?>
--FILE--
<?php
function levels($sheet) {
    foreach (['rowOutlineLevel', 'colOutlineLevel'] as $method) {
        foreach ([1, 2, 3, 5, 7] as $i) echo $sheet->$method($i);
        echo "\n";
    }
}
foreach ([false, true] as $xlsx) {
    $book = new ExcelBook(null, null, $xlsx);
    $sheet = $book->addSheet('Outline');
    for ($i = 1; $i <= 7; $i++) {
        $sheet->write($i, $i, 'Grouped');
    }
    $sheet->groupRows(2, 6, false);
    $sheet->groupRows(3, 4, true);
    $sheet->groupCols(2, 6, false);
    $sheet->groupCols(3, 4, true);
    levels($sheet);
    var_dump($sheet->rowOutlineLevel(-1), $sheet->colOutlineLevel(PHP_INT_MAX));
    var_dump($sheet->rowOutlineLevel($xlsx ? 1048576 : 65536), $sheet->colOutlineLevel($xlsx ? 16384 : 256));
    var_dump($book->load($book->save()));
    levels($book->getSheet(0));
    try {
        $sheet->rowOutlineLevel(1);
    } catch (ExcelException $e) {
        echo "stale\n";
    }
}
?>
--EXPECT--
01210
01210
bool(false)
bool(false)
bool(false)
bool(false)
bool(true)
01210
01210
stale
01210
01210
bool(false)
bool(false)
bool(false)
bool(false)
bool(true)
01210
01210
stale
