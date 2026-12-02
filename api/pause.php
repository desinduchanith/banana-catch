<?php
/*
 * POST api/pause.php {paused: true|false}
 * Pauses or resumes the game on the server. While paused the timer stops and
 * answers are refused; on resume the paused time is added to the deadline.
 */
require __DIR__ . '/../Controller/config.php';

requireApiLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'POST required'], 405);
}
requireApiCsrf();

$game = $_SESSION['game'] ?? null;
if (!$game || $game['won'] || $game['lives'] <= 0) {
    jsonResponse(['error' => 'No active game'], 409);
}
if (gameTimeLeft($game) <= 0) {
    jsonResponse(['error' => "Time's up!", 'timeUp' => true], 409);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$pause = !empty($input['paused']);

if ($pause && empty($game['pausedAt'])) {
    $game['pausedAt'] = time();
} elseif (!$pause && !empty($game['pausedAt'])) {
    $game['deadline'] += time() - $game['pausedAt'];
    $game['pausedAt'] = null;
}
$_SESSION['game'] = $game;

jsonResponse(gameState($game));
