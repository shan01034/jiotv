<?php
// * Copyright 2021-2025 SnehTV, Inc.
// * Licensed under MIT (https://github.com/mitthu786/TS-JioTV/blob/main/LICENSE)
// * Created By : TechieSneh

error_reporting(0);
include "functions.php";

$data = null;
if (isset($_GET['data'])) {
  $hex = $_GET['data'];
} else {
  $parts = explode('_', $_SERVER['REQUEST_URI']);
  if (isset($parts[1])) {
    $hex = $parts[1];
  } else {
    $hex = '';
  }
}

if (isApache()) {
  $url_host = "/play_";
  $cp_url_host = "/catchup/cp_";
} else {
  $url_host = "/play.php?data=";
  $cp_url_host = "/catchup/cp.php?data=";
}

if (!empty($hex)) {
  $decoded = hex2bin($hex);
  $data = explode('=?=', $decoded);
}

$cid = $data[0];
$id = $data[1];
$name = strtoupper(str_replace('_', ' ', $cid));
$image = 'https://jiotv.catchup.cdn.jio.com/dare_images/images/' . $cid . '.png';
$c = $data[2];

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$local_ip = getHostByName(php_uname('n'));
$host_jio = ($_SERVER['SERVER_ADDR'] !== "127.0.0.1" && $_SERVER['SERVER_ADDR'] !== 'localhost')
  ? $_SERVER['HTTP_HOST']
  : $local_ip . ($_SERVER['SERVER_PORT'] ? ':' . $_SERVER['SERVER_PORT'] : '');

$jio_path = $protocol . $host_jio . str_replace(basename($_SERVER['PHP_SELF']), '', $_SERVER['PHP_SELF']);
$jio_path = rtrim($jio_path, '/');

$file_path = 'assets/data/credskey.jtv';
$file_exists = file_exists($file_path);

?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $name ?> | JioTV+ Exclusive</title>
    <link rel="icon" href="https://ik.imagekit.io/techiesneh/tv_logo/jtv-plus_TMaGGk6N0.png" type="image/png">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/2/2.1.2/iconify.min.js"></script>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            dark: '#0f0c29',
                            purple: '#302b63',
                            accent: '#24243e',
                            glow: '#b059ff' 
                        }
                    }
                }
            }
        }
    </script>

    <style>
        /* Ambient Background */
        body {
            background-color: #050505;
            background-image: 
                radial-gradient(circle at 15% 50%, rgba(76, 29, 149, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 85% 30%, rgba(236, 72, 153, 0.15) 0%, transparent 50%);
            min-height: 100vh;
            color: #ffffff;
            overflow-x: hidden;
        }

        /* Premium Glassmorphism */
        .glass-panel {
            background: rgba(25, 25, 35, 0.6);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
        }

        .glass-header {
            background: rgba(5, 5, 5, 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* Interactive Card Effects */
        .catchup-card {
            background: linear-gradient(145deg, rgba(30,30,40,0.6) 0%, rgba(20,20,25,0.8) 100%);
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .catchup-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(45deg, transparent 0%, rgba(139, 92, 246, 0.1) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .catchup-card:hover {
            transform: translateY(-8px);
            border-color: rgba(139, 92, 246, 0.5);
            box-shadow: 0 15px 30px -10px rgba(139, 92, 246, 0.3);
        }

        .catchup-card:hover::before {
            opacity: 1;
        }

        /* Text Gradients */
        .text-gradient {
            background: linear-gradient(to right, #c084fc, #ec4899);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Logo Glow */
        .channel-logo {
            filter: drop-shadow(0 0 15px rgba(192, 132, 252, 0.3));
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #0f0c29;
        }
        ::-webkit-scrollbar-thumb {
            background: #3f3f46;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #581c87;
        }
    </style>
</head>

<body class="antialiased selection:bg-purple-500 selection:text-white">

    <header class="fixed w-full top-0 z-50 glass-header transition-all duration-300">
        <div class="container mx-auto px-4 lg:px-8 h-20 flex justify-between items-center">
            <div data-aos="fade-right" class="flex items-center gap-3">
                <img src="https://ik.imagekit.io/techiesneh/tv_logo/jtv-plus_TMaGGk6N0.png" alt="JioTV+" class="h-10 hover:brightness-125 transition-all">
                <div class="hidden md:block h-6 w-[1px] bg-gray-700"></div>
                <span class="hidden md:block text-sm font-light text-gray-400 tracking-widest uppercase">Premium</span>
            </div>

            <div id="userButtons" class="flex gap-3" data-aos="fade-left">
                <button onclick="window.location.href='../'" class="group relative p-2.5 rounded-xl bg-gray-800/50 hover:bg-gray-700/50 text-gray-300 hover:text-white border border-gray-700 transition-all overflow-hidden" id="loginButton" title="Home">
                    <div class="absolute inset-0 bg-gradient-to-r from-purple-600/20 to-pink-600/20 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    <span class="iconify text-xl relative z-10" data-icon="solar:home-smile-bold-duotone"></span>
                </button>

                <button class="group relative p-2.5 rounded-xl bg-gray-800/50 hover:bg-gray-700/50 text-gray-300 hover:text-white border border-gray-700 transition-all" id="refreshButton" title="Refresh Session">
                    <span class="iconify text-xl group-hover:rotate-180 transition-transform duration-500" data-icon="solar:restart-circle-bold-duotone"></span>
                </button>

                <button class="group relative p-2.5 rounded-xl bg-red-900/20 hover:bg-red-900/40 text-red-400 hover:text-red-200 border border-red-900/30 transition-all" id="logoutButton" title="Logout">
                    <span class="iconify text-xl" data-icon="solar:logout-3-bold-duotone"></span>
                </button>
            </div>
        </div>
    </header>

    <main class="container mx-auto pt-28 pb-12 px-4 lg:px-8 relative z-10">
        
        <div class="glass-panel rounded-3xl p-8 mb-12 relative overflow-hidden" data-aos="zoom-in-up">
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-32 h-32 bg-purple-600 rounded-full blur-[100px] opacity-20 pointer-events-none"></div>

            <div class="relative z-10 flex flex-col items-center text-center">
                <div class="relative group">
                    <div class="absolute -inset-1 bg-gradient-to-r from-purple-600 to-pink-600 rounded-2xl blur opacity-25 group-hover:opacity-75 transition duration-1000 group-hover:duration-200"></div>
                    <img src="<?= $image ?>" alt="<?= $name ?>" class="channel-logo relative w-28 h-28 md:w-36 md:h-36 rounded-xl shadow-2xl object-contain bg-[#1a1a1a] p-2">
                </div>

                <h1 class="mt-6 text-3xl md:text-5xl font-bold text-white tracking-tight">
                    <?= $name ?>
                </h1>
                <p class="text-gray-400 mt-2 text-sm font-light tracking-widest uppercase">Live Stream</p>

                <div class="mt-6 flex flex-wrap justify-center gap-4">
                    <?php
                    date_default_timezone_set('Asia/Kolkata');
                    $currentDate = date('d M, Y');
                    $currentTime = date('h:i A');
                    ?>
                    <div class="px-4 py-1.5 rounded-full bg-white/5 border border-white/10 flex items-center gap-2 text-sm text-gray-300">
                        <span class="iconify text-purple-400" data-icon="solar:calendar-bold"></span>
                        <?= $currentDate ?>
                    </div>
                    <div class="px-4 py-1.5 rounded-full bg-white/5 border border-white/10 flex items-center gap-2 text-sm text-gray-300">
                        <span class="iconify text-pink-400" data-icon="solar:clock-circle-bold"></span>
                        <span id="live-clock"><?= $currentTime ?></span>
                    </div>
                </div>

                <a href="<?= $jio_path .  $url_host . bin2hex($cid . '=?=' . $id) ?>"
                   class="mt-8 group relative inline-flex items-center justify-center px-8 py-3 font-semibold text-white transition-all duration-200 bg-gradient-to-r from-violet-600 to-fuchsia-600 rounded-full hover:from-violet-500 hover:to-fuchsia-500 focus:outline-none ring-offset-2 ring-purple-500 shadow-lg shadow-purple-900/50 hover:shadow-purple-700/50 hover:-translate-y-1">
                    <span class="mr-2 iconify animate-pulse" data-icon="solar:play-circle-bold"></span>
                    Watch Live
                </a>
            </div>
        </div>

        <div class="flex items-center gap-4 mb-8">
            <h2 class="text-2xl font-semibold text-white">Previous Catchup</h2>
            <div class="h-[1px] flex-1 bg-gradient-to-r from-gray-800 to-transparent"></div>
        </div>

        <?php if ($c == true): ?>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 md:gap-6">
                <?php
                $daysToShow = 7;
                $timezone = new DateTimeZone('Asia/Kolkata');
                $currentDate = new DateTime('now', $timezone);

                for ($i = 0; $i >= -$daysToShow; $i--):
                    $date = clone $currentDate;
                    $date->modify("$i day");
                    $formats = [
                        'day' => 'd',
                        'month' => 'M',
                        'year' => 'Y',
                        'weekday' => 'l'
                    ];
                    $dateComponents = [];
                    foreach ($formats as $key => $format) {
                        $dateComponents[$key] = $date->format($format);
                    }
                    $dataToEncode = implode('=?=', [$cid, $id, $i]);
                    $cp_link = bin2hex($dataToEncode);
                    
                    // Logic to highlight today
                    $isToday = $i === 0;
                    $borderClass = $isToday ? 'border-purple-500/50' : 'border-white/5';
                ?>
                    <a href="<?= htmlspecialchars($jio_path) . $cp_url_host . htmlspecialchars($cp_link) ?>" 
                       class="block group" data-aos="fade-up" data-aos-delay="<?= abs($i) * 50 ?>">
                        <div class="catchup-card rounded-2xl p-5 h-full flex flex-col justify-between <?= $borderClass ?>">
                            <div>
                                <div class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">
                                    <?= htmlspecialchars($dateComponents['weekday']) ?>
                                </div>
                                <div class="flex items-baseline gap-1">
                                    <span class="text-3xl font-bold <?= $isToday ? 'text-gradient' : 'text-white' ?>">
                                        <?= htmlspecialchars($dateComponents['day']) ?>
                                    </span>
                                    <span class="text-sm text-gray-400">
                                        <?= htmlspecialchars($dateComponents['month']) ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="mt-4 flex items-center justify-between">
                                <span class="text-xs text-gray-500"><?= htmlspecialchars($dateComponents['year']) ?></span>
                                <div class="w-8 h-8 rounded-full bg-white/5 flex items-center justify-center group-hover:bg-purple-600 transition-colors">
                                    <span class="iconify text-gray-400 group-hover:text-white" data-icon="solar:play-bold" data-width="14"></span>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endfor; ?>
            </div>
        <?php else: ?>
            <div class="glass-panel rounded-2xl p-12 text-center" data-aos="fade-up">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-800/50 mb-4 text-gray-500">
                    <span class="iconify text-3xl" data-icon="solar:forbidden-circle-bold-duotone"></span>
                </div>
                <h3 class="text-xl font-medium text-gray-300">Catchup Unavailable</h3>
                <p class="text-gray-500 mt-2">This channel does not support previous broadcasts.</p>
            </div>
        <?php endif; ?>

    </main>

    <footer class="border-t border-gray-800 bg-black/40 backdrop-blur-sm mt-auto">
        <div class="container mx-auto py-8 text-center">
            <p class="text-gray-500 text-sm">
                &copy; 2021-<?= date('Y') ?> <span class="text-purple-400">SnehTV</span>, Inc. All rights reserved.
            </p>
        </div>
    </footer>

    <div id="modalOverlay" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] hidden transition-opacity duration-300 opacity-0 flex items-center justify-center p-4">
        </div>

    <div class="hidden">
        <?php if (!$file_exists): ?>
        <div id="loginTemplate">
            <div class="glass-panel rounded-2xl p-8 max-w-sm w-full text-center border-purple-500/20">
                <div class="w-16 h-16 bg-purple-900/30 rounded-full flex items-center justify-center mx-auto mb-4 text-purple-400">
                    <span class="iconify text-3xl" data-icon="solar:lock-keyhole-bold-duotone"></span>
                </div>
                <h2 class="text-2xl font-bold text-white mb-2">Access Restricted</h2>
                <p class="text-gray-400 mb-6 text-sm">Please sign in with your credentials to access this premium content.</p>
                <a href="login" class="block w-full py-3 bg-gradient-to-r from-purple-600 to-pink-600 rounded-xl font-semibold hover:shadow-lg hover:shadow-purple-600/20 transition-all">
                    Sign In Now
                </a>
            </div>
        </div>
        <?php endif; ?>

        <div id="logoutTemplate">
            <div class="glass-panel rounded-2xl p-8 max-w-sm w-full text-center">
                <div class="w-16 h-16 bg-red-900/20 rounded-full flex items-center justify-center mx-auto mb-4 text-red-400">
                    <span class="iconify text-3xl" data-icon="solar:logout-3-bold-duotone"></span>
                </div>
                <h2 class="text-xl font-bold text-white mb-2">Signing Out?</h2>
                <p class="text-gray-400 mb-6 text-sm">You will need to login again to watch content.</p>
                <div class="grid grid-cols-2 gap-3">
                    <button onclick="closeModal()" class="py-2.5 rounded-xl bg-gray-700/50 hover:bg-gray-700 text-gray-300 transition-colors">Cancel</button>
                    <button onclick="performLogout('dt')" class="py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white transition-colors shadow-lg shadow-red-900/20">Logout</button>
                </div>
            </div>
        </div>

        <div id="refreshTemplate">
            <div class="glass-panel rounded-2xl p-8 max-w-sm w-full text-center">
                <div class="w-16 h-16 bg-blue-900/20 rounded-full flex items-center justify-center mx-auto mb-4 text-blue-400">
                    <span class="iconify text-3xl" data-icon="solar:refresh-circle-bold-duotone"></span>
                </div>
                <h2 class="text-xl font-bold text-white mb-2">Refresh Session</h2>
                <p class="text-gray-400 mb-6 text-sm">Update your authentication keys to continue uninterrupted viewing.</p>
                <div class="grid grid-cols-2 gap-3">
                    <button onclick="closeModal()" class="py-2.5 rounded-xl bg-gray-700/50 hover:bg-gray-700 text-gray-300 transition-colors">Cancel</button>
                    <button onclick="performRefresh('dt')" class="py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white transition-colors shadow-lg shadow-blue-900/20">Refresh</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="assets/js/button.js"></script>
    <script>
        // Init AOS
        AOS.init({ duration: 800, once: true, offset: 50 });

        // Clock
        setInterval(() => {
            const el = document.getElementById('live-clock');
            if(el) el.textContent = new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        }, 1000);

        // Modal Logic System
        const overlay = document.getElementById('modalOverlay');
        
        function showModal(templateId) {
            const content = document.getElementById(templateId).innerHTML;
            overlay.innerHTML = content;
            overlay.classList.remove('hidden');
            // Small delay to allow display:block to apply before opacity transition
            setTimeout(() => overlay.classList.remove('opacity-0'), 10);
        }

        function closeModal() {
            overlay.classList.add('opacity-0');
            setTimeout(() => {
                overlay.classList.add('hidden');
                overlay.innerHTML = '';
            }, 300);
        }

        // Event Listeners
        document.getElementById('logoutButton').addEventListener('click', () => showModal('logoutTemplate'));
        document.getElementById('refreshButton').addEventListener('click', () => showModal('refreshTemplate'));
        
        // Auto-show login if needed
        <?php if (!$file_exists): ?>
            setTimeout(() => showModal('loginTemplate'), 500);
        <?php endif; ?>
    </script>
</body>
</html>