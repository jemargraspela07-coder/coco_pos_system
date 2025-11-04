<?php
session_start();
include '../db.php'; // <-- go up one folder since login.php is in customer/

if (isset($_POST['login'])) {
    $email = trim($_POST['email']); // ✅ Use email for login
    $password = trim($_POST['password']);

    // Select by email
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND role='customer' AND status='active'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows == 1) {
        $user = $res->fetch_assoc();
        if ($user['password'] === $password) { // plain password check
            $_SESSION['customer'] = $user['id'];
            $_SESSION['customer_name'] = $user['username']; // ✅ Store fullname for display
            $login_success = "Login successful! Redirecting...";
        } else {
            $login_error = "Incorrect password.";
        }
    } else {
        $login_error = "Email not found or account inactive.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customer Login</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: rgba(0,0,0,0.6) url('../images/Cococoir.jpg') no-repeat center center/cover;
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0;
}
.login-container {
    background: #fff;
    color: #333;
    padding: 35px 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    width: 360px;
    max-width: 90%;
    text-align: center;
}
.login-container h2 {
    font-size: 26px;
    margin-bottom: 20px;
    color: #222;
}
.login-container input {
    width: 100%;
    padding: 10px 12px;
    margin: 8px 0;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
}
.login-container .password-container { position: relative; }
.login-container .password-container input { padding-right: 11px; }
.login-container .toggle-password {
    position: absolute;
    right: 10px; top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #777;
    font-size: 16px;
}
.login-container .toggle-password:hover { color: #000; }
.login-container button {
    width: 100%;
    background: #d4af37;
    color: #fff;
    border: none;
    padding: 12px;
    font-weight: 600;
    border-radius: 8px;
    cursor: pointer;
    transition: 0.3s;
    margin-top: 10px;
}
.login-container button:hover { background: #b89128; }
.login-container .footer-link {
    display: block;
    margin-top: 12px;
    color: #d4af37;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
}
.login-container .footer-link:hover { text-decoration: underline; }
</style>
</head>
<body>

<div class="login-container">
    <h2>Customer Login</h2>

    <form method="POST">
        <input type="email" name="email" placeholder="Email" required> <!-- ✅ Login uses email -->

        <div class="password-container">
            <input type="password" name="password" id="password" placeholder="Password" required>
            <i class="fa-solid fa-eye toggle-password" id="togglePassword"></i>
        </div>

        <button type="submit" name="login">Login</button>
    </form>

    <a href="signup.php" class="footer-link">Don't have an account? Sign Up</a>
    <a href="index.php" class="footer-link">Back to Homepage</a>
</div>

<script>
const togglePassword = document.getElementById('togglePassword');
const passwordField = document.getElementById('password');
togglePassword.addEventListener('click', () => {
    const type = passwordField.type === 'password' ? 'text' : 'password';
    passwordField.type = type;
    togglePassword.classList.toggle('fa-eye');
    togglePassword.classList.toggle('fa-eye-slash');
});

// Alert for login success or error
<?php if(isset($login_success)) : ?>
    alert("<?php echo $login_success; ?>");
    window.location.href = "index.php"; // redirect after alert
<?php elseif(isset($login_error)) : ?>
    alert("<?php echo $login_error; ?>");
<?php endif; ?>
</script>

</body>
</html>
