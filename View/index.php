<?php
include '../Controller/config.php';
requireLogin();

$pageTitle = 'Home';
include 'partials/head.php';
?>
<div class="page">
    <?php include 'partials/navbar.php'; ?>

    <main class="center">
        <div class="hero">
            <div class="hero-art" aria-hidden="true"><img src="../Static Assets/assets/images/monkey.svg" alt=""><img src="../Static Assets/assets/images/bananas.svg" alt=""></div>
            <h1 class="indexTitle">Help The Monkey!</h1>
            <p class="subtitle">Solve Banana puzzles to move the monkey to the banana bunch before time runs out.</p>
            <a href="howtoplay.php" class="btn-main btn-big">Start Playing</a>
        </div>
    </main>
</div>
</body>
</html>
