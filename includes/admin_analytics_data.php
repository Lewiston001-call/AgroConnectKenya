<?php
function agro_analytics_fetch(mysqli $conn, string $start, string $end): array {
    $endExclusive = (new DateTimeImmutable($end))->modify("+1 day")->format("Y-m-d");

    $queries = [
        "trend" => [
            "SELECT DATE(order_date) AS report_date, COUNT(*) AS order_count,
                    SUM(CASE WHEN status <> 'Cancelled' THEN total_amount ELSE 0 END) AS sales
             FROM orders WHERE order_date >= ? AND order_date < ?
             GROUP BY DATE(order_date) ORDER BY report_date",
            [$start, $endExclusive]
        ],
        "statuses" => [
            "SELECT status, COUNT(*) AS total
             FROM orders WHERE order_date >= ? AND order_date < ?
             GROUP BY status ORDER BY total DESC",
            [$start, $endExclusive]
        ],
        "products" => [
            "SELECT p.produce_name, SUM(oi.quantity) AS quantity_sold,
                    SUM(oi.quantity * oi.unit_price) AS sales
             FROM order_items oi
             INNER JOIN orders o ON o.order_id = oi.order_id
             INNER JOIN produce p ON p.produce_id = oi.produce_id
             WHERE o.order_date >= ? AND o.order_date < ? AND o.status <> 'Cancelled'
             GROUP BY p.produce_id, p.produce_name
             ORDER BY quantity_sold DESC LIMIT 10",
            [$start, $endExclusive]
        ],
        "categories" => [
            "SELECT c.category_name, COUNT(DISTINCT o.order_id) AS order_count,
                    SUM(oi.quantity) AS quantity_sold,
                    SUM(oi.quantity * oi.unit_price) AS sales
             FROM order_items oi
             INNER JOIN orders o ON o.order_id = oi.order_id
             INNER JOIN produce p ON p.produce_id = oi.produce_id
             INNER JOIN categories c ON c.category_id = p.category_id
             WHERE o.order_date >= ? AND o.order_date < ? AND o.status <> 'Cancelled'
             GROUP BY c.category_id, c.category_name
             ORDER BY sales DESC",
            [$start, $endExclusive]
        ],
        "farmers" => [
            "SELECT u.full_name AS farmer_name, COUNT(DISTINCT o.order_id) AS orders_received,
                    SUM(oi.quantity) AS quantity_sold,
                    SUM(oi.quantity * oi.unit_price) AS sales
             FROM order_items oi
             INNER JOIN orders o ON o.order_id = oi.order_id
             INNER JOIN produce p ON p.produce_id = oi.produce_id
             INNER JOIN users u ON u.user_id = p.farmer_id
             WHERE o.order_date >= ? AND o.order_date < ? AND o.status <> 'Cancelled'
             GROUP BY u.user_id, u.full_name
             ORDER BY sales DESC LIMIT 10",
            [$start, $endExclusive]
        ],
        "buyers" => [
            "SELECT u.full_name AS buyer_name, COUNT(DISTINCT o.order_id) AS orders_placed,
                    SUM(CASE WHEN o.status <> 'Cancelled' THEN o.total_amount ELSE 0 END) AS order_value
             FROM orders o
             INNER JOIN users u ON u.user_id = o.buyer_id
             WHERE o.order_date >= ? AND o.order_date < ?
             GROUP BY u.user_id, u.full_name
             ORDER BY orders_placed DESC LIMIT 10",
            [$start, $endExclusive]
        ],
        "ratings" => [
            "SELECT u.full_name AS farmer_name, COUNT(r.review_id) AS review_count,
                    ROUND(AVG(r.rating), 2) AS average_rating
             FROM farmer_reviews r
             INNER JOIN users u ON u.user_id = r.farmer_id
             WHERE r.status = 'Visible' AND r.created_at >= ? AND r.created_at < ?
             GROUP BY u.user_id, u.full_name
             ORDER BY average_rating DESC, review_count DESC",
            [$start, $endExclusive]
        ]
    ];

    $result = [];
    foreach ($queries as $key => [$sql, $params]) {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException("Analytics query could not be prepared: " . $key);
        }
        $stmt->bind_param("ss", $params[0], $params[1]);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException("Analytics query failed: " . $key);
        }
        $result[$key] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total_orders,
                SUM(CASE WHEN status <> 'Cancelled' THEN total_amount ELSE 0 END) AS sales,
                SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END) AS delivered_orders,
                SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled_orders
         FROM orders WHERE order_date >= ? AND order_date < ?"
    );
    $stmt->bind_param("ss", $start, $endExclusive);
    $stmt->execute();
    $result["summary"] = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $result;
}