<?php

require_once 'db.php';




/**
 * Fetches records from a specified table with ordered results
 * 
 * @param mysqli $conn Database connection object
 * @param string $table Name of the table to query
 * @param string $idField Name of the ID field
 * @param string $nameField Name of the name field
 * @return array List of records with ID and name fields
 */
function fetchFromTable($conn, $table, $idField, $nameField)
{
    $list = [];
    if ($stmt = $conn->prepare("SELECT $idField, $nameField FROM $table ORDER BY $nameField ASC")) {
        $stmt->execute();
        $result = $stmt->get_result();
        $list = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
    return $list;
}

/**
 * Retrieves all persons from the database based on a given query
 * 
 * @param mysqli $conn Database connection object
 * @param string $query SQL query to execute
 * @return array List of persons matching the query
 */
function getAllPersons($conn, $query)
{
    $personsForm = [];
    if ($stmt = $conn->prepare($query)) {
        $stmt->execute();
        $result = $stmt->get_result();
        $personsForm = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
    return $personsForm;
}

/**
 * Retrieves a specific person by their ID
 * 
 * @param mysqli $conn Database connection object
 * @param int $id Person's ID
 * @param string $query Base SQL query to execute
 * @return array|null Person data or null if not found
 */
function getPersonById($conn, $id, $query)
{
    // Extract the base query without LIMIT and OFFSET
    $baseQuery = preg_replace('/\s+LIMIT\s+\d+(?:\s*OFFSET\s*\d+)?$/i', '', $query);

    // Find the position of GROUP BY
    $groupByPos = stripos($baseQuery, 'GROUP BY');

    if ($groupByPos !== false) {
        // Insert WHERE condition before GROUP BY
        $beforeGroupBy = substr($baseQuery, 0, $groupByPos);
        $afterGroupBy = substr($baseQuery, $groupByPos);
        $query = $beforeGroupBy . " WHERE p.PersonID = ? " . $afterGroupBy;
    } else {
        // If no GROUP BY, just add WHERE clause at the end
        $query = $baseQuery . " WHERE p.PersonID = ?";
    }

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row;
}

/**
 * Inserts a new person record into the database, including their hobbies.
 * 
 * @param mysqli $conn Database connection object
 * @param array $data Associative array containing person data:
 *                    - name: string
 *                    - surname: string
 *                    - about: string
 *                    - gender: string
 *                    - city: string
 *                    - language: string
 *                    - hobbies: array List of hobby IDs
 * @return array Associative array with keys:
 *               - success: boolean
 *               - id: int|null ID of the inserted person if successful
 *               - error: string|null Error message if failed
 */
function insertPersonData($conn, $data)
{
    try {
        $conn->begin_transaction();

        // First insert the person without hobbies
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

        if (!$stmt) {
            throw new Exception("Preparation failed: " . $conn->error);
        }

        $stmt->bind_param(
            "ssssss",
            $data['name'],
            $data['surname'],
            $data['about'],
            $data['gender'],
            $data['city'],
            $data['language']
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $personId = $conn->insert_id;
        $stmt->close();

        // Insert hobbies into junction table
        if (!empty($data['hobbies'])) {
            foreach ($data['hobbies'] as $hobbyId) {
                $hobbyStmt = $conn->prepare("
                    INSERT INTO personHobbyID (PersonID, HobbyID) 
                    VALUES (?, ?)
                ");

                if (!$hobbyStmt) {
                    throw new Exception("Hobby insert preparation failed: " . $conn->error);
                }

                $hobbyStmt->bind_param("ii", $personId, $hobbyId);

                if (!$hobbyStmt->execute()) {
                    throw new Exception($hobbyStmt->error);
                }

                $hobbyStmt->close();
            }
        }

        $conn->commit();
        return ['success' => true, 'id' => $personId];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Validates form data for person registration
 * 
 * @param array $data Form data to validate
 * @param array $genderList List of valid genders
 * @param array $cityList List of valid cities
 * @param array $hobbyList List of valid hobbies
 * @param array $languageList List of valid languages
 * @return array List of validation errors (empty if validation passed)
 */
function validateForm($data, $genderList, $cityList, $hobbyList, $languageList)
{
    $errors = [];

    if ($data['name'] === '') $errors['name'] = "Name is required";
    if ($data['surname'] === '') $errors['surname'] = "Surname is required";
    if ($data['about'] === '') $errors['about'] = "About me section cannot be empty";
    if (empty($data['gender']) || !in_array($data['gender'], array_column($genderList, 'genderID')))
        $errors['gender'] = "Please select a valid gender";
    if (empty($data['city']) || !in_array($data['city'], array_column($cityList, 'cityID')))
        $errors['city'] = "City is required";
    if (empty($data['hobbies']) || array_diff($data['hobbies'], array_column($hobbyList, 'hobbyID')))
        $errors['hobbies'] = "Please select hobbies";
    if (empty($data['language']) || !in_array($data['language'], array_column($languageList, 'languageID')))
        $errors['language'] = "Please select a valid language";

    return $errors;
}

/**
 * Processes form submission for person data
 * 
 * @param mysqli $conn Database connection object
 * @param array $data Form data
 * @param array $genderList Valid gender options
 * @param array $cityList Valid city options
 * @param array $hobbyList Valid hobby options
 * @param array $languageList Valid language options
 * @param string $personsFormQuery Query for retrieving person data
 * @return array Associative array with keys:
 *               - success: boolean
 *               - data: array|null Processed data or null
 *               - errors: array List of validation errors
 */
function processForm($conn, $data, $genderList, $cityList, $hobbyList, $languageList, $personsFormQuery)
{
    $errors = validateForm($data, $genderList, $cityList, $hobbyList, $languageList);

    if (empty($errors)) {
        $result = insertPersonData($conn, $data);
        if ($result['success']) {
            return [
                'success' => true,
                'data' => getPersonById($conn, $result['id'], $personsFormQuery),
                'errors' => []
            ];
        } else {
            return [
                'success' => false,
                'data' => null,
                'errors' => ['db' => $result['error']]
            ];
        }
    }

    return [
        'success' => false,
        'data' => $data,
        'errors' => $errors
    ];
}

/**
 * Validates user login credentials
 * 
 * @param mysqli $conn Database connection object
 * @param string $email User's email address
 * @param string $password User's password
 * @return array Associative array with keys:
 *               - success: boolean
 *               - message: string Status message
 *               - class: string CSS class for UI feedback
 */
function validateLogin($conn, $email, $password)
{
    $stmt = $conn->prepare("SELECT password FROM userdata WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $db_password = '';
        $stmt->bind_result($db_password);
        $stmt->fetch();

        if (!empty($db_password) && password_verify($password, $db_password)) {
            $stmt->close();
            return ['success' => true, 'message' => 'Login successful', 'class' => '#28a745'];
        } else {
            $stmt->close();
            return ['success' => false, 'message' => 'Incorrect password', 'class' => '#dc3545'];
        }
    } else {
        $stmt->close();
        return ['success' => false, 'message' => 'User not found', 'class' => '#dc3545'];
    }
}

/**
 * Registers a new user in the system
 * 
 * @param mysqli $conn Database connection object
 * @param string $email User's email address
 * @param string $password User's password
 * @return array Associative array with keys:
 *               - success: boolean
 *               - message: string Status message
 *               - class: string CSS class for UI feedback
 */
function registerUser($conn, $email, $password)
{
    // Check if email exists
    $checkEmailStmt = $conn->prepare("SELECT email FROM userdata WHERE email = ?");
    $checkEmailStmt->bind_param("s", $email);
    $checkEmailStmt->execute();
    $checkEmailStmt->store_result();

    if ($checkEmailStmt->num_rows > 0) {
        $checkEmailStmt->close();
        return ['success' => false, 'message' => 'Email address already exists', 'class' => '#FFFF00'];
    }

    $stmt = $conn->prepare("INSERT INTO userdata (email, password) VALUES (?, ?)");
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt->bind_param("ss", $email, $hashedPassword);

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'message' => 'Account created successfully', 'class' => '#28a745'];
    } else {
        $error = $stmt->error;
        $stmt->close();
        return ['success' => false, 'message' => "Error: $error", 'class' => '#dc3545'];
    }
}

/**
 * Validates email format
 * 
 * @param string $email Email address to validate
 * @return string Empty string if valid, error message if invalid
 */
// Validation Functions
function validateEmail($email)
{
    if ($email === '') {
        return "Email is required";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Invalid email format";
    }
    return "";
}

/**
 * Validates password strength and optional confirmation match
 * 
 * @param string $password Password to validate
 * @param string|null $confirmPassword Confirmation password (optional)
 * @return array List of validation error messages
 */
function validatePassword($password, $confirmPassword = null)
{
    $errors = [];

    if ($password === '') {
        $errors[] = "Password is required";
        return $errors;
    }

    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }

    if ($confirmPassword !== null && $password !== $confirmPassword) {
        $errors[] = "Passwords do not match";
    }

    return $errors;
}

/**
 * Validates login form input
 * 
 * @param string $email User's email
 * @param string $password User's password
 * @return array Associative array of validation errors
 */
function validateLoginForm($email, $password)
{
    $errors = [];

    $emailError = validateEmail($email);
    if ($emailError) {
        $errors['email'] = $emailError;
    }

    if ($password === '') {
        $errors['password'] = "Password is required";
    }

    return $errors;
}

/**
 * Validates registration form input
 * 
 * @param string $email User's email
 * @param string $password User's password
 * @param string $confirmPassword Password confirmation
 * @return array Associative array of validation errors
 */
function validateRegistrationForm($email, $password, $confirmPassword)
{
    $errors = [];

    $emailError = validateEmail($email);
    if ($emailError) {
        $errors['email'] = $emailError;
    }

    $passwordErrors = validatePassword($password, $confirmPassword);
    if (!empty($passwordErrors)) {
        $errors['password'] = $passwordErrors[0]; // Show first error
    }

    if ($confirmPassword === '') {
        $errors['confirmPassword'] = "Password confirmation is required";
    }

    return $errors;
}

/**
 * Checks if user is logged in, redirects to login page if not
 * 
 * @return void
 */
function checkLogin()
{
    if (!isset($_SESSION['email'])) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Sanitizes input data
 * 
 * @param string $data Input data to sanitize
 * @return string Sanitized data
 */
function test_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Safely retrieves POST value with optional default
 * 
 * @param string $key POST parameter key
 * @param mixed $default Default value if key doesn't exist
 * @return mixed Sanitized POST value or default
 */
function getPostValue($key, $default = '')
{
    return isset($_POST[$key]) ? test_input($_POST[$key]) : $default;
}

/**
 * Safely retrieves array of POST values
 * 
 * @param string $key POST parameter key
 * @return array Sanitized array of POST values
 */
function getPostArray($key)
{
    return isset($_POST[$key]) ? array_map('test_input', $_POST[$key]) : [];
}

/**
 * Deletes a person record from the database by ID
 * 
 * @param mysqli $conn Database connection object
 * @param int $id ID of the person to delete
 * @return array Associative array with keys:
 *               - success: boolean
 *               - message: string Status message
 */
function deletePersonById($conn, $id)
{
    $stmt = $conn->prepare("DELETE FROM persons WHERE PersonID = ?");
    if (!$stmt) {
        return ['success' => false, 'message' => "Preparation failed: " . $conn->error];
    }

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'message' => 'Record deleted successfully'];
    } else {
        $error = $stmt->error;
        $stmt->close();
        return ['success' => false, 'message' => "Error: $error"];
    }
}

/**
 * Updates an existing person record in the database
 * 
 * @param mysqli $conn Database connection object
 * @param int $personId ID of the person to update
 * @param array $data Associative array containing person data:
 *                    - name: string
 *                    - surname: string
 *                    - about: string
 *                    - gender: string
 *                    - city: string
 *                    - language: string
 *                    - hobbies: array
 * @return array Associative array with keys:
 *               - success: boolean
 *               - error: string|null Error message if failed
 */
function updatePersonData($conn, $personId, $data)
{
    try {
        $conn->begin_transaction();

        // Update person details
        $stmt = $conn->prepare("
            UPDATE persons 
            SET PersonName = ?, 
                PersonSurname = ?, 
                PersonAbout = ?, 
                PersonGender = ?, 
                PersonCity = ?, 
                PersonLanguage = ?
            WHERE PersonID = ?
        ");

        if (!$stmt) {
            throw new Exception("Preparation failed: " . $conn->error);
        }

        $stmt->bind_param(
            "ssssssi",
            $data['name'],
            $data['surname'],
            $data['about'],
            $data['gender'],
            $data['city'],
            $data['language'],
            $personId
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }
        $stmt->close();

        // Delete existing hobby relationships
        $deleteStmt = $conn->prepare("DELETE FROM personHobbyID WHERE PersonID = ?");
        if (!$deleteStmt) {
            throw new Exception("Delete hobbies preparation failed: " . $conn->error);
        }

        $deleteStmt->bind_param("i", $personId);
        if (!$deleteStmt->execute()) {
            throw new Exception($deleteStmt->error);
        }
        $deleteStmt->close();

        // Insert new hobby relationships
        if (!empty($data['hobbies'])) {  // Check if hobbies array exists and is not empty
            foreach ($data['hobbies'] as $hobbyId) {
                $hobbyStmt = $conn->prepare("INSERT INTO personHobbyID (PersonID, HobbyID) VALUES (?, ?)");
                if (!$hobbyStmt) {
                    throw new Exception("Hobby insert preparation failed: " . $conn->error);
                }

                $hobbyStmt->bind_param("ii", $personId, $hobbyId);

                if (!$hobbyStmt->execute()) {
                    throw new Exception($hobbyStmt->error);
                }

                $hobbyStmt->close();
            }
        }

        $conn->commit();
        return ['success' => true];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
