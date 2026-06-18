<?php
return [
    'type'           => 'php',
    'view_dir_name'  => 'view',
    'view_suffix'    => 'html',
    'view_depr'      => DIRECTORY_SEPARATOR,
    'tpl_cache'      => false,
    'tpl_replace_string' => [
        '__STATIC__' => '/static',
        '__CSS__'    => '/css',
        '__JS__'     => '/js',
    ],
];
