<?php
// proxy.php
if (!isset($_GET['url'])) {
  die("No URL provided");
}

$url = $_GET['url'];
$ch = curl_init($url);

header("Content-Type: application/vnd.apple.mpegurl");
header("Access-Control-Allow-Origin: *");

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_HEADER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
curl_close($ch);

echo $response;
?>
