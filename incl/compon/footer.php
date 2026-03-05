<?php
$user_id = $_SESSION['user'] ?? null;
$role = $_SESSION['user']['role'] ?? null;

$categories = [];
if (isset($con)) {
    try {
        $categories = $con->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $categories = [];
    }
}
?>

<link rel="stylesheet" href="assets/css/style.css">

<? if($role != 'admin') { ?>
<footer>
    <div class="container">
        <div class="footer-wrapper">
            <div class="footer-top">
                <div class="footer-brand">
                    <div class="footer-logo">
                        <h2>☕ КофеПрофи</h2>
                    </div>
                    <p class="footer-description">Интернет-магазин кофемашин с гарантией качества и быстрой доставкой по всей России.</p>
                    <div class="footer-contact">
                        <div class="contact-item">
                            <span>+7 (800) 123-45-67</span>
                        </div>
                        <div class="contact-item">
                            <span>info@cofeprofi.ru</span>
                        </div>
                        <div class="contact-item">
                            <span>Казань, ул. Спартаковская, 6</span>
                        </div>
                    </div>
                </div>
                
                <div class="footer-links">
                    <div class="footer-column">
                        <h3 class="footer-column-title">Покупателям</h3>
                        <ul class="footer-menu">
                            <li><a href="/#about"><i class="fas fa-chevron-right"></i> О нас</a></li>
                            <li><a href="/#promo"><i class="fas fa-chevron-right"></i> Акции</a></li>
                            <li><a href="/#reviews"><i class="fas fa-chevron-right"></i> Отзывы</a></li>
                            <li><a href="/#queans"><i class="fas fa-chevron-right"></i> Вопрос/ответ</a></li>
                            <li><a href="/delivery"><i class="fas fa-chevron-right"></i> Доставка</a></li>
                            <li><a href="/warranty"><i class="fas fa-chevron-right"></i> Гарантия</a></li>
                        </ul>
                    </div>
                    
                    <div class="footer-column">
                        <h3 class="footer-column-title">Категории</h3>
                        <ul class="footer-menu">
                            <?php foreach ($categories as $category): ?>
                                <li><a href="/?p=catalog&filter=<?= $category['id'] ?>"><i class="fas fa-chevron-right"></i> <?= htmlspecialchars($category['name']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <div class="footer-column">
                        <h3 class="footer-column-title">Соцсети</h3>
                        <div class="social-links">
                            <a href="https://vk.com" aria-label="ВКонтакте" class="social-link">
                                <img src="assets/img/socials/vk.svg" alt="ВКонтакте" class="social-icon">
                            </a>
                            <a href="https://web.telegram.org/" aria-label="Telegram" class="social-link">
                                <img src="assets/img/socials/tg.svg" alt="Telegram" class="social-icon">
                            </a>
                        </div>
                        <!-- <div class="footer-newsletter">
                            <h4>Подписка на новости</h4>
                            <p>Получайте скидки и новости</p>
                            <form class="newsletter-form">
                                <input type="email" placeholder="Ваш email" class="newsletter-input">
                                <button type="submit" class="newsletter-btn"><i class="fas fa-paper-plane"></i></button>
                            </form>
                        </div> -->
                    </div>
                </div>
            </div>
            
            
            <div class="footer-bottom">
                <div class="footer-bottom-content">
                    <p class="copyright">&copy; 2025 КофеПрофи. Все права защищены.</p>
                    <div class="footer-bottom-links">
                        <a href="privacy.pdf" download><i class="fas fa-file-contract"></i> Политика конфиденциальности</a>
                        <a href="offer.pdf" download><i class="fas fa-file-signature"></i> Договор оферты</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
<?}?>