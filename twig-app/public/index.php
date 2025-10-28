<?php
// Simple front controller for TicketApp (Twig)
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/functions.php';

session_start();

// Setup Twig
$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twig = new \Twig\Environment($loader, [
    'cache' => false,
]);

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Route map
if ($uri === '/' ) {
    echo $twig->render('landing.twig', []);
    exit;
}

if ($uri === '/auth/login') {
    $error = null;
    if ($method === 'POST') {
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        if (!$email || !$password) {
            $error = 'Please provide email and password.';
        } else {
            // Mock auth: accept any credentials
            $_SESSION['ticketapp_session'] = ['email' => $email, 'token' => base64_encode($email . '::token')];
            // Also set localStorage token via inline script and redirect to dashboard
            echo $twig->render('auth/login_success.twig', ['email' => $email]);
            exit;
        }
    }
    echo $twig->render('auth/login.twig', ['error' => $error]);
    exit;
}

if ($uri === '/auth/signup') {
    $error = null;
    if ($method === 'POST') {
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        if (!$email || !$password) {
            $error = 'Please provide email and password.';
        } else {
            // Mock signup: accept and sign in
            $_SESSION['ticketapp_session'] = ['email' => $email, 'token' => base64_encode($email . '::token')];
            echo $twig->render('auth/signup_success.twig', ['email' => $email]);
            exit;
        }
    }
    echo $twig->render('auth/signup.twig', ['error' => $error]);
    exit;
}

if ($uri === '/auth/logout') {
    session_unset();
    session_destroy();
    // Clear localStorage and redirect
    echo $twig->render('auth/logout.twig');
    exit;
}

// Protected pages: check session
if (!isset($_SESSION['ticketapp_session']) && in_array($uri, ['/dashboard', '/tickets', '/tickets/create', '/tickets/edit', '/tickets/delete'])) {
    header('Location: /auth/login');
    exit;
}

if ($uri === '/dashboard') {
    $tickets = load_tickets();
    $total = count($tickets);
    $open = array_filter($tickets, fn($t) => $t['status'] === 'open');
    $closed = array_filter($tickets, fn($t) => $t['status'] === 'closed');
    echo $twig->render('dashboard.twig', [
        'total' => $total,
        'open' => count($open),
        'closed' => count($closed),
        'email' => $_SESSION['ticketapp_session']['email'] ?? null,
    ]);
    exit;
}

// Tickets CRUD
if ($uri === '/tickets') {
    $tickets = load_tickets();
    echo $twig->render('tickets.twig', ['tickets' => $tickets]);
    exit;
}

if ($uri === '/tickets/create' && $method === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $status = trim($_POST['status'] ?? 'open');
    $description = trim($_POST['description'] ?? '');
    $err = null;
    if (!$title) $err = 'Title is required.';
    if (!in_array($status, ['open','in_progress','closed'])) $err = 'Status must be open, in_progress or closed.';
    if ($err) {
        $_SESSION['flash_error'] = $err;
        header('Location: /tickets');
        exit;
    }
    $tickets = load_tickets();
    $ticket = ['id' => time() . rand(100,999), 'title' => $title, 'status' => $status, 'description' => $description];
    array_unshift($tickets, $ticket);
    save_tickets($tickets);
    $_SESSION['flash_success'] = 'Ticket created';
    header('Location: /tickets');
    exit;
}

if ($uri === '/tickets/edit' && $method === 'POST') {
    $id = $_POST['id'] ?? null;
    $title = trim($_POST['title'] ?? '');
    $status = trim($_POST['status'] ?? 'open');
    $description = trim($_POST['description'] ?? '');
    $err = null;
    if (!$title) $err = 'Title is required.';
    if (!in_array($status, ['open','in_progress','closed'])) $err = 'Status must be open, in_progress or closed.';
    if ($err) { $_SESSION['flash_error'] = $err; header('Location: /tickets'); exit; }
    $tickets = load_tickets();
    foreach ($tickets as &$t) {
        if ($t['id'] == $id) { $t['title'] = $title; $t['status'] = $status; $t['description'] = $description; }
    }
    save_tickets($tickets);
    $_SESSION['flash_success'] = 'Ticket updated';
    header('Location: /tickets');
    exit;
}

if ($uri === '/tickets/delete' && $method === 'POST') {
    $id = $_POST['id'] ?? null;
    $tickets = load_tickets();
    $tickets = array_filter($tickets, fn($t) => $t['id'] != $id);
    save_tickets(array_values($tickets));
    $_SESSION['flash_success'] = 'Ticket deleted';
    header('Location: /tickets');
    exit;
}

// Unknown route -> 404
http_response_code(404);
echo $twig->render('404.twig');
