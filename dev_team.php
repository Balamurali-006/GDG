<?php
session_start();

// ---------- CONFIG ----------
$db = new mysqli("localhost", "root", "", "dev_team");
if ($db->connect_errno) die("DB error: ".$db->connect_error);

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: dev_team.php");
    exit;
}

// Handle forgot password simulation
if (isset($_POST['forgot'])) {
    $email = trim($_POST['email']);
    $stmt = $db->prepare("SELECT id FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute(); $stmt->store_result();
    $msg = $stmt->num_rows > 0 
        ? "Password reset link (simulated): http://localhost/dev_team.php?reset=".md5($email)
        : "Email not found.";
    $stmt->close();
}

// Handle reset password simulation
if (isset($_GET['reset']) && $_SERVER['REQUEST_METHOD']==='POST') {
    $pass = password_hash($_POST['newpass'], PASSWORD_DEFAULT);
    // Normally validate token here — simulation updates all (for demo)
    $db->query("UPDATE users SET password_hash='$pass' WHERE md5(email)='".$db->real_escape_string($_GET['reset'])."'");
    $msg = "Password updated. Please login.";
}

// Handle registration
if (isset($_POST['register'])) {
    $email = trim($_POST['email']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "Invalid email.";
    } else {
        $stmt = $db->prepare("INSERT INTO users(email,password_hash) VALUES (?,?)");
        $stmt->bind_param("ss",$email,$pass);
        if($stmt->execute()) $msg = "Registered successfully! Please login.";
        else $msg = "Email already exists.";
        $stmt->close();
    }
}

// Handle login
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $pass = $_POST['password'];
    $stmt = $db->prepare("SELECT id,password_hash FROM users WHERE email=?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $stmt->bind_result($uid,$hash);
    if($stmt->fetch() && password_verify($pass,$hash)){
        $_SESSION['user_id']=$uid;
        $_SESSION['email']=$email;
    } else {
        $msg = "Invalid email or password.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dev Team Login/Register</title>
<style>
body {font-family:Arial,sans-serif;background:#f4f6fb;display:flex;justify-content:center;align-items:center;height:100vh;}
.container {background:white;padding:20px;border-radius:10px;width:320px;box-shadow:0 4px 10px rgba(0,0,0,.1);}
h2{text-align:center;}
input,button {width:100%;padding:10px;margin:8px 0;border:1px solid #ccc;border-radius:5px;}
button {background:#4CAF50;color:white;border:none;cursor:pointer;}
button:hover {background:#45a049;}
.toggle{text-align:center;color:#007bff;cursor:pointer;margin-top:10px;}
.msg{color:darkred;font-size:.9em;text-align:center;}
.success{color:green;}
</style>
<script>
function toggleForm(type){
  document.getElementById('login-form').style.display = type==='login'?'block':'none';
  document.getElementById('register-form').style.display = type==='register'?'block':'none';
  document.getElementById('forgot-form').style.display = type==='forgot'?'block':'none';
}
</script>
</head>
<body>
<div class="container">
<?php if(!empty($_SESSION['user_id'])): ?>
  <h2>Welcome, <?=$_SESSION['email']?>!</h2>
  <a href="?logout=1"><button>Logout</button></a>
<?php else: ?>
  <?php if(isset($msg)): ?>
    <div class="msg <?=strpos($msg,'successfully')!==false?'success':''?>"><?=$msg?></div>
  <?php endif; ?>

  <!-- LOGIN -->
  <form id="login-form" method="post" style="display:block;">
    <h2>Login</h2>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required minlength="6">
    <button type="submit" name="login">Login</button>
    <div class="toggle" onclick="toggleForm('register')">No account? Register</div>
    <div class="toggle" onclick="toggleForm('forgot')">Forgot Password?</div>
  </form>

  <!-- REGISTER -->
  <form id="register-form" method="post" style="display:none;">
    <h2>Register</h2>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password (min 6 chars)" required minlength="6">
    <button type="submit" name="register">Register</button>
    <div class="toggle" onclick="toggleForm('login')">Already have an account? Login</div>
  </form>

  <!-- FORGOT -->
  <form id="forgot-form" method="post" style="display:none;">
    <h2>Forgot Password</h2>
    <input type="email" name="email" placeholder="Enter your email" required>
    <button type="submit" name="forgot">Send Reset Link</button>
    <div class="toggle" onclick="toggleForm('login')">Back to Login</div>
  </form>
<?php endif; ?>
</div>
</body>
</html>
