<?php
// настройки магазина

// максимум одной модели одного размера в одну строку корзины
define('CART_MAX_PER_ITEM', 5);

// максимум разных позиций в корзине (0 = без лимита)
define('CART_MAX_LINES', 0);

// разрешённые типы картинок при загрузке
define('UPLOAD_ALLOWED', ['jpg', 'jpeg', 'png', 'webp']);
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024); // 5 МБ
