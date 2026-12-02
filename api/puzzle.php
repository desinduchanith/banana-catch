<?php
/*
 * GET api/puzzle.php
 * Gets a Banana API puzzle. The solution stays in the session; only the image is sent.
 * An open puzzle is returned again after a refresh, so refreshing can't skip a hard puzzle.
 */
require __DIR__ . '/../Controller/config.php';
require __DIR__ . '/../Controller/BananaApi.php';

requireApiLogin();

$game = $_SESSION['game'] ?? null;
if (!$game || $game['won'] || $game['lives'] <= 0) {
    jsonResponse(['error' => 'No active game'], 409);
}
if (time() > $game['deadline']) {
    jsonResponse(['error' => "Time's up!", 'timeUp' => true], 409);
}

// showAnswer tells the page to call GET api/answer.php (demo mode)
function puzzleResponse($puzzle)
{
    return ['image' => $puzzle['image'], 'showAnswer' => env('SHOW_ANSWER') === 'true'];
}

if (!empty($_SESSION['puzzle']['open'])) {
    jsonResponse(puzzleResponse($_SESSION['puzzle']));
}

$api = new BananaApi(
    env('BANANA_API_URL', 'https://marcconrad.com/uob/banana/api.php?out=json&base64=yes'),
    8,
    __DIR__ . '/../certs/cacert.pem'
);

try {
    $puzzle = $api->fetchPuzzle();
} catch (RuntimeException $ex) {
    error_log($ex->getMessage());
    jsonResponse(['error' => 'Puzzle unavailable, please try again'], 502);
}

$_SESSION['puzzle'] = [
    'answer' => $puzzle['solution'],
    'image'  => $puzzle['image'],
    'open'   => true,
];

jsonResponse(puzzleResponse($_SESSION['puzzle']));
