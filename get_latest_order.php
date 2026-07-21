<?php
require_once './init.php';
header("Content-Type: application/json");

$latest_items = $db->query(
    "SELECT p.ID, p.Name, p.Price, p.Image 
     FROM order_items oi
     JOIN products p ON oi.product_id = p.ID
     WHERE oi.order_id = (SELECT MAX(ID) FROM orders)"
)->get();

$result = array_map(function ($row) {
    return [
        'ID'    => (int) $row['ID'],
        'Name'  => $row['Name'],
        'Price' => (float) $row['Price'],
        'Image' => $row['Image'],
    ];
}, $latest_items);

echo json_encode($result);
