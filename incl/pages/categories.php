<?php
require_once 'incl/connect/connect.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: /');
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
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
            $stmt = $con->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->execute([$name]);
            $_SESSION['success'] = "Категория успешно добавлена!";
        } catch (PDOException $e) {
            $errors[] = "Ошибка при добавлении категории: " . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    $id = $_POST['id'] ?? 0;

    if ($id > 0) {
        try {
            $stmt = $con->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $stmt->execute([$id]);
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                $errors[] = "Невозможно удалить категорию, так как в ней есть товары!";
            } else {
                $stmt = $con->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['success'] = "Категория успешно удалена!";
            }
        } catch (PDOException $e) {
            $errors[] = "Ошибка при удалении категории: " . $e->getMessage();
        }
    }
}

$categories = $con->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление категориями - КофеПрофи</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>

    <div class="container">
        <h1>Управление категориями</h1>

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

        <!-- Add Category Form -->
        <div class="checkout-form">
            <h2>Добавить категорию</h2>
            <form method="POST">
                <input type="hidden" name="add_category" value="1">
                <div class="form-group">
                    <label for="name">Название категории *</label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="Напишите название категории..." value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Добавить категорию</button>
            </form>
        </div>

        <!-- Categories List -->
        <h2 style="margin-top: 40px;">Существующие категории</h2>
        <?php if (empty($categories)): ?>
            <div class="alert alert-warning">
                <p>Категории не найдены.</p>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($categories as $category): ?>
                    <div class="product-card">
                        <div class="product-info">
                            <h3 style="margin-bottom: 15px;"><?= htmlspecialchars($category['name']) ?></h3>
                            <p style="margin-bottom: 15px;">ID: <?= $category['id'] ?></p>
                            <div style="display: flex; gap: 10px; margin-top: 15px; align-items: center;">
                                <a href="/?p=edit_category&id=<?= $category['id'] ?>" class="btn btn-secondary">Изменить</a>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="id" value="<?= $category['id'] ?>">
                                    <input type="hidden" name="delete_category" value="1">
                                    <button type="submit" class="btn btn-danger" style="padding: 20px 20px;" onclick="return confirm('Вы уверены, что хотите удалить эту категорию?')">Удалить</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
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
                    if (form.querySelector('input[name="add_category"]')) {
                        if (!validateForm()) {
                            e.preventDefault();
                        }
                    }
                });
            }
        });
    </script>
</body>

</html>