<?php
// Simple CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$usersFile = 'users.json';

// Create users file if it doesn't exist
if (!file_exists($usersFile)) {
    file_put_contents($usersFile, '[]');
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$action = $input['action'] ?? '';

if ($action === 'register') {
    handleRegister($input);
} elseif ($action === 'login') {
    handleLogin($input);
} else {
    echo json_encode(['success' => false, 'message' => 'Unknown action']);
}

function handleRegister($data) {
    global $usersFile;
    
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $password = $data['password'] ?? '';
    
    if (empty($username) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    $users = json_decode(file_get_contents($usersFile), true) ?: [];
    
    foreach ($users as $user) {
        if ($user['email'] === $email) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            return;
        }
    }
    
    $newUser = [
        'id' => count($users) + 1,
        'username' => $username,
        'email' => $email,
        'phone' => $phone,
        'password' => $password, // Simple storage for demo
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $users[] = $newUser;
    
    if (file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT))) {
        unset($newUser['password']);
        echo json_encode(['success' => true, 'message' => 'Registration successful', 'user' => $newUser]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Save error']);
    }
}

function handleLogin($data) {
    global $usersFile;
    
    $identifier = trim($data['identifier'] ?? '');
    $password = $data['password'] ?? '';
    
    $users = json_decode(file_get_contents($usersFile), true) ?: [];
    
    $user = null;
    foreach ($users as $u) {
        if (($u['email'] === $identifier || $u['username'] === $identifier) && $u['password'] === $password) {
            $user = $u;
            break;
        }
    }
    
    if ($user) {
        unset($user['password']);
        echo json_encode(['success' => true, 'message' => 'Login successful', 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
    }
}
?>