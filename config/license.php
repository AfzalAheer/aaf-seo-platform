<?php

declare(strict_types=1);

return [
    'product_id' => 'aaf-seo-platform',
    'verification_url' => getenv('AAF_LICENSE_API_URL') ?: '',
    'public_key' => getenv('AAF_LICENSE_PUBLIC_KEY') ?: '',
    'enforce' => filter_var(
        getenv('AAF_LICENSE_ENFORCEMENT') ?: ((getenv('APP_ENV') ?: 'local') === 'production' ? 'true' : 'false'),
        FILTER_VALIDATE_BOOLEAN
    ),
];
