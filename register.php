<?php
require_once "db.php";
require_once "functions.php";

$email = $password = $confirmPassword = $message = $toastClass = '';
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = getPostValue('email');
    $password = getPostValue('password');
    $confirmPassword = getPostValue('confirm-password');

    $errors = validateRegistrationForm($email, $password, $confirmPassword);

    if (empty($errors)) {
        $result = registerUser($conn, $email, $password);
        $message = $result['message'];
        $toastClass = $result['class'];

        if ($result['success']) {
            header("Refresh: 3; URL=login.php");
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registration Page</title>
  <link rel="stylesheet" href="styles/register.css">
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
    <h2>Register</h2>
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
        <label for="confirm-password">Confirm Password</label>
        <input type="password" id="confirm-password" name="confirm-password">
        <span class="error"><?= isset($errors['confirmPassword']) ? htmlspecialchars($errors['confirmPassword']) : ''; ?></span>
      </div>
      <div class="form-group">
        <button type="submit" class="btn-save">Register</button>
      </div>
    </form>
    <p>Already have an account? <a href="login.php">Login here</a>.</p>
  </div>
</body>

</html>