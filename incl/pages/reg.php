<?php
require_once 'incl/connect/connect.php';

// Перенаправление, если уже вошёл
if (isset($_SESSION['user'])) {
    header("Location: /");
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $privacy_policy = $_POST['privacy_policy'] ?? '';

    if (empty($name)) {
        $errors[] = "Имя обязательно для заполнения.";
    } elseif (strlen($name) < 2) {
        $errors[] = "Имя должно содержать минимум 2 символа.";
    } elseif (strlen($name) > 50) {
        $errors[] = "Имя не должно превышать 50 символов.";
    }
    
    if (empty($email)) {
        $errors[] = "Email обязателен для заполнения.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Неверный формат почты.";
    } elseif (strlen($email) > 100) {
        $errors[] = "Email не должен превышать 100 символов.";
    }
    
    if (empty($password)) {
        $errors[] = "Пароль обязателен для заполнения.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Пароль должен содержать минимум 6 символов.";
    } elseif (strlen($password) > 100) {
        $errors[] = "Пароль не должен превышать 100 символов.";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Пароли не совпадают.";
    }
    
    if (empty($privacy_policy)) {
        $errors[] = "Необходимо согласиться с обработкой персональных данных.";
    }
    
    if (empty($errors)) {
        $stmt = $con->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "Пользователь с такой почтой уже существует.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $con->prepare("INSERT INTO users (name, email, password) VALUES (:name, :email, :password)");
            $result = $stmt->execute([
                'name' => $name,
                'email' => $email,
                'password' => $hashed_password
            ]);
            
            if ($result) {
                header("Location: /?p=auth");
                exit();
            } else {
                $errors[] = "Ошибка при регистрации. Попробуйте позже.";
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
    <title>Регистрация - КофеПрофи</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="container">
    <div class="auth-container">
        <h2>Регистрация</h2>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <div><?= $error ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="name">Имя *</label>
                <input type="text" id="name" name="name" class="form-control" placeholder="Введите ваше имя" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="Введите ваш email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль *</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Введите пароль" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Подтверждение пароля *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Подтвердите пароль" required>
            </div>
            
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="privacy_policy" name="privacy_policy" <?= (!empty($_POST['privacy_policy'])) ? 'checked' : '' ?> required>
                    <label for="privacy_policy">Я согласен с <a href="privacy.pdf" download target="_blank">политикой конфиденциальности</a> и на обработку персональных данных *</label>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">Зарегистрироваться</button>
        </form>
        
        <div class="auth-links">
            <p>Уже есть аккаунт? <a href="/?p=auth">Войдите</a></p>
            <p><a href="/">Вернуться на главную</a></p>
        </div>
    </div>
</div>

<script>
function validateForm() {
    const errorElements = document.querySelectorAll('.error-message');
    errorElements.forEach(el => el.remove());
    
    let isValid = true;
    
    const name = document.getElementById('name');
    if (!name.value.trim()) {
        showError(name, 'Пожалуйста, введите ваше имя');
        isValid = false;
    } else if (name.value.trim().length < 2) {
        showError(name, 'Имя должно содержать минимум 2 символа');
        isValid = false;
    } else if (name.value.trim().length > 50) {
        showError(name, 'Имя не должно превышать 50 символов');
        isValid = false;
    }
    
    const email = document.getElementById('email');
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email.value.trim()) {
        showError(email, 'Пожалуйста, введите email');
        isValid = false;
    } else if (!emailRegex.test(email.value)) {
        showError(email, 'Пожалуйста, введите корректный email');
        isValid = false;
    } else if (email.value.trim().length > 100) {
        showError(email, 'Email не должен превышать 100 символов');
        isValid = false;
    }
    
    const password = document.getElementById('password');
    if (!password.value) {
        showError(password, 'Пожалуйста, введите пароль');
        isValid = false;
    } else if (password.value.length < 6) {
        showError(password, 'Пароль должен содержать минимум 6 символов');
        isValid = false;
    } else if (password.value.length > 100) {
        showError(password, 'Пароль не должен превышать 100 символов');
        isValid = false;
    }
    
    const confirmPassword = document.getElementById('confirm_password');
    if (!confirmPassword.value) {
        showError(confirmPassword, 'Пожалуйста, подтвердите пароль');
        isValid = false;
    } else if (password.value !== confirmPassword.value) {
        showError(confirmPassword, 'Пароли не совпадают');
        isValid = false;
    }
    
    const privacyPolicy = document.getElementById('privacy_policy');
    if (!privacyPolicy.checked) {
        showError(privacyPolicy, 'Необходимо согласиться с обработкой персональных данных');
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