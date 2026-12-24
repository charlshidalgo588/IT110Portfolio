<?php

$ch = curl_init("https://charls-portfolio.up.railway.app/");

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);

echo "HTTP: " . curl_getinfo($ch, CURLINFO_HTTP_CODE) . PHP_EOL;
echo "Error: " . curl_error($ch) . PHP_EOL;

curl_close($ch);