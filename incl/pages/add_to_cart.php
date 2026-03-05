<?php
// Обработчик добавления товара в корзину
$errors = [];

// Проверяем, что запрос пришел методом POST или GET и содержит ID товара
if (($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['phone_id'])) || 
    ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id']))) {
    
    // Проверяем, авторизован ли пользователь
    if (!isset($_SESSION['user']['id'])) {
        header('Location: /?p=auth');
        exit;
    }

    $user_id = $_SESSION['user']['id'];
    
    // Получаем ID товара из POST или GET запроса
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $phone_id = (int)$_POST['phone_id'];
    } else {
        $phone_id = (int)$_GET['id'];
    }
    
    if ($phone_id <= 0) {
        $errors[] = "Некорректный ID товара.";
    }
    
    if (empty($errors)) {
        // Проверяем, существует ли товар
        $stmt = $con->prepare("SELECT id FROM products WHERE id = :phone_id");
        $stmt->bindParam(':phone_id', $phone_id, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() === 0) {
            $errors[] = "Товар не найден.";
        } else {
            // Проверяем, есть ли товар уже в корзине
            $stmt = $con->prepare("SELECT id, quantity FROM cart WHERE user_id = :user_id AND phone_id = :phone_id");
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':phone_id', $phone_id, PDO::PARAM_INT);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                // Товар уже в корзине, увеличиваем количество
                $cart_item = $stmt->fetch(PDO::FETCH_ASSOC);
                $new_quantity = $cart_item['quantity'] + 1;
                
                if ($new_quantity <= 99) {
                    $stmt = $con->prepare("UPDATE cart SET quantity = :quantity WHERE id = :id");
                    $stmt->bindParam(':quantity', $new_quantity, PDO::PARAM_INT);
                    $stmt->bindParam(':id', $cart_item['id'], PDO::PARAM_INT);
                    $stmt->execute();
                } else {
                    $errors[] = "Невозможно добавить больше товаров в корзину.";
                }
            } else {
                // Добавляем новый товар в корзину
                $quantity = 1;
                $stmt = $con->prepare("INSERT INTO cart (user_id, phone_id, quantity) VALUES (:user_id, :phone_id, :quantity)");
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $stmt->bindParam(':phone_id', $phone_id, PDO::PARAM_INT);
                $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
                $stmt->execute();
            }
        }
    }
    
    // Set success or error message
    if (empty($errors)) {
        $_SESSION['success'] = "";
    } else {
        $_SESSION['error'] = implode(" ", $errors);
    }
    
    // Перенаправляем в корзину
    header('Location: /?p=cart');
    exit;
} else {
    // Если запрос не POST или не содержит ID товара, перенаправляем в каталог
    header('Location: /?p=catalog');
    exit;
}
?>