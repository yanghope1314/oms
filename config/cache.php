<?php
return [
    'default' => 'file',
    'stores'  => [
        'file' => [
            'type'       => 'file',
            'path'       => app()->getRuntimePath() . 'cache',
            'expire'     => 0,
            'prefix'     => '',
            'serialize'  => [],
        ],
    ],
];
