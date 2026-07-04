<?php
session_start();      // Start the session 

// Clear all session variables
$_SESSION = array();

// If using cookies for session, delete the session cookie too
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session entirely
session_destroy();

//Redirect back to Home page
header("Location: index.php");
exit;
?>
