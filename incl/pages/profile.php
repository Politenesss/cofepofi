<?php
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] === 'admin'){
    header('Location: /');
}

$user = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - КофеПрофи</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="container">
    <div class="profile-header">
        <div class="profile-info">
            <h2><?= htmlspecialchars($user['name']) ?></h2>
            <p>Email: <?= htmlspecialchars($user['email']) ?></p>
            <p>Дата регистрации: <?= date('d.m.Y', strtotime($user['created_at'])) ?></p>
        </div>
    </div>
    
    <div class="profile-actions">
        <a href="/?p=orders" class="btn btn-primary">История заказов</a>
        <a href="/?p=logout" class="btn btn-secondary">Выйти</a>
    </div>
</div>

</body>
</html>