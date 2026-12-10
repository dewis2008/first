# Student Records

A PHP and MySQL app for managing student records. Create an account and sign in to add students, browse the paginated list, and edit or delete records. Each record includes a name, a short bio, a gender, a city, a language, and hobbies.

## Run locally

1. Install PHP with `mysqli` and `mysqlnd`, and start a MySQL server.
2. Create an empty database. Select it in your MySQL client, then run the [database setup SQL](#database-setup).
3. Set `$servername`, `$username`, `$password`, and `$dbname` in [db.php](db.php) to match your local database.
4. From the project directory, start the PHP development server.

   ```sh
   php -S 127.0.0.1:8000
   ```

5. Open [the registration page](http://127.0.0.1:8000/register.php), create an account, and sign in. Use [the student form](http://127.0.0.1:8000/index.php) to add a record and [the student list](http://127.0.0.1:8000/students.php) to view, edit, or delete it.

To add 20 sample student records, run `php generate_dummy_data.php` after setting up the database. Each run adds a new batch.

## Database setup

The app expects the tables and lookup data below. The sample lookup IDs also match the IDs used by the dummy data script.

```sql
CREATE TABLE city (
    cityID INT PRIMARY KEY,
    cityName VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE gender (
    genderID INT PRIMARY KEY,
    genderName VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE language (
    languageID INT PRIMARY KEY,
    languageName VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE hobby (
    hobbyID INT PRIMARY KEY,
    hobbyName VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE userdata (
    email VARCHAR(254) PRIMARY KEY,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE persons (
    PersonID INT AUTO_INCREMENT PRIMARY KEY,
    PersonName VARCHAR(255) NOT NULL,
    PersonSurname VARCHAR(255) NOT NULL,
    PersonAbout TEXT NOT NULL,
    PersonGender INT NOT NULL,
    PersonCity INT NOT NULL,
    PersonLanguage INT NOT NULL,
    FOREIGN KEY (PersonGender) REFERENCES gender (genderID),
    FOREIGN KEY (PersonCity) REFERENCES city (cityID),
    FOREIGN KEY (PersonLanguage) REFERENCES language (languageID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE personHobbyID (
    PersonID INT NOT NULL,
    HobbyID INT NOT NULL,
    PRIMARY KEY (PersonID, HobbyID),
    FOREIGN KEY (PersonID) REFERENCES persons (PersonID) ON DELETE CASCADE,
    FOREIGN KEY (HobbyID) REFERENCES hobby (hobbyID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO city (cityID, cityName) VALUES
    (1, 'Vilnius'), (2, 'Kaunas'), (3, 'Klaipėda'), (4, 'Šiauliai');
INSERT INTO gender (genderID, genderName) VALUES (1, 'Male'), (2, 'Female');
INSERT INTO language (languageID, languageName) VALUES
    (1, 'Lithuanian'), (2, 'English'), (3, 'German');
INSERT INTO hobby (hobbyID, hobbyName) VALUES
    (1, 'Reading'), (2, 'Sports'), (3, 'Music'), (4, 'Travel'), (5, 'Photography');
```
