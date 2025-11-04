<?php
session_start();
include '../db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['customer'])) {
    echo json_encode(['success'=>false,'message'=>'Please log in first.']);
    exit;
}

if (!isset($_POST['id'], $_POST['action'])) {
    echo json_encode(['success'=>false,'message'=>'Invalid request.']);
    exit;
}

$id = intval($_POST['id']);
$action = $_POST['action'];
$cart = &$_SESSION['cart'];

if (!isset($cart[$id])) {
    echo json_encode(['success'=>false,'message'=>'Item not found in cart.']);
    exit;
}

// Fetch product stock
$stmt = $conn->prepare("SELECT stock FROM products WHERE id=? LIMIT 1");
$stmt->bind_param("i",$id);
$stmt->execute();
$res = $stmt->get_result();
if (!$res->num_rows) {
    echo json_encode(['success'=>false,'message'=>'Product not found.']);
    exit;
}
$product = $res->fetch_assoc();
$current_stock = (int)$product['stock'];
$stmt->close();

if ($action === 'increase') {
    if ($current_stock <= 0) {
        echo json_encode(['success'=>false,'message'=>'Out of stock!']);
        exit;
    }
    $cart[$id]['quantity']++;
    $new_stock = $current_stock - 1;
    $conn->query("UPDATE products SET stock=$new_stock WHERE id=$id");
} elseif ($action === 'decrease') {
    if ($cart[$id]['quantity'] > 1) {
        $cart[$id]['quantity']--;
        $new_stock = $current_stock + 1;
        $conn->query("UPDATE products SET stock=$new_stock WHERE id=$id");
    } else {
        // If quantity becomes 0, remove item
        unset($cart[$id]);
        $conn->query("UPDATE products SET stock=$current_stock+1 WHERE id=$id");
    }
}

// Compute new totals
$grand_total = 0;
foreach ($cart as $i) $grand_total += $i['price'] * $i['quantity'];

$response = [
    'success'=>true,
    'new_quantity'=> isset($cart[$id]) ? $cart[$id]['quantity'] : 0,
    'subtotal'=> isset($cart[$id]) ? $cart[$id]['price'] * $cart[$id]['quantity'] : 0,
    'grand_total'=> $grand_total,
    'disable_increase'=> $current_stock <= 1 // if no more stock after current change
];

echo json_encode($response);
exit;
?>
