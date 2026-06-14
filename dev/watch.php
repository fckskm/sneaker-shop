<?php
// возвращает самое позднее время изменения файлов проекта
// используется dev/reload.js для перезагрузки страницы

$root = dirname(__DIR__);
$max = 0;

$dir = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
foreach ($dir as $f) {
    if ($f->isFile()) {
        $ext = strtolower($f->getExtension());
        if ($ext === 'php' || $ext === 'css' || $ext === 'js' || $ext === 'html') {
            $t = $f->getMTime();
            if ($t > $max) $max = $t;
        }
    }
}

header('Content-Type: text/plain');
echo $max;
