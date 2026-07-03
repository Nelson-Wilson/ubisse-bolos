<?php
// ============================================================
// UBISSE BOLOS - Classe de Conexão com Banco de Dados
// PDO Singleton com prepared statements
// ============================================================

class Database {
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
            );
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+02:00'",
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                if (APP_DEBUG) {
                    throw new RuntimeException("Erro de conexão: " . $e->getMessage());
                }
                throw new RuntimeException("Erro interno do servidor. Tente novamente.");
            }
        }
        return self::$instance;
    }
}

// ============================================================
// Classe Model Base - CRUD com prepared statements
// ============================================================
abstract class Model {
    protected PDO $db;
    protected string $table    = '';
    protected string $primaryKey = 'id';
    protected array  $fillable  = [];
    protected array  $hidden    = ['senha'];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // ---- Consultas básicas ----

    public function find(int $id): ?array {
        $stmt = $this->db->prepare(
            "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findBy(string $column, mixed $value): ?array {
        $column = $this->sanitizeColumn($column);
        $stmt = $this->db->prepare(
            "SELECT * FROM {$this->table} WHERE `{$column}` = ? LIMIT 1"
        );
        $stmt->execute([$value]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findAll(array $conditions = [], string $orderBy = '', int $limit = 0, int $offset = 0): array {
        $sql    = "SELECT * FROM {$this->table}";
        $params = [];

        if (!empty($conditions)) {
            $clauses = [];
            foreach ($conditions as $col => $val) {
                $col = $this->sanitizeColumn($col);
                $clauses[] = "`{$col}` = ?";
                $params[]  = $val;
            }
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        if ($orderBy) $sql .= " ORDER BY {$orderBy}";
        if ($limit)   $sql .= " LIMIT {$limit}";
        if ($offset)  $sql .= " OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(array $conditions = []): int {
        $sql    = "SELECT COUNT(*) FROM {$this->table}";
        $params = [];

        if (!empty($conditions)) {
            $clauses = [];
            foreach ($conditions as $col => $val) {
                $col = $this->sanitizeColumn($col);
                $clauses[] = "`{$col}` = ?";
                $params[]  = $val;
            }
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function create(array $data): int {
        $data    = $this->filterFillable($data);
        $columns = implode(', ', array_map(fn($c) => "`{$c}`", array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $stmt = $this->db->prepare(
            "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})"
        );
        $stmt->execute(array_values($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $data    = $this->filterFillable($data);
        $sets    = implode(', ', array_map(fn($c) => "`{$c}` = ?", array_keys($data)));
        $params  = array_values($data);
        $params[] = $id;

        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET {$sets} WHERE {$this->primaryKey} = ?"
        );
        return $stmt->execute($params);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare(
            "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?"
        );
        return $stmt->execute([$id]);
    }

    // ---- Helpers internos ----

    protected function query(string $sql, array $params = []): \PDOStatement {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    protected function paginate(string $sql, array $params, int $page, int $perPage = ITEMS_PER_PAGE): array {
        // CORREÇÃO DE BUG CRÍTICO: a abordagem anterior (substituir "SELECT ... FROM" por
        // "SELECT COUNT(*) FROM" diretamente na query original) quebra silenciosamente
        // sempre que a query tem GROUP BY (ex.: catálogo de produtos com média de avaliações,
        // listagem de pedidos com contagem de itens). Nesses casos, o GROUP BY permanecia
        // na query de contagem, fazendo o MySQL devolver uma linha de COUNT(*) por grupo
        // em vez de um único total — e o PHP capturava apenas a primeira linha (tipicamente
        // o número "1"), corrompendo a paginação e escondendo resultados sem nenhum erro visível.
        //
        // A correção envolve a query original (sem ORDER BY, mas mantendo GROUP BY) como
        // subquery e conta as linhas resultantes dela — funciona corretamente com ou sem
        // GROUP BY, JOIN, ou qualquer outra cláusula.
        $sqlSemOrder = preg_replace('/\sORDER BY\s.*/is', '', $sql);
        $countSql    = "SELECT COUNT(*) FROM ({$sqlSemOrder}) AS contagem_total";
        $total       = (int) $this->query($countSql, $params)->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt   = $this->query("{$sql} LIMIT {$perPage} OFFSET {$offset}", $params);

        return [
            'data'         => $stmt->fetchAll(),
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => (int) ceil($total / $perPage),
            'from'         => $total > 0 ? $offset + 1 : 0,
            'to'           => min($offset + $perPage, $total),
        ];
    }

    private function filterFillable(array $data): array {
        if (empty($this->fillable)) return $data;
        return array_intersect_key($data, array_flip($this->fillable));
    }

    private function sanitizeColumn(string $col): string {
        return preg_replace('/[^a-zA-Z0-9_]/', '', $col);
    }

    protected function hideFields(array &$row): array {
        foreach ($this->hidden as $field) unset($row[$field]);
        return $row;
    }
}
