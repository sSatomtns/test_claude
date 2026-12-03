<?php
declare(strict_types=1);

/**
 * plans テーブル（各メンバーの行程メモ）の読み書きを担当するクラス。
 * 考え方は CandidateRepository と同じ：SQLはここだけに書き、値はプレースホルダで渡す。
 */
final class PlanRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * 行程の一覧を日付・時刻順で返す。$memberName が空文字なら全員分。
     * 時刻が未定（空文字）の予定は、その日の最後に並べる。
     *
     * @return list<array{id:int, member_name:string, plan_date:string, plan_time:string, title:string, memo:string, created_at:string, updated_at:string}>
     */
    public function findAll(string $memberName = ''): array
    {
        // plan_time = '' は「空なら1、そうでなければ0」になるので、昇順にすると時刻ありの予定が先に来る
        $orderBy = "ORDER BY plan_date, plan_time = '', plan_time, id";

        if ($memberName === '') {
            $statement = $this->pdo->query("SELECT * FROM plans {$orderBy}");
        } else {
            $statement = $this->pdo->prepare("SELECT * FROM plans WHERE member_name = :member_name {$orderBy}");
            $statement->execute([':member_name' => $memberName]);
        }
        return $statement->fetchAll();
    }

    /** 1件取得する。存在しなければ null */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM plans WHERE id = :id');
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /** 登録して、新しい id を返す */
    public function create(string $memberName, string $planDate, string $planTime, string $title, string $memo): int
    {
        $now = date('Y-m-d H:i:s');
        $statement = $this->pdo->prepare(
            'INSERT INTO plans (member_name, plan_date, plan_time, title, memo, created_at, updated_at)
             VALUES (:member_name, :plan_date, :plan_time, :title, :memo, :created_at, :updated_at)'
        );
        $statement->execute([
            ':member_name' => $memberName,
            ':plan_date'   => $planDate,
            ':plan_time'   => $planTime,
            ':title'       => $title,
            ':memo'        => $memo,
            ':created_at'  => $now,
            ':updated_at'  => $now,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /** 更新する。対象が存在しなければ false */
    public function update(int $id, string $memberName, string $planDate, string $planTime, string $title, string $memo): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE plans
             SET member_name = :member_name, plan_date = :plan_date, plan_time = :plan_time,
                 title = :title, memo = :memo, updated_at = :updated_at
             WHERE id = :id'
        );
        $statement->execute([
            ':id'          => $id,
            ':member_name' => $memberName,
            ':plan_date'   => $planDate,
            ':plan_time'   => $planTime,
            ':title'       => $title,
            ':memo'        => $memo,
            ':updated_at'  => date('Y-m-d H:i:s'),
        ]);
        return $statement->rowCount() > 0;
    }

    /** 削除する。対象が存在しなければ false */
    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM plans WHERE id = :id');
        $statement->execute([':id' => $id]);
        return $statement->rowCount() > 0;
    }
}
