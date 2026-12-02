<?php
$message = [];

if (isset($_POST['login'])) {
    if (!csrfValid()) {
        $message[] = 'Session expired, please try again.';
        return $message;
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare(db(), "SELECT id, fullName, email, password FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($user && password_verify($password, $user['password'])) {

        // upgrade the hash if PHP's default algorithm/cost has changed
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare(db(), "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $newHash, $user['id']);
            mysqli_stmt_execute($stmt);
        }

        loginUser($user);
        redirect('../View/index.php');
    }
    $message[] = 'Incorrect email or password!';
}

return $message;
