<?php
require_once "db.php";
require_once "functions.php";

$message = "";
$toastClass = "";
$errors = [];
$email = $password = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $email = getPostValue('email');
  $password = getPostValue('password');

  $errors = validateLoginForm($email, $password);

  if (empty($errors)) {
    $result = validateLogin($conn, $email, $password);
    $message = $result['message'];
    $toastClass = $result['class'];

    if ($result['success']) {
      session_start();
      $_SESSION['email'] = $email;
      header("Location: index.php");
      exit();
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Page</title>
  <link rel="stylesheet" href="styles/login.css">
</head>

<body>
  <div class="container1">
    <?php if ($message): ?>
      <div class="toast" role="alert" aria-live="assertive" aria-atomic="true" style="background-color: <?= htmlspecialchars($toastClass) ?>;">
        <div class="toast-content">
          <div class="toast-body">
            <?= htmlspecialchars($message); ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
  <div class="container">
    <h2>Log In</h2>
    <form method="post">
      <div class="form-group">
        <label for="email">Email</label>
        <input type="text" id="email" name="email" value="<?= htmlspecialchars($email); ?>">
        <span class="error"><?= isset($errors['email']) ? htmlspecialchars($errors['email']) : ''; ?></span>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password">
        <span class="error"><?= isset($errors['password']) ? htmlspecialchars($errors['password']) : ''; ?></span>
      </div>
      <div class="form-group">
        <button type="submit" class="btn-save">Log in</button>
      </div>
    </form>
    <p>Don't have an account? <a href="register.php">Register here</a>.</p>
  </div>
</body>

</html>