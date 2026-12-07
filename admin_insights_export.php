<?php
require_once __DIR__ . "/includes/security.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/vendor/autoload.php";
require_once __DIR__ . "/includes/admin_analytics_data.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "Administrator") {
    http_response_code(403);
    exit("Administrator access only.");
}

$today = date("Y-m-d");
$start = (string)($_GET["start"] ?? date("Y-m-01"));
$end = (string)($_GET["end"] ?? $today);
$validDate = function($value) {
    $d = DateTimeImmutable::createFromFormat("!Y-m-d", $value);
    return $d && $d->format("Y-m-d") === $value;
};
if (!$validDate($start) || !$validDate($end) || $start > $end || $end > $today) {
    http_response_code(400);
    exit("Invalid date range.");
}

try {
    $data = agro_analytics_fetch($conn, $start, $end);
    $book = new Spreadsheet();
    $book->getProperties()->setCreator("AgroConnect")->setTitle("AgroConnect Analytics");

    $sheets = [
        "Summary" => [$data["summary"]],
        "Sales Trend" => $data["trend"],
        "Order Status" => $data["statuses"],
        "Popular Produce" => $data["products"],
        "Categories" => $data["categories"],
        "Top Farmers" => $data["farmers"],
        "Frequent Buyers" => $data["buyers"],
        "Farmer Ratings" => $data["ratings"]
    ];

    $index = 0;
    foreach ($sheets as $title => $rows) {
        $sheet = $index === 0 ? $book->getActiveSheet() : $book->createSheet();
        $sheet->setTitle($title);
        $sheet->setCellValue("A1", "AgroConnect report: $title");
        $sheet->setCellValue("A2", "Period: $start to $end");

        if (!$rows) {
            $sheet->setCellValue("A4", "No records for this period");
            $index++;
            continue;
        }

        $headers = array_keys($rows[0]);
        foreach ($headers as $col => $header) {
            $sheet->setCellValueExplicitByColumnAndRow($col + 1, 4, (string)$header, DataType::TYPE_STRING);
        }

        $rowNumber = 5;
        foreach ($rows as $row) {
            $colNumber = 1;
            foreach ($headers as $header) {
                $value = $row[$header] ?? "";
                if (is_numeric($value) && $value !== "") {
                    $sheet->setCellValueByColumnAndRow($colNumber, $rowNumber, $value);
                } else {
                    $sheet->setCellValueExplicitByColumnAndRow($colNumber, $rowNumber, (string)$value, DataType::TYPE_STRING);
                }
                $colNumber++;
            }
            $rowNumber++;
        }
        foreach (range(1, count($headers)) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }
        $sheet->freezePane("A5");
        $index++;
    }

    $filename = "AgroConnect_Analytics_" . $start . "_to_" . $end . ".xlsx";
    header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header("Cache-Control: max-age=0");
    (new Xlsx($book))->save("php://output");
    $book->disconnectWorksheets();
    exit;
} catch (Throwable $e) {
    error_log("AgroConnect Excel export error: " . $e->getMessage());
    http_response_code(500);
    exit("Excel export failed. Check the application error log.");
}