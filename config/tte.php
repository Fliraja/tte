<?php

return [

    /*
    |--------------------------------------------------------------------------
    | TTE Auto Numbering Feature Flag
    |--------------------------------------------------------------------------
    |
    | When enabled, letter numbers will be automatically generated using
    | predefined letter types, destinations, units, and year-based blocks.
    | When disabled, the legacy manual input form remains active.
    |
    */

    'auto_numbering' => (bool) env('TTE_AUTO_NUMBERING', false),

    /*
    |--------------------------------------------------------------------------
    | Documents Upload & Finalization Feature Flag
    |--------------------------------------------------------------------------
    |
    | When enabled, users can upload final PDF documents to lock letters.
    | When disabled, document routes and upload UI are hidden/inactive.
    |
    */

    'documents_enabled' => (bool) env('TTE_DOCUMENTS_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Sequence Number Padding
    |--------------------------------------------------------------------------
    |
    | Digit padding for sequence numbers (e.g. 0 = "5", 3 = "005").
    | Default is 0 (no padding).
    |
    */

    'number_pad' => (int) env('TTE_NUMBER_PAD', 0),

    /*
    |--------------------------------------------------------------------------
    | Document Upload Limits
    |--------------------------------------------------------------------------
    |
    | Maximum allowed PDF file size in kilobytes (default 5120 KB = 5 MB).
    |
    */

    'document_max_kb' => (int) env('TTE_DOCUMENT_MAX_KB', 5120),

    /*
    |--------------------------------------------------------------------------
    | Storage Disk for Final Documents
    |--------------------------------------------------------------------------
    |
    | Disk used to store private final PDF documents.
    | Default is 'local' (storage/app/private).
    |
    */

    'document_disk' => env('TTE_DOCUMENT_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | QR Link Feature Flag
    |--------------------------------------------------------------------------
    |
    | When enabled, staff can turn an external link (e.g. Google Drive) into a
    | QR code with the hospital logo. Scanning the QR redirects to the target.
    | WARNING: once QR codes are printed, do not switch this off again because
    | the public redirect route (/l/{code}) is disabled together with the menu.
    |
    */

    'qr_link_enabled' => (bool) env('TTE_QR_LINK_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | QR Link Allowed Target Hosts
    |--------------------------------------------------------------------------
    |
    | Optional comma separated list of hosts that may be used as QR Link targets.
    | LEAVE EMPTY (default) to allow any public https site. When filled, only the
    | listed hosts are accepted.
    | With a list: exact host match only (subdomains are NOT allowed implicitly).
    | In both modes only the https scheme is accepted, and IP addresses and
    | local names (localhost, intranet) are rejected.
    |
    */

    'qr_link_allowed_hosts' => array_values(array_filter(array_map(
        fn (string $host) => strtolower(trim($host)),
        explode(',', (string) env('TTE_QR_LINK_ALLOWED_HOSTS', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | QR Link Code Length
    |--------------------------------------------------------------------------
    |
    | Length of the random short code in /l/{code}. Do not change after QR
    | codes have been printed; the public route pattern assumes this length.
    |
    */

    'qr_link_code_length' => 10,

    /*
    |--------------------------------------------------------------------------
    | Verifikasi Berkas RME Feature Flag
    |--------------------------------------------------------------------------
    |
    | When enabled, the public pages /v and /v/{kode} check PDF documents from
    | RME RSU Nirwana (resume, asesmen IGD, formulir KFR) whose QR replaces the
    | doctor's wet signature. TTE stores nothing: every answer comes from the
    | RME API over the LAN. Turn this on before RME starts printing QR codes,
    | and do not switch it off afterwards (printed QR codes point here).
    |
    */

    'rme_verifikasi_enabled' => (bool) env('TTE_RME_VERIFIKASI_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | RME API Connection
    |--------------------------------------------------------------------------
    |
    | url: RME base URL reachable from this server (LAN).
    | kunci: shared key sent as X-Kunci-Verifikasi; must equal RME_VERIFIKASI_KUNCI.
    | timeout: seconds before the page shows "Belum bisa diperiksa".
    |
    */

    'rme' => [
        'url' => env('TTE_RME_URL', 'http://192.168.10.20'),
        'kunci' => env('TTE_RME_KUNCI'),
        'timeout' => 3,
    ],

];

