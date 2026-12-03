<?php
declare(strict_types=1);

/**
 * candidates テーブルの読み書きを担当するクラス。
 * SQLはこのクラスの中だけに書き、ページ側はメソッドを呼ぶだけにする。
 * 値は必ずプレースホルダ（:title など）で渡し、SQLインジェクションを防ぐ。
 */
final class CandidateRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * 候補の一覧を新しく更新された順で返す。
     * $category が空文字なら全件、指定があればそのカテゴリだけ。
     *
     * @return list<array{id:int, title:string, category:string, memo:string, created_at:string, updated_at:string}>
     */
    public function findAll(string $category = ''): array
    {
        if ($category === '') {
            $statement = $this->pdo->query('SELECT * FROM candidates ORDER BY updated_at DESC, id DESC');
        } else {
            $statement = $this->pdo->prepare(
                'SELECT * FROM candidates WHERE category = :category ORDER BY updated_at DESC, id DESC'
            );
            $statement->execute([':category' => $category]);
        }
        return $statement->fetchAll();
    }

    /** 1件取得する。存在しなければ null */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM candidates WHERE id = :id');
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /** 登録して、新しい id を返す */
    public function create(string $title, string $category, string $memo): int
    {
        $now = date('Y-m-d H:i:s');
        $statement = $this->pdo->prepare(
            'INSERT INTO candidates (title, category, memo, created_at, updated_at)
             VALUES (:title, :category, :memo, :created_at, :updated_at)'
        );
        $statement->execute([
            ':title'      => $title,
            ':category'   => $category,
            ':memo'       => $memo,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /** 更新する。対象が存在しなければ false */
    public function update(int $id, string $title, string $category, string $memo): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE candidates
             SET title = :title, category = :category, memo = :memo, updated_at = :updated_at
             WHERE id = :id'
        );
        $statement->execute([
            ':id'         => $id,
            ':title'      => $title,
            ':category'   => $category,
            ':memo'       => $memo,
            ':updated_at' => date('Y-m-d H:i:s'),
        ]);
        // rowCount() は変更された行数。0 なら該当 id がなかった
        return $statement->rowCount() > 0;
    }

    /** 削除する。対象が存在しなければ false */
    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM candidates WHERE id = :id');
        $statement->execute([':id' => $id]);
        return $statement->rowCount() > 0;
    }
}
