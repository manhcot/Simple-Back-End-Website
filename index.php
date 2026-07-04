<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Friend System - Assignment Home Page</title>
	<link rel="stylesheet" href="style.css">

<body>
    <h1>My Friend System</h1>
    <h2>Assignment Home Page</h2>
    
    <?php
    session_start();
    // Database connection details
    $servername = "feenix-mariadb.swin.edu.au";
    $username = "s104795410"; 
    $password = "200126"; 
    $dbname = "s104795410_db"; 
    
    // Create connection
    $conn = new mysqli($servername, $username, $password);

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Create database if it doesn't exist
    $sql = "CREATE DATABASE IF NOT EXISTS $dbname";
    $message = "";
    if ($conn->query($sql) === TRUE) {
        // Select the database
        $conn->select_db($dbname);

        // Create friends table
        $sql_friends = "CREATE TABLE IF NOT EXISTS friends (
            friend_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            friend_email VARCHAR(40) NOT NULL,
            password VARCHAR(15) NOT NULL,
            profile_name VARCHAR(35) NOT NULL,
            date_started DATE NOT NULL,
            num_of_friends INT UNSIGNED
        )";

        // Create myfriends table
        $sql_myfriends = "CREATE TABLE IF NOT EXISTS myfriends (
            friend_id1 INT NOT NULL,
            friend_id2 INT NOT NULL
        )";

        $sql_friends_query = $conn->query($sql_friends);
        $sql_myfriends_query = $conn->query($sql_myfriends);
    }

    // Populate 'friends' if empty
    $result = $conn->query("SELECT COUNT(*) AS count FROM friends");
    $row = $result ? $result->fetch_assoc() : ['count' => 0];

    if ($row['count'] == 0) {
        $friends_data = [
            ['alice@example.com', 'pass123', 'Alice Johnson', '2020-01-10', 5],
            ['bob@example.com', 'secret', 'Bob Smith', '2021-02-15', 3],
            ['carol@example.com', 'mypwd', 'Carol White', '2021-03-20', 7],
            ['david@example.com', 'dave007', 'David Lee', '2022-04-18', 2],
            ['ella@example.com', 'ella999', 'Ella Brown', '2022-05-25', 9],
            ['frank@example.com', 'frankie', 'Frank Green', '2023-06-12', 4],
            ['grace@example.com', 'gracepw', 'Grace Hall', '2023-07-07', 6],
            ['henry@example.com', 'hen123', 'Henry Scott', '2023-08-01', 1],
            ['irene@example.com', 'irene77', 'Irene King', '2024-01-01', 8],
            ['jack@example.com', 'jackie', 'Jack Wilson', '2024-02-10', 10]
        ];

        $stmt = $conn->prepare("INSERT INTO friends (friend_email, password, profile_name, date_started, num_of_friends) VALUES (?, ?, ?, ?, ?)");
        foreach ($friends_data as $f) {
            $stmt->bind_param("ssssi", $f[0], $f[1], $f[2], $f[3], $f[4]);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Populate 'myfriends' if empty
    $result = $conn->query("SELECT COUNT(*) AS count FROM myfriends");
    $row = $result ? $result->fetch_assoc() : ['count' => 0];

    if ($row['count'] == 0) {
        for ($i = 1; $i <= 10; $i++) {
            for ($j = 1; $j <= 2; $j++) {
                $fid2 = ($i + $j) % 10 + 1;
                if ($fid2 != $i) {
                    $conn->query("INSERT INTO myfriends (friend_id1, friend_id2) VALUES ($i, $fid2)");
                }
            }
        }
    }

    if ($sql_friends_query && $sql_myfriends_query) {
        $message = "Tables successfully created and populated.";
    } else {
        $message = "Error creating tables or inserting data.";
    }

    // Close connection
    $conn->close();
    ?>
    
    <!-- Student Information -->
    <p><strong>Name:</strong> Van Manh Phan</p>
    <p><strong>Student ID:</strong> 104795410</p>
    <p><strong>Email:</strong> 104795410@swin.edu.au</p>
    
    <!-- Declaration Statement -->
    <p>I declare that this assignment is my individual work. I have not worked collaboratively, 
    nor have I copied from any other student's work or from any other source.</p>
    
    <!-- Database Creation Message -->
    <p><?php echo $message; ?></p>
    
    <!-- Navigation Links -->
    <p>
        <a href="<?php echo isset($_SESSION['logged_in']) ? 'friendadd.php' : 'signup.php'; ?>">Sign-Up</a>
        <a href="<?php echo isset($_SESSION['logged_in']) ? 'friendadd.php' : 'login.php'; ?>">Log-In</a>
        <a href="about.php">About</a>
    </p>
</body>
</html>
