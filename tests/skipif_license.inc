<?php
// Trial LibXL writes a banner into the first row and limits reads, so these
// tests only make sense with a license (excel.license_name/license_key).
if (!extension_loaded('excel')) die('skip excel extension not loaded');
$book = new ExcelBook();
if (!$book->addSheet('license')->isLicensed()) die('skip LibXL license required');
