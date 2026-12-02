<?php
$message = [];

if (isset($_POST['register'])) {
    $fullName = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $age = filter_var($_POST['age'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 120]]);
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    // validate input on the server (never trust browser validation alone)
    if (!csrfValid()) {
        $message[] = 'Session expired, please try again.';
    } elseif ($fullName === '' || strlen($fullName) > 100) {
        $message[] = 'Please enter a valid name!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message[] = 'Please enter a valid email!';
    } elseif ($age === false) {
        $message[] = 'Please enter a valid age!';
    } elseif (strlen($password) < 6) {
        $message[] = 'Password must be at least 6 characters!';
    } elseif ($password !== $confirmPassword) {
        $message[] = 'Confirm password not matched!';
    } else {
        $stmt = mysqli_prepare(db(), "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);

        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $message[] = 'User already exists!';
        } else {
            // store only the password hash, never the plain password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(db(), "INSERT INTO users (fullName, email, age, password) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'ssis', $fullName, $email, $age, $hashedPassword);
            mysqli_stmt_execute($stmt);

            loginUser(['id' => mysqli_insert_id(db()), 'fullName' => $fullName, 'email' => $email]);
            redirect('../View/index.php');
        }
    }
}

return $message;
