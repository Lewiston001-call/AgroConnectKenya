<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/vendor/autoload.php';

$role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';
if (!in_array(strtolower((string)$role), ['administrator','admin'], true)) {
    http_response_code(403);
    exit('Administrator access required.');
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$book = new Spreadsheet();
$book->getProperties()
    ->setCreator('AgroConnect')
    ->setTitle('AgroConnect Management Report');

function addSheet($book, string $title, mysqli $conn, string $sql, array $headers): void {
    static $first = true;
    $sheet = $first ? $book->getActiveSheet() : $book->createSheet();
    $first = false;
    $sheet->setTitle($title);
    $sheet->fromArray($headers, null, 'A1');
    $result = $conn->query($sql);
    if (!$result) {
        throw new RuntimeException($conn->error);
    }
    $row = 2;
    while ($data = $result->fetch_assoc()) {
        $sheet->fromArray(array_values($data), null, 'A'.$row++);
    }
    $sheet->getStyle('1:1')->getFont()->setBold(true);
    foreach (range('A', $sheet->getHighestColumn()) as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');
}

try {
    addSheet($book, 'Users', $conn,
        "SELECT user_id,full_name,email,role,phone,location,account_status,created_at FROM users",
        ['ID','Name','Email','Role','Phone','Location','Status','Created']);

    addSheet($book, 'Produce', $conn,
        "SELECT p.produce_id,u.full_name AS farmer,p.produce_name,c.category_name,p.price,p.quantity,p.location,p.status,p.created_at FROM produce p LEFT JOIN users u ON p.farmer_id=u.user_id LEFT JOIN categories c ON p.category_id=c.category_id",
        ['ID','Farmer','Produce','Category','Price','Quantity','Location','Status','Created']);

    addSheet($book, 'Orders', $conn,
        "SELECT o.order_id,u.full_name AS buyer,o.order_date,o.total_amount,o.status FROM orders o LEFT JOIN users u ON o.buyer_id=u.user_id",
        ['Order ID','Buyer','Date','Total','Status']);

    addSheet($book, 'Order Items', $conn,
        "SELECT oi.order_item_id,oi.order_id,p.produce_name,oi.quantity,oi.unit_price,(oi.quantity*oi.unit_price) AS line_total FROM order_items oi LEFT JOIN produce p ON oi.produce_id=p.produce_id",
        ['Item ID','Order ID','Produce','Quantity','Unit Price','Line Total']);

    addSheet($book, 'Categories', $conn,
        "SELECT category_id,category_name,description FROM categories",
        ['ID','Category','Description']);

    addSheet($book, 'Reviews', $conn,
        "SELECT r.review_id,b.full_name AS buyer,f.full_name AS farmer,r.order_id,r.rating,r.comment,r.status,r.created_at FROM farmer_reviews r LEFT JOIN users b ON r.buyer_id=b.user_id LEFT JOIN users f ON r.farmer_id=f.user_id",
        ['Review ID','Buyer','Farmer','Order ID','Rating','Comment','Status','Created']);

    $book->setActiveSheetIndex(0);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="AgroConnect_Report_'.date('Ymd_His').'.xlsx"');
    header('Cache-Control: max-age=0');
    (new Xlsx($book))->save('php://output');
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    error_log('AgroConnect export error: '.$e->getMessage());
    exit('The Excel export failed. Check the server error log.');
}
