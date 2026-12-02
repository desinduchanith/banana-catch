<?php
include '../Controller/config.php';
if (isLoggedIn()) {
    redirect('index.php');
}
$message = include '../Controller/registerHandler.php';

$pageTitle = 'Register';
include 'partials/head.php';
?>
<div class="page">
    <?php include 'partials/navbar.php'; ?>

    <main class="center">
        <div class="card-box">
            <h1 class="text-center">Create Your Profile</h1>
            <p class="subtitle">Join <?= e(GAME_NAME) ?> and get on the leaderboard.</p>
            <?php showMessages($message); ?>

            <form class="auth-form" method="post" data-auth="register" novalidate>
                <?= csrfField() ?>
                <div class="field-row">
                    <div class="field">
                        <label for="fullName">Full Name</label>
                        <input type="text" class="input-field" id="fullName" name="fullName" placeholder="Your name" maxlength="100" required value="<?= e($_POST['fullName'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="age">Age</label>
                        <input type="number" class="input-field" id="age" name="age" placeholder="Age" min="1" max="120" required value="<?= e($_POST['age'] ?? '') ?>">
                    </div>
                </div>
                <div class="field">
                    <label for="email">Email Address</label>
                    <input type="email" class="input-field" id="email" name="email" placeholder="you@example.com" required value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="password">Password</label>
                        <input type="password" class="input-field" id="password" name="password" placeholder="At least 6 characters" minlength="6" required>
                    </div>
                    <div class="field">
                        <label for="confirmPassword">Confirm Password</label>
                        <input type="password" class="input-field" id="confirmPassword" name="confirmPassword" placeholder="Repeat password" required>
                    </div>
                </div>
                <p class="form-error" role="alert"></p>
                <div class="btn-row">
                    <button class="btn-ghost" type="reset">Reset</button>
                    <button class="btn-main" type="submit" name="register" value="1">Register</button>
                </div>
            </form>

            <p class="switch-text">Already have an account? <a href="login.php">Log in</a></p>
        </div>
    </main>
</div>
<script src="../Static Assets/js/AuthManager.js"></script>
</body>
</html>
