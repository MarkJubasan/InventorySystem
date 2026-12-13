<?php
require __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$data = requestData();

if ($action === 'session' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (empty($_SESSION['user_id'])) {
        jsonResponse(['loggedIn' => false]);
    }
    jsonResponse([
        'loggedIn' => true,
        'user' => ['id' => (int) $_SESSION['user_id'], 'name' => $_SESSION['user_name'], 'email' => $_SESSION['user_email']]
    ]);
}

if ($action === 'signup' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($data['name'] ?? '');
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        jsonResponse(['error' => 'Enter your name, a valid email, and a password with at least 8 characters.'], 422);
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $pdo->lastInsertId();
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        jsonResponse(['message' => 'Account created.', 'user' => ['name' => $name, 'email' => $email]]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            jsonResponse(['error' => 'That email is already registered.'], 409);
        }
        jsonResponse(['error' => 'Could not create account.'], 500);
    }
}

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    $stmt = $pdo->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['error' => 'Incorrect email or password.'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    jsonResponse(['message' => 'Logged in.', 'user' => ['name' => $user['name'], 'email' => $user['email']]]);
}

if ($action === 'logout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    jsonResponse(['message' => 'Logged out.']);
}

jsonResponse(['error' => 'Invalid authentication request.'], 404);
