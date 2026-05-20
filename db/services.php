<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_cert_api_get_cert_code' => [
        'classname'   => 'local_cert_api\external\get_cert_code',
        'methodname'  => 'execute',
        'classpath'   => 'local/cert_api/classes/external/get_cert_code.php',
        'description' => 'Return certificate code.',
        'type'        => 'read',
        'ajax'        => false,
    ],

    'local_cert_api_get_cert_pdf' => [
        'classname'   => 'local_cert_api\external\get_cert_pdf',
        'methodname'  => 'execute',
        'classpath'   => 'local/cert_api/classes/external/get_cert_pdf.php',
        'description' => 'Return certificate PDF base64.',
        'type'        => 'read',
        'ajax'        => false,
    ],
    
    /* ★ NOVÝ ENDPOINT PRO COURSE CERTIFICATE ★ */
    'local_cert_api_get_coursecert_code' => [
        'classname'   => 'local_cert_api\external\get_coursecert_code',
        'methodname'  => 'execute',
        'classpath'   => 'local/cert_api/classes/external/get_coursecert_code.php',
        'description' => 'Return code from tool_certificate_issues for mod_coursecertificate.',
        'type'        => 'read',
        'ajax'        => false,
    ],
    
    'local_cert_api_get_coursecert_pdf' => [
    'classname'   => 'local_cert_api\external\get_coursecert_pdf',
    'methodname'  => 'execute',
    'classpath'   => 'local/cert_api/classes/external/get_coursecert_pdf.php',
    'description' => 'Return coursecertificate PDF base64 via tool_certificate.',
    'type'        => 'read',
    'ajax'        => false,
    ],
];

$services = [
    'local_cert_api_service' => [
        'functions'       => ['local_cert_api_get_cert_code', 'local_cert_api_get_cert_pdf', 'local_cert_api_get_coursecert_code', 'local_cert_api_get_coursecert_pdf'],
        'enabled'         => 1,
        'restrictedusers' => 0,
    ],  
];
