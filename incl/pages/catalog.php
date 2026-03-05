<?php
$categories = $con->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

$role = $_SESSION['user']['role'] ?? null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['phone_id']) && $role === 'admin') {
    $phone_id = (int) $_POST['phone_id'];

    if ($phone_id > 0) {
        try {
            $stmt = $con->prepare("SELECT image FROM products WHERE id = ?");
            $stmt->execute([$phone_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $con->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$phone_id]);

            if ($product && $product['image']) {
                $image_path = "../../assets/img/products/" . $product['image'];
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }

            $_SESSION['success'] = "Товар успешно удален!";
        } catch (PDOException $e) {
            $errors[] = "Ошибка при удалении товара: " . $e->getMessage();
        }
    } else {
        $errors[] = "Некорректный ID товара.";
    }

    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit;
}

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$search = mb_strtolower($search, 'UTF-8');
$sort = $_GET['sort'] ?? 'id_desc';

if ($filter !== 'all' && !is_numeric($filter)) {
    $filter = 'all';
}

$validSorts = ['price_asc', 'price_desc', 'name_asc', 'name_desc', 'id_desc'];
if (!in_array($sort, $validSorts)) {
    $sort = 'id_desc';
}

$whereClauses = [];
$params = [];

if ($filter !== 'all') {
    $whereClauses[] = "category_id = :filter";
    $params[':filter'] = $filter;
}

if ($search !== '') {
    $whereClauses[] = "LOWER(name) LIKE :search";
    $params[':search'] = '%' . $search . '%';
}

$whereSql = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

switch ($sort) {
    case 'price_asc':
        $orderSql = 'CASE WHEN disc_price > 0 THEN disc_price ELSE price END ASC';
        break;
    case 'price_desc':
        $orderSql = 'CASE WHEN disc_price > 0 THEN disc_price ELSE price END DESC';
        break;
    case 'name_asc':
        $orderSql = 'name ASC';
        break;
    case 'name_desc':
        $orderSql = 'name DESC';
        break;
    default:
        $orderSql = 'id DESC';
        break;
}

$sql = "SELECT * FROM products $whereSql ORDER BY $orderSql";

try {
    $query = $con->prepare($sql);
    $query->execute($params);
    $products = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = "Ошибка базы данных: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог товаров - КофеПрофи</title>
    <style>
        .admin-table-container {
            overflow-x: auto;
        }

        .admin-table {
            min-width: 600px;
            transform-origin: top left;
        }

        @media (max-width: 799px) {
            .admin-table {
                transform: scale(0.9);
            }
        }

        @media (max-width: 600px) {
            .admin-table {
                transform: scale(0.75);
            }

        }

        @media (max-width: 500px) {
            .admin-table {
                transform: scale(0.6);
            }
        }
     
    </style>
</head>

<body>

    <div class="container">
        <? if ($role == "user") { ?>
            <h1>Каталог товаров</h1>
        <? } else if ($role == "admin") { ?>
            <h1>Админ панель</h1>
        <? } else { ?>
            <h1>Каталог товаров</h1>
        <? } ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <div><?= $error ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="catalog-filter-container">
            <form method="GET" action="" class="catalog-filter-form">
                <input type="hidden" name="p" value="catalog">

                <div class="form-group catalog-filter-group">
                    <label for="search" class="catalog-filter-label">Поиск:</label>
                    <input type="text" id="search" name="search" class="form-control catalog-filter-input"
                        placeholder="Название..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                </div>

                <div class="form-group catalog-filter-group">
                    <label for="filter" class="catalog-filter-label">Категория:</label>
                    <select id="filter" name="filter" class="form-control catalog-filter-select">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Все</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>" <?= $filter == $category['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group catalog-filter-group">
                    <label for="sort" class="catalog-filter-label">Сортировка:</label>
                    <select id="sort" name="sort" class="form-control catalog-filter-select">
                        <option value="id_desc" <?= $sort === 'id_desc' ? 'selected' : '' ?>>По умолчанию</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Цена ↑</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Цена ↓</option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>А-Я</option>
                        <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Я-А</option>
                    </select>
                </div>

                <div class="catalog-filter-actions">
                    <button type="submit" class="btn btn-primary catalog-filter-button">Применить</button>
                    <a href="/?p=catalog" class="btn btn-secondary catalog-filter-button">Сброс</a>
                </div>
            </form>
        </div>

        <?php if (empty($products)): ?>
            <div class="alert alert-warning">
                <p>Товары не найдены.</p>
            </div>
        <?php else: ?>
            <?php if ($role === 'admin'): ?>
                <div class="admin-table-container">
                    <table class="table table-striped admin-table">
                        <thead>
                            <tr>
                                <th>Изображение</th>
                                <th>Информация</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product):?>
                                <tr>
                                    <td>
                                        <img src="/assets/img/products/<?= htmlspecialchars($product['image']) ?>"
                                            alt="<?= htmlspecialchars($product['name']) ?>"
                                            style="width: 100px; object-fit: cover;">
                                    </td>
                                    <td>
                                        <div><strong>ID:</strong> <?= $product['id'] ?></div>
                                        <div><strong>Название:</strong> <?= htmlspecialchars($product['name']) ?></div>
                                        <div><strong>Цена:</strong> <?= number_format($product['price'], 0, '', ' ') ?> ₽
                                            <?php if (isset($product['disc_price']) && $product['disc_price'] > 0): ?>
                                                <br><strong>Цена со скидкой:</strong>
                                                <?= number_format($product['disc_price'], 0, '', ' ') ?> ₽
                                            <?php endif; ?>
                                        </div>
                                        <div><strong>Категория:</strong>
                                            <?php
                                            foreach ($categories as $category) {
                                                if ($category['id'] == $product['category_id']) {
                                                    echo htmlspecialchars($category['name']);
                                                    break;
                                                }
                                            }
                                            ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 10px;">
                                            <a href="/?p=edit&id=<?= $product['id'] ?>" class="btn btn-secondary"
                                                style="padding: 5px 10px; font-size: 0.8rem;">
                                                Редактировать
                                            </a>
                                            <form method="POST" class="delete-form" style="display: inline;">
                                                <input type="hidden" name="phone_id" value="<?= $product['id'] ?>">
                                                <button type="button" class="btn btn-danger delete-btn"
                                                    data-id="<?= $product['id'] ?>" style="padding: 5px 10px; font-size: 0.8rem;">
                                                    Удалить
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                         <? if ($product["image"] == null) { continue;}?>
                        <div class="product-card">
                            <img src="/assets/img/products/<?= htmlspecialchars($product['image']) ?>"
                                alt="<?= htmlspecialchars($product['name']) ?>" class="product-image">

                            <div class="product-info">
                                <a href="/?p=single&id=<?= $product['id'] ?>" class="product-title">
                                    <?= htmlspecialchars($product['name']) ?>
                                </a>
                                <div class="product-price">
                                    <?php if (isset($product['disc_price']) && $product['disc_price'] > 0): ?>
                                        <?= number_format($product['disc_price'], 0, '', ' ') ?> ₽
                                        <span class="product-old-price"><?= number_format($product['price'], 0, '', ' ') ?> ₽</span>
                                    <?php else: ?>
                                        <?= number_format($product['price'], 0, '', ' ') ?> ₽
                                    <?php endif; ?>
                                </div>
                                <div class="product-actions">
                                    <a href="/?p=add_to_cart&id=<?= $product['id'] ?>" class="btn btn-secondary">
                                        В корзину
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<!-- Модальное окно -->
<div id="deleteModal" class="modal">
  <div class="modal-content">
    <h3>Удалить товар?</h3>
    <p>Это действие нельзя отменить.</p>
    <div class="modal-buttons">
      <button id="confirmDelete" class="btn btn-danger">Да, удалить</button>
      <button id="cancelDelete" class="btn btn-secondary">Отмена</button>
    </div>
  </div>
</div>

<style>
.modal {
  display: none;
  position: fixed;
  inset: 0;
  z-index: 9999; /* Поверх всего */
  background: rgba(0, 0, 0, 0.5);
  justify-content: center;
  align-items: center;
}

.modal-content {
  background: #fff;
  padding: 20px 30px;
  border-radius: 8px;
  text-align: center;
  max-width: 320px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
  z-index: 10000; /* выше родителя */
}

.modal-buttons {
  margin-top: 15px;
  display: flex;
  justify-content: space-around;
  gap: 20px;
}
.btn-danger {
  background: #d33;
  color: #fff;
  border: none;
  padding: 8px 15px;
  border-radius: 5px;
  cursor: pointer;
}
.btn-secondary {
  background: #ccc;
  color: #000;
  border: none;
  padding: 8px 15px;
  border-radius: 5px;
  cursor: pointer;
}
.btn-danger:hover { background: #b11; }
.btn-secondary:hover { background: #aaa; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
  console.log('DOM loaded — инициализация модалки');

  const modal = document.getElementById('deleteModal');
  const confirmBtn = document.getElementById('confirmDelete');
  const cancelBtn = document.getElementById('cancelDelete');

  if (!modal) {
    console.error('Модалка не найдена: элемент с id="deleteModal" отсутствует');
    return;
  }
  if (!confirmBtn || !cancelBtn) {
    console.error('Кнопки подтверждения/отмены не найдены. confirmDelete:', !!confirmBtn, ' cancelDelete:', !!cancelBtn);
    // продолжаем — т.к. можно временно отлаживать открытие/закрытие модалки
  }

  let activeForm = null;

  // Открытие: делегируем клики по body (работает даже если кнопки появились динамически)
  document.body.addEventListener('click', (e) => {
    const btn = e.target.closest('.delete-btn');
    if (!btn) return;
    e.preventDefault();
    activeForm = btn.closest('.delete-form');
    console.log('Найдена кнопка Удалить, phone_id (data-id):', btn.dataset.id, ' activeForm:', !!activeForm);
    // Показываем модалку
    modal.style.display = 'flex';
    // опционально: добавить класс для анимации
    modal.classList.add('open');
  });

  // Отмена
  cancelBtn && cancelBtn.addEventListener('click', () => {
    modal.style.display = 'none';
    modal.classList.remove('open');
    activeForm = null;
    console.log('cancel');
  });

  // Подтверждение
  confirmBtn && confirmBtn.addEventListener('click', () => {
    if (!activeForm) {
      console.warn('Нечего отправлять: activeForm пустой');
      modal.style.display = 'none';
      return;
    }
    console.log('Подтверждено — отправка формы', activeForm);
    activeForm.submit();
  });

  // Закрыть при клике на фон
  window.addEventListener('click', (e) => {
    if (e.target === modal) {
      modal.style.display = 'none';
      modal.classList.remove('open');
      activeForm = null;
      console.log('Закрыто кликом по фону модалки');
    }
  });

  // Закрыть по ESC
  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' || e.key === 'Esc') {
      if (modal.style.display === 'flex') {
        modal.style.display = 'none';
        modal.classList.remove('open');
        activeForm = null;
        console.log('Закрыто по Esc');
      }
    }
  });

  console.log('Модалка и обработчики успешно инициализированы');
});
</script>


</body>

</html>
</html>