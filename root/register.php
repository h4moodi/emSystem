<?php
session_start();
include "connect.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firstname = $mysqli->real_escape_string($_POST['firstname'] ?? '');
    $lastname = $mysqli->real_escape_string($_POST['lastname'] ?? '');
    $email = $mysqli->real_escape_string($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $userType = ($_POST['user_type'] ?? '') === 'organizer' ? 'orgz' : 'attd';

    if (empty($firstname) || empty($lastname) || empty($email) || empty($password)) {
        $_SESSION['register_error'] = "Please fill out all fields.";
        header("Location: index.php");
        exit;
    }

    $emailCheckQuery = "SELECT email FROM users WHERE email = ?";
    if ($stmt = $mysqli->prepare($emailCheckQuery)) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $_SESSION['register_error'] = "The email address is already registered. Please use another email or log in.";
            $stmt->close();
            header("Location: index.php");
            exit;
        }
        $stmt->close();
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $sql = "INSERT INTO users (firstname, lastname, email, password, userType) VALUES (?, ?, ?, ?, ?)";

    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("sssss", $firstname, $lastname, $email, $hashedPassword, $userType);

        if ($stmt->execute()) {
            $_SESSION['register_success'] = "Registration successful! You can now log in.";
            header("Location: index.php");
            exit;
        } else {
            $_SESSION['register_error'] = "Error: Could not register user.";
        }
        $stmt->close();
    } else {
        $_SESSION['register_error'] = "Error preparing the query.";
    }
    $mysqli->close();
    header("Location: index.php");
    exit;
}
?>


