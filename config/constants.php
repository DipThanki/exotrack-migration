<?php

return [

    // Upload storage disk: local, public, s3, etc.
    'upload_type' => 's3',

    // Upload paths for different modules
    'upload_paths' => [
        'user_profiles'   => 'uploads/user-profiles',
        'project'       => 'uploads/project',
        'default'         => 'uploads/misc',
        'document'        => 'uploads/document',
        'request'         => 'uploads/request',
    ],

    // Default images you don't want deleted
    'default' => [
        'user' => 'uploads/default/user.png',
        'product' => 'uploads/default/product.jpg',
    ],

    'static_email_otp' => ['production'],
];
