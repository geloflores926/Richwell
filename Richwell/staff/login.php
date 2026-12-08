<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (current_staff()) {
    header('Location: orders.php');
    exit;
}

// Associative array for form values and errors (PHP arrays)
$form = [
    'username' => '',
    'password' => '',
];
$errors = []; // indexed array of error messages

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect POST data into an associative array
    $form['username'] = strtolower(trim((string) ($_POST['username'] ?? '')));
    $form['password'] = (string) ($_POST['password'] ?? '');

    // Simple server-side validation
    if ($form['username'] === '') {
        $errors[] = 'Username is required.';
    } elseif (strlen($form['username']) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    }

    if ($form['password'] === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($form['password']) < 4) {
        $errors[] = 'Password must be at least 4 characters.';
    }

    // If no validation errors, try login
    if (count($errors) === 0) {
        if (attempt_login($form['username'], $form['password'])) {
            header('Location: orders.php');
            exit;
        }
        $errors[] = 'Invalid username or password.';
    }
}

$errorText = count($errors) > 0 ? implode(' ', $errors) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff Login – Richwell Canteen</title>
  <link rel="icon" href="../images/richwell-shield.png" type="image/png">
  <link rel="apple-touch-icon" href="../images/richwell-shield.png">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="login-page">
  <main class="login-wrapper">
    <div class="login-card">
      <div class="login-brand">
        <img src="../images/richwell-shield.png" alt="Richwell Colleges" class="login-logo">
        <h1>Richwell Canteen</h1>
        <p class="login-subtitle">Staff Panel Login</p>
      </div>

      <!-- PHP form: method POST, server-side validation -->
      <form method="post" action="login.php" id="login-form" novalidate>
        <div class="form-group">
          <label for="login-username">Username</label>
          <input
            id="login-username"
            name="username"
            type="text"
            autocomplete="username"
            required
            minlength="3"
            placeholder="Enter username"
            autofocus
            value="<?= htmlspecialchars($form['username'], ENT_QUOTES, 'UTF-8') ?>"
          >
        </div>
        <div class="form-group">
          <label for="login-password">Password</label>
          <input
            id="login-password"
            name="password"
            type="password"
            autocomplete="current-password"
            required
            minlength="4"
            placeholder="Enter password"
          >
        </div>

        <?php if ($errorText !== ''): ?>
          <p class="login-error" role="alert"><?= htmlspecialchars($errorText, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
      </form>

      <p class="login-hint">Authorized staff only · PHP session login</p>
      <p class="login-hint"><a href="../index.php">← Back to home</a></p>
    </div>
  </main>
</body>
</html>
