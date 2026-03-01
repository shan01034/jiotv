<?php
// --- 1. ERROR REPORTING & AUTH REDIRECTION ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$file_path = __DIR__ . '/app/assets/data/credskey.jtv';
if (!file_exists($file_path)) {
    header("Location: app/login");
    exit;
}

if (file_exists("functions.php")) {
    include "functions.php";
}

// --- 2. cURL FUNCTION ---
function get_url_contents($url) {
    if (!function_exists('curl_init')) return false;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
    $output = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ($http_code == 200) ? $output : false;
}

// --- 3. DYNAMIC PLAYLIST URL DETECTION ---
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$current_dir = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
$playlistURL = $scheme . '://' . $host . $current_dir . '/app/playlist.php';

// --- 4. USER DATA ---
$name = $mobile = $exp_date_time = null;
if (function_exists('getUserData')) {
    $user_data = getUserData();
    $name = $user_data['name'] ?? null;
    $mobile = $user_data['mobile'] ?? null;
    $exp_date_time = $user_data['exp_date_time'] ?? null;
}

// --- 5. DATA FETCHING & LOGIC ---
$json_url = 'https://gist.githubusercontent.com/mitthu786/6719418610aa81997e72d6c27a6a2e39/raw/tsjiotvnew.json';
$m3u_url_jiostar = 'https://raw.githubusercontent.com/alex8875/m3u/refs/heads/main/jtv.m3u';

$channels = [];
$seen_channels = [];

function parse_m3u_inf_line($line) {
    preg_match('/tvg-name="([^"]*)"/', $line, $name_match);
    $channel_name = $name_match[1] ?? '';
    if (empty($channel_name)) {
        $parts = explode(',', $line, 2);
        $channel_name = trim(end($parts)) ?? 'Unnamed';
    }
    preg_match('/tvg-logo="([^"]*)"/', $line, $logo_match);
    preg_match('/group-title="([^"]*)"/', $line, $group_match);
    preg_match('/tvg-language="([^"]*)"/', $line, $lang_match);
    return [
        'link2' => $channel_name, 
        'img' => $logo_match[1] ?? '', 
        'genre' => $group_match[1] ?? 'General',
        'lang' => $lang_match[1] ?? ''
    ];
}

// 5a. Process JSON (Hex Redirection)
$json_data = get_url_contents($json_url);
if ($json_data) {
    $decoded = json_decode($json_data, true);
    if ($decoded) {
        foreach ($decoded as $ch) {
            $c_name = $ch['link2'] ?? 'Unnamed';
            if (stripos($c_name, 'Sony') === false && !isset($seen_channels[$c_name])) {
                $hex = '';
                $str = ($ch['name'] ?? $c_name) . "=?=" . ($ch['id'] ?? '') . "=?=" . (($ch['catchup'] ?? '0') == '1' ? '1' : '0');
                for ($i = 0; $i < strlen($str); $i++) {
                    $hex .= str_pad(dechex(ord($str[$i])), 2, '0', STR_PAD_LEFT);
                }
                $ch['final_url'] = 'app/details_' . $hex;
                $channels[] = $ch;
                $seen_channels[$c_name] = true;
            }
        }
    }
}

// 5b. Process JioStar M3U
$m3u_data = get_url_contents($m3u_url_jiostar);
if ($m3u_data) {
    $lines = explode("\n", $m3u_data);
    for ($i = 0; $i < count($lines); $i++) {
        if (strpos($lines[$i], '#EXTINF') === 0) {
            $info = parse_m3u_inf_line($lines[$i]);
            $c_name = $info['link2'];
            if (!empty($c_name) && !isset($seen_channels[$c_name])) {
                $license_key = '';
                for ($j = $i + 1; $j < count($lines); $j++) {
                    $next_line = trim($lines[$j]);
                    if (strpos($next_line, '#KODIPROP:inputstream.adaptive.license_key=') === 0) {
                        $license_key = substr($next_line, strpos($next_line, '=') + 1);
                    }
                    if (!empty($next_line) && $next_line[0] !== '#') {
                        $info['final_url'] = "app/detailss.php?url=" . urlencode($next_line) . "&title=" . urlencode($c_name) . "&logo=" . urlencode($info['img']) . "&key=" . urlencode($license_key);
                        $channels[] = $info;
                        $seen_channels[$c_name] = true;
                        $i = $j;
                        break;
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JioTV+ ReBorn | Premium</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><style>path{fill:%238B5CF6;}@media(prefers-color-scheme:dark){path{fill:%23F472B6;}}</style><path d='M50 5 L61 40 L98 40 L68 62 L79 96 L50 75 L21 96 L32 62 L2 40 L39 40 Z'/></svg>" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@500;700;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet" />
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #050505; background-image: radial-gradient(at 0% 0%, hsla(253,16%,7%,1) 0, transparent 50%), radial-gradient(at 50% 0%, hsla(225,39%,30%,1) 0, transparent 50%), radial-gradient(at 100% 0%, hsla(339,49%,30%,1) 0, transparent 50%); background-attachment: fixed; color: #e2e8f0; overflow: hidden; }
        h1, h2, h3, .brand-font { font-family: 'Outfit', sans-serif; }
        .glass-panel { background: rgba(20, 20, 30, 0.6); backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.08); box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1); }
        .glass-input { background: rgba(0, 0, 0, 0.4); border: 1px solid rgba(255, 255, 255, 0.1); color: white; transition: all 0.3s ease; }
        .channel-card:hover { transform: translateY(-8px) scale(1.02); border-color: #ec4899; box-shadow: 0 20px 40px -10px rgba(236, 72, 153, 0.3); }
        .text-glow { text-shadow: 0 0 20px rgba(236, 72, 153, 0.5); }
        .mic-active { color: #ec4899 !important; text-shadow: 0 0 10px #ec4899; animation: pulse 1.5s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }

        /* Slow Sequential Preloader */
        #preloader { position: fixed; inset: 0; background: #050505; z-index: 9999; display: flex; flex-direction: column; align-items: center; justify-content: center; transition: opacity 1.2s ease-out, visibility 1.2s; }
        .loader-text { font-family: 'Outfit', sans-serif; font-size: 5rem; font-weight: 900; letter-spacing: -2px; display: flex; gap: 8px; }
        .letter { opacity: 0; transform: scale(0.8) translateY(20px); transition: all 1s cubic-bezier(0.34, 1.56, 0.64, 1); background: linear-gradient(to right, #3b82f6, #ec4899); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .letter.active { opacity: 1; transform: scale(1) translateY(0); }
        .welcome-sub { margin-top: 2rem; color: #4b5563; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 6px; opacity: 0; transition: opacity 1.5s; }
        .welcome-sub.active { opacity: 1; }
    </style>
</head>
<body class="min-h-screen flex flex-col">

    <div id="preloader">
        <div class="loader-text" id="loaderLetters">
            <span class="letter">J</span>
            <span class="letter">I</span>
            <span class="letter">O</span>
            <span class="letter">T</span>
            <span class="letter">V</span>
            <span class="letter" style="-webkit-text-fill-color: white;">+</span>
        </div>
        <div class="welcome-sub" id="welcomeText">Welcome to JioTV+ ReBorn</div>
    </div>

    <audio id="bootSound" src="https://assets.mixkit.co/active_storage/sfx/2568/2568-preview.mp3" preload="auto"></audio>

    <header class="glass-panel sticky top-0 z-50">
        <div class="container mx-auto flex justify-between items-center p-4">
            <div data-aos="fade-right" class="flex items-center gap-3 cursor-pointer group">
                <div class="relative w-10 h-10">
                    <div class="absolute inset-0 bg-gradient-to-tr from-blue-500 to-pink-500 rounded-lg blur opacity-75"></div>
                    <div class="relative w-full h-full bg-black rounded-lg flex items-center justify-center border border-gray-700"><span>📺</span></div>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-pink-400 text-glow">JIOTV<span class="text-white">+</span></h1>
                    <p class="text-[10px] text-gray-400 tracking-widest uppercase font-bold">ReBorn Edition</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <?php if ($name) : ?>
                    <button class="flex items-center gap-2 px-4 py-2 rounded-xl bg-purple-600/20 border border-blue-500/30 text-blue-300" id="loginButton">
                        <span class="hidden md:inline font-medium text-sm"><?= htmlspecialchars(substr($name, 0, 8)) ?>..</span>
                    </button>
                    <button class="p-2.5 rounded-xl glass-input hover:text-red-400" onclick="window.location.href='app/login/logout.php'"><iconify-icon icon="mdi:power" class="text-xl"></iconify-icon></button>
                <?php endif; ?>
                <button class="p-2.5 rounded-xl glass-input hover:text-green-400" onclick="window.location.href='app/login/refreshLogin.php'"><iconify-icon icon="mdi:sync" class="text-xl"></iconify-icon></button>
                <button class="p-2.5 rounded-xl glass-input hover:text-yellow-400" id="PlayListButton"><iconify-icon icon="mdi:playlist-play" class="text-xl"></iconify-icon></button>
            </div>
        </div>
    </header>

    <main class="container mx-auto p-4 md:p-8 flex-grow">
        <div class="mb-10 space-y-5" data-aos="fade-up">
            <div class="relative flex items-center glass-panel rounded-2xl px-4">
                <iconify-icon icon="mdi:magnify" class="text-2xl text-gray-400"></iconify-icon>
                <input type="text" id="searchBar" placeholder="Search unique channels or speak..." class="w-full p-4 bg-transparent border-none focus:ring-0 text-white placeholder-gray-500 text-lg font-medium" />
                <button id="micBtn" class="p-2 text-gray-400 hover:text-pink-400 transition-all"><iconify-icon icon="mdi:microphone" class="text-2xl"></iconify-icon></button>
            </div>
            <div class="flex flex-wrap gap-3">
                <select id="genreFilter" class="glass-input flex-1 min-w-[140px] p-3 rounded-xl appearance-none cursor-pointer"><option value="">All Genres</option></select>
                <select id="langFilter" class="glass-input flex-1 min-w-[140px] p-3 rounded-xl appearance-none cursor-pointer"><option value="">All Languages</option></select>
                <label class="glass-input flex items-center px-6 py-3 rounded-xl cursor-pointer hover:bg-white/5 select-none">
                    <input type="checkbox" id="favoritesFilter" class="hidden peer">
                    <div class="w-5 h-5 rounded border border-gray-500 mr-2 peer-checked:bg-pink-500 transition-colors"></div>
                    <span class="font-medium text-gray-300">My Favorites</span>
                </label>
            </div>
        </div>

        <div id="grid-wrapper" class="relative min-h-[300px]">
            <div id="loadingSpinner" class="absolute inset-0 flex flex-col items-center justify-center hidden"><span class="loader mb-4"></span></div>
            <div id="charactersList" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-7 gap-6"></div>
        </div>
    </main>

    <div id="playlistModal" class="hidden fixed inset-0 bg-black/95 backdrop-blur-md flex items-center justify-center p-4 z-[100]">
        <div class="glass-panel w-full max-w-lg rounded-2xl p-8 relative text-center">
            <button class="absolute top-4 right-4 text-gray-500" onclick="document.getElementById('playlistModal').classList.add('hidden')"><iconify-icon icon="mdi:close" class="text-2xl"></iconify-icon></button>
            <div class="w-16 h-16 bg-yellow-500/20 text-yellow-400 rounded-2xl mx-auto mb-4 flex items-center justify-center text-3xl">📡</div>
            <h2 class="text-2xl font-bold mb-2">M3U Playlist URL</h2>
            <p class="text-gray-400 text-sm mb-6">Host detected: <?= $host ?></p>
            <div class="relative mb-6">
                <input id="playlistUrlInput" type="text" value="<?= $playlistURL ?>" class="w-full bg-black/50 border border-gray-700 rounded-xl p-4 pr-12 text-xs font-mono text-pink-400 text-center" readonly />
                <button onclick="copyPlaylistUrl()" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-white p-1"><iconify-icon id="copyIcon" icon="mdi:content-copy" class="text-xl"></iconify-icon></button>
            </div>
            <button onclick="document.getElementById('playlistModal').classList.add('hidden')" class="w-full p-3 rounded-xl bg-gray-800 hover:bg-gray-700 text-white font-medium transition">Close</button>
        </div>
    </div>

    <div id="loginModal" class="hidden fixed inset-0 bg-black/90 backdrop-blur-sm flex items-center justify-center p-4 z-[100]">
        <div class="glass-panel w-full max-w-md rounded-2xl p-8 relative text-center">
            <button class="absolute top-4 right-4 text-gray-500" onclick="document.getElementById('loginModal').classList.add('hidden')"><iconify-icon icon="mdi:close" class="text-2xl"></iconify-icon></button>
            <div class="w-20 h-20 bg-gradient-to-tr from-purple-500 to-pink-500 rounded-full mx-auto mb-4 flex items-center justify-center text-3xl">🤠</div>
            <h2 class="text-2xl font-bold mb-1"><?= htmlspecialchars($name) ?></h2>
            <p class="text-gray-400 text-sm mb-6"><?= htmlspecialchars($mobile) ?></p>
            <p class="text-pink-400 font-mono text-xs mb-6">Expires: <?= htmlspecialchars($exp_date_time) ?></p>
            <button onclick="window.location.href='app/login/refreshLogin.php'" class="w-full p-3 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-medium">Refresh Credentials</button>
        </div>
    </div>

    <script src="https://code.iconify.design/iconify-icon/1.0.8/iconify-icon.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js" async></script>
    <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
    <script>
        const allChannels = <?= json_encode($channels) ?>;
        const els = {
            grid: document.getElementById('charactersList'),
            search: document.getElementById('searchBar'),
            genre: document.getElementById('genreFilter'),
            lang: document.getElementById('langFilter'),
            fav: document.getElementById('favoritesFilter')
        };
        let favorites = JSON.parse(localStorage.getItem('userFavorites') || '[]');

        // --- Slow Preloader & Sound Logic ---
        window.addEventListener('load', () => {
            const letters = document.querySelectorAll('.letter');
            const welcome = document.getElementById('welcomeText');
            const audio = document.getElementById('bootSound');
            const loader = document.getElementById('preloader');

            letters.forEach((l, i) => {
                setTimeout(() => {
                    l.classList.add('active');
                    if(i === 0) audio.play().catch(() => {}); 
                }, i * 600); // 600ms = Very Slow
            });

            setTimeout(() => welcome.classList.add('active'), letters.length * 600);
            setTimeout(() => {
                loader.style.opacity = '0';
                setTimeout(() => {
                    loader.style.visibility = 'hidden';
                    document.body.style.overflow = 'auto';
                }, 1200);
            }, (letters.length * 600) + 2500);
        });

        // --- Voice Search ---
        if ('webkitSpeechRecognition' in window) {
            const recognition = new webkitSpeechRecognition();
            const micBtn = document.getElementById('micBtn');
            micBtn.onclick = () => { recognition.start(); micBtn.classList.add('mic-active'); };
            recognition.onresult = (e) => { els.search.value = e.results[0][0].transcript; applyFilters(); };
            recognition.onend = () => micBtn.classList.remove('mic-active');
        }

        function toggleFavorite(name) {
            const idx = favorites.indexOf(name);
            idx > -1 ? favorites.splice(idx, 1) : favorites.push(name);
            localStorage.setItem('userFavorites', JSON.stringify(favorites));
            applyFilters();
        }

        function copyPlaylistUrl() {
            const el = document.getElementById("playlistUrlInput");
            el.select();
            document.execCommand("copy");
            document.getElementById("copyIcon").setAttribute("icon", "mdi:check");
            setTimeout(() => document.getElementById("copyIcon").setAttribute("icon", "mdi:content-copy"), 2000);
        }

        function renderChannels(data) {
            els.grid.innerHTML = '';
            data.forEach(ch => {
                const isFav = favorites.includes(ch.link2);
                const card = document.createElement('div');
                card.className = 'channel-card group relative bg-[#15151b] rounded-xl overflow-hidden border border-gray-800 cursor-pointer';
                card.innerHTML = `
                    <button onclick="event.stopPropagation(); toggleFavorite('${ch.link2}')" class="absolute top-2 left-2 z-30 p-2 rounded-full bg-black/50 backdrop-blur-sm">
                        <iconify-icon icon="${isFav ? 'mdi:star' : 'mdi:star-outline'}" class="text-xl ${isFav ? 'text-yellow-400' : 'text-white'}"></iconify-icon>
                    </button>
                    <div class="block aspect-video relative bg-black" onclick="window.location.href='${ch.final_url}'">
                        <img data-src="${ch.img}" class="lazyload w-full h-full object-contain p-4 transition-transform group-hover:scale-90">
                    </div>
                    <div class="p-3 text-center border-t border-white/5">
                        <h3 class="text-xs font-semibold truncate">${ch.link2}</h3>
                        <p class="text-[9px] text-pink-500 uppercase mt-1 font-bold">${ch.genre || 'Live'}</p>
                    </div>`;
                els.grid.appendChild(card);
            });
        }

        function applyFilters() {
            const term = els.search.value.toLowerCase();
            const filtered = allChannels.filter(c => {
                return c.link2.toLowerCase().includes(term) && 
                       (!els.genre.value || c.genre === els.genre.value) &&
                       (!els.lang.value || c.lang === els.lang.value) &&
                       (!els.fav.checked || favorites.includes(c.link2));
            });
            renderChannels(filtered);
        }

        document.addEventListener('DOMContentLoaded', () => {
            AOS.init();
            const genres = [...new Set(allChannels.map(c => c.genre))].sort();
            const langs = [...new Set(allChannels.map(c => c.lang).filter(l => l))].sort();
            genres.forEach(g => els.genre.innerHTML += `<option value="${g}">${g}</option>`);
            langs.forEach(l => els.lang.innerHTML += `<option value="${l}">${l}</option>`);
            renderChannels(allChannels);
            [els.search, els.genre, els.lang, els.fav].forEach(el => el.addEventListener('input', applyFilters));
            document.getElementById('loginButton')?.addEventListener('click', () => document.getElementById('loginModal').classList.remove('hidden'));
            document.getElementById('PlayListButton')?.addEventListener('click', () => document.getElementById('playlistModal').classList.remove('hidden'));
        });
    </script>
</body>
</html>