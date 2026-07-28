<?php

declare(strict_types=1);

return [
    'selectors' => [
        'ROOM_PRIMARY_DOOR' => [
            'binding_scope' => 'room',
            'device_type_codes' => ['door_lock'],
        ],
        'ROOM_LIGHT_GROUP' => [
            'binding_scope' => 'room',
            'device_type_codes' => [
                'light_general',
                'light_ambient',
                'light_sign',
                'light_corridor',
                'light_strip',
                'light_tube',
            ],
        ],
        'ROOM_AIRCON' => [
            'binding_scope' => 'room',
            'device_type_codes' => ['air_conditioner'],
        ],
        'STORE_MAIN_GATE' => [
            'binding_scope' => 'store',
            'device_type_codes' => ['door_lock'],
            'binding_public_area_codes' => ['main_gate'],
        ],
        'ROOM_PROJECTOR' => [
            'binding_scope' => 'room',
            'device_type_codes' => ['public_control_panel'],
            'metadata_target_codes' => ['ROOM_PROJECTOR'],
        ],
        'ROOM_MONITOR' => [
            'binding_scope' => 'room',
            'device_type_codes' => ['camera_monitor'],
        ],
    ],
];
