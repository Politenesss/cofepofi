<?php

// Проверка на админа
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: /');
    exit();
}

// Проверка наличия ID
if (!isset($_GET['id'])) {
    echo "ID товара не указан";
    exit();
}

$id = $_GET['id'];

// Получение текущих данных товара
$stmt = $con->prepare("SELECT * FROM products WHERE id = :id");
$stmt->execute(['id' => $id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo "Товар не найден";
    exit();
}

// Получение категорий
$categories = $con->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? 0;
    $disc_price = isset($_POST['disc_price_toggle']) ? ($_POST['disc_price'] ?? 0) : 0;
    $category_id = $_POST['category_id'] ?? 1;

    if (empty($name)) {
        $errors[] = "Название товара обязательно для заполнения.";
    } elseif (strlen($name) < 2) {
        $errors[] = "Название товара должно содержать минимум 2 символа.";
    } elseif (strlen($name) > 100) {
        $errors[] = "Название товара не должно превышать 100 символов.";
    }
    
    if (empty($price) || !is_numeric($price) || $price <= 0) {
        $errors[] = "Цена должна быть положительным числом.";
    } elseif ($price > 999999) {
        $errors[] = "Цена не должна превышать 999999.";
    }
    
    if (isset($_POST['disc_price_toggle']) && !empty($disc_price)) {
        if (!is_numeric($disc_price) || $disc_price < 0) {
            $errors[] = "Цена со скидкой должна быть неотрицательным числом.";
        } elseif ($disc_price > $price) {
            $errors[] = "Цена со скидкой не может быть больше обычной цены.";
        }
    }
    
    if (empty($category_id) || !is_numeric($category_id) || $category_id <= 0) {
        $errors[] = "Категория обязательна для выбора.";
    }
    
    if (!empty($description) && strlen($description) > 1000) {
        $errors[] = "Описание не должно превышать 1000 символов.";
    }

    $imgName = $product['image']; // по умолчанию — старое изображение

    // Загрузка нового изображения
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $image = $_FILES['image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $maxFileSize = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($image['type'], $allowedTypes)) {
            $errors[] = "Недопустимый формат изображения. Разрешены только JPG, PNG, GIF.";
        } elseif ($image['size'] > $maxFileSize) {
            $errors[] = "Размер изображения не должен превышать 5MB.";
        }
    }

    // Если нет ошибок, обновляем в базе
    if (empty($errors)) {
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $image = $_FILES['image'];
            $imgName = time() . '_' . basename($image['name']);
            $uploadPath = $_SERVER['DOCUMENT_ROOT'] . '/assets/img/products/' . $imgName;
            
            if (move_uploaded_file($image['tmp_name'], $uploadPath)) {
                // Удаление старого изображения, если оно было
                if (!empty($product['image'])) {
                    $oldImagePath = $_SERVER['DOCUMENT_ROOT'] . '/assets/img/products/' . $product['image'];
                    if (file_exists($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
            } else {
                $errors[] = "Ошибка при загрузке файла!";
            }
        }

        if (empty($errors)) {
            try {
                $update = $con->prepare("UPDATE products SET name = ?, description = ?, price = ?, disc_price = ?, category_id = ?, image = ? WHERE id = ?");
                $update->execute([$name, $description, $price, $disc_price, $category_id, $imgName, $id]);
                
                $_SESSION['success'] = "Товар успешно обновлен!";
                header("Location: /?p=catalog");
                exit();
            } catch (PDOException $e) {
                $errors[] = "Ошибка при обновлении товара: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать товар - КофеПрофи</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="container">
    <h1>Редактировать товар</h1>
    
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
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="name">Название *</label>
                <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? $product['name'] ?? '') ?>" placeholder="Введите название товара" required>
            </div>
            
            <div class="form-group">
                <label for="category_id">Категория *</label>
                <select id="category_id" name="category_id" class="form-control" required>
                    <option value="">Выберите категорию</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['id'] ?>" <?= (($_POST['category_id'] ?? $product['category_id'] ?? '') == $category['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="price">Цена *</label>
                <input type="number" id="price" name="price" class="form-control" min="0" step="0.01" value="<?= htmlspecialchars($_POST['price'] ?? $product['price'] ?? '') ?>" placeholder="Введите цену товара" required>
            </div>
            
            <div class="form-group">
                <label for="disc_price_toggle">
                    <input type="checkbox" id="disc_price_toggle" name="disc_price_toggle" <?= (!empty($_POST['disc_price_toggle']) || (isset($product['disc_price']) && $product['disc_price'] > 0)) ? 'checked' : '' ?>> Цена со скидкой
                </label>
            </div>
            
            <div class="form-group" id="disc_price_group" style="<?= (!empty($_POST['disc_price_toggle']) || (isset($product['disc_price']) && $product['disc_price'] > 0)) ? 'display: block;' : 'display: none;' ?>">
                <label for="disc_price">Цена со скидкой</label>
                <input type="number" id="disc_price" name="disc_price" class="form-control" min="0" step="0.01" value="<?= htmlspecialchars($_POST['disc_price'] ?? $product['disc_price'] ?? 0) ?>" placeholder="Введите цену со скидкой">
            </div>
            
            <div class="form-group">
                <label for="description">Описание</label>
                <textarea id="description" name="description" class="form-control" rows="5" placeholder="Введите описание товара"><?= htmlspecialchars($_POST['description'] ?? $product['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="image">Изображение</label>
                <input type="file" id="image" name="image" class="form-control" placeholder="Выберите изображение товара">
                <?php if (!empty($product['image'])): ?>
                    <div style="margin-top: 10px;">
                        <img src="/assets/img/products/<?= htmlspecialchars($product['image']) ?>" alt="Текущее изображение" style="max-width: 200px; border-radius: 8px;">
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                <a href="/?p=catalog" class="btn btn-secondary">Отмена</a>
            </div>
        </form>
    </div>
</div>

<script>
function validateForm() {
    const errorElements = document.querySelectorAll('.error-message');
    errorElements.forEach(el => el.remove());
    
    let isValid = true;

    const name = document.getElementById('name');
    if (!name.value.trim()) {
        showError(name, 'Пожалуйста, введите название товара');
        isValid = false;
    } else if (name.value.trim().length < 2) {
        showError(name, 'Название товара должно содержать минимум 2 символа');
        isValid = false;
    } else if (name.value.trim().length > 100) {
        showError(name, 'Название товара не должно превышать 100 символов');
        isValid = false;
    }

    const price = document.getElementById('price');
    if (!price.value || parseFloat(price.value) <= 0) {
        showError(price, 'Пожалуйста, введите корректную цену');
        isValid = false;
    } else if (parseFloat(price.value) > 999999) {
        showError(price, 'Цена не должна превышать 999999');
        isValid = false;
    }

    const discPriceGroup = document.getElementById('disc_price_group');
    const discPrice = document.getElementById('disc_price');
    const discPriceToggle = document.getElementById('disc_price_toggle');
    if (discPriceToggle && discPriceToggle.checked && discPriceGroup.style.display !== 'none') {
        if (discPrice.value && (parseFloat(discPrice.value) < 0 || parseFloat(discPrice.value) > parseFloat(price.value))) {
            showError(discPrice, 'Цена со скидкой должна быть от 0 до обычной цены');
            isValid = false;
        }
    }

    const category = document.getElementById('category_id');
    if (!category.value) {
        showError(category, 'Пожалуйста, выберите категорию');
        isValid = false;
    }

    const description = document.getElementById('description');
    if (description.value.length > 1000) {
        showError(description, 'Описание не должно превышать 1000 символов');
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

    inputElement.parentNode.insertBefore(errorDiv, inputElement.nextSibling);
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const toggle = document.getElementById('disc_price_toggle');
    const discPriceGroup = document.getElementById('disc_price_group');
    
    if (toggle) {
        toggle.addEventListener('change', function() {
            discPriceGroup.style.display = this.checked ? 'block' : 'none';
        });
    }
    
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