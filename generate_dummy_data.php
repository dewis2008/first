<?php
require_once 'db.php';
require_once 'functions.php';

// Sample data arrays
$firstNames = ['John', 'Jane', 'Michael', 'Emma', 'William', 'Olivia', 'James', 'Sophia', 'Robert', 'Ava'];
$lastNames = ['Smith', 'Johnson', 'Williams', 'Brown', 'Jones', 'Garcia', 'Miller', 'Davis', 'Rodriguez', 'Martinez'];
$genders = ['1', '2']; // Assuming 1 = Male, 2 = Female in your database
$cities = ['1', '2', '3', '4']; // Your city IDs
$languages = ['1', '2', '3']; // Your language IDs
$hobbies = ['1', '2', '3', '4', '5']; // Your hobby IDs

// Function to generate random about text
function generateAboutText()
{
  $sentences = [
    "Passionate about learning new things.",
    "Enjoys outdoor activities and sports.",
    "Love reading books and traveling.",
    "Interested in technology and innovation.",
    "Dedicated student with creative mindset.",
    "Always eager to take on new challenges.",
    "Enthusiastic about personal development.",
  ];
  return $sentences[array_rand($sentences)] . " " . $sentences[array_rand($sentences)];
}

// Function to get random hobbies
function getRandomHobbies()
{
  global $hobbies;
  $numHobbies = rand(1, 3);
  $selectedHobbies = array_rand($hobbies, $numHobbies);
  if (!is_array($selectedHobbies)) {
    $selectedHobbies = [$selectedHobbies];
  }
  return array_map(function ($index) use ($hobbies) {
    return $hobbies[$index];
  }, $selectedHobbies);
}

// Generate and insert 20 dummy records
for ($i = 0; $i < 20; $i++) {
  try {
    $conn->begin_transaction();

    // First insert the person
    $stmt = $conn->prepare("
      INSERT INTO persons (
        PersonName, 
        PersonSurname, 
        PersonAbout, 
        PersonGender, 
        PersonCity, 
        PersonLanguage
      ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    $name = $firstNames[array_rand($firstNames)];
    $surname = $lastNames[array_rand($lastNames)];
    $about = generateAboutText();
    $gender = $genders[array_rand($genders)];
    $city = $cities[array_rand($cities)];
    $language = $languages[array_rand($languages)];

    $stmt->bind_param(
      "ssssss",
      $name,
      $surname,
      $about,
      $gender,
      $city,
      $language
    );

    $stmt->execute();
    $personId = $conn->insert_id;
    $stmt->close();

    // Insert hobbies into junction table
    $selectedHobbies = getRandomHobbies();
    foreach ($selectedHobbies as $hobbyId) {
      $hobbyStmt = $conn->prepare("
        INSERT INTO personHobbyID (PersonID, HobbyID) 
        VALUES (?, ?)
      ");
      $hobbyStmt->bind_param("ii", $personId, $hobbyId);
      $hobbyStmt->execute();
      $hobbyStmt->close();
    }

    $conn->commit();
    echo "Created record #$personId: $name $surname<br>";
  } catch (Exception $e) {
    $conn->rollback();
    echo "Error creating record: " . $e->getMessage() . "<br>";
  }
}

echo "<br>Done generating dummy data!";
