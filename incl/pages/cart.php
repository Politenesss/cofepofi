<?php
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] === 'admin') {
  header('Location: /?p=auth');
  exit;
}

$user_id = $_SESSION['user']['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantity'])) {
  $cart_id = $_POST['cart_id'] ?? 0;
  $quantity = max(1, (int)($_POST['quantity'] ?? 1)); 
  
  $stmt = $con->prepare("SELECT id FROM cart WHERE id = :cart_id AND user_id = :user_id");
  $stmt->bindParam(':cart_id', $cart_id);
  $stmt->bindParam(':user_id', $user_id);
  $stmt->execute();
  
  if ($stmt->rowCount() > 0) {
    $stmt = $con->prepare("UPDATE cart SET quantity = :quantity WHERE id = :cart_id AND user_id = :user_id");
    $stmt->bindParam(':quantity', $quantity);
    $stmt->bindParam(':cart_id', $cart_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
  } else {
    $errors[] = "Недопустимая операция с корзиной.";
  }
  
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item'])) {
  $cart_id = $_POST['cart_id'] ?? 0;
  
  $stmt = $con->prepare("SELECT id FROM cart WHERE id = :cart_id AND user_id = :user_id");
  $stmt->bindParam(':cart_id', $cart_id);
  $stmt->bindParam(':user_id', $user_id);
  $stmt->execute();
  
  if ($stmt->rowCount() > 0) {
    $stmt = $con->prepare("DELETE FROM cart WHERE id = :cart_id AND user_id = :user_id");
    $stmt->bindParam(':cart_id', $cart_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
  } else {
    $errors[] = "Недопустимая операция с корзиной.";
  }
  
}

$stmt = $con->prepare("
    SELECT c.id AS cart_id, c.quantity, p.id AS phone_id, p.name, p.price, p.image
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
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корзина - КофеПрофи</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="container">
    <h1>Корзина</h1>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= $error ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($cart_items)): ?>
        <div class="alert alert-warning">
            <p>Ваша корзина пуста.</p>
            <a href="/?p=catalog" class="btn btn-primary">Перейти в каталог</a>
        </div>
    <?php else: ?>
        <div class="cart-table-container">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Товар</th>
                        <th>Цена</th>
                        <th>Количество</th>
                        <th>Сумма</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                        <tr class="cart-item-row">
                            <td data-label="Товар">
                                <div class="cart-item-content">
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="/assets/img/products/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="cart-item-image">
                                    <?php else: ?>
                                        <div class="cart-item-image-placeholder">
                                            Нет фото
                                        </div>
                                    <?php endif; ?>
                                    <div class="cart-item-details">
                                        <a href="/?p=single&id=<?= $item['phone_id'] ?>" class="cart-item-name">
                                            <?= htmlspecialchars($item['name']) ?>
                                        </a>
                                        <div class="cart-item-price-mobile">
                                            <?= number_format($item['price'], 0, '', ' ') ?> ₽
                                        </div>
                                    </div>
                                </div>
                                <div class="cart-item-actions-mobile">
                                    <div class="cart-item-quantity-mobile">
                                        <form method="POST" class="quantity-control">
                                            <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                            <input type="hidden" name="update_quantity" value="1">
                                            <button type="button" class="btn btn-secondary qty-btn" onclick="updateQuantity(<?= $item['cart_id'] ?>, -1)">-</button>
                                            <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" class="form-control qty-input" id="quantity-<?= $item['cart_id'] ?>">
                                            <button type="button" class="btn btn-secondary qty-btn" onclick="updateQuantity(<?= $item['cart_id'] ?>, 1)">+</button>
                                            <button type="submit" class="btn btn-primary qty-update">Обновить</button>
                                        </form>
                                    </div>
                                    <div class="cart-item-delete-mobile">
                                        <form method="POST">
                                            <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                            <input type="hidden" name="remove_item" value="1">
                                            <button type="submit" class="btn btn-danger" onclick="return confirm('Вы уверены, что хотите удалить этот товар из корзины?')">
                                                Удалить
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Цена">
                                <?= number_format($item['price'], 0, '', ' ') ?> ₽
                            </td>
                            <td data-label="Количество">
                                <form method="POST" class="quantity-control">
                                    <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                    <input type="hidden" name="update_quantity" value="1">
                                    <button type="button" class="btn btn-secondary qty-btn" onclick="updateQuantity(<?= $item['cart_id'] ?>, -1)">-</button>
                                    <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" class="form-control qty-input" id="quantity-<?= $item['cart_id'] ?>">
                                    <button type="button" class="btn btn-secondary qty-btn" onclick="updateQuantity(<?= $item['cart_id'] ?>, 1)">+</button>
                                    <button type="submit" class="btn btn-primary qty-update">Обновить</button>
                                </form>
                            </td>
                            <td data-label="Сумма">
                                <?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> ₽
                            </td>
                            <td data-label="Действия">
                                <form method="POST">
                                    <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                    <input type="hidden" name="remove_item" value="1">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Вы уверены, что хотите удалить этот товар из корзины?')">
                                        Удалить
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="cart-summary">
            <h3>Итого</h3>
            <div class="cart-total">
                <span>Общая сумма:</span>
                <span><?= number_format($total_price, 0, '', ' ') ?> ₽</span>
            </div>
            <a href="/?p=checkout_page" class="btn btn-primary btn-block">Оформить заказ</a>
        </div>
    <?php endif; ?>
</div>

<script>
function updateQuantity(cartId, change) {
    const input = document.getElementById(`quantity-${cartId}`);
    let value = parseInt(input.value) || 1;
    value += change;
    if (value < 1) value = 1;
    input.value = value;

    const form = input.closest('form');
    if (form) {
        form.submit();
    }
}
</script>

</body>
</html>