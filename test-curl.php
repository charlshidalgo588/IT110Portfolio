
<?php

$url = 'https://charls-portfolio.up.railway.app/temporary-db-import';
$database = __DIR__ . '/database/database.sqlite';

$ch = curl_init();

$tests = [
    'URL' => curl_setopt($ch, CURLOPT_URL, $url),
    'POST' => curl_setopt($ch, CURLOPT_POST, true),
    'POSTFIELDS' => curl_setopt($ch, CURLOPT_POSTFIELDS, [
        'database' => new CURLFile($database, 'application/octet-stream', 'database.sqlite'),
    ]),
    'RETURNTRANSFER' => curl_setopt($ch, CURLOPT_RETURNTRANSFER, true),
    'TIMEOUT' => curl_setopt($ch, CURLOPT_TIMEOUT, 180),
];

foreach ($tests as $name => $result) {
    echo "$name: ";
    var_dump($result);
}

curl_close($ch);
