<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Coupa PunchOut / cXML Integration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Coupa PunchOut catalog and the cXML purchase
    | order, order confirmation, ASN, and invoice documents.
    |
    */

    'enabled' => (bool) env('COUPA_ENABLED', false),

    /*
    | The publicly reachable origin Coupa uses to open the catalog. This is
    | NOT necessarily APP_URL (the local storefront runs on karcher.test),
    | so it is configured separately.
    */
    'public_url' => rtrim((string) env('COUPA_PUBLIC_URL', (string) env('APP_URL', 'http://localhost')), '/'),

    'currency' => 'IDR',

    /*
    | "test" or "production". Coupa sends deploymentMode on the Request
    | element; connections are resolved by deployment mode plus From/To.
    */
    'deployment_mode' => (string) env('COUPA_DEPLOYMENT_MODE', 'test'),

    /*
    | Minutes a StartPage token stays valid before it must be re-requested.
    */
    'session_ttl' => (int) env('COUPA_SESSION_TTL', 60),

    /*
    | Allowed clock drift (seconds) for the cXML timestamp attribute.
    */
    'timestamp_skew' => (int) env('COUPA_TIMESTAMP_SKEW', 300),

    'logo_path' => (string) env('COUPA_LOGO_PATH', 'images/coupa/karcher-punchout.png'),

    /*
    |--------------------------------------------------------------------------
    | Initial connection (used by CoupaConnectionSeeder)
    |--------------------------------------------------------------------------
    |
    | The seeder is idempotent and only creates/updates the connection with
    | this name. Edit connections later from the Coupa admin screens.
    |
    */
    'seed' => [
        'name' => (string) env('COUPA_CONNECTION_NAME', 'ISS Indonesia — Coupa Test'),
        'environment' => (string) env('COUPA_DEPLOYMENT_MODE', 'test'),
        'buyer_identity' => (string) env('COUPA_BUYER_IDENTITY', 'ISS_ID'),
        'buyer_domain' => (string) env('COUPA_BUYER_DOMAIN', 'DUNS'),
        'supplier_identity' => (string) env('COUPA_SUPPLIER_IDENTITY', 'karcher_id'),
        'supplier_domain' => (string) env('COUPA_SUPPLIER_DOMAIN', 'DUNS'),
        'shared_secret' => (string) env('COUPA_SHARED_SECRET', ''),
        'coupa_base_url' => (string) env('COUPA_BASE_URL', 'https://test.coupahost.issworld.com'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Outbound HTTP
    |--------------------------------------------------------------------------
    |
    | Optional HTTP basic credentials for Coupa instances that protect their
    | /cxml endpoints. Coupa normally authenticates with SharedSecret only.
    |
    */
    'http' => [
        'timeout' => (int) env('COUPA_HTTP_TIMEOUT', 30),
        'username' => env('COUPA_HTTP_USERNAME'),
        'password' => env('COUPA_HTTP_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Coupa endpoints (relative to the connection's coupa_base_url)
    |--------------------------------------------------------------------------
    */
    'endpoints' => [
        'confirmation' => (string) env('COUPA_CONFIRMATION_PATH', '/cxml/order_confirmation'),
        'ship_notice' => '/cxml/ship_notice_request',
        'invoice' => '/cxml/invoices',
    ],

    /*
    |--------------------------------------------------------------------------
    | cXML DTD versions per document type (Coupa supported versions)
    |--------------------------------------------------------------------------
    */
    'dtd' => [
        'punchout_setup' => '1.2.014',
        'punchout_order' => '1.2.023',
        'order_response' => '1.2.014',
        'confirmation' => '1.2.036',
        'ship_notice' => '1.2.014',
        'invoice' => '1.2.020',
    ],

    /*
    |--------------------------------------------------------------------------
    | Unit of measure mapping
    |--------------------------------------------------------------------------
    |
    | Maps the storefront unit code to the cXML UnitOfMeasure code.
    |
    */
    'uom' => [
        'EA' => 'EA',
        'BX' => 'BX',
        'PCS' => 'EA',
        'PCE' => 'EA',
        'SET' => 'SET',
        'PR' => 'PR',
        'RL' => 'RL',
        'HRS' => 'HUR',
        'KG' => 'KGM',
        'GRM' => 'GRM',
        'LTR' => 'LTR',
        'MLT' => 'MLT',
        'CM' => 'CMT',
        'MM' => 'MMT',
        'MTR' => 'MTR',
        'M2' => 'MTK',
        'M3' => 'MTQ',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed BrowserFormPost hosts
    |--------------------------------------------------------------------------
    |
    | Coupa posts the PunchOutOrderMessage back to a Coupa-hosted URL. Only
    | HTTPS URLs whose host matches one of these patterns are accepted.
    |
    */
    'allowed_return_hosts' => [
        '*.coupahost.com',
        '*.issworld.com',
    ],

];
