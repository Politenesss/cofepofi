<?php
require_once 'incl/connect/connect.php';

// Проверка на админа
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: /');
    exit();
}

// Проверка наличия ID
if (!isset($_GET['id'])) {
    header("Location: /?p=categories");
    exit();
}

$id = $_GET['id'];

// Получение текущих данных категории
$stmt = $con->prepare("SELECT * FROM categories WHERE id = :id");
$stmt->execute(['id' => $id]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    header("Location: /?p=categories");
    exit();
}

$errors = [];

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');

    if (empty($name)) {
        $errors[] = "Название категории не может быть пустым!";
    } elseif (strlen($name) < 2) {
        $errors[] = "Название категории должно содержать минимум 2 символа.";
    } elseif (strlen($name) > 50) {
        $errors[] = "Название категории не должно превышать 50 символов.";
    }

    if (empty($errors)) {
        try {
            $update = $con->prepare("UPDATE categories SET name = ? WHERE id = ?");
            $update->execute([$name, $id]);
            
            $_SESSION['success'] = "Категория успешно обновлена!";
            header("Location: /?p=categories");
            exit();
        } catch (PDOException $e) {
            $errors[] = "Ошибка при обновлении категории: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать категорию - КофеПрофи</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="container">
    <h1>Редактировать категорию</h1>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= $error ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error">
            <?= $error ?>
        </div>
    <?php endif; ?>
    
    <div class="checkout-form">
        <form method="POST">
            <div class="form-group">
                <label for="name">Название категории *</label>
                <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? $category['name'] ?? '') ?>" required>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                <a href="/?p=categories" class="btn btn-secondary">Отмена</a>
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
        showError(name, 'Пожалуйста, введите название категории');
        isValid = false;
    } else if (name.value.trim().length < 2) {
        showError(name, 'Название категории должно содержать минимум 2 символа');
        isValid = false;
    } else if (name.value.trim().length > 50) {
        showError(name, 'Название категории не должно превышать 50 символов');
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