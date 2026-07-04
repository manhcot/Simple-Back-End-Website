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

// Function to count mutual friends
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

// Function to get all friend IDs for the current user
function getFriendIds($conn, $currentUserId) {
    $friendIds = [];
    $friendsSql = "SELECT friend_id1, friend_id2 FROM myfriends WHERE friend_id1 = ? OR friend_id2 = ?";
    $stmt = mysqli_prepare($conn, $friendsSql);
    mysqli_stmt_bind_param($stmt, "ii", $currentUserId, $currentUserId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        if ($row['friend_id1'] != $currentUserId) $friendIds[] = $row['friend_id1'];
        if ($row['friend_id2'] != $currentUserId) $friendIds[] = $row['friend_id2'];
    }
    mysqli_stmt_close($stmt);
    return $friendIds;
}

// Handle Add Friend POST request
if (isset($_POST['add_id'])) {
    $newFriendId = intval($_POST['add_id']);

    // Check if friendship already exists
    $checkSql = "SELECT 1 FROM myfriends WHERE 
                 (friend_id1 = ? AND friend_id2 = ?) OR (friend_id1 = ? AND friend_id2 = ?)";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, "iiii", $currentUserId, $newFriendId, $newFriendId, $currentUserId);
    mysqli_stmt_execute($checkStmt);
    $checkRes = mysqli_stmt_get_result($checkStmt);

    if (mysqli_num_rows($checkRes) == 0) {
        // Insert friendship
        $insertSql = "INSERT INTO myfriends (friend_id1, friend_id2) VALUES (?, ?)";
        $insertStmt = mysqli_prepare($conn, $insertSql);
        mysqli_stmt_bind_param($insertStmt, "ii", $currentUserId, $newFriendId);
        mysqli_stmt_execute($insertStmt);
        mysqli_stmt_close($insertStmt);
    }

    mysqli_stmt_close($checkStmt);

    // Redirect to refresh page
    header("Location: " . $_SERVER['PHP_SELF'] . "?page=" . (isset($_GET['page']) ? (int)$_GET['page'] : 1));
    exit;
}

// Get current friend IDs
$friendIds = getFriendIds($conn, $currentUserId);
$totalFriends = count($friendIds);

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Exclude self + existing friends
$excludeIds = $friendIds;
$excludeIds[] = $currentUserId;

if(count($excludeIds) > 0){
    $placeholders = implode(',', array_fill(0, count($excludeIds), '?'));
    $types = str_repeat('i', count($excludeIds));
} else {
    $placeholders = 'NULL'; // no exclusions
    $types = '';
}

// Get potential friends
$sql = "SELECT friend_id, profile_name 
        FROM friends 
        WHERE friend_id NOT IN ($placeholders) 
        ORDER BY profile_name 
        LIMIT $limit OFFSET $offset";
$stmt = mysqli_prepare($conn, $sql);
if ($stmt === false) die("Prepare failed: " . mysqli_error($conn));

if(count($excludeIds) > 0){
    $bindParams = [];
    $bindParams[] = &$types;
    foreach($excludeIds as $k => $v){
        $bindParams[] = &$excludeIds[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $bindParams);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$potentialFriends = [];
while($row = mysqli_fetch_assoc($result)){
    $potentialFriends[] = $row;
}
mysqli_stmt_close($stmt);

// Count total potential friends for pagination
$countSql = "SELECT COUNT(*) AS total FROM friends WHERE friend_id NOT IN ($placeholders)";
$countStmt = mysqli_prepare($conn, $countSql);
if($countStmt === false) die("Count prepare failed: " . mysqli_error($conn));

if(count($excludeIds) > 0){
    $bindCountParams = [];
    $bindCountParams[] = &$types;
    foreach($excludeIds as $k => $v){
        $bindCountParams[] = &$excludeIds[$k];
    }
    call_user_func_array([$countStmt, 'bind_param'], $bindCountParams);
}

mysqli_stmt_execute($countStmt);
$countRes = mysqli_stmt_get_result($countStmt);
$totalRows = 0;
if ($countRow = mysqli_fetch_assoc($countRes)) {
    $totalRows = $countRow['total'];
}
mysqli_stmt_close($countStmt);

$totalPages = ceil($totalRows / $limit);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Friends</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h2>My Friend System</h2>
    <p><strong>Logged in as:</strong> <?php echo htmlspecialchars($currentProfile); ?></p>
    <p><strong>Total number of friends:</strong> <?php echo $totalFriends; ?></p>

    <h3>People You May Add as Friends:</h3>

    <?php if (count($potentialFriends) > 0): ?>
        <ul>
            <?php foreach ($potentialFriends as $friend): ?>
                <li>
                    <?php echo htmlspecialchars($friend['profile_name']); ?>
                    <?php
                        $mutualCount = countMutualFriends($conn, $currentUserId, $friend['friend_id']);
                    ?>
                    (<?php echo $mutualCount; ?> mutual friend<?php echo $mutualCount != 1 ? 's' : ''; ?>)
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?page=' . $page); ?>" style="display:inline;">
                        <input type="hidden" name="add_id" value="<?php echo htmlspecialchars($friend['friend_id']); ?>">
                        <input type="submit" value="Add Friend">
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No more users to add as friends.</p>
    <?php endif; ?>

    <p>
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>">Previous</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            <?php if ($page > 1) echo " | "; ?>
            <a href="?page=<?php echo $page + 1; ?>">Next</a>
        <?php endif; ?>
    </p>

    <p>
        <a href="friendlist.php">Friend List</a> |
        <a href="index.php">Home Page</a> |
        <a href="logout.php">Log Out</a>
    </p>
</body>
</html>
