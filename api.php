<?php
require __DIR__ . '/config.php';
$userId = requireLogin();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');
    $stock = $_GET['stock'] ?? 'all';
    $sort = $_GET['sort'] ?? 'newest';

    $sql = 'SELECT id, sku, name, quantity, price, updated_at FROM products WHERE user_id = ?';
    $params = [$userId];

    if ($search !== '') {
        $sql .= ' AND (sku LIKE ? OR name LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if ($stock === 'low') {
        $sql .= ' AND quantity <= 5';
    } elseif ($stock === 'available') {
        $sql .= ' AND quantity > 5';
    } elseif ($stock === 'out') {
        $sql .= ' AND quantity = 0';
    }

    $sortOptions = [
        'newest' => 'id DESC',
        'oldest' => 'id ASC',
        'name_asc' => 'name ASC',
        'name_desc' => 'name DESC',
        'quantity_asc' => 'quantity ASC, name ASC',
        'quantity_desc' => 'quantity DESC, name ASC',
        'price_asc' => 'price ASC, name ASC',
        'price_desc' => 'price DESC, name ASC',
    ];
    $sql .= ' ORDER BY ' . ($sortOptions[$sort] ?? $sortOptions['newest']);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse($stmt->fetchAll());
}

$data = requestData();

if ($method === 'POST') {
    $sku = trim($data['sku'] ?? '');
    $name = trim($data['name'] ?? '');
    $quantity = filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT);
    $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);

    if ($sku === '' || $name === '' || $quantity === false || $price === false || $quantity < 0 || $price < 0) {
        jsonResponse(['error' => 'Enter a SKU, item name, non-negative whole quantity, and non-negative price.'], 422);
    }
    try {
        $stmt = $pdo->prepare('INSERT INTO products (user_id, sku, name, quantity, price) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $sku, $name, $quantity, $price]);
        jsonResponse(['id' => (int) $pdo->lastInsertId(), 'message' => 'Item added.'], 201);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') jsonResponse(['error' => 'You already have an item with that SKU.'], 409);
        jsonResponse(['error' => 'Could not add item.'], 500);
    }
}

if ($method === 'PUT') {
    $id = (int) ($data['id'] ?? 0);
    $sku = trim($data['sku'] ?? '');
    $name = trim($data['name'] ?? '');
    $quantity = filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT);
    $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);

    if ($id < 1 || $sku === '' || $name === '' || $quantity === false || $price === false || $quantity < 0 || $price < 0) {
        jsonResponse(['error' => 'Please provide valid item details.'], 422);
    }
    try {
        $stmt = $pdo->prepare('UPDATE products SET sku = ?, name = ?, quantity = ?, price = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$sku, $name, $quantity, $price, $id, $userId]);
        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare('SELECT id FROM products WHERE id = ? AND user_id = ?');
            $check->execute([$id, $userId]);
            if (!$check->fetch()) jsonResponse(['error' => 'Item not found.'], 404);
        }
        jsonResponse(['message' => 'Item updated.']);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') jsonResponse(['error' => 'You already have another item with that SKU.'], 409);
        jsonResponse(['error' => 'Could not update item.'], 500);
    }
}

if ($method === 'PATCH') {
    $id = (int) ($data['id'] ?? 0);
    $delta = (int) ($data['delta'] ?? 0);
    $stmt = $pdo->prepare('UPDATE products SET quantity = GREATEST(0, quantity + ?) WHERE id = ? AND user_id = ?');
    $stmt->execute([$delta, $id, $userId]);
    jsonResponse(['message' => 'Stock updated.']);
}

if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    jsonResponse(['message' => 'Item deleted.']);
}

jsonResponse(['error' => 'Method not allowed.'], 405);
