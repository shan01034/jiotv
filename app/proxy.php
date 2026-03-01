<?php
$target = $_GET['url'] ?? '';
$cookie = $_GET['cookie'] ?? '';

// Step 1: Extract ClearKey info from ?key<keyid>:<key>
$keyid = '';
$key = '';
foreach ($_GET as $param => $value) {
    if (preg_match('/^key([a-fA-F0-9]+)$/', $param, $matches)) {
        $keyid = $matches[1];
        $key = $value;
        break;
    }
}

// Step 2: If keyid and key are set but no `url`, return ClearKey license JSON
if (!$target && $keyid && $key) {
    function hexToBase64($hex) {
        return rtrim(strtr(base64_encode(hex2bin($hex)), '+/', '-_'), '=');
    }

    header('Content-Type: application/json');
    echo json_encode([
        'keys' => [[
            'kty' => 'oct',
            'kid' => hexToBase64($keyid),
            'k' => hexToBase64($key)
        ]]
    ]);
    exit;
}

// Step 3: Validate target URL
if (!$target || !filter_var($target, FILTER_VALIDATE_URL)) {
    http_response_code(400);
    echo "Invalid or missing URL";
    exit;
}

$path = parse_url($target, PHP_URL_PATH);

// Step 4: Set headers based on file type
$headers = [
    "User-Agent: plaYtv/7.1.3 (Linux;Android 13) ygx/69.1 ExoPlayerLib/824.0"
];

if (preg_match('/\.m3u8(\?.*)?$/', $path)) {
    // For HLS (.m3u8), always use this cookie
    $headers[] = "Cookie: __hdnea__=st=1752546011~exp=1752632411~acl=/*~hmac=dc23b19e23c0f63d84b28debe92ce57886bda0d94662e24c6e8bd1939c0c4910";
} elseif (preg_match('/\.mpd(\?.*)?$/', $path)) {
    // For DASH (.mpd), allow user-supplied cookie (optional)
    if (!empty($cookie)) {
        $headers[] = "Cookie: $cookie";
    }
} else {
    http_response_code(400);
    echo "Only .mpd or .m3u8 formats are allowed.";
    exit;
}

// Step 5: Perform cURL request
$ch = curl_init($target);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_HEADER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);

$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
http_response_code(curl_getinfo($ch, CURLINFO_HTTP_CODE));

if ($contentType) {
    header("Content-Type: $contentType");
}
curl_close($ch);

echo $response;
