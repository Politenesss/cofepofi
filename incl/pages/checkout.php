<?php

// Проверяем, авторизован ли пользователь
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] === 'admin') {
    $_SESSION['error'] = 'Не авторизован';
    header('Location: /?p=auth');
    exit;
}

// Если кто-то попал на эту страницу напрямую, перенаправляем на корзину
header('Location: /?p=cart');
exit;
?>