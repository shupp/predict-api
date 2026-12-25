<?php

/*
| Overrides Laravel's default local disk, which would otherwise register
| public /storage/{path} download and upload routes ('serve' => true).
*/
return [
    'default' => 'local',
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'serve' => false,
            'throw' => false,
        ],
    ],
];
