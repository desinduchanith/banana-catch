<?php
include '../Controller/config.php';
requireLogin();

// difficulty comes from the level selection page
$difficulty = $_GET['difficulty'] ?? '';
if (!isset(DIFFICULTIES[$difficulty])) {
    redirect('howtoplay.php');
}
$settings = DIFFICULTIES[$difficulty];

$pageTitle = 'Play';
include 'partials/head.php';
?>
<div class="page">
    <?php include 'partials/navbar.php'; ?>

    <main class="game-wrap" id="game" data-difficulty="<?= e($difficulty) ?>">
        <!-- HUD, filled by UIController.renderTopBar() -->
        <div class="hud" id="hud"></div>

        <!-- the race track: monkey on the left, banana bunch on the right -->
        <div class="track-card level-<?= e($difficulty) ?>">
            <div class="track" id="track">
                <div class="stones" id="stones"></div>
                <img class="monkey" id="monkey" src="../Static Assets/assets/images/monkey.svg" alt="Monkey">
                <img class="goal" src="../Static Assets/assets/images/bananas.svg" alt="Banana bunch">
            </div>
        </div>

        <!-- Banana API puzzle -->
        <div class="puzzle-card">
            <div class="puzzle-img">
                <div class="loader" id="puzzleLoader"></div>
                <img id="puzzleImage" alt="Banana math puzzle" class="hidden">
            </div>
            <div class="puzzle-side">
                <h2><i class="bi bi-puzzle-fill"></i> Which number is behind the banana?</h2>
                <p class="small-text">Tap the number (or press 0-9). Correct = monkey moves <b>forward</b>. Wrong = monkey goes <b>back</b>.</p>
                <!-- answer pad: click a number (or press 0-9 on the keyboard) -->
                <div class="num-pad" id="numPad" aria-label="Choose the answer">
                    <?php for ($n = 0; $n <= 9; $n++) { ?>
                        <button type="button" class="num-btn" data-num="<?= $n ?>" disabled><?= $n ?></button>
                    <?php } ?>
                </div>
                <p id="feedback" role="status"></p>
                <button type="button" class="btn-ghost hidden" id="retryPuzzle">Try again</button>
            </div>
        </div>
    </main>

    <!-- start / win / lose overlay -->
    <div class="overlay" id="overlay">
        <div class="overlay-box">
            <div class="overlay-icon" id="overlayIcon"><img src="../Static Assets/assets/images/monkey.svg" alt=""></div>
            <h2 id="overlayTitle">Ready?</h2>
            <p id="overlayText">
                Help the monkey reach the bananas!<br>
                <b><?= e($settings['label']) ?></b>: <?= $settings['steps'] ?> steps in <?= $settings['time'] ?> seconds,
                <?= $settings['lives'] ?> lives.
            </p>
            <div class="btn-row">
                <button class="btn-main" id="overlayBtn" type="button">Start</button>
                <a class="btn-ghost hidden" id="overlayLeaderboard" href="scores.php">Leaderboard</a>
            </div>
        </div>
    </div>
</div>

<!-- modular frontend: each file has one job -->
<script src="../Static Assets/js/BananaApiService.js"></script>
<script src="../Static Assets/js/GameEngine.js"></script>
<script src="../Static Assets/js/UIController.js"></script>
<script src="../Static Assets/js/main.js"></script>
</body>
</html>
