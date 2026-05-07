<?php
session_start();

include "connect.php";

$registerError = $_SESSION['register_error'] ?? '';
$registerSuccess = $_SESSION['register_success'] ?? '';
$loginError = $_SESSION['login_error'] ?? '';

unset($_SESSION['register_error'], $_SESSION['register_success'], $_SESSION['login_error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register & Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(to right, rgb(164, 124, 51), #F1E0C5);
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .container {
            width: 400px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            padding: 20px;
        }

        .tab-buttons {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .tab-button {
            flex: 1;
            padding: 10px;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s, color 0.3s;
        }

        .tab-button.active {
            background-color: rgb(129, 71, 0);
            color: white;
            border-radius: 5px;
        }

        form {
            display: none;
        }

        form.active {
            display: block;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input, .form-group select {
            width: 95%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
        }

        button {
            width: 100%;
            padding: 10px;
            border: none;
            background: rgb(129, 71, 0);
            color: white;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }

        button:hover {
            background: rgb(194, 180, 162);
        }

        .error {
            color: red;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .success {
            color: green;
            font-size: 14px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="tab-buttons">
        <button class="tab-button active" onclick="switchTab('register')">Register</button>
        <button class="tab-button" onclick="switchTab('login')">Login</button>
    </div>

    <form id="register" class="active" action="register.php" method="POST">
        <?php if ($registerError): ?>
            <div class="error"><?php echo htmlspecialchars($registerError); ?></div>
        <?php endif; ?>
        <?php if ($registerSuccess): ?>
            <div class="success"><?php echo htmlspecialchars($registerSuccess); ?></div>
        <?php endif; ?>
        <div class="form-group">
            <label for="user-type">I am an:</label>
            <select id="user-type" name="user_type" required>
                <option value="attendee">Attendee</option>
                <option value="organizer">Organizer</option>
            </select>
        </div>
        <div class="form-group">
            <label for="firstname">First Name:</label>
            <input type="text" id="firstname" name="firstname" required>
        </div>
        <div class="form-group">
            <label for="lastname">Last Name:</label>
            <input type="text" id="lastname" name="lastname" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit">Register</button>
    </form>

    <form id="login" action="login.php" method="POST">
        <?php if ($loginError): ?>
            <div class="error"><?php echo htmlspecialchars($loginError); ?></div>
        <?php endif; ?>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit">Login</button>
    </form>
</div>

<script>
    function switchTab(tab) {
        const tabs = document.querySelectorAll('.tab-button');
        const forms = document.querySelectorAll('form');

        tabs.forEach(button => button.classList.remove('active'));
        forms.forEach(form => form.classList.remove('active'));

        document.querySelector(`.tab-button[onclick="switchTab('${tab}')"]`).classList.add('active');
        document.getElementById(tab).classList.add('active');
    }
</script>
</body>
</html>
