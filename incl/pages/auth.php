<?php
require_once 'incl/connect/connect.php';

if (isset($_SESSION['user'])) {
    header("Location: /");
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email)) {
        $errors[] = "Email обязателен для заполнения.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Неверный формат почты.";
    }
    
    if (empty($password)) {
        $errors[] = "Пароль обязателен для заполнения.";
    }

    if (empty($errors)) {
        // Обновляем запрос, чтобы выбрать все нужные поля
        $stmt = $con->prepare("SELECT id, name, email, password, role, created_at FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (password_verify($password, $user['password'])) {
                unset($user['password']); // Удаляем пароль из массива
                $_SESSION['user'] = $user; // Сохраняем все данные в сессию
                header("Location: /");
                exit();
            } else {
                $errors[] = "Неверный логин или пароль.";
            }
        } else {
            $errors[] = "Неверный логин или пароль.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в аккаунт - КофеПрофи</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="container">
    <div class="auth-container">
        <h2>Вход в аккаунт</h2>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <div><?= $error ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="Введите ваш email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль *</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Введите пароль" required>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">Войти</button>
        </form>
        
        <div class="auth-links">
            <p>Нет аккаунта? <a href="/?p=reg">Зарегистрируйтесь</a></p>
            <p><a href="/">Вернуться на главную</a></p>
        </div>
    </div>
</div>

<script>
function validateForm() {
    const errorElements = document.querySelectorAll('.error-message');
    errorElements.forEach(el => el.remove());
    
    let isValid = true;

    const email = document.getElementById('email');
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email.value.trim()) {
        showError(email, 'Пожалуйста, введите email');
        isValid = false;
    } else if (!emailRegex.test(email.value)) {
        showError(email, 'Пожалуйста, введите корректный email');
        isValid = false;
    }

    const password = document.getElementById('password');
    if (!password.value) {
        showError(password, 'Пожалуйста, введите пароль');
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