<?php
session_start();
include '../db.php';

if (!isset($_SESSION['customer'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['customer'];
$res = $conn->prepare("SELECT * FROM users WHERE id=?");
$res->bind_param("i", $user_id);
$res->execute();
$result = $res->get_result();
$user = $result->fetch_assoc();

// Update profile info
if (isset($_POST['update'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $cp = trim($_POST['cp_number']);
    $address = trim($_POST['address']);
    $password = trim($_POST['password']);

    if (!empty($password)) {
        // Plain text password
        $stmt = $conn->prepare("UPDATE users SET username=?, email=?, cp_number=?, address=?, password=? WHERE id=?");
        $stmt->bind_param("sssssi", $username, $email, $cp, $address, $password, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?, email=?, cp_number=?, address=? WHERE id=?");
        $stmt->bind_param("ssssi", $username, $email, $cp, $address, $user_id);
    }

    $stmt->execute();
    $_SESSION['customer_name'] = $username;

    header("Location: profile.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Profile</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #e7e7e7ff 0%, #ffffffff 100%);
        margin: 0;
        padding: 0;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
    }

    .container {
        width: 340px;
        background: #fff;
        padding: 25px 30px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    }

    h2 {
        text-align: center;
        color: #333;
        margin-bottom: 20px;
        font-size: 22px;
    }

    label {
        display: block;
        margin-bottom: 5px;
        color: #333;
        font-weight: 500;
        font-size: 14px;
    }

    input[type="text"],
    input[type="password"],
    input[type="email"] {
        width: 100%;
        padding: 10px 12px;
        border-radius: 8px;
        border: 1px solid #ccc;
        margin-bottom: 14px;
        font-size: 14px;
        transition: 0.3s;
        box-sizing: border-box;
    }

    input:focus {
        border-color: #000000ff;
        box-shadow: 0 0 5px rgba(0, 0, 0, 0.3);
        outline: none;
    }

    .password-container {
        position: relative;
        width: 100%;
    }

    .password-container input {
        width: 100%;
        padding-right: 35px;
    }

    .toggle-password {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        color: #777;
        font-size: 15px;
        transition: color 0.3s;
    }

    .toggle-password:hover {
        color: #000;
    }

    .btn {
        width: 100%;
        background: #000000ff;
        color: #fff;
        border: none;
        padding: 10px;
        border-radius: 8px;
        font-size: 15px;
        cursor: pointer;
        font-weight: 500;
        transition: 0.3s;
    }

    .btn:hover {
        background: #000000ff;
    }

    @media (max-width: 768px) {
        .container {
            width: 90%;
            margin: 30px auto;
        }
    }
</style>
</head>
<body>

<div class="container">
    <h2>My Profile</h2>

    <form method="post">
        <label>Full Name</label>
        <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>

        <label>Password (leave blank if unchanged)</label>
        <div class="password-container">
            <input type="password" name="password" id="password" placeholder="Enter new password">
            <i class="fa-solid fa-eye toggle-password" id="togglePassword"></i>
        </div>

        <label>Contact Number</label>
        <input type="text" name="cp_number" value="<?php echo htmlspecialchars($user['cp_number']); ?>">

        <label>Address</label>
        <input type="text" name="address" value="<?php echo htmlspecialchars($user['address']); ?>">

        <button type="submit" name="update" class="btn">Update Profile</button>
    </form>
</div>

<script>
const togglePassword = document.getElementById('togglePassword');
const passwordField = document.getElementById('password');

togglePassword.addEventListener('click', () => {
    const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordField.setAttribute('type', type);
    togglePassword.classList.toggle('fa-eye');
    togglePassword.classList.toggle('fa-eye-slash');
});
</script>

</body>
</html>
