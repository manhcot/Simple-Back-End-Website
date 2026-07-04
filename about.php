<!DOCTYPE html>
<html>
<head>
    <title>About My Friend System</title>
	<link rel="stylesheet" href="style.css">

</head>
<body>
    <h2>About This Project</h2>
    <p>This page provides a brief report on my work for the My Friend System web application.</p>

    <h3>Project Reflection</h3>
    <ul>
        <li><strong>What tasks you have not attempted or not completed?</strong>
            <ul>
                <li>I have completed all major tasks (Sign Up, Login, Friend List, Add Friend, Logout, and About page). 
                    Minor improvements like advanced input validation are not implemented.</li>
            </ul>
        </li>

        <li><strong>What special features have you done, or attempted, in creating the site that we should know about?</strong>
            <ul>
                <li>Used prepared statements for database queries to prevent SQL injection.</li>
                <li>Used session management for login authentication.</li>
                <li>Automatically updates friend counts after adding or removing friends.</li>
            </ul>
        </li>

        <li><strong>Which parts did you have trouble with?</strong>
            <ul>
                <li>Managing the friend relationship logic in the <code>myfriends</code> table.</li>
                <li>Updating friend counts dynamically without errors.</li>
            </ul>
        </li>

        <li><strong>What would you like to do better next time?</strong>
            <ul>
                <li>Improve database design and implement better error handling and data validation.</li>
            </ul>
        </li>
    </ul>

    <h3>Screenshot of Discussion Response</h3>
    <p>Below is a screenshot showing my discussion response (replace this image with your own):</p>
    <img src="images/discussion_screenshot.png" alt="Screenshot of discussion response" width="600">
	
    <h3>Links to Other Pages</h3>
    <ul>
        <li><a href="friendlist.php">Friend List</a></li>
        <li><a href="friendadd.php">Add Friends</a></li>
        <li><a href="index.php">Home Page</a></li>
    </ul>
</body>
</html>
