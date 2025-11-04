<?php
session_start();
include '../db.php';

if (!isset($_SESSION['customer'])) {
    header("Location: ../login.php");
    exit;
}

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$cart = $_SESSION['cart'];
$ids = implode(',', array_keys($cart));
$result = $conn->query("SELECT id, name, price, image FROM products WHERE id IN ($ids)");

$cart_items = [];
$total_price = 0;

while ($row = $result->fetch_assoc()) {
    $id = $row['id'];
    $qty = $cart[$id]['quantity'];
    $subtotal = $row['price'] * $qty;
    $row['quantity'] = $qty;
    $row['subtotal'] = $subtotal;
    $cart_items[] = $row;
    $total_price += $subtotal;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Checkout Summary</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}
body{background:#f8f9fa;color:#333;min-height:100vh;}
header{
  background:rgba(0,0,0,0.85);color:#fff;
  display:flex;justify-content:space-between;align-items:center;
  padding:15px 40px;position:fixed;width:100%;top:0;left:0;z-index:100;
}
header a{color:#fff;text-decoration:none;margin:0 12px;font-weight:500;}
header a:hover{color:#d4af37;}
.container{
  max-width:1000px;margin:120px auto 60px auto;background:#fff;
  border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.1);
  padding:30px;
}
h2{text-align:center;margin-bottom:25px;color:#222;}
.table{
  width:100%;border-collapse:collapse;margin-bottom:20px;
}
.table th, .table td{
  border-bottom:1px solid #ddd;padding:12px 10px;text-align:left;
}
.table th{background:#f8f8f8;}
.product-img{
  width:70px;height:70px;border-radius:8px;object-fit:cover;
  margin-right:10px;border:1px solid #ddd;vertical-align:middle;
}
.total{
  text-align:right;font-size:18px;font-weight:600;margin-top:15px;
}
.buttons{
  text-align:right;margin-top:25px;
}
.btn{
  display:inline-block;padding:12px 24px;border-radius:6px;
  font-weight:600;text-decoration:none;transition:.3s;margin-left:10px;
}
.btn-back{background:#555;color:#fff;}
.btn-back:hover{background:#333;}
.btn-confirm{background:#28a745;color:#fff;}
.btn-confirm:hover{background:#218838;}
</style>
</head>
<body>

<header>
  <div>
    <a href="index.php">Home</a>
    <a href="products_customer.php">Products</a>
    <a href="order_history.php">Orders</a>
  </div>
  <div>
    <a href="profile.php">Profile</a>
    <a href="index.php?logout=1">Logout</a>
  </div>
</header>

<div class="container">
  <h2>Checkout Summary</h2>

  <table class="table">
    <tr>
      <th>Product</th>
      <th>Price</th>
      <th>Quantity</th>
      <th>Subtotal</th>
    </tr>
    <?php foreach ($cart_items as $item): ?>
    <tr>
      <td>
        <img src="../<?php echo htmlspecialchars($item['image']); ?>" class="product-img" alt="">
        <?php echo htmlspecialchars($item['name']); ?>
      </td>
      <td>₱<?php echo number_format($item['price'], 2); ?></td>
      <td><?php echo $item['quantity']; ?></td>
      <td>₱<?php echo number_format($item['subtotal'], 2); ?></td>
    </tr>
    <?php endforeach; ?>
  </table>

  <div class="total">Total Amount: ₱<?php echo number_format($total_price, 2); ?></div>

  <div class="buttons">
    <a href="cart.php" class="btn btn-back">← Back to Cart</a>
    <a href="confirm_order.php" class="btn btn-confirm">✅ Confirm Order</a>
  </div>
</div>

</body>
</html>
