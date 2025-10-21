<?php

//  ██████╗██╗     ██╗ ██████╗██╗   ██╗    ██╗    ██╗██████████╗
// ██╔════╝██║     ██║██╔════╝██║ ██╔═╝    ██║    ██║      ██╔═╝
// ██║     ██║     ██║██║     ████╔═╝      ██║    ██║    ██╔═╝
// ██║     ██║     ██║██║     ██║ ██╗      ██║    ██║  ██══╝
// ╚██████╗███████╗██║╚██████╗██║   ██╗ ██╗█████████║██████████╗
//  ╚═════╝╚══════╝╚═╝ ╚═════╝╚═╝   ╚═╝ ╚═╝╚════════╝╚═════════╝

return [
    'provider' => [
        'endpoint' => 'https://my.click.uz/services/pay',
        'endpointMerchant' => 'https://api.click.uz/v2/merchant',
        'click' => [
            'merchant_id' => '8999',
            'service_id' => '21229',
            'user_id' => '24395',
            'secret_key' => 'zGKbym182apdE'
        ],
        'click-osgo' => [
            'merchant_id' => '8999',
            'service_id' => '21229',
            'user_id' => '24395',
            'secret_key' => 'zGKbym182apdE'
        ],
        'click-travel' => [
            'merchant_id' => '9226',
            'service_id' => '13575',
            'user_id' => '12571',
            'secret_key' => 'LdX9fywFEpw7U'
        ]
    ],
];