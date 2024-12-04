<?php
session_start();
require_once "db.php";
require_once "functions.php";
require_once "data.php";
checkLogin();

if (isset($_GET['delete'])) {
  $deleteId = (int)$_GET['delete'];
  $result = deletePersonById($conn, $deleteId);

  if ($result['success']) {
    header("Location: students.php?message=deleted");
    exit();
  } else {
    header("Location: students.php?error=" . urlencode($result['message']));
    exit();
  }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="styles/styles.css">
  <link rel="stylesheet" href="styles/dashboard.css">
  <title>Students</title>
</head>

<body>
  <nav class="navbar">
    <a class="navbar-brand" href="index.php">Home</a>
    <a class="navbar-brand" href="students.php">Students</a>
    <form>
      <a href="./logout.php" class="logout-button">Logout</a>
    </form>
  </nav>
  <div class="container">
    <h2>All Submitted Forms</h2>
    <?php
    if (isset($_GET['message']) && $_GET['message'] === 'deleted') {
      echo '<div class="toast toast-success">Record deleted successfully</div>';
    }
    if (isset($_GET['error'])) {
      echo '<div class="error">' . htmlspecialchars($_GET['error']) . '</div>';
    }
    ?>
    <?php if (empty($personsForm)): ?>
      <p>No forms submitted</p>
    <?php else: ?>
      <div class="output-container">
        <?php foreach ($personsForm as $form): ?>
          <div class="student-card">
            <p><strong>Name:</strong> <?= htmlspecialchars($form['PersonName']) ?></p>
            <p><strong>Surname:</strong> <?= htmlspecialchars($form['PersonSurname']) ?></p>
            <p><strong>About:</strong> <span class="preserve-whitespace"><?= htmlspecialchars($form['PersonAbout']) ?></span></p>
            <p><strong>Gender:</strong> <?= htmlspecialchars($form['PersonGender']) ?></p>
            <p><strong>City:</strong> <?= htmlspecialchars($form['PersonCity']) ?></p>
            <p><strong>Language:</strong> <?= htmlspecialchars($form['PersonLanguage']) ?></p>
            <p><strong>Hobbies:</strong> <?= htmlspecialchars($form['PersonHobbies']) ?></p>
            <div class="card-actions">
              <a href="edit.php?id=<?= $form['PersonID'] ?>" class="update-button">Edit</a>
              <a href="?delete=<?= $form['PersonID'] ?>" class="delete-button" onclick="confirmDelete(event)">Delete</a>
            </div>
          </div>
        <?php endforeach; ?>


        <div class="pagination">
          <?php
          $range = 1; // Number of pages to show before and after current page

          // Previous button
          if ($page > 1): ?>
            <a href="?page=<?= ($page - 1) ?>" class="pagination-link">&laquo;</a>
          <?php endif;

          // First page
          if ($page > $range + 1): ?>
            <a href="?page=1" class="pagination-link">1</a>
            <?php if ($page > $range + 2): ?>
              <span class="pagination-ellipsis">...</span>
            <?php endif;
          endif;

          // Page numbers
          for ($i = max(1, $page - $range); $i <= min($total_pages, $page + $range); $i++): ?>
            <a href="?page=<?= $i ?>" class="pagination-link <?= ($i == $page) ? 'active' : '' ?>">
              <?= $i ?>
            </a>
          <?php endfor;

          // Last page
          if ($page < $total_pages - $range): ?>
            <?php if ($page < $total_pages - $range - 1): ?>
              <span class="pagination-ellipsis">...</span>
            <?php endif; ?>
            <a href="?page=<?= $total_pages ?>" class="pagination-link"><?= $total_pages ?></a>
          <?php endif;

          // Next button
          if ($page < $total_pages): ?>
            <a href="?page=<?= ($page + 1) ?>" class="pagination-link">&raquo;</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</body>

<script>
  function confirmDelete(event) {
    if (!confirm('Are you sure you want to delete this record?')) {
      event.preventDefault();
    }
  }
</script>

</html>