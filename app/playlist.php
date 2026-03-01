<?php
// CRITICAL: Ensure there are NO blank lines or characters before this tag.

// ==================================================================
// == 1. HEADERS & SYSTEM DETECTION
// ==================================================================
if (headers_sent()) {
    die('Error: Headers already sent.');
}

if (ob_get_length()) ob_end_clean();

// Set to text/plain for browser view, application/vnd.apple.mpegurl for players
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// --- Detect User-Agent and set specific Header/Catchup strings ---
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

// Check if the user is on a PC (Windows/Mac/Linux) or using VLC
$isPC = (stripos($userAgent, 'Windows') !== false || stripos($userAgent, 'Macintosh') !== false || stripos($userAgent, 'vlc') !== false);

if (stripos($userAgent, 'tivimate') !== false) { 
    // Android App Format (TiviMate/Televizo)
    $headers = '|User-Agent="Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/69.69.69.69 YGX/537.36"&Origin="https://watch.tataplay.com"&Referer="https://watch.tataplay.com/"';
    $ctag = 'catchup-type="append" catchup-days="8" catchup-source="&begin={utc}&end={utcend}"';
} elseif ($isPC) { 
    // PC / VLC Format (Uses standard URL encoding to prevent playback errors)
    $headers = '&http-user-agent=' . urlencode('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/69.69.69.69 YGX/537.36') . '&http-referrer=' . urlencode('https://watch.tataplay.com/');
    $ctag = '';
} else { 
    // Default Generic Format
    $headers = '|User-Agent=Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/69.69.69.69 YGX/537.36&Origin=https://watch.tataplay.com&Referer=https://watch.tataplay.com/';
    $ctag = 'catchup-type="append" catchup-days="8" catchup-source="&begin={utc}&end={utcend}"';
}

/**
 * Fetches the content of a URL using cURL.
 */
function fetch_url_with_curl($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
    $data = curl_exec($ch);
    if (curl_errno($ch)) return false;
    curl_close($ch);
    return $data;
}

/**
 * Extracts channel name from an #EXTINF line.
 */
function extract_name($line) {
    if (preg_match('/tvg-name="([^"]*)"/', $line, $matches)) {
        return trim($matches[1]);
    }
    $parts = explode(',', $line);
    return trim(end($parts));
}

// Global unique tracker
$seen_channels = [];

echo "#EXTM3U\r\n";

// ==================================================================
// == 2. PROCESS JSON SOURCE (With PC/VLC Support)
// ==================================================================
$json_url = 'https://gist.githubusercontent.com/mitthu786/6719418610aa81997e72d6c27a6a2e39/raw/tsjiotvnew.json';
$json_data = fetch_url_with_curl($json_url);

if ($json_data) {
    $channels = json_decode($json_data, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'];
        
        // --- FIXED PATH DETECTION FOR TUNNELS ---
        // Get the directory containing playlist.php
        $current_path = dirname($_SERVER['PHP_SELF']);
        
        // Construct the base URL for live.php
        $base_url = $protocol . $host . $current_path;
        // ----------------------------------------

        foreach ($channels as $channel) {
            $name = $channel['link2'] ?? $channel['name'] ?? 'Unknown';
            $id   = $channel['id'] ?? '';
            
            if (!empty($id) && stripos($name, 'Sony') === false && !isset($seen_channels[$name])) {
                $seen_channels[$name] = true;
                
                echo sprintf(
                    '#EXTINF:-1 tvg-id="%s" tvg-name="%s" tvg-logo="%s" group-title="%s" %s,%s',
                    htmlspecialchars($id), 
                    htmlspecialchars($name), 
                    htmlspecialchars($channel['img'] ?? ''), 
                    htmlspecialchars($channel['genre'] ?? 'General'), 
                    $ctag,
                    htmlspecialchars($name)
                ) . "\r\n";
                
                // Generates link compatible with VLC and TiviMate
                echo $base_url . "/live.php?id=" . $id . $headers . "\r\n";
            }
        }
    }
}

// ==================================================================
// == 3. PROCESS M3U SOURCE (jtv.m3u)
// ==================================================================
$m3u_url = 'https://raw.githubusercontent.com/alex8875/m3u/refs/heads/main/jtv.m3u';
$m3u_content = fetch_url_with_curl($m3u_url);

if ($m3u_content) {
    $m3u_content = str_replace("\r\n", "\n", $m3u_content);
    $lines = explode("\n", $m3u_content);
    $total_lines = count($lines);

    for ($i = 0; $i < count($lines); $i++) {
        $line = trim($lines[$i]);
        if (strpos($line, '#EXTINF') === 0) {
            $name = extract_name($line);
            
            if (!isset($seen_channels[$name])) {
                $seen_channels[$name] = true;
                echo $line . "\r\n"; 
                
                $j = $i + 1;
                while ($j < $total_lines) {
                    $next_line = trim($lines[$j]);
                    if (strpos($next_line, '#EXTINF') === 0) break;
                    if ($next_line !== '' && strpos($next_line, '#EXTM3U') === false) {
                        // Append PC/App specific headers
                        echo (strpos($next_line, 'http') === 0) ? $next_line . $headers . "\r\n" : $next_line . "\r\n";
                    }
                    $j++;
                }
                $i = $j - 1;
            } else {
                // Skip duplicate
                $j = $i + 1;
                while ($j < $total_lines && strpos(trim($lines[$j]), '#EXTINF') !== 0) $j++;
                $i = $j - 1;
            }
        }
    }
}
// ==================================================================
// == FOOTER / END
// ==================================================================
// No extra spaces or lines after this.