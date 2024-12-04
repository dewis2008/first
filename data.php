<?php
require_once "db.php";
require_once "functions.php";

// Fetch data from tables using functions
$cityList = fetchFromTable($conn, 'city', 'cityID', 'cityName');
$hobbyList = fetchFromTable($conn, 'hobby', 'hobbyID', 'hobbyName');
$languageList = fetchFromTable($conn, 'language', 'languageID', 'languageName');
$genderList = fetchFromTable($conn, 'gender', 'genderID', 'genderName');

// Pagination settings
$records_per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Get total number of records
$total_records_query = "SELECT COUNT(*) as count FROM persons";
$result = mysqli_query($conn, $total_records_query);
$total_records = mysqli_fetch_assoc($result)['count'];
$total_pages = ceil($total_records / $records_per_page);

// Query for fetching person details with joins
$personsFormQuery = "
SELECT 
    p.PersonID,
    p.PersonName,
    p.PersonSurname,
    p.PersonAbout,
    g.genderName AS PersonGender,
    c.cityName AS PersonCity,
    l.languageName AS PersonLanguage,
    GROUP_CONCAT(h.hobbyName SEPARATOR ', ') AS PersonHobbies
FROM persons p
JOIN gender g ON p.PersonGender = g.genderID
JOIN city c ON p.PersonCity = c.cityID
JOIN language l ON p.PersonLanguage = l.languageID
LEFT JOIN personHobbyID ph ON p.PersonID = ph.PersonID
LEFT JOIN hobby h ON ph.HobbyID = h.hobbyID
GROUP BY p.PersonID, p.PersonName, p.PersonSurname, p.PersonAbout, 
         g.genderName, c.cityName, l.languageName
LIMIT $records_per_page OFFSET $offset
";

$personsForm = getAllPersons($conn, $personsFormQuery);
