<h1>Посылки в ПВЗ</h1>

<p>
    <a href="/parcel/create" class="btn btn-success">+ Добавить посылку</a>
</p>

<form method="get" action="/parcel/list"
      style="display:flex; gap:10px; align-items:end; margin-bottom:15px;">
    <label style="flex:1;">
        Статус:
        <select name="status">
            <option value="all" <?= $status === null ? 'selected' : '' ?>>Все</option>
            <?php foreach ($statuses as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>>
                    <?= e($s) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit" class="btn">Фильтр</button>
</form>

<?php if (!empty($recent)): ?>
    <p><small>Недавно просмотренные ID: <?= e(implode(', ', $recent)) ?></small></p>
<?php endif; ?>

<table>
    <thead>
    <tr>
        <th>ID</th>
        <th>Трек</th>
        <th>Клиент</th>
        <th>Статус</th>
        <th>Приём</th>
        <th>Выдача</th>
        <th>Хранение</th>
        <th></th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($parcels as $p): ?>
        <tr<?= !empty($p['is_overdue']) ? ' style="background:#fff0f0;"' : '' ?>>
            <td><?= (int)$p['id'] ?></td>
            <td><?= e($p['tracking_number']) ?></td>
            <td><?= e($p['client_name']) ?></td>
            <td><?= e($p['status']) ?></td>
            <td><?= e($p['arrival_date']) ?></td>
            <td><?= e($p['issued_at'] ?? '—') ?></td>
            <td>
                <?= e($p['storage_label']) ?>
                <?= !empty($p['is_overdue']) ? '<strong>просрочено</strong>' : '' ?>
            </td>
            <td><a href="/parcel/edit/<?= (int)$p['id'] ?>" class="btn">Ред.</a></td>
        </tr>
    <?php endforeach; ?>

    <?php if (empty($parcels)): ?>
        <tr><td colspan="8">Ничего не найдено</td></tr>
    <?php endif; ?>
    </tbody>
</table>
