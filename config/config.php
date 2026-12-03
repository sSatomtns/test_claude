<?php
declare(strict_types=1);

// アプリ全体の設定。秘密情報（パスワード等）はここに書かない（Gitに含まれるため）。
return [
    'tripTitle'    => '4人旅行 計画ノート',
    // 行程メモの記入者・TODOの担当者として選べるメンバー
    'members'      => ['たろう', 'はなこ', 'けんじ', 'みさき'],
    // 候補のカテゴリ。DBにはこの文字列をそのまま保存する
    'categories'   => ['観光地', '宿泊施設', '飲食店', '移動', 'その他'],
    // DBファイルは公開ディレクトリ(public/)の外に置き、URLから直接ダウンロードされないようにする
    'databasePath' => dirname(__DIR__) . '/data/app.sqlite',
    // 「今日」や登録日時を日本時間で扱うため
    'timezone'     => 'Asia/Tokyo',
    // true: エラー詳細を画面に表示する（ローカル開発用）。本番では必ず false にする
    'debug'        => true,
];
