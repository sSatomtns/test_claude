-- テーブル定義。
-- アプリ起動時に毎回実行されるため、IF NOT EXISTS で「なければ作る」ようにしている。
-- 日付・日時は SQLite に日付型がないため 'YYYY-MM-DD' / 'YYYY-MM-DD HH:MM:SS' 形式の TEXT で保存する
-- （この形式なら文字列のまま並び替え・比較ができる）。

-- 旅行候補（行きたい場所・宿・お店など）
CREATE TABLE IF NOT EXISTS candidates (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    title      TEXT    NOT NULL,
    category   TEXT    NOT NULL,
    memo       TEXT    NOT NULL DEFAULT '',
    created_at TEXT    NOT NULL,
    updated_at TEXT    NOT NULL
);

-- 各メンバーの行程メモ
CREATE TABLE IF NOT EXISTS plans (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    member_name TEXT    NOT NULL,
    plan_date   TEXT    NOT NULL,
    plan_time   TEXT    NOT NULL DEFAULT '',  -- 時刻未定なら空文字
    title       TEXT    NOT NULL,
    memo        TEXT    NOT NULL DEFAULT '',
    created_at  TEXT    NOT NULL,
    updated_at  TEXT    NOT NULL
);

-- TODO
CREATE TABLE IF NOT EXISTS todos (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    title      TEXT    NOT NULL,
    assignee   TEXT    NOT NULL DEFAULT '',   -- 担当者なしなら空文字
    due_date   TEXT    NOT NULL DEFAULT '',   -- 期限なしなら空文字
    is_done    INTEGER NOT NULL DEFAULT 0 CHECK (is_done IN (0, 1)),  -- SQLiteに真偽型がないため 0/1
    created_at TEXT    NOT NULL,
    updated_at TEXT    NOT NULL
);
