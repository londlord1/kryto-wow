<?php
/**
 * Модель «Посылка» (вариант 27: ПВЗ).
 */
class Parcel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(?string $status = null): array
    {
        $sql = "SELECT
                    p.*,
                    c.full_name AS client_name,
                    DATEDIFF(COALESCE(p.issued_at, CURDATE()), p.arrival_date) AS storage_days
                FROM parcels p
                JOIN clients c ON c.id = p.client_id";

        $params = [];

        if ($status !== null && $status !== '') {
            $sql .= " WHERE p.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY p.arrival_date DESC, p.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $sql = "SELECT
                    p.*,
                    c.full_name AS client_name,
                    DATEDIFF(COALESCE(p.issued_at, CURDATE()), p.arrival_date) AS storage_days
                FROM parcels p
                JOIN clients c ON c.id = p.client_id
                WHERE p.id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $d): int
    {
        $sql = "INSERT INTO parcels
                    (client_id, tracking_number, status, arrival_date, issued_at)
                VALUES
                    (:client_id, :tracking_number, :status, :arrival_date, :issued_at)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':client_id'       => $d['client_id'],
            ':tracking_number' => $d['tracking_number'],
            ':status'          => $d['status'],
            ':arrival_date'    => $d['arrival_date'],
            ':issued_at'       => $d['issued_at'],
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): bool
    {
        $sql = "UPDATE parcels
                SET
                    client_id       = :client_id,
                    tracking_number = :tracking_number,
                    status          = :status,
                    arrival_date    = :arrival_date,
                    issued_at       = :issued_at
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id'              => $id,
            ':client_id'       => $d['client_id'],
            ':tracking_number' => $d['tracking_number'],
            ':status'          => $d['status'],
            ':arrival_date'    => $d['arrival_date'],
            ':issued_at'       => $d['issued_at'],
        ]);
    }

    public function getClients(): array
    {
        return $this->db
            ->query('SELECT id, full_name FROM clients ORDER BY full_name')
            ->fetchAll();
    }

    public function getStatuses(): array
    {
        return ['Ожидает выдачи', 'Выдана', 'Возврат'];
    }
}
