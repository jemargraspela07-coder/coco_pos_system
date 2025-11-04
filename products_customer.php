<?php 
session_start();
include '../db.php';

// ✅ Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php?logout_success=1");
    exit;
}

// ✅ Check session
if (!isset($_SESSION['customer'])) {
    header("Location: login.php");
    exit;
}

// ✅ Search filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// ✅ Fetch products
$sql = "SELECT * FROM products WHERE is_archived = 0";
if ($search != '') {
    $search_safe = $conn->real_escape_string($search);
    $sql .= " AND name LIKE '%$search_safe%'";
}
$result = $conn->query($sql);

// ✅ Ready for pickup badge
$user_id = $_SESSION['customer'];
$readyOrdersRes = $conn->query("SELECT COUNT(*) as ready_count FROM orders WHERE user_id=$user_id AND status='Ready for Pick Up'");
$readyOrders = $readyOrdersRes->fetch_assoc();
$readyCount = intval($readyOrders['ready_count']);

// ✅ Fetch user info for profile modal
$userRes = $conn->prepare("SELECT * FROM users WHERE id=?");
$userRes->bind_param("i", $user_id);
$userRes->execute();
$userResult = $userRes->get_result();
$user = $userResult->fetch_assoc();

// ✅ Handle profile update via POST
if(isset($_POST['update_profile'])){
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $cp = trim($_POST['cp_number']);
    $address = trim($_POST['address']);
    $password = trim($_POST['password']);

    if(!empty($password)){
        $stmt = $conn->prepare("UPDATE users SET username=?, email=?, cp_number=?, address=?, password=? WHERE id=?");
        $stmt->bind_param("sssssi", $username, $email, $cp, $address, $password, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?, email=?, cp_number=?, address=? WHERE id=?");
        $stmt->bind_param("ssssi", $username, $email, $cp, $address, $user_id);
    }

    $stmt->execute();
    $_SESSION['customer_name'] = $username;
    $user['username'] = $username;
    $user['email'] = $email;
    $user['cp_number'] = $cp;
    $user['address'] = $address;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cocobind | Products</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* {margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif;}
body { background:#f5f5f5; color:#333; min-height:100vh; }

/* Navbar */
header {
  background:#333;
  padding:15px 30px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  position:fixed;
  top:0; left:0;
  width:100%;
  z-index:1000;
}
.logo { color:#fff; text-decoration:none; font-size:20px; font-weight:600; }
nav ul { list-style:none; display:flex; gap:20px; }
nav ul li a { text-decoration:none; color:#fff; font-weight:500; transition:color 0.3s; }
nav ul li a:hover { color:#d4af37; }

/* Search Bar */
.search-bar { display:flex; margin:100px auto 30px auto; max-width:600px; background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 2px 6px rgba(0,0,0,0.1); }
.search-bar input { flex:1; border:none; padding:10px 15px; font-size:15px; outline:none; }
.search-bar button { background:#d4af37; border:none; color:#fff; font-weight:600; padding:0 20px; cursor:pointer; transition:0.3s; }
.search-bar button:hover { background:#b89128; }

/* Product Grid */
.container { max-width:1200px; margin:0 auto; padding:0 20px 60px 20px; }
.products { display:grid; grid-template-columns:repeat(auto-fill, minmax(250px, 1fr)); gap:25px; }
.product { background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,0.08); transition:transform 0.3s; }
.product:hover { transform:translateY(-5px); }
.product img { width:100%; height:180px; object-fit:cover; cursor:pointer; }
.product-content { padding:15px; text-align:center; }
.product-content h3 { font-size:16px; margin-bottom:8px; }
.product-content p.price { font-size:15px; font-weight:600; color:#d4af37; margin-bottom:8px; }
.rating { color:#f4c150; font-size:14px; margin-bottom:4px; }
.review-count { font-size:13px; color:#666; }
.stock { font-size:13px; color:#666; margin:5px 0; }
.product form { display:flex; justify-content:center; align-items:center; gap:8px; margin-top:10px; }
.product input[type="number"] { width:55px; padding:5px; }
.product button { background:#28a745; border:none; color:#fff; padding:6px 12px; border-radius:6px; cursor:pointer; transition:0.3s; }
.product button:hover { background:#218838; }
.out-stock { color:#e63946; font-weight:600; font-size:13px; margin-top:10px; }
.feedback-btn { display:inline-block; margin-top:10px; background:#007bff; color:#fff; padding:6px 12px; border-radius:6px; text-decoration:none; font-size:13px; }
.feedback-btn:hover { background:#0056b3; }

/* Notification */
#notif { position:fixed; top:90px; right:25px; background:#28a745; color:white; padding:12px 20px; border-radius:8px; display:none; z-index:3000; }

/* Image Zoom Modal */
#imgModal { display: none; position: fixed; z-index: 4000; padding-top: 60px; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.8); }
#imgModal img { margin: auto; display: block; max-width: 90%; max-height: 80%; border-radius:10px; }
#imgModal .close { position: absolute; top: 30px; right: 35px; color: #fff; font-size: 40px; font-weight: bold; cursor: pointer; transition:0.3s; }
#imgModal .close:hover { color: #d4af37; }

/* Profile Modal */
#profileModal { 
    display:none; 
    position:fixed; 
    top:50%; left:50%; transform:translate(-50%,-50%);
    background:#fff; 
    padding:25px 20px; 
    border-radius:12px; 
    box-shadow:0 6px 25px rgba(0,0,0,0.3); 
    z-index:5000; 
    width:350px; max-width:90%; 
}
#profileModal span#profileModalClose {
    position:absolute;
    top:10px;
    right:15px;
    font-size:22px;
    font-weight:bold;
    cursor:pointer;
    color:#333;
    transition:0.3s;
}
#modalOverlay { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:4000; }

/* Responsive */
@media(max-width:768px){
  nav ul { flex-wrap:wrap; gap:10px; }
  .search-bar { margin-top:120px; }
}
</style>
</head>
<body>

<header>
  <a href="index.php" class="logo">Cocobind</a>
  <nav>
    <ul>
      <li><a href="index.php">Home</a></li>
      <li><a href="products_customer.php" style="color:#d4af37;">Products</a></li>
      <li><a href="cart.php">Cart <span class="badge" style="background:red; border-radius:50%; padding:2px 6px;"><?php echo isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?></span></a></li>
      <li><a href="order_history.php">Orders <?php if($readyCount>0):?><span class="badge" style="background:red; border-radius:50%; padding:2px 6px;"><?php echo $readyCount;?></span><?php endif;?></a></li>
      <li><a href="#" id="profileBtn">Profile</a></li>
      <li><a href="#" id="logoutBtn">Logout</a></li>
    </ul>
  </nav>
</header>

<form class="search-bar" method="get" action="products_customer.php">
  <input type="text" name="search" placeholder="Search product..." value="<?php echo htmlspecialchars($search); ?>">
  <button type="submit">Search</button>
</form>

<div class="container">
  <div class="products">
    <?php while($row = $result->fetch_assoc()): ?>
      <div class="product">
        <img src="../<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>" class="zoomable">
        <div class="product-content">
          <h3><?php echo $row['name']; ?></h3>
          <p class="price">₱<?php echo number_format($row['price'],2); ?></p>

          <?php
          $pid = $row['id'];
          $ratingQuery = $conn->query("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM feedback WHERE product_id=$pid");
          $ratingData = $ratingQuery->fetch_assoc();
          $avg = $ratingData['avg_rating'] ?? 0;
          $count = $ratingData['total_reviews'] ?? 0;
          $stars = str_repeat('⭐', round($avg));
          ?>
          <div class="rating"><?php echo ($avg>0)?$stars:'No rating yet';?></div>
          <?php if($count>0):?><div class="review-count">(<?php echo $count;?> reviews)</div><?php endif;?>
          <div class="stock">Stock: <?php echo $row['stock'];?></div>

          <?php if($row['stock']>0): ?>
          <form class="add-to-cart-form">
            <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
            <input type="number" name="quantity" value="1" min="1" max="<?php echo $row['stock'];?>">
            <button type="submit">Add</button>
          </form>
          <?php else: ?>
          <p class="out-stock">Out of stock</p>
          <?php endif; ?>

          <a href="view_feedback.php?product_id=<?php echo $row['id']; ?>" class="feedback-btn">View Feedback</a>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</div>

<div id="notif"></div>

<!-- Image Zoom Modal -->
<div id="imgModal">
  <span class="close">&times;</span>
  <img id="modalImg" src="">
</div>

<!-- Modal Overlay -->
<div id="modalOverlay"></div>

<!-- Profile Modal -->
<div id="profileModal">
  <span id="profileModalClose">&times;</span>
  <h2 style="text-align:center; margin-bottom:20px; font-size:22px;">My Profile</h2>
  <form method="post">
      <label>Full Name</label>
      <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required style="padding:10px; width:100%; margin-bottom:12px; border-radius:8px; border:1px solid #ccc;">

      <label>Email</label>
      <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required style="padding:10px; width:100%; margin-bottom:12px; border-radius:8px; border:1px solid #ccc;">

      <label>Password (leave blank if unchanged)</label>
      <div style="position:relative; margin-bottom:12px;">
          <input type="password" name="password" id="modalPassword" placeholder="Enter new password" style="width:100%; padding:10px 35px 10px 10px; border-radius:8px; border:1px solid #ccc;">
          <i class="fa-solid fa-eye" id="toggleModalPassword" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); cursor:pointer;"></i>
      </div>

      <label>Contact Number</label>
      <input type="text" name="cp_number" value="<?php echo htmlspecialchars($user['cp_number']); ?>" style="padding:10px; width:100%; margin-bottom:12px; border-radius:8px; border:1px solid #ccc;">

      <label>Address</label>
      <input type="text" name="address" value="<?php echo htmlspecialchars($user['address']); ?>" style="padding:10px; width:100%; margin-bottom:12px; border-radius:8px; border:1px solid #ccc;">

      <button type="submit" name="update_profile" class="btn" style="width:100%; background:#91715A; color:#fff; padding:10px; border-radius:8px; margin-top:10px;">Update Profile</button>
  </form>
</div>

<script>
// Add to cart
document.querySelectorAll('.add-to-cart-form').forEach(f=>{
  f.addEventListener('submit', e=>{
    e.preventDefault();
    fetch('ajax_add_to_cart.php', {method:'POST', body:new FormData(f)})
    .then(r=>r.json()).then(d=>{
      showNotif(d.success?'✅ '+d.message:'⚠️ '+d.message, !d.success);
      if(d.success) location.reload();
    });
  });
});

function showNotif(msg,error=false){
  const n=document.getElementById('notif');
  n.style.backgroundColor=error?'#dc3545':'#28a745';
  n.innerText=msg;
  n.style.display='block';
  setTimeout(()=>n.style.display='none',2000);
}

// Logout confirmation
document.getElementById('logoutBtn').addEventListener('click', e=>{
  e.preventDefault();
  Swal.fire({
    title:"Are you sure you want to log out?",
    text:"You will be signed out from your account.",
    icon:"warning",
    showCancelButton:true,
    confirmButtonColor:"#3085d6",
    cancelButtonColor:"#d33",
    confirmButtonText:"Yes, log me out"
  }).then(res=>{
    if(res.isConfirmed) window.location.href="products_customer.php?logout=1";
  });
});

// Image Zoom
const modal = document.getElementById('imgModal');
const modalImg = document.getElementById('modalImg');
const closeBtn = modal.querySelector('.close');
document.querySelectorAll('.zoomable').forEach(img=>{
  img.addEventListener('click', ()=>{
    modal.style.display = "block";
    modalImg.src = img.src;
  });
});
closeBtn.onclick = function() { modal.style.display = "none"; }
modal.onclick = function(e) { if(e.target == modal) modal.style.display = "none"; }

// Profile Modal
const profileBtn = document.getElementById('profileBtn');
const profileModal = document.getElementById('profileModal');
const modalOverlay = document.getElementById('modalOverlay');
const closeProfileModal = document.getElementById('profileModalClose');

profileBtn.addEventListener('click', e=>{
    e.preventDefault();
    profileModal.style.display = 'block';
    modalOverlay.style.display = 'block';
});
closeProfileModal.addEventListener('click', ()=>{
    profileModal.style.display = 'none';
    modalOverlay.style.display = 'none';
});
modalOverlay.addEventListener('click', ()=>{
    profileModal.style.display = 'none';
    modalOverlay.style.display = 'none';
});

// Toggle password visibility
const toggleModalPassword = document.getElementById('toggleModalPassword');
const modalPassword = document.getElementById('modalPassword');
toggleModalPassword.addEventListener('click', ()=>{
    const type = modalPassword.type === 'password' ? 'text' : 'password';
    modalPassword.type = type;
    toggleModalPassword.classList.toggle('fa-eye-slash');
    toggleModalPassword.classList.toggle('fa-eye');
});
</script>
</body>
</html>
