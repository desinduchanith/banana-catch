<?php
$current = basename($_SERVER['PHP_SELF']);
$active = fn($page) => $current === $page ? 'active' : '';
?>
<nav class="sidebar" aria-label="Main menu">
    <a class="brand" href="<?= isLoggedIn() ? 'index.php' : 'login.php' ?>" title="<?= e(GAME_NAME) ?>">
        <img src="../Static Assets/assets/images/banana.svg" alt="">
        <span>BANANA<br>CATCH</span>
    </a>

    <?php if (isLoggedIn()) { ?>
        <a href="index.php" class="<?= $active('index.php') ?>" title="Home"><i class="bi bi-house-fill"></i><span>Home</span></a>
        <a href="howtoplay.php" class="<?= $active('howtoplay.php') . $active('singlePlayer.php') ?>" title="Play"><i class="bi bi-controller"></i><span>Play</span></a>
        <a href="scores.php" class="<?= $active('scores.php') ?>" title="Leaderboard"><i class="bi bi-trophy-fill"></i><span>Scores</span></a>
        <a href="profile.php" class="<?= $active('profile.php') ?>" title="<?= e($_SESSION['user_name']) ?>"><i class="bi bi-person-fill"></i><span>Profile</span></a>
    <?php } ?>
    <button type="button" id="mutebtn" title="Music on/off" aria-label="Music on/off"><i class="bi bi-volume-mute-fill"></i><span>Music</span></button>

    <?php if (isLoggedIn()) { ?>
        <a href="../Controller/logout.php" class="logout" title="Log out"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a>
    <?php } ?>
</nav>

<audio id="music" loop>
    <source type="audio/mp3" src="../Static Assets/assets/audio/bg_music.mp3">
</audio>
