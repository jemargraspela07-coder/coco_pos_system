<?php
session_start();
include '../db.php';

if (!isset($_SESSION['customer'])) {
    header("Location: login.php");
    exit;
}

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Coco POS | My Cart</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}
body{background:#f8f9fa;color:#333;min-height:100vh;}
header{
  background:#333;color:#fff;
  display:flex;justify-content:space-between;align-items:center;
  padding:15px 40px;position:fixed;width:100%;top:0;left:0;z-index:100;
}
header a{color:#fff;text-decoration:none;margin:0 12px;font-weight:500;}
header a:hover{color:#d4af37;}
.container{
  max-width:950px;margin:120px auto 60px auto;background:#fff;
  border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.1);
  padding:30px;
}
h2{text-align:center;margin-bottom:25px;color:#222;}
.cart-item{
  display:flex;align-items:center;justify-content:space-between;
  border-bottom:1px solid #eee;padding:15px 0;gap:15px;
}
.cart-item img{
  width:85px;height:85px;object-fit:cover;border-radius:8px;
  border:1px solid #ddd;
}
.item-info{flex:1;}
.item-info h4{font-size:16px;color:#222;margin-bottom:5px;}
.item-info p{font-size:14px;color:#555;}
.qty-section{
  display:flex;align-items:center;gap:8px;
  justify-content:center;
}
.qty-controls{
  display:flex;align-items:center;gap:8px;
  border:1px solid #ddd;border-radius:8px;padding:5px 10px;
}
.qty-controls button{
  width:28px;height:28px;border:none;border-radius:5px;
  background:#d4af37;color:white;font-weight:bold;cursor:pointer;
  transition:0.3s;
}
.qty-controls button:hover{background:#b89128;}
.qty-controls button:disabled{background:#ccc;cursor:not-allowed;}
.qty-controls span{
  font-weight:600;font-size:15px;min-width:20px;text-align:center;
}
.item-price{
  font-weight:600;font-size:15px;min-width:100px;text-align:right;
}
.summary{text-align:right;margin-top:25px;font-weight:600;font-size:16px;}
.empty{text-align:center;padding:60px 0;color:#666;font-size:18px;}
.empty a{color:#d4af37;font-weight:600;text-decoration:none;}
.empty a:hover{color:#b89128;}
.checkout-btn{
  background:#28a745;color:white;border:none;padding:12px 24px;
  border-radius:8px;cursor:pointer;font-weight:600;transition:.3s;
}
.checkout-btn:hover{background:#218838;}
</style>
</head>
<body>

<header>
  <div>
    <a href="index.php">Home</a>
    <a href="products_customer.php">Products</a>
    <a href="cart.php" style="color:#d4af37;">Cart</a>
    <a href="order_history.php">Orders</a>
  </div>
  <div>
    <a href="profile.php">Profile</a>
    <a href="products_customer.php?logout=1">Logout</a>
  </div>
</header>

<div class="container">
  <h2>My Cart</h2>

  <?php if (empty($cart)): ?>
    <p class="empty">Your cart is empty.<br><a href="products_customer.php">Shop Now</a></p>
  <?php else: ?>
    <?php
      $grand_total = 0;
      foreach ($cart as $item):
        $subtotal = $item['price'] * $item['quantity'];
        $grand_total += $subtotal;
    ?>
    <div class="cart-item" data-id="<?php echo $item['id']; ?>">
      <img src="../<?php echo htmlspecialchars($item['image']); ?>" alt="">
      <div class="item-info">
        <h4><?php echo htmlspecialchars($item['name']); ?></h4>
        <p>₱<?php echo number_format($item['price'],2); ?></p>
      </div>

      <div class="qty-section">
        <div class="qty-controls">
          <button class="decrease">-</button>
          <span class="qty"><?php echo $item['quantity']; ?></span>
          <button class="increase">+</button>
        </div>
        <small style="font-size:13px;color:#666;">Qty: <span class="qty-label"><?php echo $item['quantity']; ?></span></small>
      </div>

      <div class="item-price">₱<span class="subtotal"><?php echo number_format($subtotal,2); ?></span></div>
    </div>
    <?php endforeach; ?>

    <div class="summary">
      Total: ₱<span id="grand_total"><?php echo number_format($grand_total,2); ?></span>
    </div>

    <!-- ✅ Place Order button -->
    <div style="text-align:right; margin-top:20px;">
        <button class="checkout-btn" onclick="window.location.href='check_out.php'">Place Order</button>
    </div>

  <?php endif; ?>
</div>

<script>
document.querySelectorAll('.increase, .decrease').forEach(btn=>{
  btn.addEventListener('click', ()=>{
    const item = btn.closest('.cart-item');
    const id = item.dataset.id;
    const action = btn.classList.contains('increase') ? 'increase' : 'decrease';

    fetch('update_cart_quantity.php',{
      method:'POST',
      body:new URLSearchParams({id, action})
    })
    .then(res=>res.json())
    .then(data=>{
      if(!data.success){
        Swal.fire('⚠️', data.message, 'warning');
        return;
      }

      // Update quantities visually
      const qtyElem = item.querySelector('.qty');
      const qtyLabel = item.querySelector('.qty-label');
      qtyElem.innerText = data.new_quantity;
      qtyLabel.innerText = data.new_quantity;

      // Update subtotal and total
      item.querySelector('.subtotal').innerText = data.subtotal.toLocaleString(undefined,{minimumFractionDigits:2});
      document.getElementById('grand_total').innerText = data.grand_total.toLocaleString(undefined,{minimumFractionDigits:2});

      // Disable + if stock is depleted
      const incBtn = item.querySelector('.increase');
      incBtn.disabled = data.disable_increase;

      // If item removed (quantity 0)
      if (data.new_quantity === 0) {
        item.remove();
        if (document.querySelectorAll('.cart-item').length === 0) {
          document.querySelector('.container').innerHTML = '<p class="empty">Your cart is empty.<br><a href="products_customer.php">Shop Now</a></p>';
        }
      }
    });
  });
});
</script>

</body>
</html>
