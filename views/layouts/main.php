<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'МДК.03.02 - Проект' ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php View::partial('header'); ?>

    <main class="container">
        <?= $content ?>
    </main>

    <?php View::partial('footer'); ?>

    <script src="/assets/js/app.js"></script>
</body>
</html>
