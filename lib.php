<?php
// Простые функции валидации и нормализации.
// Возвращают: для validate_* — true/false (или текст ошибки).
// Для normalize_* — приведённое значение или null если кривое.

function normalize_phone($raw) {
    // оставляем только цифры
    $d = preg_replace('/\D+/', '', (string)$raw);
    if ($d === '') return null;

    // 10 цифр (без кода страны) → считаем что РФ
    if (strlen($d) === 10) {
        return '+7' . $d;
    }
    // 11 цифр, начинается с 7 или 8 → нормализуем в +7
    if (strlen($d) === 11 && ($d[0] === '7' || $d[0] === '8')) {
        return '+7' . substr($d, 1);
    }
    return null;
}

function validate_email($email) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    if (strlen($email) > 255) return false;
    return true;
}

function validate_password($p) {
    // 8+ символов, есть и буква, и цифра
    if (strlen($p) < 8) return 'пароль короче 8 символов';
    if (!preg_match('/[A-Za-zА-Яа-я]/u', $p)) return 'нужна хотя бы одна буква';
    if (!preg_match('/\d/', $p)) return 'нужна хотя бы одна цифра';
    return true;
}

function validate_name($name) {
    $name = trim($name);
    if (mb_strlen($name) < 2) return 'имя слишком короткое';
    if (mb_strlen($name) > 80) return 'имя слишком длинное';
    return true;
}

function validate_address($addr) {
    $addr = trim($addr);
    if (mb_strlen($addr) < 8) return 'адрес слишком короткий';
    if (mb_strlen($addr) > 500) return 'адрес слишком длинный';
    return true;
}

// номер карты — оставляем только цифры
function normalize_card($num) {
    $d = preg_replace('/\D+/', '', (string)$num);
    return $d === '' ? null : $d;
}

// проверка по Луну
function luhn_check($num) {
    $sum = 0;
    $alt = false;
    for ($i = strlen($num) - 1; $i >= 0; $i--) {
        $d = (int)$num[$i];
        if ($alt) {
            $d *= 2;
            if ($d > 9) $d -= 9;
        }
        $sum += $d;
        $alt = !$alt;
    }
    return $sum % 10 === 0;
}

function validate_card($num) {
    if (!$num) return 'нет номера карты';

    $len = strlen($num);

    // Разрешаем любые номера карт длиной от 13 до 19 цифр
    if ($len < 13 || $len > 19) {
        return 'неправильная длина номера';
    }

    return true;
}


function validate_cvv($cvv) {
    if (!preg_match('/^\d{3,4}$/', (string)$cvv)) return 'CVV — 3 или 4 цифры';
    return true;
}

// принимает MM/YY или MM/YYYY
function validate_expiry($raw) {
    $raw = trim($raw);
    if (!preg_match('#^(\d{2})\s*/\s*(\d{2}|\d{4})$#', $raw, $m)) return 'формат: MM/YY';

    $mm = (int)$m[1];
    $yy = (int)$m[2];
    if ($yy < 100) $yy += 2000;

    if ($mm < 1 || $mm > 12) return 'месяц от 01 до 12';

    $now = getdate();
    $now_y = (int)$now['year'];
    $now_m = (int)$now['mon'];
    if ($yy < $now_y || ($yy === $now_y && $mm < $now_m)) return 'карта просрочена';
    if ($yy > $now_y + 20) return 'слишком далёкая дата';

    return true;
}

// возвращает MM/YY строкой (нормализованной)
function normalize_expiry($raw) {
    if (!preg_match('#^(\d{2})\s*/\s*(\d{2}|\d{4})$#', trim($raw), $m)) return null;
    $yy = $m[2];
    if (strlen($yy) === 4) $yy = substr($yy, 2);
    return $m[1] . '/' . $yy;
}

// маска для последних 4 цифр карты ("**** **** **** 1234")
function mask_card($num) {
    if (!$num) return '';
    $last = substr($num, -4);
    return '**** **** **** ' . $last;
}
