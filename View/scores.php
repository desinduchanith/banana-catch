<?php
include '../Controller/config.php';
requireLogin();

// leaderboard: each player's best score
$leaders = mysqli_query(db(), "
    SELECT u.fullName, MAX(s.score) AS best, COUNT(*) AS games
    FROM scores s JOIN users u ON u.id = s.user_id
    GROUP BY u.id, u.fullName
    ORDER BY best DESC
    LIMIT 8");

// the current player's recent games
$stmt = mysqli_prepare(db(), "SELECT score, difficulty, datentime FROM scores WHERE user_id = ? ORDER BY id DESC LIMIT 5");
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$recent = mysqli_stmt_get_result($stmt);

$pageTitle = 'Leaderboard';
include 'partials/head.php';
?>
<div class="page">
    <?php include 'partials/navbar.php'; ?>

    <main class="center">
        <div class="card-box wide">
            <h1 class="text-center"><i class="bi bi-trophy-fill gold"></i> Leaderboard</h1>
            <p class="subtitle">Scores are calculated and saved by the server.</p>

            <div class="score-grid">
                <section class="table-wrap">
                    <h2 class="section-title small">Top players</h2>
                    <table class="table table-dark table-hover score-table">
                        <thead>
                            <tr><th>#</th><th>Player</th><th>Best</th><th>Games</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $rank = 0;
                            foreach ($leaders as $l) {
                                $rank++;
                                $medal = $rank <= 3 ? '<i class="bi bi-trophy-fill medal-' . $rank . '"></i>' : $rank;
                            ?>
                                <tr>
                                    <td><?= $medal ?></td>
                                    <td><?= e($l['fullName']) ?></td>
                                    <td><?= (int)$l['best'] ?></td>
                                    <td><?= (int)$l['games'] ?></td>
                                </tr>
                            <?php } ?>
                            <?php if ($rank === 0) { ?>
                                <tr><td colspan="4" class="text-center">No scores yet. Be the first!</td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </section>

                <section class="table-wrap">
                    <h2 class="section-title small">Your recent games</h2>
                    <table class="table table-dark score-table">
                        <thead>
                            <tr><th>Score</th><th>Level</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php $count = 0;
                            foreach ($recent as $r) { $count++; ?>
                                <tr>
                                    <td><?= (int)$r['score'] ?></td>
                                    <td><span class="badge-level level-<?= e($r['difficulty']) ?>"><?= e(ucfirst($r['difficulty'])) ?></span></td>
                                    <td><?= e(date('d M, H:i', strtotime($r['datentime']))) ?></td>
                                </tr>
                            <?php } ?>
                            <?php if ($count === 0) { ?>
                                <tr><td colspan="3" class="text-center">You haven't played yet.</td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </section>
            </div>
        </div>
    </main>
</div>
</body>
</html>
