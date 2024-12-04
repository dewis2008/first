<?php
session_start();
require_once "data.php";
require_once "functions.php";
checkLogin();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize form data and results
$formResult = ['success' => false, 'data' => [], 'errors' => []];
$formSubmitted = false;
$row = null;

// Check for success message in session
if (isset($_SESSION['form_success']) && isset($_SESSION['form_data'])) {
    $formSubmitted = true;
    $row = $_SESSION['form_data'];
    // Clear the session data after displaying
    unset($_SESSION['form_success']);
    unset($_SESSION['form_data']);
}

// Initialize form data
$name = getPostValue('name');
$surname = getPostValue('surname');
$about = getPostValue('about');
$gender = getPostValue('gender');
$city = getPostValue('city');
$hobbies = getPostArray('hobbies');
$languages = getPostValue('language');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $formData = [
        'name' => $name,
        'surname' => $surname,
        'about' => $about,
        'gender' => $gender,
        'city' => $city,
        'hobbies' => $hobbies,
        'language' => $languages
    ];

    $formResult = processForm($conn, $formData, $genderList, $cityList, $hobbyList, $languageList, $personsFormQuery);

    if ($formResult['success']) {
        $_SESSION['form_success'] = true;
        $_SESSION['form_data'] = $formResult['data'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

$errors = $formResult['errors'];
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles/styles.css">
    <link rel="stylesheet" href="styles/dashboard.css">
    <title>FORMA</title>
</head>

<body>

    <nav class="navbar">
        <a class="navbar-brand" href="index.php">Home</a>
        <a class="navbar-brand" href="students.php">Students</a>
        <form>
            <a href="./logout.php" class="logout-button">Logout</a>
        </form>
    </nav>

    <?php if ($formSubmitted && $row): ?>
        <div class="container output-container">
            <h2>Submitted Information</h2>
            <p><strong>Name:</strong> <?= htmlspecialchars($row['PersonName']) ?></p>
            <p><strong>Surname:</strong> <?= htmlspecialchars($row['PersonSurname']) ?></p>
            <p><strong>About Me:</strong> <br> <span class="preserve-whitespace"><?= htmlspecialchars($row['PersonAbout']) ?></span></p>
            <p><strong>Gender:</strong> <?= htmlspecialchars($row['PersonGender']) ?></p>
            <p><strong>City:</strong> <?= htmlspecialchars($row['PersonCity']) ?></p>
            <p><strong>Hobbies:</strong> <?= htmlspecialchars($row['PersonHobbies']) ?></p>
            <p><strong>Languages:</strong> <?= htmlspecialchars($row['PersonLanguage']) ?></p>
            <div class="form-group">
                <button class="update-button" onclick="window.location.href='<?= $_SERVER['PHP_SELF'] ?>'">Submit Another Form</button>
            </div>
        </div>
    <?php else: ?>
        <div class="container">
            <h2>Personal Information</h2>
            <form method="POST" action="<?= $_SERVER['PHP_SELF'] ?>">
                <div class="form-group">
                    <label for="name">Name:</label>
                    <input type="text" id="name" name="name" value="<?= $name; ?>">
                    <span class="error"><?= isset($errors['name']) ? $errors['name'] : ''; ?></span>
                </div>

                <div class="form-group">
                    <label for="surname">Surname:</label>
                    <input type="text" id="surname" name="surname" value="<?= $surname; ?>">
                    <span class="error"><?= isset($errors['surname']) ? $errors['surname'] : ''; ?></span>
                </div>

                <div class="form-group">
                    <label for="about">About Me:</label>
                    <textarea id="about" name="about"><?= $about; ?></textarea>
                    <span class="error"><?= isset($errors['about']) ? $errors['about'] : ''; ?></span>
                </div>

                <div class="form-group">
                    <label for="gender">Gender:</label>
                    <select id="gender" name="gender">
                        <option value="">Select</option>
                        <?php foreach ($genderList as $genderOption): ?>
                            <option value="<?= $genderOption['genderID'] ?>"
                                <?= (isset($_POST['gender']) && $_POST['gender'] == $genderOption['genderID']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($genderOption['genderName']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="error"><?= isset($errors['gender']) ? $errors['gender'] : ''; ?></span>
                </div>

                <div class="form-group">
                    <label for="city">City:</label>
                    <select name="city">
                        <option value="">Select City</option>
                        <?php
                        foreach ($cityList as $cityOne) {
                            $selected = ($city == $cityOne['cityID']) ? 'selected' : '';
                            echo "<option value='$cityOne[cityID]' $selected>$cityOne[cityName]</option>";
                        }
                        ?>
                    </select>
                    <span class="error"><?= isset($errors['city']) ? $errors['city'] : ''; ?></span>
                </div>

                <div class="form-group">
                    <label>Hobbies:</label><br>
                    <?php foreach ($hobbyList as $hobby): ?>
                        <label>
                            <input type="checkbox"
                                name="hobbies[]"
                                value="<?= $hobby['hobbyID'] ?>"
                                <?= (isset($_POST['hobbies']) && in_array($hobby['hobbyID'], $_POST['hobbies'])) ? 'checked' : ''; ?>>
                            <?= htmlspecialchars($hobby['hobbyName']) ?>
                        </label><br>
                    <?php endforeach; ?>
                    <span class="error"><?= isset($errors['hobbies']) ? $errors['hobbies'] : ''; ?></span>
                </div>

                <div class="form-group">
                    <label>Language:</label><br>
                    <?php foreach ($languageList as $language): ?>
                        <label>
                            <input type="radio"
                                name="language"
                                value="<?= $language['languageID'] ?>"
                                <?= (isset($_POST['language']) && $_POST['language'] == $language['languageID']) ? 'checked' : ''; ?>>
                            <?= htmlspecialchars($language['languageName']) ?>
                        </label><br>
                    <?php endforeach; ?>
                    <span class="error"><?= isset($errors['language']) ? $errors['language'] : ''; ?></span>
                </div>

                <div class="form-group">
                    <button class="update-button" type="submit">Submit</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</body>

</html>