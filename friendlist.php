<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// Database connection
$servername = "feenix-mariadb.swin.edu.au";
$username = "s104795410";
$password = "200126";
$dbname = "s104795410_db";

$conn = mysqli_connect($servername, $username, $password, $dbname);
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$currentEmail = $_SESSION['email'];
$currentProfile = $_SESSION['profile'];

// Get current user ID from friends table
$sqlGetUserId = "SELECT friend_id FROM friends WHERE friend_email = ?";
$stmt = mysqli_prepare($conn, $sqlGetUserId);
mysqli_stmt_bind_param($stmt, "s", $currentEmail);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$userRow = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$userRow) {
    die("User not found.");
}

$currentUserId = (int)$userRow['friend_id'];

// Fetch all friends of the current user
$friendIds = [];
$sql = "SELECT friend_id1, friend_id2 FROM myfriends WHERE friend_id1 = ? OR friend_id2 = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $currentUserId, $currentUserId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    if ($row['friend_id1'] != $currentUserId) {
        $friendIds[] = $row['friend_id1'];
    }
    if ($row['friend_id2'] != $currentUserId) {
        $friendIds[] = $row['friend_id2'];
    }
}
mysqli_stmt_close($stmt);
// Count total friends
$totalFriends = count($friendIds);


// Function to count mutual friends between two users
function countMutualFriends($conn, $userId, $otherUserId) {
    $sql = "
        SELECT COUNT(*) AS mutualCount FROM (
            SELECT CASE
                WHEN friend_id1 = ? THEN friend_id2
                ELSE friend_id1
            END AS friend
            FROM myfriends
            WHERE friend_id1 = ? OR friend_id2 = ?
        ) AS userFriends
        INNER JOIN (
            SELECT CASE
                WHEN friend_id1 = ? THEN friend_id2
                ELSE friend_id1
            END AS friend
            FROM myfriends
            WHERE friend_id1 = ? OR friend_id2 = ?
        ) AS otherFriends ON userFriends.friend = otherFriends.friend
    ";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return 0;

    mysqli_stmt_bind_param($stmt, "iiiiii", $userId, $userId, $userId, $otherUserId, $otherUserId, $otherUserId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $count = 0;
    if ($row = mysqli_fetch_assoc($res)) {
        $count = $row['mutualCount'];
    }
    mysqli_stmt_close($stmt);
    return $count;
}

// Fetch and display friends and mutual friend counts
$friendsData = [];
foreach ($friendIds as $friendId) {
    $sql = "SELECT friend_id, profile_name FROM friends WHERE friend_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $friendId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $friend = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($friend) {
        $mutualCount = countMutualFriends($conn, $currentUserId, $friend['friend_id']);
        $friendsData[] = [
            'profile_name' => $friend['profile_name'],
            'friend_id' => $friend['friend_id'],
            
        ];
    }
}

// Remove Friend functionality
if (isset($_POST['remove_id'])) {
    $removeFriendId = intval($_POST['remove_id']);
    
    // Remove both directions of friendship from the 'myfriends' table
    $removeSql = "DELETE FROM myfriends WHERE (friend_id1 = ? AND friend_id2 = ?) OR (friend_id1 = ? AND friend_id2 = ?)";
    $removeStmt = mysqli_prepare($conn, $removeSql);
    mysqli_stmt_bind_param($removeStmt, "iiii", $currentUserId, $removeFriendId, $removeFriendId, $currentUserId);
    mysqli_stmt_execute($removeStmt);
    mysqli_stmt_close($removeStmt);

    // Redirect to avoid form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Friend List</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h2>Friend List</h2>
    <p><strong>Logged in as:</strong> <?php echo htmlspecialchars($currentProfile); ?></p>
    <p><strong>Total number of friends:</strong> <?php echo $totalFriends; ?></p>
    <h3>Your Friends:</h3>

    <?php if (count($friendsData) > 0): ?>
        <ul>
            <?php foreach ($friendsData as $friend): ?>
                <li>
                    <?php echo htmlspecialchars($friend['profile_name']); ?>
                   

                    <!-- Remove Friend Form -->
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" style="display:inline;">
                        <input type="hidden" name="remove_id" value="<?php echo htmlspecialchars($friend['friend_id']); ?>">
                        <input type="submit" value="Remove Friend">
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>You don't have any friends yet.</p>
    <?php endif; ?>

    <p>
        <a href="friendadd.php">Add Friends</a> 
        <a href="index.php">Home Page</a> 
        <a href="logout.php">Log Out</a>
    </p>
</body>
</html>
