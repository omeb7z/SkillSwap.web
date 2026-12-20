<?php
declare(strict_types=1);


final class Db
{
    private int $profondeur = 0;

    private function __construct(public readonly PDO $pdo) {}

    public static function connecter(string $chemin): self
    {
        $pdo = new PDO('sqlite:' . $chemin, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 15,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 15000');
        try {
            $pdo->exec('PRAGMA journal_mode = WAL');
        } catch (PDOException) {
            
            try {
                $pdo->exec('PRAGMA journal_mode = DELETE');
            } catch (PDOException) {
                
            }
        }
        $verif = $pdo->query('PRAGMA foreign_keys');
        if ($verif !== false && (int) $verif->fetchColumn() !== 1) {
            throw new RuntimeException('SQLite refuse d’activer les clés étrangères.');
        }
        return new self($pdo);
    }

    public function creerSchema(): void
    {
        $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
        if ($sql === false) {
            throw new RuntimeException('Schéma de base introuvable.');
        }
        $this->pdo->exec($sql);
    }

    public function transaction(callable $operation): mixed
    {
        if ($this->profondeur > 0) {           
            return $operation();
        }
        $this->pdo->exec('BEGIN IMMEDIATE');
        $this->profondeur++;
        try {
            $resultat = $operation();
            $this->pdo->exec('COMMIT');
            return $resultat;
        } catch (Throwable $e) {
            try {
                $this->pdo->exec('ROLLBACK');
            } catch (Throwable) {
            }
            throw $e;
        } finally {
            $this->profondeur--;
        }
    }

    public function executer(string $sql, array $params = []): int
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    public function inserer(string $sql, array $params = []): int
    {
        $this->executer($sql, $params);
        return (int) $this->pdo->lastInsertId();
    }

    public function un(string $sql, array $params = []): ?array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $l = $st->fetch();
        return $l === false ? null : $l;
    }

    public function tous(string $sql, array $params = []): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function valeur(string $sql, array $params = []): mixed
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false ? null : $v;
    }
}
