<?php
session_start();
include '../db.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'cart_count' => 0];

// ✅ Check login
if (!isset($_SESSION['customer'])) {
    $response['message'] = 'Please login first.';
    echo json_encode($response);
    exit;
}

// ✅ Validate input
if (!isset($_POST['product_id'])) {
    $response['message'] = 'Invalid request.';
    echo json_encode($response);
    exit;
}

$product_id = intval($_POST['product_id']);
$quantity = isset($_POST['quantity']) ? max(1, intval($_POST['quantity'])) : 1;

// ✅ Fetch product
$stmt = $conn->prepare("SELECT id, name, price, image, stock FROM products WHERE id = ? AND is_archived = 0 LIMIT 1");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    $response['message'] = 'Product not found.';
    echo json_encode($response);
    exit;
}

$current_stock = intval($product['stock']);
if ($current_stock < $quantity) {
    $response['message'] = 'Only ' . $current_stock . ' left in stock.';
    echo json_encode($response);
    exit;
}

// ✅ Initialize cart
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ✅ Ensure consistent structure
foreach ($_SESSION['cart'] as $key => $item) {
    if (!is_array($item) || !isset($item['id'])) {
        unset($_SESSION['cart'][$key]);
    }
}

// ✅ Add or update item
if (!isset($_SESSION['cart'][$product_id])) {
    $_SESSION['cart'][$product_id] = [
        'id' => $product['id'],
        'name' => $product['name'],
        'price' => $product['price'],
        'image' => $product['image'],
        'quantity' => 0
    ];
}

$new_quantity = $_SESSION['cart'][$product_id]['quantity'] + $quantity;

// ✅ Check stock limit
if ($new_quantity > $current_stock) {
    $response['message'] = 'Only ' . $current_stock . ' left in stock.';
    echo json_encode($response);
    exit;
}

// ✅ Update session
$_SESSION['cart'][$product_id]['quantity'] = $new_quantity;

// ✅ Deduct stock
$new_stock = $current_stock - $quantity;
$update_stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
$update_stmt->bind_param("ii", $new_stock, $product_id);
$update_stmt->execute();
$update_stmt->close();

// ✅ Success response
$response['success'] = true;
$response['message'] = 'Product added to cart!';
$response['cart_count'] = count($_SESSION['cart']);

echo json_encode($response);
exit;
?>
