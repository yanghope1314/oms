<?php
return [
    'default'      => 'file',
    'channels'     => [
        'file' => [
            'type' => 'file',
            'path' => app()->getRuntimePath() . 'log',
            'max_files' => 30,
        ],
    ],
];
