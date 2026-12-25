<?php
/**
 * CRUD посылок ПВЗ + бизнес-логика (расчёт дней хранения, фильтр).
 */
class ParcelController
{
    private Parcel $parcel;

    public function __construct()
    {
        $this->parcel = new Parcel();
    }

    public function actionList(): void
    {
        $status = $_GET['status'] ?? 'Ожидает выдачи';
        if ($status === 'all') {
            $status = null;
        }

        $parcels = $this->parcel->getAll($status);

        // Бизнес-логика через callback (array_map) — расчёт и признак просрочки
        $parcels = array_map(function (array $p): array {
            $days = (int)$p['storage_days'];
            $p['storage_label'] = $days . ' дн.';
            $p['is_overdue']    = ($p['status'] === 'Ожидает выдачи' && $days > 7);
            return $p;
        }, $parcels);

        View::render('parcels/list', [
            'title'    => 'Посылки ПВЗ',
            'parcels'  => $parcels,
            'status'   => $status,
            'statuses' => $this->parcel->getStatuses(),
            'recent'   => $_SESSION['recent_parcels'] ?? [],
        ]);
    }

    public function actionCreate(): void
    {
        $error = null;
        $form  = $_POST ?: [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = $this->validate($_POST);

            if ($data === null) {
                $error = 'Проверьте обязательные поля и формат дат.';
            } else {
                $this->parcel->create($data);
                header('Location: /parcel/list?status=' . urlencode('Ожидает выдачи'));
                exit;
            }
        }

        View::render('parcels/form', [
            'title'    => 'Создать посылку',
            'parcel'   => $form,
            'clients'  => $this->parcel->getClients(),
            'statuses' => $this->parcel->getStatuses(),
            'isEdit'   => false,
            'error'    => $error,
        ]);
    }

    /**
     * $id приходит строкой из regex (\d+).
     */
    public function actionEdit($id): void
    {
        $id = (int)$id;

        $parcel = $this->parcel->getById($id);
        if ($parcel === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => '404']);
            return;
        }

        // Сессия: недавно просмотренные (до 5, без повторов, свежие в начале)
        $recent = $_SESSION['recent_parcels'] ?? [];
        $recent = array_values(array_filter($recent, fn ($v) => $v !== $id));
        array_unshift($recent, $id);
        $_SESSION['recent_parcels'] = array_slice($recent, 0, 5);

        $error = null;
        $form  = $parcel;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = $this->validate($_POST);

            if ($data === null) {
                $error = 'Проверьте обязательные поля и формат дат.';
                $form  = array_merge($parcel, $_POST);
            } else {
                $this->parcel->update($id, $data);
                header('Location: /parcel/list?status=' . urlencode('Ожидает выдачи'));
                exit;
            }
        }

        View::render('parcels/form', [
            'title'    => 'Редактировать посылку',
            'parcel'   => $form,
            'clients'  => $this->parcel->getClients(),
            'statuses' => $this->parcel->getStatuses(),
            'isEdit'   => true,
            'error'    => $error,
        ]);
    }

    private function validate(array $in): ?array
    {
        $cid = (int)($in['client_id'] ?? 0);
        $trk = trim((string)($in['tracking_number'] ?? ''));
        $st  = (string)($in['status'] ?? 'Ожидает выдачи');
        $arr = trim((string)($in['arrival_date'] ?? ''));
        $iss = trim((string)($in['issued_at'] ?? ''));

        if (
            $cid <= 0
            || $trk === ''
            || !in_array($st, $this->parcel->getStatuses(), true)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $arr)
        ) {
            return null;
        }

        if ($st === 'Выдана' && $iss === '') {
            $iss = date('Y-m-d');
        }
        if ($st !== 'Выдана') {
            $iss = null;
        }

        return [
            'client_id'       => $cid,
            'tracking_number' => $trk,
            'status'          => $st,
            'arrival_date'    => $arr,
            'issued_at'       => $iss ?: null,
        ];
    }
}
