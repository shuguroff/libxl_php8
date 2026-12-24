--TEST--
Load progress is scoped to the current workbook and survives exceptions
--SKIPIF--
<?php if (!extension_loaded('excel') || LIBXL_VERSION < 0x05030000) die('skip LibXL 5.3+ required'); ?>
--FILE--
<?php
$source = new ExcelBook(null, null, true);
$sheet = $source->addSheet('Progress');
for ($i = 1; $i <= 200; $i++) $sheet->write($i, 1, "Row $i");
$data = $source->save();
$a = new ExcelBook(null, null, true);
$b = new ExcelBook(null, null, true);
$outer = $inner = [];
$b->setLoadCallback(function ($p) use (&$inner) {
    $inner[] = $p;
}, 256);
$a->setLoadCallback(function ($p) use (&$outer, $b, $data) {
    if (!$outer) var_dump($b->load($data));
    $outer[] = $p;
}, 128);
var_dump($a->load($data));
foreach ([$outer, $inner] as $events) {
    var_dump(count($events) > 1 && min($events) >= 0 && max($events) <= 100);
}
$a->setLoadCallback(null);
$outer = [];
var_dump($a->load($data), count($outer));

$calls = 0;
$a->setLoadCallback(function () use (&$calls) {
    $calls++;
    throw new RuntimeException('callback failed');
}, 128);
try {
    $a->load($data);
} catch (RuntimeException $e) {
    echo $e->getMessage(), "\n";
}
var_dump($calls);
$a->setLoadCallback(function () use ($a) {
    $a->clear();
}, 128);
try {
    $a->load($data);
} catch (ExcelException $e) {
    echo "blocked\n";
}

foreach ([0, -1, 2147483648] as $step) {
    if ($step > PHP_INT_MAX) continue;
    try {
        $a->setLoadCallback(null, $step);
        echo "invalid step accepted\n";
    } catch (ExcelException $e) {}
}
try {
    $a->setLoadCallback(42);
} catch (TypeError $e) {
    echo "invalid callback\n";
}

$file = tempnam(sys_get_temp_dir(), 'progress');
file_put_contents($file, $data);
$events = [];
$a->setLoadCallback(function ($p) use ($a, &$events) { $events[] = $p; }, 128);
var_dump($a->loadFile($file), count($events) > 0);
unlink($file);
$weak = WeakReference::create($a);
unset($a);
gc_collect_cycles();
var_dump($weak->get() === null);
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
int(0)
callback failed
int(1)
blocked
invalid callback
bool(true)
bool(true)
bool(true)
