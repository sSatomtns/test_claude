<?php
// ===== 旅行計画ツール 設定 =====
// 公開前に必ず PASSCODE を変更してください。
return [
    'trip_title' => '4人旅行 計画ノート',
    // グループ共通の合言葉（友人にだけ共有）
    'passcode'   => 'change-me',
    // メンバー（4人）
    'members'    => ['たろう', 'はなこ', 'けんじ', 'みさき'],
    // 候補のカテゴリ
    'categories' => ['観光', 'グルメ', '宿', '移動', 'その他'],
    // データ保存先（Webから見えない場所が理想）
    'data_file'  => __DIR__ . '/data/data.json',
    'timezone'   => 'Asia/Tokyo',
];
