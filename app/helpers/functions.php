<?php
/**
 * Вспомогательные функции
 */

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function dd(mixed $var): void {
    echo '<pre>';
    var_dump($var);
    echo '</pre>';
    die;
}

function old(string $key, string $default = ''): string {
    return $_POST[$key] ?? $default;
}
