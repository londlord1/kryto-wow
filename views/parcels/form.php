<h1><?= $isEdit ? 'Редактировать' : 'Создать' ?> посылку</h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<form method="post"
      action="<?= $isEdit ? '/parcel/edit/' . (int)$parcel['id'] : '/parcel/create' ?>">

    <label>Клиент
        <select name="client_id" required>
            <?php foreach ($clients as $c): ?>
                <option value="<?= (int)$c['id'] ?>"
                    <?= (int)($parcel['client_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Трек-номер
        <input type="text"
               name="tracking_number"
               required
               value="<?= e($parcel['tracking_number'] ?? '') ?>">
    </label>

    <label>Статус
        <select name="status">
            <?php foreach ($statuses as $s): ?>
                <option value="<?= e($s) ?>"
                    <?= ($parcel['status'] ?? 'Ожидает выдачи') === $s ? 'selected' : '' ?>>
                    <?= e($s) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Дата приёма
        <input type="date"
               name="arrival_date"
               required
               value="<?= e($parcel['arrival_date'] ?? date('Y-m-d')) ?>">
    </label>

    <label>Дата выдачи (пусто, если ещё не выдана)
        <input type="date"
               name="issued_at"
               value="<?= e($parcel['issued_at'] ?? '') ?>">
    </label>

    <div style="margin-top:15px;">
        <button type="submit" class="btn btn-success">Сохранить</button>
        <a href="/parcel/list" class="btn">Назад</a>
    </div>
</form>
