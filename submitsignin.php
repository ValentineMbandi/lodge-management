<?php
session_start();
require 'connection.php';

$conn = db_connection();

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

if (isset($_POST["signInBTN"])) {
    $loggedInUserName = trim($_POST["username"]);
    $loggedInPassword = trim($_POST["password"]);

    // Check for empty fields
    if (empty($loggedInUserName) || empty($loggedInPassword)) {
        header("Location: signin.php?error=empty_fields");
        exit;
    }

    // Prepare SQL query
    $userLoginQuery = "SELECT userUid, userName, userPassword, userRole, userStatus FROM user WHERE userName = ?";
    $queryStmt = $conn->prepare($userLoginQuery);
    $queryStmt->bind_param("s", $loggedInUserName);
    $queryStmt->execute();

    $userLoginQueryResult = $queryStmt->get_result();

    if ($userLoginQueryResult->num_rows > 0) {
        $userLoginDataRow = $userLoginQueryResult->fetch_assoc();
        $hashedLoggedInPassword = $userLoginDataRow["userPassword"];

        // Verify password
        if (password_verify($loggedInPassword, $hashedLoggedInPassword)) {
            // Check user status
            if ($userLoginDataRow['userStatus'] !== 'active') {
                header("Location: signin.php?error=account_inactive");
                exit;
            }

            // Set session variables
            $_SESSION['userUid'] = $userLoginDataRow['userUid'];
            $_SESSION['userName'] = $userLoginDataRow['userName'];
            $_SESSION['userRole'] = $userLoginDataRow['userRole'];
            $_SESSION['userStatus'] = $userLoginDataRow['userStatus'];

            // Redirect based on userRole
            if ($userLoginDataRow['userRole'] == 1) {
                header("Location: logreceptionist.php?login=success");
            } else {
                header("Location: logmanager.php?login=success");
            }
            exit;
        } else {
            // Invalid password
            header("Location: signin.php?error=invalid_password");
            exit;
        }
    } else {
        // User not found
        header("Location: signin.php?error=user_not_found");
        exit;
    }

    $queryStmt->close();
    $conn->close();
}
?>
