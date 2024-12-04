<?php
session_start();
require_once "db.php";
require_once "functions.php";
require_once "data.php";
checkLogin();

// Get person data //
$personId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$person = getPersonById($conn, $personId, $personsFormQuery);

if (!$person) {
  header("Location: students.php");
  exit();
}

// Get the person's current hobbies //
$currentHobbies = [];
$hobbyStmt = $conn->prepare("
    SELECT ph.HobbyID 
    FROM personHobbyID ph 
    WHERE ph.PersonID = ?
");
if ($hobbyStmt) {
  $hobbyStmt->bind_param("i", $personId);
  $hobbyStmt->execute();
  $result = $hobbyStmt->get_result();
  while ($row = $result->fetch_assoc()) {
    $currentHobbies[] = $row['HobbyID'];
  }
  $hobbyStmt->close();
}

// Handle form submission //
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $formData = [
    'name' => getPostValue('name'),
    'surname' => getPostValue('surname'),
    'about' => getPostValue('about'),
    'gender' => getPostValue('gender'),
    'city' => getPostValue('city'),
    'language' => getPostValue('language'),
    'hobbies' => isset($_POST['hobbies']) ? $_POST['hobbies'] : []
  ];

  $result = updatePersonData($conn, $personId, $formData);

  if ($result['success']) {
    $_SESSION['toast'] = [
      'message' => 'Record updated successfully!',
      'type' => 'success'
    ];
    header("Location: students.php");
    exit();
  } else {
    echo "Update failed: " . $result['error'];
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
  <title>Edit Student</title>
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
    <h2>Edit Student Information</h2>

    <form method="POST" class="form-container">
      <input type="hidden" name="person_id" value="<?= $personId ?>">

      <div class="form-group">
        <label for="name">Name:</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($person['PersonName']) ?>" required>
      </div>

      <div class="form-group">
        <label for="surname">Surname:</label>
        <input type="text" id="surname" name="surname" value="<?= htmlspecialchars($person['PersonSurname']) ?>" required>
      </div>

      <div class="form-group">
        <label for="about">About:</label>
        <textarea id="about" name="about" required><?= htmlspecialchars($person['PersonAbout']) ?></textarea>
      </div>

      <div class="form-group">
        <label for="gender">Gender:</label>
        <select id="gender" name="gender" required>
          <?php foreach ($genderList as $gender): ?>
            <option value="<?= $gender['genderID'] ?>"
              <?= ($person['PersonGender'] == $gender['genderID']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($gender['genderName']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="city">City:</label>
        <select id="city" name="city" required>
          <?php foreach ($cityList as $city): ?>
            <option value="<?= $city['cityID'] ?>"
              <?= ($person['PersonCity'] == $city['cityID']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($city['cityName']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Language:</label>
        <div class="radio-group">
          <?php foreach ($languageList as $language): ?>
            <label class="radio-label">
              <input type="radio" name="language" value="<?= $language['languageID'] ?>"
                <?= (strtolower($person['PersonLanguage']) == strtolower($language['languageName'])) ? 'checked' : '' ?> required>
              <?= htmlspecialchars($language['languageName']) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-group">
        <label>Hobbies:</label>
        <div class="checkbox-group">
          <?php foreach ($hobbyList as $hobby): ?>
            <label class="checkbox-label">
              <input type="checkbox" name="hobbies[]" value="<?= $hobby['hobbyID'] ?>"
                <?= in_array($hobby['hobbyID'], $currentHobbies) ? 'checked' : '' ?>>
              <?= htmlspecialchars($hobby['hobbyName']) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-group">
        <button type="submit" class="update-button">Update</button>
        <button type="button" class="cancel-button" onclick="window.location.href='students.php'">Cancel</button>
      </div>
    </form>
  </div>
</body>

</html>