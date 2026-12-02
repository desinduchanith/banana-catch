<?php
include '../Controller/config.php';
requireLogin();
['row' => $row, 'message' => $message] = include '../Controller/updateHandler.php';

// the player's own stats
$stmt = mysqli_prepare(db(), "SELECT COUNT(*) AS games, COALESCE(MAX(score), 0) AS best FROM scores WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$pageTitle = 'Profile';
include 'partials/head.php';
?>
<div class="page">
    <?php include 'partials/navbar.php'; ?>

    <main class="center">
        <div class="card-box">
            <h1 class="text-center">My Profile</h1>
            <?php
            if (isset($_GET['updated'])) showMessages(['Profile updated!'], 'success');
            showMessages($message);
            ?>
            <div class="stat-row">
                <div class="stat"><b><?= (int)$stats['games'] ?></b><span>Games played</span></div>
                <div class="stat"><b><?= (int)$stats['best'] ?></b><span>Best score</span></div>
            </div>

            <form class="auth-form" method="post">
                <?= csrfField() ?>
                <div class="field-row">
                    <div class="field">
                        <label for="updatefullName">Full Name</label>
                        <input type="text" class="input-field" id="updatefullName" name="updatefullName" maxlength="100" required value="<?= e($row['fullName']) ?>">
                    </div>
                    <div class="field">
                        <label for="updateage">Age</label>
                        <input type="number" class="input-field" id="updateage" name="updateage" min="1" max="120" required value="<?= e($row['age']) ?>">
                    </div>
                </div>
                <div class="field">
                    <label>Email</label>
                    <input type="email" class="input-field" value="<?= e($row['email']) ?>" disabled>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="currentPassword">Current Password</label>
                        <input type="password" class="input-field" id="currentPassword" name="currentPassword" required>
                    </div>
                    <div class="field">
                        <label for="newPassword">New Password <small>(optional)</small></label>
                        <input type="password" class="input-field" id="newPassword" name="newPassword" minlength="6" placeholder="Leave empty to keep">
                    </div>
                </div>
                <button class="btn-main w-100" type="submit" name="updatebtn" value="1">Update</button>
            </form>
        </div>
    </main>
</div>
</body>
</html>
