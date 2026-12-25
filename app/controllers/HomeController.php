<?php
/**
 * Главная страница: редирект на список посылок (фильтр по умолчанию —
 * «Ожидает выдачи»).
 */
class HomeController
{
    public function index(): void
    {
        header('Location: /parcel/list?status=' . urlencode('Ожидает выдачи'));
        exit;
    }
}
