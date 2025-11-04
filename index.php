<?php 
session_start();
include '../db.php';

// ============================
// Handle Login
// ============================
if(isset($_POST['login'])){
    $email = trim($_POST['email']); // Login using email
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND role='customer' AND status='active'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if($res->num_rows == 1){
        $user = $res->fetch_assoc();
        if($user['password'] === $password){
            $_SESSION['customer'] = $user['id'];
            $_SESSION['customer_name'] = $user['username']; // Fullname saved for display
            $login_success = "Login successful! Redirecting...";
        }else{
            $login_error = "Incorrect password.";
        }
    }else{
        $login_error = "Email not found or account inactive.";
    }
}

// ============================
// Handle Signup
// ============================
if(isset($_POST['signup'])){
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $cp_number = trim($_POST['cp_number']);
    $address = trim($_POST['address']);

    // Validate all fields
    if(empty($username) || empty($email) || empty($password) || empty($cp_number) || empty($address)){
        $signup_error = "All fields are required!";
    }
    // Validate contact number length
    elseif(!preg_match('/^[0-9]{11}$/', $cp_number)){
        $signup_error = "Contact number must be 11 digits!";
    } 
    else {
        // Check if username, email, or contact number exists
        $stmt = $conn->prepare("SELECT * FROM users WHERE username=? OR email=? OR cp_number=?");
        $stmt->bind_param("sss", $username, $email, $cp_number);
        $stmt->execute();
        $res = $stmt->get_result();

        if($res->num_rows > 0){
            $signup_error = "Full name, email, or contact number is already registered!";
        } else {
            $stmt = $conn->prepare("INSERT INTO users (username,email,password,cp_number,address,role,status) VALUES(?,?,?,?,?, 'customer','active')");
            $stmt->bind_param("sssss",$username,$email,$password,$cp_number,$address);
            if($stmt->execute()){
                $signup_success = "Account created successfully! You can now login.";
            } else {
                $signup_error = "Error creating account. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Coco POS | Home</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}
body{
    background:url('../images/Cococoir.jpg') no-repeat center center/cover;
    color:#fff;
    min-height:100vh;
    overflow-x:hidden;
}
header{background:rgba(0,0,0,0.7);padding:15px 40px;display:flex;justify-content:space-between;align-items:center;position:fixed;top:0;width:100%;z-index:1000;backdrop-filter:blur(8px);}
.logo{font-size:22px;font-weight:600;color:#fff;text-decoration:none;}
nav ul{list-style:none;display:flex;gap:20px;}
nav ul li a{color:#fff;text-decoration:none;font-weight:500;transition:0.3s;}
nav ul li a:hover{color:#d4af37;}
.hero{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100vh;text-align:center;padding:0 20px;}
.hero h1{font-size:50px;margin-bottom:20px;color:#fff;text-shadow:2px 2px 8px #000;}
.hero p{font-size:18px;max-width:600px;color:#f0f0f0;margin-bottom:40px;line-height:1.6;text-shadow:1px 1px 4px #000;}
.hero .btn{background:#d4af37;color:#000;padding:12px 25px;border:none;border-radius:6px;text-decoration:none;font-weight:600;transition:0.3s;}
.hero .btn:hover{background:#b89128;}
.info-section{display:flex;justify-content:space-around;align-items:flex-start;background:#fff;color:#333;padding:80px 40px;flex-wrap:wrap;gap:40px;text-align:left;}
.info-box{flex:1;min-width:300px;max-width:500px;}
.info-box h2{font-size:28px;margin-bottom:15px;color:#222;}
.info-box p{font-size:16px;line-height:1.7;color:#444;}
.info-box a{color:#d4af37;text-decoration:none;}
.info-box a:hover{text-decoration:underline;}
footer{text-align:center;padding:20px;background:rgba(0,0,0,0.85);color:#fff;font-size:14px;}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);justify-content:center;align-items:center;z-index:2000;}
.modal-content{background:#fff;color:#333;padding:30px 25px;border-radius:12px;width:360px;max-width:90%;position:relative;text-align:center;}
.modal-content h2{margin-bottom:20px;}
.modal-content input{width:100%;padding:10px 12px;margin:8px 0;border:1px solid #ccc;border-radius:6px;font-size:14px;}
.modal-content textarea{width:100%;padding:10px 12px;margin:8px 0;border:1px solid #ccc;border-radius:6px;font-size:14px;}
.modal-content .password-container{position:relative;}
.modal-content .password-container input{padding-right:40px;}
.modal-content .toggle-password{position:absolute;right:10px;top:50%;transform:translateY(-50%);cursor:pointer;color:#777;font-size:16px;}
.modal-content .toggle-password:hover{color:#000;}
.modal-content button{width:100%;background:#d4af37;color:#fff;border:none;padding:12px;font-weight:600;border-radius:8px;cursor:pointer;margin-top:10px;transition:0.3s;}
.modal-content button:hover{background:#b89128;}
.modal-content .close{position:absolute;top:10px;right:12px;font-size:20px;font-weight:bold;color:#555;cursor:pointer;}
.modal-content .footer-link{display:block;margin-top:10px;color:#d4af37;text-decoration:none;}
.modal-content .footer-link:hover{text-decoration:underline;}
</style>
</head>
<body>

<header>
  <a href="#" class="logo">Cocobind</a>
  <nav>
    <ul>
      <li><a href="#" style="color:#d4af37;">Home</a></li>
      <li><a href="products_customer.php">Products</a></li>
      <li><a href="#" id="openLogin">Login</a></li>
      <li><a href="#" id="openSignup">Sign Up</a></li>
    </ul>
  </nav>
</header>

<section class="hero">
  <h1>Welcome to Cocobind</h1>
  <p>Discover the essence of nature with Coco Products — pure, natural, and crafted for your lifestyle.</p>
  <a href="products_customer.php" class="btn">Shop Now</a>
</section>

<section class="info-section">
  <div class="info-box">
    <h2>About Coco POS</h2>
    <p>Coco POS is an integrated point-of-sale and ordering system built to make business operations efficient and customer-friendly.</p>
  </div>
  <div class="info-box">
    <h2>Contact Us</h2>
    <p>📞 09500811801<br>
       ✉️ <a href="mailto:cocobindinc@gmail.com">cocobindinc@gmail.com</a><br>
       📍 Bliss Monbon, Irosin, Sorsogon</p>
  </div>
</section>

<footer>
  &copy; <?php echo date('Y'); ?> Coco POS. All Rights Reserved.
</footer>

<!-- Login Modal -->
<div class="modal" id="loginModal">
  <div class="modal-content">
    <span class="close" id="closeLogin">&times;</span>
    <h2>Customer Login</h2>
    <form method="POST">
      <input type="email" name="email" placeholder="Email" required>
      <div class="password-container">
        <input type="password" name="password" id="loginPassword" placeholder="Password" required>
        <i class="fa-solid fa-eye toggle-password" id="toggleLoginPassword"></i>
      </div>
      <button type="submit" name="login">Login</button>
      <a href="#" id="switchToSignup" class="footer-link">Don't have an account? Sign Up</a>
    </form>
  </div>
</div>

<!-- Signup Modal -->
<div class="modal" id="signupModal">
  <div class="modal-content">
    <span class="close" id="closeSignup">&times;</span>
    <h2>Customer Signup</h2>
    <form method="POST">
      <input type="text" name="username" placeholder="Full Name" required>
      <input type="email" name="email" placeholder="Email" required>
      <div class="password-container">
        <input type="password" name="password" id="signupPassword" placeholder="Password" required>
        <i class="fa-solid fa-eye toggle-password" id="toggleSignupPassword"></i>
      </div>
      <input type="text" name="cp_number" placeholder="Contact Number (11 digits)" required>
      <textarea name="address" placeholder="Address" required></textarea>
      <button type="submit" name="signup">Sign Up</button>
      <a href="#" id="switchToLogin" class="footer-link">Already have an account? Login</a>
    </form>
  </div>
</div>

<script>
const loginModal = document.getElementById('loginModal');
const signupModal = document.getElementById('signupModal');

document.getElementById('openLogin').addEventListener('click',()=>loginModal.style.display='flex');
document.getElementById('openSignup').addEventListener('click',()=>signupModal.style.display='flex');

document.getElementById('closeLogin').addEventListener('click',()=>loginModal.style.display='none');
document.getElementById('closeSignup').addEventListener('click',()=>signupModal.style.display='none');

document.getElementById('switchToSignup').addEventListener('click',()=>{
  loginModal.style.display='none';
  signupModal.style.display='flex';
});
document.getElementById('switchToLogin').addEventListener('click',()=>{
  signupModal.style.display='none';
  loginModal.style.display='flex';
});

const toggleLogin = document.getElementById('toggleLoginPassword');
const loginPass = document.getElementById('loginPassword');
toggleLogin.addEventListener('click',()=>{
  loginPass.type = loginPass.type==='password'?'text':'password';
  toggleLogin.classList.toggle('fa-eye-slash');
  toggleLogin.classList.toggle('fa-eye');
});

const toggleSignup = document.getElementById('toggleSignupPassword');
const signupPass = document.getElementById('signupPassword');
toggleSignup.addEventListener('click',()=>{
  signupPass.type = signupPass.type==='password'?'text':'password';
  toggleSignup.classList.toggle('fa-eye-slash');
  toggleSignup.classList.toggle('fa-eye');
});

// Alert for signup success or error
<?php if(isset($signup_success)) : ?>
    alert("<?php echo $signup_success; ?>");
<?php elseif(isset($signup_error)) : ?>
    alert("<?php echo $signup_error; ?>");
<?php endif; ?>

// Alert for login success or error
<?php if(isset($login_success)) : ?>
    alert("<?php echo $login_success; ?>");
<?php elseif(isset($login_error)) : ?>
    alert("<?php echo $login_error; ?>");
<?php endif; ?>
</script>

</body>
</html>
