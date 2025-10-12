<?php
header('Content-Type: application/json');
session_start();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Функция для чтения пользователей из JSON
function readUsers() {
    if (!file_exists('users.json')) {
        file_put_contents('users.json', json_encode([]));
    }
    return json_decode(file_get_contents('users.json'), true) ?? [];
}

// Функция для записи пользователей в JSON
function writeUsers($users) {
    file_put_contents('users.json', json_encode($users, JSON_PRETTY_PRINT));
}

// Функция для хеширования пароля
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Функция для проверки пароля
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

switch ($action) {
    case 'register':
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $password = $_POST['password'] ?? '';
        
        $users = readUsers();
        
        // Проверка на существующего пользователя
        foreach ($users as $user) {
            if ($user['email'] === $email) {
                echo json_encode(['success' => false, 'message' => 'Пользователь с таким email уже существует!']);
                exit;
            }
            if ($user['username'] === $username) {
                echo json_encode(['success' => false, 'message' => 'Пользователь с таким логином уже существует!']);
                exit;
            }
        }
        
        // Создание нового пользователя
        $newUser = [
            'id' => uniqid(),
            'username' => $username,
            'email' => $email,
            'phone' => $phone,
            'password' => hashPassword($password),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $users[] = $newUser;
        writeUsers($users);
        
        echo json_encode(['success' => true, 'message' => 'Регистрация успешна!']);
        break;
        
    case 'login':
        $identifier = $_POST['identifier'] ?? '';
        $password = $_POST['password'] ?? '';
        
        $users = readUsers();
        $user = null;
        
        // Поиск пользователя по email или username
        foreach ($users as $u) {
            if ($u['email'] === $identifier || $u['username'] === $identifier) {
                $user = $u;
                break;
            }
        }
        
        if ($user && verifyPassword($password, $user['password'])) {
            $_SESSION['user'] = $user;
            echo json_encode([
                'success' => true, 
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email']
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Неверные учетные данные!']);
        }
        break;
        
    case 'logout':
        session_destroy();
        echo json_encode(['success' => true]);
        break;
        
    case 'check':
        if (isset($_SESSION['user'])) {
            echo json_encode(['success' => true, 'user' => $_SESSION['user']]);
        } else {
            echo json_encode(['success' => false]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
}
?>