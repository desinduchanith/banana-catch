<?php
// POST api/score.php - ends the game and saves the score worked out by the server
// (correct answers x 10, plus the seconds left when the monkey wins).
require __DIR__ . '/../Controller/config.php';

requireApiLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'POST required'], 405);
}
requireApiCsrf();

$result = finishGame($conn);
if ($result === null) {
    jsonResponse(['error' => 'No active game'], 409);
}

jsonResponse($result);
