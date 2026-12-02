<?php

return [
    'required' => ':attributeを入力してください',
    'email' => ':attributeはメールアドレス形式で入力してください',

    'custom' => [
        'email' => [
            'required' => 'メールアドレスを入力してください',
        ],
        'password' => [
            'required' => 'パスワードを入力してください',
        ],
    ],

    'attributes' => [
        'name' => '名前',
        'email' => 'メールアドレス',
        'password' => 'パスワード',
    ],
];