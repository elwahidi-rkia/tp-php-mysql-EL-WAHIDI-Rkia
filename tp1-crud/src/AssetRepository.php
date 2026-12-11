<?php
declare(strict_types=1);

/**
 * Couche Repository PDO pour TP 01 — NexusOps Assets (`actifs_it`).
 */
final class AssetRepository
{
    private const ALLOWED_SORTS = [
        'reference'        => 'reference',
        'designation'      => 'designation',
        'fabricant'        => 'fabricant',
        'categorie'        => 'categorie',
        'service'          => 'service',
        'statut'           => 'statut',
        'date_acquisition' => 'date_acquisition',
        'valeur'           => 'valeur',
        'created_at'       => 'created_at',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array{total: int, valeur: float, active_count: int, maint_stock: int}
     */
    public function getStats(): array
    {
        $row = $this->pdo->query(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(valeur), 0) AS valeur,
                SUM(CASE WHEN statut = 'En service' THEN 1 ELSE 0 END) AS active_count,
                SUM(CASE WHEN statut IN ('En maintenance', 'En stock') THEN 1 ELSE 0 END) AS maint_stock
             FROM actifs_it"
        )->fetch();

        return [
            'total'        => (int) ($row['total'] ?? 0),
            'valeur'       => (float) ($row['valeur'] ?? 0.0),
            'active_count' => (int) ($row['active_count'] ?? 0),
            'maint_stock'  => (int) ($row['maint_stock'] ?? 0),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, totalFiltered: int, totalPages: int, page: int}
     */
    public function search(
        string $query = '',
        string $categorie = '',
        string $statut = '',
        string $sortCol = 'created_at',
        string $sortDir = 'DESC',
        int $page = 1,
        int $perPage = 6
    ): array {
        $safeCol = self::ALLOWED_SORTS[$sortCol] ?? 'created_at';
        $safeDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

        [$whereSql, $params] = $this->buildWhere($query, $categorie, $statut);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM actifs_it {$whereSql}");
        $countStmt->execute($params);
        $totalFiltered = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($totalFiltered / $perPage));
        $safePage   = max(1, min($page, $totalPages));
        $offset     = ($safePage - 1) * $perPage;

        $sql = sprintf(
            'SELECT * FROM actifs_it %s ORDER BY %s %s, id DESC LIMIT :limit OFFSET :offset',
            $whereSql,
            $safeCol,
            $safeDir
        );

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'         => $stmt->fetchAll(),
            'totalFiltered' => $totalFiltered,
            'totalPages'    => $totalPages,
            'page'          => $safePage,
        ];
    }

    public function findAllForExport(
        string $query = '',
        string $categorie = '',
        string $statut = '',
        string $sortCol = 'created_at',
        string $sortDir = 'DESC'
    ): array {
        $safeCol = self::ALLOWED_SORTS[$sortCol] ?? 'created_at';
        $safeDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';
        [$whereSql, $params] = $this->buildWhere($query, $categorie, $statut);

        $stmt = $this->pdo->prepare("SELECT * FROM actifs_it {$whereSql} ORDER BY {$safeCol} {$safeDir}, id DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM actifs_it WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO actifs_it (reference, designation, fabricant, categorie, service, statut, date_acquisition, valeur, notes)
             VALUES (:reference, :designation, :fabricant, :categorie, :service, :statut, :date_acquisition, :valeur, :notes)'
        );
        $stmt->execute([
            ':reference'        => $data['reference'],
            ':designation'      => $data['designation'],
            ':fabricant'        => $data['fabricant'],
            ':categorie'        => $data['categorie'],
            ':service'          => $data['service'],
            ':statut'           => $data['statut'],
            ':date_acquisition' => $data['date_acquisition'],
            ':valeur'           => $data['valeur'],
            ':notes'            => $data['notes'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE actifs_it
             SET reference = :reference,
                 designation = :designation,
                 fabricant = :fabricant,
                 categorie = :categorie,
                 service = :service,
                 statut = :statut,
                 date_acquisition = :date_acquisition,
                 valeur = :valeur,
                 notes = :notes
             WHERE id = :id'
        );

        return $stmt->execute([
            ':id'               => $id,
            ':reference'        => $data['reference'],
            ':designation'      => $data['designation'],
            ':fabricant'        => $data['fabricant'],
            ':categorie'        => $data['categorie'],
            ':service'          => $data['service'],
            ':statut'           => $data['statut'],
            ':date_acquisition' => $data['date_acquisition'],
            ':valeur'           => $data['valeur'],
            ':notes'            => $data['notes'],
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM actifs_it WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    /**
     * @return array{0: string, 1: array<string, string>}
     */
    private function buildWhere(string $query, string $categorie, string $statut): array
    {
        $clauses = [];
        $params  = [];

        if ($query !== '') {
            $clauses[] = '(designation LIKE :q1 OR fabricant LIKE :q2 OR reference LIKE :q3 OR service LIKE :q4)';
            $like = '%' . $query . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        if ($categorie !== '' && in_array($categorie, ASSET_CATEGORIES, true)) {
            $clauses[] = 'categorie = :categorie';
            $params[':categorie'] = $categorie;
        }

        if ($statut !== '' && in_array($statut, ASSET_STATUSES, true)) {
            $clauses[] = 'statut = :statut';
            $params[':statut'] = $statut;
        }

        $sql = empty($clauses) ? '' : 'WHERE ' . implode(' AND ', $clauses);
        return [$sql, $params];
    }
}
