<?php
$errors = [];

if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
}

$phone = null;
if (isset($_GET['id'])) {
    $phone_id = (int)$_GET['id'];

    if ($phone_id > 0) {
        $stmt = $con->prepare('SELECT * FROM products WHERE id = :id');
        $stmt->execute(["id" => $phone_id]);
        $phone = $stmt->fetch();
        
        if (!$phone) {
            $errors[] = "Товар не найден.";
        }
    } else {
        $errors[] = "Некорректный ID товара.";
    }
} else {
    $errors[] = "ID товара не указан.";
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $phone ? htmlspecialchars($phone['name']) : 'Товар не найден' ?> - КофеПрофи</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="container">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= $error ?></div>
            <?php endforeach; ?>
            <div style="margin-top: 20px;">
                <a href="/?p=catalog" class="btn btn-primary">Вернуться в каталог</a>
            </div>
        </div>
    <?php elseif ($phone): ?>
        <div class="product-details">
            <div class="product-images">
                <img src="/assets/img/products/<?= htmlspecialchars($phone['image']) ?>" alt="<?= htmlspecialchars($phone['name']) ?>" class="main-image">
            </div>
            
            <div class="product-content">
                <h1><?= htmlspecialchars($phone['name']) ?></h1>
                
                <div class="price">
                    <?php if (isset($phone['disc_price']) && $phone['disc_price'] > 0): ?>
                        <?= number_format($phone['disc_price'], 0, '', ' ') ?> ₽
                        <span class="old-price"><?= number_format($phone['price'], 0, '', ' ') ?> ₽</span>
                    <?php else: ?>
                        <?= number_format($phone['price'], 0, '', ' ') ?> ₽
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($phone['description'])): ?>
                    <div class="description">
                        <?php 
                        $description = htmlspecialchars($phone['description']);
                        $descriptionLength = mb_strlen($description, 'UTF-8');
                        if ($descriptionLength > 400): ?>
                            <div id="shortDescription"><?= mb_substr($description, 0, 220, 'UTF-8') ?>... <button id="toggleDescription" class="btn btn-link" style="padding: 5px; margin-left: 5px; font-size: 12px;">Показать полностью</button></div>
                            <div id="fullDescription" style="display: none;"><?= $description ?> <button id="hideDescription" class="btn btn-link" style="padding: 5px; margin-left: 5px; font-size: 12px;">Скрыть</button></div>
                        <?php else: ?>
                            <?= nl2br($description) ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <div class="product-meta">
                    <div><strong>ID товара:</strong> <?= $phone['id'] ?></div>
                    <?php
                    $categoryName = 'Не указана';
                    try {
                        $stmt = $con->prepare('SELECT name FROM categories WHERE id = :category_id');
                        $stmt->execute(['category_id' => $phone['category_id']]);
                        $category = $stmt->fetch(PDO::FETCH_ASSOC);
                        if ($category) {
                            $categoryName = $category['name'];
                        }
                    } catch (PDOException $e) {
                    }
                    ?>
                    <div><strong>Категория:</strong> <?= htmlspecialchars($categoryName) ?></div>
                </div>
                
                <div style="margin-top: 30px;">
                    <a href="/?p=add_to_cart&id=<?= $phone['id'] ?>" class="btn btn-primary" style="margin-right: 10px;">
                        Добавить в корзину
                    </a>
                    <a href="/?p=catalog" class="btn btn-secondary">
                        Вернуться в каталог
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-error">
            <p>Товар не найден.</p>
            <div style="margin-top: 20px;">
                <a href="/?p=catalog" class="btn btn-primary">Вернуться в каталог</a>
            </div>
        </div>
    <?php endif; ?>
</div>

</body>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleButton = document.getElementById('toggleDescription');
    const hideButton = document.getElementById('hideDescription');
    const shortDescription = document.getElementById('shortDescription');
    const fullDescription = document.getElementById('fullDescription');
    
    if (toggleButton) {
        toggleButton.addEventListener('click', function() {
            shortDescription.style.display = 'none';
            fullDescription.style.display = 'block';
        });
    }
    
    if (hideButton) {
        hideButton.addEventListener('click', function() {
            fullDescription.style.display = 'none';
            shortDescription.style.display = 'block';
        });
    }
});
</script>
</html>