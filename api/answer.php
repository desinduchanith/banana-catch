<?php
/*
 * GET  api/answer.php            demo mode (SHOW_ANSWER=true): the open puzzle's answer, visible in the Network tab
 * POST api/answer.php {answer}   checks the answer: correct = step forward, wrong = step back and one life lost.
 *                                Each puzzle can only be answered once.
 */
require __DIR__ . '/../Controller/config.php';

requireApiLogin();

$game = $_SESSION['game'] ?? null;
if (!$game || $game['won'] || $game['lives'] <= 0 || empty($_SESSION['puzzle']['open'])) {
    jsonResponse(['error' => 'No active puzzle'], 409);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (env('SHOW_ANSWER') !== 'true') {
        jsonResponse(['error' => 'Answer is hidden (SHOW_ANSWER=false)'], 403);
    }
    jsonResponse(['answer' => $_SESSION['puzzle']['answer']]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'GET or POST required'], 405);
}
requireApiCsrf();

if (!empty($game['pausedAt'])) {
    jsonResponse(['error' => 'The game is paused'], 409);
}
if (time() > $game['deadline']) {
    jsonResponse(['error' => "Time's up!", 'timeUp' => true], 409);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$value = filter_var($input['answer'] ?? null, FILTER_VALIDATE_INT);
if ($value === false) {
    jsonResponse(['error' => 'Enter a whole number'], 422);
}

$solution = $_SESSION['puzzle']['answer'];
$correct = ($value === $solution);
$_SESSION['puzzle']['open'] = false; // close the puzzle

$steps = DIFFICULTIES[$game['difficulty']]['steps'];
if ($correct) {
    $game['position'] = min($steps, $game['position'] + 1);
    $game['correct']++;
} else {
    $game['position'] = max(0, $game['position'] - 1);
    $game['lives']--; // when lives reach 0 the game is lost
}

if ($game['position'] >= $steps) {
    $game['won'] = true;
    $game['finishedAt'] = time();
}
$_SESSION['game'] = $game;

jsonResponse([
    'correct'  => $correct,
    'position' => $game['position'],
    'won'      => $game['won'],
    'lives'    => $game['lives'],
    'lost'     => $game['lives'] <= 0,
    'score'    => $game['correct'] * POINTS_PER_CORRECT,
    'timeLeft' => gameTimeLeft($game),
]);
