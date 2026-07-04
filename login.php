<?php
session_start();

// --- Database connection ---
$servername = "abc.com";
$username = "abc"; 
$password = "abc"; 
$dbname = "abc_db"; 

$conn = mysqli_connect($servername, $username, $password, $dbname);
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// --- Initialize variables ---
$email = "";
$errors = [];

// --- Handle form submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    // --- Validation ---
    if (empty($email) || empty($password)) {
        $errors['fields'] = "Please enter both email and password.";
    } else {
        // Check if email exists
        $query = "SELECT friend_email, password, profile_name FROM friends WHERE friend_email = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            // Verify password
            if (($password == $row['password'])) {
                // Valid login
                $_SESSION['email'] = $row['friend_email'];
                $_SESSION['profile'] = $row['profile_name'];
                $_SESSION['logged_in'] = true;

                // Redirect to friendlist.php
                header("Location: friendlist.php");
                exit;
            } else {
                $errors['login'] = "Incorrect password.";
            }
        } else {
            $errors['login'] = "Email not found.";
        }

        mysqli_stmt_close($stmt);
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html>
<head>

    <title>My Friend System Log in Page</title>
	<link rel="stylesheet" href="style.css">

</head>
<body>
    <h2>My Friend System Log in Page</h2>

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

        <label>Password:</label><br>
        <input type="password" name="password"><br><br>

        <input type="submit" value="Log In">
    </form>

    <p><a href="index.php">Return to Home</a></p>
</body>
</html>
