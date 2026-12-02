<?php
$message = [];

$stmt = mysqli_prepare(db(), "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (isset($_POST['updatebtn'])) {

    $updatefullName = trim($_POST['updatefullName'] ?? '');
    $updateage = filter_var($_POST['updateage'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 120]]);
    $currentPassword = $_POST['currentPassword'] ?? '';
    $newPassword = $_POST['newPassword'] ?? '';

    if (!csrfValid()) {
        $message[] = 'Session expired, please try again.';
    } elseif ($updatefullName === '' || $updateage === false) {
        $message[] = 'Please enter a valid name and age!';
    } elseif ($newPassword !== '' && strlen($newPassword) < 6) {
        $message[] = 'New password must be at least 6 characters!';
    } elseif (!password_verify($currentPassword, $row['password'])) {
        $message[] = 'Current password is incorrect!';
    } else {
        // keep the old password when "new password" is left empty
        $hash = $newPassword === '' ? $row['password'] : password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(db(), "UPDATE users SET fullName = ?, age = ?, password = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'sisi', $updatefullName, $updateage, $hash, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);

        $_SESSION['user_name'] = $updatefullName; // keep navbar name in sync
        redirect('../View/profile.php?updated=1');
    }
}

return ['row' => $row, 'message' => $message];
