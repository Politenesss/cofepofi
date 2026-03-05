<?php
if (!isset($_SESSION['user'])) {
    header('Location: /?p=auth');
    exit;
}

$user_id = $_SESSION['user']['id'];
$role = $_SESSION['user']['role'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status']) && $role === 'admin') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? 'processing';
    
    if ($order_id <= 0) {
        $errors[] = "Некорректный ID заказа.";
    }
    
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
    
    header('Location: /?p=orders');
    exit;
}

$showSuccessModal = false;
$orderId = 0;
if (isset($_GET['payment']) && $_GET['payment'] === 'success' && isset($_GET['order_id'])) {
    $showSuccessModal = true;
    $orderId = intval($_GET['order_id']);
    
    unset($_SESSION['success']);
    
    if (isset($_SESSION['current_order_id']) && $_SESSION['current_order_id'] == $orderId && isset($_SESSION['order_data'])) {
        $orderData = $_SESSION['order_data'];
        
        try {
            $con->beginTransaction();
            
            $stmt = $con->prepare("
                INSERT INTO order_items (order_id, phone_id, quantity, price)
                VALUES (:order_id, :phone_id, :quantity, :price)
            ");

            foreach ($orderData['cart_items'] as $item) {
                $stmt->bindParam(':order_id', $orderId);
                $stmt->bindParam(':phone_id', $item['phone_id']);
                $stmt->bindParam(':quantity', $item['quantity']);
                $stmt->bindParam(':price', $item['price']);
                $stmt->execute();
            }
            
            // Очищаем корзину после успешной оплаты
            $stmt = $con->prepare("DELETE FROM cart WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            // Завершаем транзакцию
            $con->commit();
            
            // Удаляем данные заказа из сессии
            unset($_SESSION['current_order_id']);
            unset($_SESSION['order_data']);
        } catch (Exception $e) {
            // Откатываем транзакцию в случае ошибки
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            error_log("Error adding items to order: " . $e->getMessage());
            $errors[] = "Ошибка при обработке заказа. Пожалуйста, свяжитесь с администратором.";
        }
    }
}

// Получаем заказы пользователя (для админа — все заказы)
$query = $role === 'admin' ?
    "SELECT o.id, o.user_id, o.total_price, o.status, o.created_at, o.delivery_address, o.payment_method, o.recipient_name, o.recipient_phone, o.comment, u.email 
     FROM orders o 
     JOIN users u ON o.user_id = u.id 
     ORDER BY o.created_at DESC" :
    "SELECT o.id, o.user_id, o.total_price, o.status, o.created_at, o.delivery_address, o.payment_method, o.recipient_name, o.recipient_phone, o.comment
     FROM orders o 
     WHERE o.user_id = :user_id 
     ORDER BY o.id DESC";

$stmt = $con->prepare($query);
if ($role !== 'admin') {
    $stmt->bindParam(':user_id', $user_id);
}
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $role === 'admin' ? 'Все заказы' : 'История заказов' ?> - КофеПрофи</title>
    <style>
        /* Модальное окно */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: #fff;
            margin: 15% auto;
            padding: 20px;
            border-radius: 10px;
            width: 80%;
            max-width: 500px;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
        }

        .success-icon {
            font-size: 48px;
            color: #27ae60;
            margin-bottom: 20px;
        }

        .btn-modal {
            background-color: #1877f2;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 20px;
        }

        .btn-modal:hover {
            background-color: #166fe5;
        }
    </style>
</head>
<body>

<!-- Модальное окно успеха -->
<div id="successModal" class="modal" style="<?= $showSuccessModal ? 'display: block;' : 'display: none;' ?>">
    <div class="modal-content">
        <span class="close">&times;</span>
        <div class="success-icon">✓</div>
        <h2>Заказ успешно оформлен!</h2>
        <p>Ваш заказ №<?= $orderId ?> был успешно оплачен и передан в обработку.</p>
        <p>Мы свяжемся с вами в ближайшее время для подтверждения деталей доставки.</p>
        <button class="btn-modal" onclick="closeModal()">Продолжить</button>
    </div>
</div>

<div class="container">
    <h1><?= $role === 'admin' ? 'Все заказы' : 'История заказов' ?></h1>
    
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
    
    <?php if (empty($orders)): ?>
        <div class="alert alert-warning">
            <p>У вас пока нет заказов.</p>
            <a href="/?p=catalog" class="btn btn-primary">Перейти в каталог</a>
        </div>
    <?php else: ?>
        <div class="orders-list">
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <h3><a href="/?p=order&id=<?= $order['id'] ?>">Заказ #<?= $order['id'] ?></a></h3>
                            <p>Дата: <?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></p>
                        </div>
                        <div class="order-status <?= $order['status'] ?>">
                            <?php
                            $statusLabels = [
                                'processing' => 'В обработке',
                                'phoneleted' => 'Завершен',
                                'cancelled' => 'Отменен'
                            ];
                            echo $statusLabels[$order['status']] ?? $order['status'];
                            ?>
                        </div>
                    </div>
                    
                    <div class="order-details">
                        <p><strong>Сумма:</strong> <?= number_format($order['total_price'], 0, '', ' ') ?> ₽</p>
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
                            
                            <form method="POST" style="margin-top: 15px;">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <input type="hidden" name="update_status" value="1">
                                
                                <div class="form-group" style="display: flex; align-items: center; gap: 10px;">
                                    <label for="status_<?= $order['id'] ?>">Статус:</label>
                                    <select id="status_<?= $order['id'] ?>" name="status" class="form-control" style="width: auto;">
                                        <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>В обработке</option>
                                        <option value="phoneleted" <?= $order['status'] === 'phoneleted' ? 'selected' : '' ?>>Завершен</option>
                                        <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Отменен</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary">Обновить</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    // Функции для работы с модальным окном
    function closeModal() {
        document.getElementById('successModal').style.display = 'none';
    }

    // Закрытие модального окна при клике вне его области
    window.onclick = function(event) {
        var modal = document.getElementById('successModal');
        if (event.target == modal) {
            closeModal();
        }
    }

    // Закрытие модального окна при нажатии на клавишу Esc
    document.onkeydown = function(evt) {
        evt = evt || window.event;
        var isEscape = false;
        if ("key" in evt) {
            isEscape = (evt.key === "Escape" || evt.key === "Esc");
        } else {
            isEscape = (evt.keyCode === 27);
        }
        if (isEscape) {
            closeModal();
        }
    };

    // Закрытие модального окна при клике на крестик
    document.addEventListener('DOMContentLoaded', function() {
        var closeBtn = document.querySelector('.close');
        if (closeBtn) {
            closeBtn.onclick = function() {
                closeModal();
            }
        }
        
        // Автоматически показываем модальное окно при загрузке страницы, если нужно
        <?php if ($showSuccessModal): ?>
        document.getElementById('successModal').style.display = 'block';
        <?php endif; ?>
    });
</script>

</body>
</html>