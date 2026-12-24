
<?php

$url = 'https://charls-portfolio.up.railway.app/temporary-db-import';
$database = __DIR__ . '/database/database.sqlite';

$token = trim(file_get_contents('php://stdin'));

if (!is_file($database)) {
    exit("Database file not found.\n");
}

$file = new CURLFile($database, 'application/octet-stream', 'database.sqlite');

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, ['database' => $file]);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-Import-Token: ' . $token,
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
curl_setopt($ch, CURLOPT_TIMEOUT, 180);

$response = curl_exec($ch);
$error = curl_error($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

echo "HTTP status: $status\n";

if ($error) {
    echo "cURL error: $error\n";
} else {
    echo "Server response:\n$response\n";
}
