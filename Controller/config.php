<?php
function loadEnv($path)
{
    if (!is_file($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $_ENV[$key] = $value;
    }
}

function env($key, $default = '')
{
    return $_ENV[$key] ?? $default;
}

loadEnv(__DIR__ . '/../.env');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,  // JavaScript cannot read the session cookie
        'samesite' => 'Lax', // cookie is not sent on cross-site POSTs
    ]);
    session_start();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = mysqli_connect(env('DB_HOST', 'localhost'), env('DB_USER', 'root'), env('DB_PASS'), env('DB_NAME', 'banana_catch'));
mysqli_set_charset($conn, 'utf8mb4');

// the database connection, for pages and handlers that include this file
function db()
{
    global $conn;
    return $conn;
}

const GAME_NAME = 'BANANA CATCH';

// steps = how far the monkey is from the banana bunch, time = seconds to get there,
// lives = wrong answers allowed (every wrong answer costs one life)
const DIFFICULTIES = [
    'easy'   => ['label' => 'Easy',   'steps' => 3, 'time' => 150, 'lives' => 5],
    'medium' => ['label' => 'Medium', 'steps' => 5, 'time' => 180, 'lives' => 4],
    'hard'   => ['label' => 'Hard',   'steps' => 7, 'time' => 180, 'lives' => 3],
];

// points for every correct answer; when the monkey wins, each second left is +1 point
const POINTS_PER_CORRECT = 10;

// the game is kept in the session, so a page refresh does not reset it
if (isset($_SESSION['game']) && !isset($_SESSION['game']['lives'])) {
    unset($_SESSION['game'], $_SESSION['puzzle']);
}

// seconds left; the clock stops while the game is won or paused
function gameTimeLeft($game)
{
    $end = time();
    if ($game['won']) {
        $end = $game['finishedAt'];
    } elseif (!empty($game['pausedAt'])) {
        $end = $game['pausedAt'];
    }
    return max(0, $game['deadline'] - $end);
}

// public view of the current game; never contains the puzzle solution
function gameState($game)
{
    return [
        'active'     => true,
        'difficulty' => $game['difficulty'],
        'settings'   => DIFFICULTIES[$game['difficulty']],
        'position'   => $game['position'],
        'score'      => $game['correct'] * POINTS_PER_CORRECT,
        'timeLeft'   => gameTimeLeft($game),
        'lives'      => $game['lives'],
        'won'        => $game['won'],
        'lost'       => $game['lives'] <= 0,
        'paused'     => !empty($game['pausedAt']),
    ];
}

// end the current game and save its score once; returns the result or null
function finishGame($conn)
{
    if (empty($_SESSION['game'])) {
        return null;
    }
    $game = $_SESSION['game'];
    unset($_SESSION['game'], $_SESSION['puzzle']);

    $timeBonus = $game['won'] ? gameTimeLeft($game) : 0;
    $score = $game['correct'] * POINTS_PER_CORRECT + $timeBonus;

    $stmt = mysqli_prepare($conn, "INSERT INTO scores (user_id, score, difficulty) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'iis', $_SESSION['user_id'], $score, $game['difficulty']);
    mysqli_stmt_execute($stmt);

    return ['won' => $game['won'], 'correct' => $game['correct'], 'timeBonus' => $timeBonus, 'score' => $score];
}

/** @return never */
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function isLoggedIn()
{
    return !empty($_SESSION['user_id']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

// escape text before printing into HTML (prevents XSS)
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// check a token from a form field or the X-CSRF-Token header
function csrfValid($token = null)
{
    $token = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function loginUser($user)
{
    session_regenerate_id(true); // new session id stops session fixation
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['fullName'];
    $_SESSION['user_email'] = $user['email'];
    unset($_SESSION['game'], $_SESSION['puzzle']);
}

function showMessages($messages, $type = 'error')
{
    foreach ($messages as $msg) {
        echo '<div class="message message-' . e($type) . '"><span>' . e($msg) . '</span>'
            . '<i class="bi bi-x-lg" onclick="this.parentElement.remove();"></i></div>';
    }
}

/** @return never */
function jsonResponse($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function requireApiLogin()
{
    if (!isLoggedIn()) {
        jsonResponse(['error' => 'Login required'], 401);
    }
}

function requireApiCsrf()
{
    if (!csrfValid()) {
        jsonResponse(['error' => 'Invalid CSRF token'], 403);
    }
}
