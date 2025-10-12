<?php
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$user_id = $_POST['user_id'] ?? $_GET['user_id'] ?? '';

// Функция для получения файла пользователя
function getUserContentFile($user_id) {
    return "watches{$user_id}.json";
}

// Функция для чтения контента пользователя
function readUserContent($user_id) {
    $filename = getUserContentFile($user_id);
    if (!file_exists($filename)) {
        // Создаем пустой файл если не существует
        $defaultContent = [
            'watched' => [],
            'watchlist' => [],
            'favorites' => []
        ];
        file_put_contents($filename, json_encode($defaultContent));
    }
    return json_decode(file_get_contents($filename), true) ?? [
        'watched' => [],
        'watchlist' => [],
        'favorites' => []
    ];
}

// Функция для записи контента пользователя
function writeUserContent($user_id, $content) {
    $filename = getUserContentFile($user_id);
    file_put_contents($filename, json_encode($content, JSON_PRETTY_PRINT));
}

switch ($action) {
    case 'toggle':
        $content_id = intval($_POST['content_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        
        if (!$user_id || !$content_id || !in_array($status, ['watched', 'watchlist', 'favorites'])) {
            echo json_encode(['success' => false, 'message' => 'Неверные параметры']);
            exit;
        }
        
        $userContent = readUserContent($user_id);
        $index = array_search($content_id, $userContent[$status]);
        
        if ($index !== false) {
            // Удаляем из списка
            array_splice($userContent[$status], $index, 1);
            $action = 'removed';
        } else {
            // Добавляем в список
            $userContent[$status][] = $content_id;
            $action = 'added';
        }
        
        writeUserContent($user_id, $userContent);
        echo json_encode(['success' => true, 'action' => $action]);
        break;
        
    default:
        // Возвращаем контент пользователя
        if (!$user_id) {
            echo json_encode(['success' => false, 'message' => 'User ID required']);
            exit;
        }
        
        $userContent = readUserContent($user_id);
        echo json_encode($userContent);
}
?>