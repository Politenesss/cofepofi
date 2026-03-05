<?php

if (!isset($_SESSION['user'])) {
    header('Location: /?p=auth');
    exit;
}

$user_id = $_SESSION['user']['id'];
$role = $_SESSION['user']['role'];
$errors = [];

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($order_id <= 0) {
    $_SESSION['error'] = "Некорректный ID заказа.";
    header('Location: /?p=orders');
    exit;
}

$query = $role === 'admin' ?
    "SELECT o.id, o.user_id, o.total_price, o.status, o.created_at, o.delivery_address, o.payment_method, o.recipient_name, o.recipient_phone, o.comment, u.email 
     FROM orders o 
     JOIN users u ON o.user_id = u.id 
     WHERE o.id = :order_id" :
    "SELECT id, user_id, total_price, status, created_at, delivery_address, payment_method, recipient_name, recipient_phone, comment
     FROM orders 
     WHERE id = :order_id AND user_id = :user_id";

$stmt = $con->prepare($query);
$stmt->bindParam(':order_id', $order_id);
if ($role !== 'admin') {
    $stmt->bindParam(':user_id', $user_id);
}
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['error'] = "Заказ не найден или доступ запрещен.";
    header('Location: /?p=orders');
    exit;
}

// Получаем товары заказа
$stmt = $con->prepare("
    SELECT oi.phone_id, SUM(oi.quantity) as quantity, oi.price, p.name, p.image
    FROM order_items oi
    JOIN products p ON oi.phone_id = p.id
    WHERE oi.order_id = :order_id
    GROUP BY oi.phone_id, oi.price, p.name, p.image
");
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Обработка изменения статуса (только для админа)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status']) && $role === 'admin') {
    $status = $_POST['status'] ?? 'processing';

    $validStatuses = ['processing', 'phoneleted', 'cancelled'];
    if (!in_array($status, $validStatuses)) {
        $errors[] = "Некорректный статус заказа.";
    }

    if (empty($errors)) {
        $stmt = $con->prepare("UPDATE orders SET status = :status WHERE id = :order_id");
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->execute();

        $_SESSION['success'] = "Статус заказа обновлен!";
    }

    header('Location: /?p=order&id=' . $order_id);
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заказ #<?= $order['id'] ?> - КофеПрофи</title>
</head>
<body>
    <div class="container">
        <h1>Заказ #<?= $order['id'] ?></h1>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <div><?= $error ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['success'] ?>
                <?php unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?= $_SESSION['error'] ?>
                <?php unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <div class="order-details">
            <div class="order-info">
                <p><strong>Дата заказа:</strong> <?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></p>
                <p><strong>Сумма:</strong> <?= number_format($order['total_price'], 0, '', ' ') ?> ₽</p>
                <p><strong>Статус:</strong> 
                    <span class="order-status <?= $order['status'] ?>">
                        <?php
                        $statusLabels = [
                            'processing' => 'В обработке',
                            'phoneleted' => 'Завершен',
                            'cancelled' => 'Отменен'
                        ];
                        echo $statusLabels[$order['status']] ?? $order['status'];
                        ?>
                    </span>
                </p>
                <p><strong>Получатель:</strong> <?= htmlspecialchars($order['recipient_name']) ?></p>
                <p><strong>Телефон:</strong> <?= htmlspecialchars($order['recipient_phone']) ?></p>
                <p><strong>Адрес доставки:</strong> <?= htmlspecialchars($order['delivery_address']) ?></p>
                <p><strong>Способ оплаты:</strong> 
                    <?php
                    $paymentMethods = [
                        'card' => 'Банковская карта',
                        'cash' => 'Наличные',
                        'transfer' => 'Банковский перевод'
                    ];
                    echo $paymentMethods[$order['payment_method']] ?? $order['payment_method'];
                    ?>
                </p>
                
                <?php if (!empty($order['comment'])): ?>
                    <p><strong>Комментарий:</strong> <?= htmlspecialchars($order['comment']) ?></p>
                <?php endif; ?>
                
                <?php if ($role === 'admin'): ?>
                    <p><strong>Email клиента:</strong> <?= htmlspecialchars($order['email']) ?></p>
                    
                    <form method="POST" style="margin-top: 20px;">
                        <input type="hidden" name="update_status" value="1">
                        
                        <div class="form-group">
                            <label for="status">Статус заказа:</label>
                            <select id="status" name="status" class="form-control" style="width: auto; display: inline-block; margin-right: 10px;">
                                <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>В обработке</option>
                                <option value="phoneleted" <?= $order['status'] === 'phoneleted' ? 'selected' : '' ?>>Завершен</option>
                                <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Отменен</option>
                            </select>
                            <button type="submit" class="btn btn-primary">Обновить статус</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
            
            <h2 style="margin-top: 30px;">Товары в заказе</h2>
            <div class="order-items">
                <?php foreach ($items as $item): ?>
                    <div class="order-item" style="display: flex; align-items: center; gap: 20px; padding: 20px; border-bottom: 1px solid #eee;">
                        <?php if (!empty($item['image'])): ?>
                            <img src="/assets/img/products/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: var(--border-radius);">
                        <?php else: ?>
                            <div style="width: 80px; height: 80px; background-color: #eee; border-radius: var(--border-radius); display: flex; align-items: center; justify-content: center;">
                                Нет фото
                            </div>
                        <?php endif; ?>
                        <div>
                            <h3><?= htmlspecialchars($item['name']) ?></h3>
                            <p>Количество: <?= $item['quantity'] ?></p>
                            <p>Цена: <?= number_format($item['price'], 0, '', ' ') ?> ₽</p>
                            <p><strong>Сумма: <?= number_format($item['quantity'] * $item['price'], 0, '', ' ') ?> ₽</strong></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div style="margin-top: 30px;">
            <a href="/?p=orders" class="btn btn-secondary">Назад к заказам</a>
        </div>
    </div>
    
    </body>
</html>