<?php

require __DIR__.'/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;

$path = $argv[1] ?? 'C:/Users/Arkadaya/Downloads/Copy of AHP REPORT LOGISTICS 2025.xlsx';

if (! file_exists($path)) {
    fwrite(STDERR, "File not found: {$path}\n");
    exit(1);
}

$reader = IOFactory::createReaderForFile($path);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($path);

$sheets = $spreadsheet->getSheetNames();
echo 'Sheets ('.count($sheets)."):\n";
foreach ($sheets as $i => $name) {
    echo '- ['.($i + 1)."] {$name}\n";
}
echo "\n";

foreach ($sheets as $name) {
    $sheet = $spreadsheet->getSheetByName($name);
    if (! $sheet) {
        continue;
    }

    $highestRow = $sheet->getHighestDataRow();
    $highestCol = $sheet->getHighestDataColumn();

    echo "=== {$name} ===\n";
    echo "Range: A1:{$highestCol}{$highestRow}\n";

    $headerLine = 1;
    for ($candidate = 1; $candidate <= min(10, $highestRow); $candidate++) {
        $candidateRow = $sheet->rangeToArray("A{$candidate}:{$highestCol}{$candidate}", null, false, true, false)[0] ?? [];
        $nonEmpty = array_filter($candidateRow, static fn ($v) => $v !== null && trim((string) $v) !== '');
        if (count($nonEmpty) > 0) {
            $headerLine = $candidate;
            break;
        }
    }

    echo "Detected header row: {$headerLine}\n";

    $headerRow = $sheet->rangeToArray("A{$headerLine}:{$highestCol}{$headerLine}", null, true, true, true)[$headerLine] ?? [];
    $headerValues = array_values($headerRow);
    $headerValues = array_map(static function ($v) {
        return is_string($v) ? trim($v) : $v;
    }, $headerValues);

    echo 'Header columns ('.count($headerValues)."):\n";
    foreach ($headerValues as $idx => $col) {
        $colLabel = Coordinate::stringFromColumnIndex($idx + 1);
        $colText = ($col === null || $col === '') ? '(blank)' : (string) $col;
        echo "  {$colLabel}: {$colText}\n";
    }

    $sampleStart = $headerLine + 1;
    $sampleTo = min($sampleStart + 4, $highestRow);
    if ($sampleTo >= $sampleStart) {
        $rows = $sheet->rangeToArray("A{$sampleStart}:{$highestCol}{$sampleTo}", null, true, true, true);
        echo "Sample rows ({$sampleStart}..{$sampleTo}):\n";

        $rnum = $sampleStart;
        foreach ($rows as $row) {
            $vals = array_values($row);
            $vals = array_map(static function ($v) {
                $s = is_string($v) ? trim($v) : $v;
                if (is_string($s) && strlen($s) > 40) {
                    $s = substr($s, 0, 37).'...';
                }

                return $s;
            }, $vals);

            echo '  Row '.$rnum.': '.json_encode($vals, JSON_UNESCAPED_UNICODE)."\n";
            $rnum++;
        }
    }

    echo "\n";
}
