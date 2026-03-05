<?php

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] === 'admin') {
    header('Location: /?p=auth');
    exit;
}

$user_id = $_SESSION['user']['id'];

unset($_SESSION['success']);

$stmt = $con->prepare("
    SELECT c.quantity, p.id AS phone_id, p.name, p.price, p.image
    FROM cart c
    JOIN products p ON c.phone_id = p.id
    WHERE c.user_id = :user_id
");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_price = 0;
foreach ($cart_items as $item) {
    $total_price += $item['price'] * $item['quantity'];
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {
    $recipient_name = trim($_POST['recipient_name'] ?? '');
    $recipient_phone = trim($_POST['recipient_phone'] ?? '');
    $delivery_address = trim($_POST['delivery_address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'card';
    $comment = trim($_POST['comment'] ?? '');
    $privacy_policy = $_POST['privacy_policy'] ?? '';
    $processing = $_POST['processing'] ?? '';
    
    if (empty($recipient_name)) {
        $errors[] = 'Имя получателя обязательно для заполнения';
    } elseif (strlen($recipient_name) < 2) {
        $errors[] = 'Имя получателя должно содержать минимум 2 символа';
    }
    
    if (empty($recipient_phone)) {
        $errors[] = 'Телефон получателя обязателен для заполнения';
    } elseif (!preg_match('/^[\+]?[0-9\s\-\(\)]{10,20}$/', $recipient_phone)) {
        $errors[] = 'Введите корректный номер телефона';
    }
    
    if (empty($delivery_address)) {
        $errors[] = 'Адрес доставки обязателен для заполнения';
    } elseif (strlen($delivery_address) < 10) {
        $errors[] = 'Адрес доставки должен содержать минимум 10 символов';
    }

    $valid_payment_methods = ['card', 'cash'];
    if (!in_array($payment_method, $valid_payment_methods)) {
        $errors[] = 'Выбран недопустимый способ оплаты';
    }

    if (empty($privacy_policy)) {
        $errors[] = 'Необходимо согласиться с политикой конфиденциальности';
    }
    
    if (empty($processing)) {
        $errors[] = 'Необходимо согласиться на обработку персональных данных';
    }

    if (empty($cart_items)) {
        $errors[] = 'Корзина пуста';
    }

    if (empty($errors)) {
        try {
            // Начинаем транзакцию
            $con->beginTransaction();

            // Создаем заказ (без добавления товаров)
            $stmt = $con->prepare("
                INSERT INTO orders (user_id, total_price, delivery_address, payment_method, recipient_name, recipient_phone, comment)
                VALUES (:user_id, :total_price, :delivery_address, :payment_method, :recipient_name, :recipient_phone, :comment)
            ");
            
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':total_price', $total_price);
            $stmt->bindParam(':delivery_address', $delivery_address);
            $stmt->bindParam(':payment_method', $payment_method);
            $stmt->bindParam(':recipient_name', $recipient_name);
            $stmt->bindParam(':recipient_phone', $recipient_phone);
            $stmt->bindParam(':comment', $comment);
            $stmt->execute();
            
            $order_id = $con->lastInsertId();

            // Сохраняем ID заказа и данные заказа в сессию для использования после оплаты
            $_SESSION['current_order_id'] = $order_id;
            $_SESSION['order_data'] = [
                'cart_items' => $cart_items,
                'total_price' => $total_price,
                'delivery_address' => $delivery_address,
                'payment_method' => $payment_method,
                'recipient_name' => $recipient_name,
                'recipient_phone' => $recipient_phone,
                'comment' => $comment
            ];

            // Завершаем транзакцию
            $con->commit();

            // Добавляем товары в заказ
            $stmt = $con->prepare("
                INSERT INTO order_items (order_id, phone_id, quantity, price)
                VALUES (:order_id, :phone_id, :quantity, :price)
            ");

            foreach ($cart_items as $item) {
                $stmt->bindParam(':order_id', $order_id);
                $stmt->bindParam(':phone_id', $item['phone_id']);
                $stmt->bindParam(':quantity', $item['quantity']);
                $stmt->bindParam(':price', $item['price']);
                $stmt->execute();
            }

            // Очищаем корзину
            $stmt = $con->prepare("DELETE FROM cart WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();

            // Завершаем транзакцию
            $con->commit();

            $_SESSION['success'] = 'Заказ успешно оформлен!';
            header('Location: /?p=orders&order_id=' . $order_id . '&payment=success');
            exit;
        } catch (Exception $e) {
            // Откатываем транзакцию в случае ошибки
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            // Логируем ошибку для отладки
            error_log("Order creation error: " . $e->getMessage());
            $_SESSION['error'] = 'Произошла ошибка при оформлении заказа: ' . $e->getMessage();
            header('Location: /?p=cart');
            exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оформление заказа - КофеПрофи</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="container">
    <h1>Оформление заказа</h1>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= $error ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?= $_SESSION['error'] ?>
            <?php unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    

    
    <div class="checkout-form">
        <form method="POST">
            <div class="form-group">
                <label for="recipient_name">Имя получателя *</label>
                <input type="text" id="recipient_name" name="recipient_name" class="form-control" placeholder="Введите имя получателя" value="<?= htmlspecialchars($_POST['recipient_name'] ?? $_SESSION['user']['name'] ?? '') ?>" required>
            </div>
            
            <div class="form-group">
                <label for="recipient_phone">Телефон получателя *</label>
                <input type="tel" id="recipient_phone" name="recipient_phone" class="form-control" value="<?= htmlspecialchars($_POST['recipient_phone'] ?? '') ?>" placeholder="Введите телефон получателя" required>
            </div>
            
            <div class="form-group">
                <label for="delivery_address">Адрес доставки *</label>
                <textarea id="delivery_address" name="delivery_address" class="form-control" rows="3" placeholder="Введите адрес доставки" required><?= htmlspecialchars($_POST['delivery_address'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="payment_method">Способ оплаты *</label>
                <select id="payment_method" name="payment_method" class="form-control" required>
                    <option value="card" <?= (($_POST['payment_method'] ?? '') === 'card') ? 'selected' : '' ?>>Банковская карта</option>
                    <option value="cash" <?= (($_POST['payment_method'] ?? '') === 'cash') ? 'selected' : '' ?>>Наличные при получении</option>
                    <!-- <option value="transfer">Банковский перевод</option> -->
                </select>
            </div>
            
            <div class="form-group">
                <label for="comment">Комментарий к заказу</label>
                <textarea id="comment" name="comment" class="form-control" rows="3" placeholder="Введите комментарий к заказу"><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="privacy_policy" name="privacy_policy" <?= (!empty($_POST['privacy_policy'])) ? 'checked' : '' ?> required>
                    <label for="privacy_policy">Я согласен с <a href="privacy.pdf" target="_blank">политикой конфиденциальности</a> *</label>
                </div>
            </div>
            
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="processing" name="processing" <?= (!empty($_POST['processing'])) ? 'checked' : '' ?> required>
                    <label for="processing">Я согласен на обработку персональных данных *</label>
                </div>
            </div>
            
            <div class="cart-summary">
                <h3>Ваш заказ</h3>
                <?php foreach ($cart_items as $item): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <div>
                            <?= htmlspecialchars($item['name']) ?> × <?= $item['quantity'] ?>
                        </div>
                        <div>
                            <?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> ₽
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="cart-total">
                    <span>Итого:</span>
                    <span><?= number_format($total_price, 0, '', ' ') ?> ₽</span>
                </div>
                
                <button type="submit" name="confirm_order" class="btn btn-primary btn-block">Подтвердить заказ</button>
            </div>
        </form>
    </div>
</div>

<script>
function validateForm() {
    const errorElements = document.querySelectorAll('.error-message');
    errorElements.forEach(el => el.remove());
    
    let isValid = true;

    const recipientName = document.getElementById('recipient_name');
    if (!recipientName.value.trim()) {
        showError(recipientName, 'Пожалуйста, введите имя получателя');
        isValid = false;
    } else if (recipientName.value.trim().length < 2) {
        showError(recipientName, 'Имя получателя должно содержать минимум 2 символа');
        isValid = false;
    }

    const recipientPhone = document.getElementById('recipient_phone');
    const phoneRegex = /^[\+]?[0-9\s\-\(\)]{10,20}$/;
    if (!recipientPhone.value.trim()) {
        showError(recipientPhone, 'Пожалуйста, введите телефон получателя');
        isValid = false;
    } else if (!phoneRegex.test(recipientPhone.value)) {
        showError(recipientPhone, 'Пожалуйста, введите корректный номер телефона');
        isValid = false;
    }

    const deliveryAddress = document.getElementById('delivery_address');
    if (!deliveryAddress.value.trim()) {
        showError(deliveryAddress, 'Пожалуйста, введите адрес доставки');
        isValid = false;
    } else if (deliveryAddress.value.trim().length < 10) {
        showError(deliveryAddress, 'Адрес доставки должен содержать минимум 10 символов');
        isValid = false;
    }

    const paymentMethod = document.getElementById('payment_method');
    if (!paymentMethod.value) {
        showError(paymentMethod, 'Пожалуйста, выберите способ оплаты');
        isValid = false;
    }

    const privacyPolicy = document.getElementById('privacy_policy');
    if (!privacyPolicy.checked) {
        showError(privacyPolicy, 'Необходимо согласиться с политикой конфиденциальности');
        isValid = false;
    }

    const processing = document.getElementById('processing');
    if (!processing.checked) {
        showError(processing, 'Необходимо согласиться на обработку персональных данных');
        isValid = false;
    }
    
    return isValid;
}

function showError(inputElement, message) {
    const errorDiv = document.createElement('div');
    errorDiv.className = 'error-message';
    errorDiv.style.color = 'red';
    errorDiv.style.fontSize = '0.9rem';
    errorDiv.style.marginTop = '5px';
    errorDiv.textContent = message;

    if (inputElement.type === 'checkbox') {
        inputElement.parentNode.parentNode.insertBefore(errorDiv, inputElement.parentNode.nextSibling);
    } else {
        inputElement.parentNode.insertBefore(errorDiv, inputElement.nextSibling);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
            }
        });
    }
});
</script>
</body>
</html>