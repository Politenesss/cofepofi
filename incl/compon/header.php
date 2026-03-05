<?php
session_start();
$user_id = $_SESSION['user'] ?? null;
$role = $_SESSION['user']['role'] ?? null;
$page = $_GET['p'] ?? 'home';
?>

<link rel="stylesheet" href="assets/css/style.css">
<script src="./assets/js/header.js" defer></script>
<script src="./assets/js/menu.js" defer></script>
<script src="./assets/js/slider.js" defer></script>
<script src="./assets/js/accordion.js" defer></script>
<script src="./assets/js/modal.js" defer></script>
<script src="./assets/js/effects.js" defer></script>
<?php if ($page === 'home' || !isset($_GET['p'])): ?>
<script src="./assets/js/home.js" defer></script>
<?php endif; ?>

<header>
    <div class="container">
        <div class="logo">
            <img src="assets/img/logo.svg" alt="Логотип КофеПрофи">
            <a href="/">КофеПрофи</a>
        </div>

        <nav id="site-nav" class="nav_pages" aria-label="Основная навигация">
            <?php if ($role !== 'admin'): ?>
                <a href="./#about">О нас</a>
                <a href="./?p=catalog">Каталог</a>
                <a href="/#promo">Акция</a>
                <a href="/#reviews">Отзывы</a>
                <a href="/#queans">Вопрос/ответ</a>
            <?php endif; ?>
        </nav>
        <div class="header-controls">
            


            <div class="header_buttons always-visible">
                <?php if (!$user_id): ?>
                    <a class="btn-primary btn auth-btn" href="?p=auth">Войти</a>
                    <a class="btn-secondary btn auth-btn" href="?p=reg">Регистрация</a>
                <?php else: ?>
                    <?php if ($role === 'admin'): ?>
                        <a class="btn-secondary btn" href="?p=categories">Категории</a>
                        <a class="btn-secondary btn" href="?p=add">Добавить</a>
                        <a class="btn-secondary btn" href="?p=orders">Заказы</a>
                    <?php else: ?>
                        <a class="btn-secondary btn" href="?p=orders">Заказы</a>
                        <a class="btn-secondary btn btn-img" href="?p=profile" style="display: flex; align-items: center; justify-content: center; padding: 10px 15px; min-height: 48px;"><img src="assets/img/profile.svg" alt=""></a>
                        <a href="?p=cart" class="btn btn-secondary btn-img" aria-label="Корзина" style="display: flex; align-items: center; justify-content: center; padding: 10px 15px; min-height: 48px;"><img src="assets/img/cart.svg" alt="Корзина" style="width: 24px;"></a>
                    <?php endif; ?>
                    <a class="btn-secondary btn" href="?p=logout">Выйти</a>
                <?php endif; ?>
            </div>
            <button class="burger-menu" type="button" aria-controls="site-nav" aria-expanded="false" aria-label="Открыть меню">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>
