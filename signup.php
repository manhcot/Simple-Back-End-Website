<?php
session_start();

// --- Database connection ---
$servername = "feenix-mariadb.swin.edu.au";
$username = "s104795410"; 
$password = "200126"; 
$dbname = "s104795410_db"; 


$conn = mysqli_connect($servername, $username, $password, $dbname);
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

//Initialize variables 
$email = $profile = "";
$errors = [];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $profile = trim($_POST["profile"]);
    $password = $_POST["password"];
    $confirm = $_POST["confirm"];

    // Email Validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid or empty email address.";
    } else {
        // check if email already exists
        $checkQuery = "SELECT * FROM friends WHERE friend_email = ?";
        $stmt = mysqli_prepare($conn, $checkQuery);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($result) > 0) {
            $errors['email'] = "Email already exists.";
        }
        mysqli_stmt_close($stmt);
    }

    // 2. Profile name
    if (empty($profile) || !preg_match("/^[A-Za-z]+$/", $profile)) {
        $errors['profile'] = "Profile name must contain only letters and not be blank.";
    }

    // 3. Passwords
    if (empty($password) || empty($confirm)) {
        $errors['password'] = "Password fields cannot be empty.";
    } elseif (!preg_match("/^[A-Za-z0-9]+$/", $password)) {
        $errors['password'] = "Password must contain only letters and numbers.";
    } elseif ($password !== $confirm) {
        $errors['password'] = "Passwords do not match.";
    }

    //If valid input
    if (empty($errors)) {
        $date = date('Y-m-d');

        $insertQuery = "INSERT INTO friends (friend_email, password, profile_name, date_started, num_of_friends)
                        VALUES (?, ?, ?, ?, 0)";
        $stmt = mysqli_prepare($conn, $insertQuery);
		//bind variable type into place holder of the prepared $stmt sql query
		//define type string for the 4 variable including friend_email, password, profiled name and date_started
        mysqli_stmt_bind_param($stmt, "ssss", $email, $password, $profile, $date);

        if (mysqli_stmt_execute($stmt)) {
            // Set session variables
            $_SESSION['email'] = $email;
            $_SESSION['profile'] = $profile;
            $_SESSION['logged_in'] = true;

            // Redirect to friendadd.php
            header("Location: friendadd.php");
            exit;
        } else {
            $errors['database'] = "Database insert failed: " . mysqli_error($conn);
        }

        mysqli_stmt_close($stmt);
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Friend System Registration Page</title>
	<link rel="stylesheet" href="style.css">

</head>
<body>
    <h2>My Friend System Registration Page</h2>

    <?php
    if (!empty($errors)) {
        echo "<p><b>Errors:</b></p><ul>";
        foreach ($errors as $error) {
            echo "<li>" . htmlspecialchars($error) . "</li>";
        }
        echo "</ul>";
    }
    ?>

    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
        <label>Email Address:</label><br>
        <input type="text" name="email" value="<?php echo htmlspecialchars($email); ?>"><br><br>

        <label>Profile Name:</label><br>
        <input type="text" name="profile" value="<?php echo htmlspecialchars($profile); ?>"><br><br>

        <label>Password:</label><br>
        <input type="password" name="password"><br><br>

        <label>Confirm Password:</label><br>
        <input type="password" name="confirm"><br><br>

        <input type="submit" value="Register">
    </form>

    <p><a href="index.php">Return to Home</a></p>
</body>
</html>
