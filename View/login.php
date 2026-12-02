<?php
include '../Controller/config.php';
if (isLoggedIn()) {
    redirect('index.php');
}
$message = include '../Controller/loginHandler.php';

$pageTitle = 'Login';
include 'partials/head.php';
?>
<div class="page">
    <?php include 'partials/navbar.php'; ?>

    <main class="center">
        <div class="card-box narrow">
            <img class="card-art" src="../Static Assets/assets/images/monkey.svg" alt="">
            <h1 class="text-center"><?= e(GAME_NAME) ?></h1>
            <p class="subtitle">Welcome back! Log in to start catching.</p>
            <?php showMessages($message); ?>

            <form class="auth-form" method="post" data-auth="login" novalidate>
                <?= csrfField() ?>
                <div class="field">
                    <label for="email"><i class="bi bi-envelope-fill"></i> Email</label>
                    <input type="email" class="input-field" id="email" name="email" placeholder="you@example.com" required value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="password"><i class="bi bi-lock-fill"></i> Password</label>
                    <input type="password" class="input-field" id="password" name="password" placeholder="Your password" required>
                </div>
                <p class="form-error" role="alert"></p>
                <button class="btn-main w-100" name="login" value="1">Log in</button>
            </form>

            <p class="switch-text">Don't have a profile? <a href="register.php">Register</a></p>
        </div>
    </main>
</div>
<script src="../Static Assets/js/AuthManager.js"></script>
</body>
</html>
