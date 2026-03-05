<?php
if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin') {
    header('Location: /?p=catalog');
}

if (isset($_GET['id']) && isset($_GET['del'])) {
    try {
        $id = $_GET['id'];
        $stmt = $con->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id])->fetch();
        header("Location: /");
    } catch (PDOException $e) {
        echo "При удаление произошла ошибка", $e;
    }
}

try {
    $stmt = $con->prepare('SELECT * FROM products WHERE disc_price > 0 ORDER BY RAND() LIMIT 3');
    $stmt->execute();
    $hotProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $hotProducts = [];
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>КофеПрофи - Лучшие кофемашины по выгодным ценам</title>
</head>

<body>

    <section class="hero">
        <div class="container">
            <h1>Лучшие кофемашины по выгодным ценам</h1>
            <p>Официальная гарантия, быстрая доставка и эксклюзивные предложения только для вас</p>
            <a href="/?p=catalog" class="btn btn-primary">Выбрать кофемашину</a>
        </div>
    </section>

    <section id="promo" class="container">
        <div class="promo-header">
            <h2 class="promo-title">Горячие предложения</h2>
            <!-- <p class="promo-subtitle">Эксклюзивные скидки только для вас</p> -->
        </div>
        <div class="promo-grid">
            <?php foreach ($hotProducts as $index => $product): ?>
                <? if ($product["image"] == null) {
                    continue;
                } ?>
                <div class="promo-card">
                    <div class="promo-card-inner">
                        <div class="promo-image-container">
                            <?php
                            $discountPercent = 0;
                            if (isset($product['disc_price']) && $product['disc_price'] > 0 && $product['price'] > 0) {
                                $discountPercent = round((($product['price'] - $product['disc_price']) / $product['price']) * 100);
                            }
                            ?>
                            
                            <?php if ($discountPercent > 0): ?>
                                <span class="promo-badge">-<?php echo $discountPercent; ?>%</span>
                            <?php endif; ?>
                            
                            <?php if (!empty($product['image'])): ?>
                                <img src="/assets/img/products/<?= htmlspecialchars($product['image']) ?>"
                                    alt="<?= htmlspecialchars($product['name']) ?>" class="promo-image">
                            <?php else: ?>
                                <img src="/assets/img/products/default.jpg"
                                    alt="<?= htmlspecialchars($product['name']) ?>" class="promo-image">
                            <?php endif; ?>
                        </div>
                        <div class="promo-content">
                            <h3 class="promo-product-title"><?= htmlspecialchars($product['name']) ?></h3>
                            
                            <div class="promo-pricing">
                                <?php if (isset($product['disc_price']) && $product['disc_price'] > 0): ?>
                                    <div class="promo-price-container">
                                        <span class="promo-current-price"><?= number_format($product['disc_price'], 0, '', ' ') ?> ₽</span>
                                        <span class="promo-original-price"><?= number_format($product['price'], 0, '', ' ') ?> ₽</span>
                                    </div>
                                <?php else: ?>
                                    <div class="promo-price-container">
                                        <span class="promo-current-price"><?= number_format($product['price'], 0, '', ' ') ?> ₽</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="promo-actions">
                                <a href="/?p=single&id=<?= $product['id'] ?>" class="btn btn-view">Подробнее</a>
                                <a href="/?p=add_to_cart&id=<?= $product['id'] ?>" class="btn btn-primary promo-add-to-cart">
                                    <i class="fas fa-shopping-cart"></i> В корзину
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

</body>

</html>


<section id="reviews" class="container">
    <h2 class="section-title">Отзывы клиентов</h2>
    <div class="reviews-wrapper">
        <div class="testimonial-slider">
            <div class="slider-container">
                <div class="testimonial-slide active">
                    <div class="review-card">
                        <div class="review-header">
                            <div class="review-avatar">АП</div>
                            <div class="review-info">
                                <h3 class="review-author">Анна Петрова</h3>
                                <div class="review-rating">
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                </div>
                            </div>
                        </div>
                        <div class="review-content">
                            <p>Заказала кофемашину, доставили быстро, все работает отлично. Спасибо за хорошее обслуживание!</p>
                        </div>
                    </div>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="review-avatar">ИС</div>
                            <div class="review-info">
                                <h3 class="review-author">Иван Смирнов</h3>
                                <div class="review-rating">
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                </div>
                            </div>
                        </div>
                        <div class="review-content">
                            <p>Покупал кофемашину для работы, очень доволен качеством и быстрой доставкой. Рекомендую!</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-slide">
                    <div class="review-card">
                        <div class="review-header">
                            <div class="review-avatar">МК</div>
                            <div class="review-info">
                                <h3 class="review-author">Марина Козлова</h3>
                                <div class="review-rating">
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star">★</span>
                                </div>
                            </div>
                        </div>
                        <div class="review-content">
                            <p>Отличный магазин! Купила кофемашину для кухни, все устроило. Особенно порадовала упаковка подарком.</p>
                        </div>
                    </div>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="review-avatar">АВ</div>
                            <div class="review-info">
                                <h3 class="review-author">Алексей Волков</h3>
                                <div class="review-rating">
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                </div>
                            </div>
                        </div>
                        <div class="review-content">
                            <p>Уже второй раз заказываю кофемашину здесь. Всегда все вовремя, товар качественный. Спасибо за скидку на следующую покупку!</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-slide">
                    <div class="review-card">
                        <div class="review-header">
                            <div class="review-avatar">ЕС</div>
                            <div class="review-info">
                                <h3 class="review-author">Елена Сидорова</h3>
                                <div class="review-rating">
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                </div>
                            </div>
                        </div>
                        <div class="review-content">
                            <p>Купила новую кофемашину, работает отлично. Быстрая доставка, все пришло в целости. Советую!</p>
                        </div>
                    </div>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="review-avatar">ДП</div>
                            <div class="review-info">
                                <h3 class="review-author">Дмитрий Попов</h3>
                                <div class="review-rating">
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star filled">★</span>
                                    <span class="star">★</span>
                                </div>
                            </div>
                        </div>
                        <div class="review-content">
                            <p>Заказывал кофемашину с гарантией. Понравилось обслуживание и скорость обработки заказа.</p>
                        </div>
                    </div>
                </div>
            </div>
            <button class="slider-arrow prev">&#10094;</button>
            <button class="slider-arrow next">&#10095;</button>
            <div class="slider-indicators">
                <span class="indicator active" data-slide="0"></span>
                <span class="indicator" data-slide="1"></span>
                <span class="indicator" data-slide="2"></span>
            </div>
        </div>
    </div>
</section>

<section id="contacts" class="container">
    <div class="contact-container">
        <div class="contact-row">
            <div class="contact-card">
                <p>📱 <strong>Телефон:</strong> <a href="tel:+78001234567"
                        class="contact-link">+7 (800) 123-45-67</a></p>
            </div>
            <div class="contact-card">
                <p>✉️ <strong>Email:</strong> <a href="mailto:info@aiomi.ru"
                        class="contact-link">info@cofeprofi.ru</a></p>
            </div>
            <div class="contact-card">
                <p>📍 <strong>Адрес:</strong> <a href="#"
                        class="contact-link">Казань, ул. Спартаковская, 6</a></p>
            </div>
        </div>
        <div class="contact-row">
            <div class="contact-card">
                <p>🕒 <strong>Режим работы:</strong> <span class="contact-span">Пн-Пт: 9:00-21:00</span></p>
            </div>
            <div class="contact-card">
                <p>💬 <strong>Служба поддержки:</strong> <span class="contact-span">24/7 онлайн</span></p>
            </div>
        </div>
        <div class="map-container">
            <iframe src="https://yandex.ru/map-widget/v1/?ll=49.129305%2C55.778246&z=17&pt=37.625882,55.753625,pm2rdm"
                width="100%" height="250px" frameborder="0" allowfullscreen class="map-frame">
            </iframe>
        </div>
    </div>
</section>

<section id="queans" class="container">
    <h2 class="section-title">Вопросы и ответы</h2>
    <div class="accordion">
        <div class="accordion-item">
            <div class="accordion-header">
                <span>Какие способы оплаты доступны?</span>
            </div>
            <div class="accordion-content">
                <p>Мы принимаем оплату банковскими картами (VISA, MasterCard), наличными при получении, а также
                    банковскими переводами.</p>
            </div>
        </div>
        <div class="accordion-item">
            <div class="accordion-header">
                <span>Сколько времени занимает доставка?</span>
            </div>
            <div class="accordion-content">
                <p>Доставка по Москве осуществляется в течение 1-2 дней. В регионы России — от 2 до 7 дней в зависимости
                    от удаленности.</p>
            </div>
        </div>
        <div class="accordion-item">
            <div class="accordion-header">
                <span>Какие гарантии вы предоставляете?</span>
            </div>
            <div class="accordion-content">
                <p>Все товары имеют официальную гарантию производителя. Мы также предоставляем дополнительную гарантию
                    до 2 лет на все кофемашины.</p>
            </div>
        </div>
        <div class="accordion-item">
            <div class="accordion-header">
                <span>Можно ли вернуть товар?</span>
            </div>
            <div class="accordion-content">
                <p>Да, в соответствии с законом о защите прав потребителей, вы можете вернуть товар в течение 14 дней
                    после покупки.</p>
            </div>
        </div>
    </div>
</section>