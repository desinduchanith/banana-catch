<?php
/*
 * GET  api/game.php                 the current game, so a page refresh continues it
 * POST api/game.php {difficulty}    starts a new game; position, lives and deadline are kept on the server
 */
require __DIR__ . '/../Controller/config.php';

requireApiLogin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (empty($_SESSION['game'])) {
        jsonResponse(['active' => false]);
    }
    jsonResponse(gameState($_SESSION['game']));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'GET or POST required'], 405);
}
requireApiCsrf();

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$difficulty = $input['difficulty'] ?? '';
if (!isset(DIFFICULTIES[$difficulty])) {
    jsonResponse(['error' => 'Unknown difficulty'], 422);
}

// an unfinished game is saved first, so restarting can't be used to escape a bad score
finishGame($conn);

$_SESSION['game'] = [
    'difficulty' => $difficulty,
    'deadline'   => time() + DIFFICULTIES[$difficulty]['time'],
    'position'   => 0,     // 0 = start, steps = banana bunch
    'correct'    => 0,
    'lives'      => DIFFICULTIES[$difficulty]['lives'],
    'won'        => false,
    'finishedAt' => null,
    'pausedAt'   => null,
];
unset($_SESSION['puzzle']);

jsonResponse(gameState($_SESSION['game']));
