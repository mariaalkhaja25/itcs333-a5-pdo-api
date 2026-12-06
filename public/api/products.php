<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = [];
}

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            if (!is_numeric($_GET['id']) || (int) $_GET['id'] <= 0) {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
                exit;
            }

            $id = (int) $_GET['id'];
            $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
            $stmt->execute([$id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
                exit;
            }

            http_response_code(200);
            echo json_encode([
                'id' => (int) $product['id'],
                'name' => $product['name'],
                'price' => (float) $product['price'],
                'stock' => (int) $product['stock']
            ]);
            exit;
        }

        $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products ORDER BY id ASC');
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $products = [];
        foreach ($rows as $row) {
            $products[] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'price' => (float) $row['price'],
                'stock' => (int) $row['stock']
            ];
        }

        http_response_code(200);
        echo json_encode($products);
        exit;

    case 'POST':
        $errors = [];

        $name = isset($data['name']) && is_string($data['name']) ? trim($data['name']) : '';
        if ($name === '' || strlen($name) > 100) {
            $errors['name'] = 'Invalid name';
        }

        if (!isset($data['price']) || is_bool($data['price']) || !is_numeric($data['price']) || (float) $data['price'] < 0) {
            $errors['price'] = 'Invalid price';
        }

        $stock = 0;
        if (isset($data['stock']) && $data['stock'] !== null) {
            if (is_bool($data['stock']) || !is_numeric($data['stock']) || (int) $data['stock'] != $data['stock'] || (int) $data['stock'] < 0) {
                $errors['stock'] = 'Invalid stock';
            } else {
                $stock = (int) $data['stock'];
            }
        }

        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode([
                'error' => 'validation',
                'fields' => $errors
            ]);
            exit;
        }

        $price = (float) $data['price'];

        $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
        $stmt->execute([$name, $price, $stock]);

        $id = (int) $pdo->lastInsertId();

        http_response_code(201);
        echo json_encode([
            'id' => $id,
            'name' => $name,
            'price' => $price,
            'stock' => $stock
        ]);
        exit;

        case 'PUT':
        if (!isset($_GET['id']) || !is_numeric($_GET['id']) || (int) $_GET['id'] <= 0) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }

        $id = (int) $_GET['id'];

        $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }

        $errors = [];

        $name = isset($data['name']) && is_string($data['name']) ? trim($data['name']) : '';
        if ($name === '' || strlen($name) > 100) {
            $errors['name'] = 'Invalid name';
        }

        if (!isset($data['price']) || is_bool($data['price']) || !is_numeric($data['price']) || (float) $data['price'] < 0) {
            $errors['price'] = 'Invalid price';
        }

        $stock = (int) $existing['stock'];
        if (isset($data['stock']) && $data['stock'] !== null) {
            if (is_bool($data['stock']) || !is_numeric($data['stock']) || (int) $data['stock'] != $data['stock'] || (int) $data['stock'] < 0) {
                $errors['stock'] = 'Invalid stock';
            } else {
                $stock = (int) $data['stock'];
            }
        }

        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode([
                'error' => 'validation',
                'fields' => $errors
            ]);
            exit;
        }

        $price = (float) $data['price'];

        $stmt = $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?');
        $stmt->execute([$name, $price, $stock, $id]);

        http_response_code(200);
        echo json_encode([
            'id' => $id,
            'name' => $name,
            'price' => $price,
            'stock' => $stock
        ]);
        exit;

        case 'DELETE':
        if (!isset($_GET['id']) || !is_numeric($_GET['id']) || (int) $_GET['id'] <= 0) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }

        $id = (int) $_GET['id'];

        $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }

        http_response_code(200);
        echo json_encode(['deleted' => true]);
        exit;

        default:
        http_response_code(405);
        echo json_encode(['error' => 'method not allowed']);
        exit;
}

