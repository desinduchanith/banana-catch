<?php
include '../Controller/config.php';
requireLogin();

$pageTitle = 'How to play';
include 'partials/head.php';
?>
<div class="page">
    <?php include 'partials/navbar.php'; ?>

    <main class="center column">
        <h1 class="page-title">How To Play</h1>

        <div class="steps">
            <div class="step"><span class="step-icon"><img src="../Static Assets/assets/images/monkey.svg" alt=""><i class="bi bi-arrow-right"></i><img src="../Static Assets/assets/images/bananas.svg" alt=""></span>
                <p>The monkey wants the <b>banana bunch</b> at the end of the track.</p>
            </div>
            <div class="step"><span class="step-icon"><i class="bi bi-puzzle-fill"></i></span>
                <p>Solve the <b>Banana puzzle</b>: find the number hidden behind the banana.</p>
            </div>
            <div class="step"><span class="step-icon good"><i class="bi bi-check-circle-fill"></i></span>
                <p>Correct answer: the monkey moves <b>one step forward</b> (+<?= POINTS_PER_CORRECT ?> points).</p>
            </div>
            <div class="step"><span class="step-icon bad"><i class="bi bi-x-circle-fill"></i></span>
                <p>Wrong answer: the monkey goes <b>one step back</b> and you lose a <b>life</b>. No lives left = game over.</p>
            </div>
            <div class="step"><span class="step-icon"><i class="bi bi-stopwatch-fill"></i></span>
                <p>Reach the bananas <b>before the time runs out</b>. Every second left is a bonus point.</p>
            </div>
        </div>

        <h2 class="section-title">Choose a level</h2>
        <div class="levels">
            <?php foreach (DIFFICULTIES as $key => $d) { ?>
                <a class="level-card level-<?= e($key) ?>" href="singlePlayer.php?difficulty=<?= e($key) ?>">
                    <h3><?= e($d['label']) ?></h3>
                    <ul>
                        <li><i class="bi bi-signpost-2-fill"></i> <?= $d['steps'] ?> steps</li>
                        <li><i class="bi bi-stopwatch-fill"></i> <?= $d['time'] ?> seconds</li>
                        <li><i class="bi bi-heart-fill"></i> <?= $d['lives'] ?> lives</li>
                    </ul>
                </a>
            <?php } ?>
        </div>
    </main>
</div>
</body>
</html>
