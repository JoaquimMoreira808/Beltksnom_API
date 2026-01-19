<?php
require_once 'config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

switch ($path) {
    case '/':
    case '/api':
        if ($method === 'GET') {
            $database = new Database();
            $conn = $database->getConnection();
            
            if ($conn) {
                try {
                    $stmt = $conn->query("SELECT COUNT(*) as user_count FROM user");
                    $userCount = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    $stmt = $conn->query("SELECT COUNT(*) as task_count FROM task");
                    $taskCount = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    echo json_encode([
                        'message' => 'Beltksnom API está funcionando!',
                        'version' => '1.0.0',
                        'database' => 'Conectado',
                        'users' => $userCount['user_count'],
                        'tasks' => $taskCount['task_count'],
                        'timestamp' => date('Y-m-d H:i:s')
                    ]);
                } catch (Exception $e) {
                    echo json_encode([
                        'message' => 'API funcionando',
                        'database' => 'Erro: ' . $e->getMessage(),
                        'timestamp' => date('Y-m-d H:i:s')
                    ]);
                }
            } else {
                echo json_encode([
                    'message' => 'API funcionando',
                    'database' => 'Falha na conexão',
                    'timestamp' => date('Y-m-d H:i:s')
                ]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
        }
        break;
    
    case '/auth/login':
        if ($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $database = new Database();
            $conn = $database->getConnection();
            
            try {
                $stmt = $conn->prepare("SELECT * FROM user WHERE email = ?");
                $stmt->execute([$data['email']]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user && password_verify($data['senha'], $user['senha'])) {
                    unset($user['senha']);
                    echo json_encode(['success' => true, 'user' => $user]);
                } else {
                    http_response_code(401);
                    echo json_encode(['error' => 'Credenciais inválidas']);
                }
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
        }
        break;
    
    case '/auth/register':
        if ($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $database = new Database();
            $conn = $database->getConnection();
            
            try {
                $hashedPassword = password_hash($data['senha'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO user (email, nome, senha, icon) VALUES (?, ?, ?, ?)");
                $stmt->execute([$data['email'], $data['nome'], $hashedPassword, $data['icon']]);
                $userId = $conn->lastInsertId();
                
                echo json_encode(['success' => true, 'user' => [
                    'id' => $userId,
                    'email' => $data['email'],
                    'nome' => $data['nome'],
                    'icon' => $data['icon']
                ]]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
        }
        break;
    
    case '/tasks/reorder':
        if ($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $database = new Database();
            $conn = $database->getConnection();
            
            try {
                $conn->beginTransaction();
                
                foreach ($data['task_ids'] as $index => $taskId) {
                    $stmt = $conn->prepare("UPDATE task SET ordem = ? WHERE id = ? AND user_id = ?");
                    $stmt->execute([$index, $taskId, $data['user_id']]);
                }
                
                $conn->commit();
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                $conn->rollBack();
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
        }
        break;
    
    case '/tasks':
        if ($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $database = new Database();
            $conn = $database->getConnection();
            
            try {
                // Primeiro insere a task sem dependência
                $stmt = $conn->prepare("INSERT INTO task (nome, descricao, deadline, user_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$data['nome'], $data['descricao'], $data['deadline'], $data['user_id']]);
                $taskId = $conn->lastInsertId();
                
                // Se houver dependência e não for auto-referência, atualiza
                if (!empty($data['id_dependencia']) && $data['id_dependencia'] != $taskId) {
                    $stmt = $conn->prepare("UPDATE task SET id_dependencia = ? WHERE id = ?");
                    $stmt->execute([$data['id_dependencia'], $taskId]);
                }
                
                echo json_encode(['success' => true, 'id' => $taskId]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
        }
        break;
    
    case '/users':
        if ($method === 'GET') {
            $database = new Database();
            $conn = $database->getConnection();
            
            try {
                $stmt = $conn->query("SELECT id, nome, email, icon FROM user ORDER BY nome");
                $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode($users);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
        }
        break;
    
    case (preg_match('/\/users\/(\d+)$/', $path, $matches) ? true : false):
        if ($method === 'PUT') {
            $userId = $matches[1];
            $data = json_decode(file_get_contents('php://input'), true);
            $database = new Database();
            $conn = $database->getConnection();
            
            try {
                $stmt = $conn->prepare("UPDATE user SET nome = ?, icon = ? WHERE id = ?");
                $stmt->execute([$data['nome'], $data['icon'], $userId]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
        }
        break;
    
    case (preg_match('/\/users\/(\d+)\/tasks/', $path, $matches) ? true : false):
        if ($method === 'GET') {
            $userId = $matches[1];
            $database = new Database();
            $conn = $database->getConnection();
            
            try {
                $stmt = $conn->prepare("SELECT * FROM task WHERE user_id = ? ORDER BY COALESCE(ordem, 999999), data_criacao");
                $stmt->execute([$userId]);
                $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode($tasks);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
        }
        break;
    
    case (preg_match('/\/tasks\/(\d+)$/', $path, $matches) ? true : false):
        if ($method === 'DELETE') {
            $taskId = $matches[1];
            $database = new Database();
            $conn = $database->getConnection();
            
            try {
                $stmt = $conn->prepare("DELETE FROM task WHERE id = ?");
                $stmt->execute([$taskId]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } elseif ($method === 'PUT') {
            $taskId = $matches[1];
            $data = json_decode(file_get_contents('php://input'), true);
            $database = new Database();
            $conn = $database->getConnection();
            
            try {
                $stmt = $conn->prepare("UPDATE task SET nome = ?, descricao = ?, deadline = ?, id_dependencia = ? WHERE id = ?");
                $stmt->execute([$data['nome'], $data['descricao'], $data['deadline'], $data['id_dependencia'], $taskId]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
        }
        break;
    
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint não encontrado']);
        break;
}
?>