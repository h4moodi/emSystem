<?php
session_start();
include 'connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $_SESSION['login_error'] = "Please fill in all fields.";
        header("Location: index.php");
        exit;
    }

    $query = "SELECT userId, firstname, lastname, userType, password FROM users WHERE email = ?";
    if ($stmt = $mysqli->prepare($query)) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($userId, $firstname, $lastname, $userType, $hashedPassword);

        if ($stmt->fetch()) {
            if (password_verify($password, $hashedPassword)) {
                $_SESSION['userId'] = $userId;
                $_SESSION['firstname'] = $firstname;
                $_SESSION['lastname'] = $lastname;
                $_SESSION['userType'] = $userType;

                if ($userType === 'orgz') {
                    header("Location: organizer.php");
                } elseif ($userType === 'admn') {
                    header("Location: admin.php");
                } else {
                    header("Location: attendee.php");
                }
                exit;
            } else {
                $_SESSION['login_error'] = "Invalid email or password.";
            }
        } else {
            $_SESSION['login_error'] = "Invalid email or password.";
        }
        $stmt->close();
    } else {
        $_SESSION['login_error'] = "Error preparing the query.";
    }
    $mysqli->close();
    header("Location: index.php");
    exit;
}
?>

