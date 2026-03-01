<?php
// Suppress errors for a cleaner user experience
error_reporting(0);

// --- AUTHENTICATION CHECK ---
$creds_file = 'assets/data/credskey.jtv';
if (!file_exists($creds_file)) {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Access Denied</title><style>body{display:grid;place-content:center;min-height:100vh;background:#0f172a;color:red;font-family:sans-serif;text-align:center;font-size:1.2rem;padding:2rem;}div{border:1px solid red;padding:2rem 3rem;border-radius:8px;background:#1e293b;}</style></head><body><div>🔒 Login Required. Please authenticate first to access JIOSTAR.</div></body></html>';
    exit;
}

// --- PARAMETER PROCESSING ---
$channel_url   = urldecode($_GET['url'] ?? '');
$license_key   = urldecode($_GET['key'] ?? '');
$channel_logo  = urldecode($_GET['logo'] ?? '');
$channel_title = urldecode($_GET['title'] ?? '');
$cookie_token  = urldecode($_GET['cookie'] ?? '');
$channel_id    = urldecode($_GET['id'] ?? '');

// *** FIX: EXTRACT COOKIE FROM URL IF PARAMETER IS EMPTY ***
if (empty($cookie_token) && !empty($channel_url)) {
    $marker = '|cookie=';
    $position = strpos($channel_url, $marker);
    if ($position !== false) {
        $cookie_token = substr($channel_url, $position + strlen($marker));
    }
}

// --- FALLBACKS FOR MISSING DATA ---
$default_title = 'Live Channel (Jio-Hotstar)';
$default_logo  = 'https://i.ibb.co/nN12hxDQ/unnamed.png';
$channel_title = trim($channel_title) !== '' ? $channel_title : $default_title;
$channel_logo  = filter_var($channel_logo, FILTER_VALIDATE_URL) ? $channel_logo : $default_logo;

// --- INPUT VALIDATION ---
if (!$channel_url) {
    echo '<div style="text-align:center;padding:2rem;color:orange;">Invalid channel data provided. Please check the URL.</div>';
    exit;
}

// --- DATE & TIME SETUP ---
date_default_timezone_set('Asia/Kolkata');
$currentDate = date('d-M-Y');
$currentTime = date('h:i:s A');
$now = new DateTime();

// *** MODIFIED: BUILD PLAYER URL BASED ON LINK TYPE ***
// This logic now creates the correct link for the "Watch Live" button
// without redirecting the entire page immediately.
if (strpos($channel_url, '.m3u8') !== false) {
    // For direct M3U8 links, point to the simple HTML player
    $play_url = '../play.html?url=' . urlencode($channel_url);
} else {
    // For other links that need processing, point to the PHP player script
    $play_url = '../play.php?url=' . urlencode($channel_url) . '&token=' . urlencode($cookie_token) . '&drm=' . urlencode($license_key);
}


// --- EPG & CATCH-UP LOGIC ---
$catchup_programs = [];
if (!empty($channel_id)) {
    $epg_json_path = __DIR__ . '/epg_data/schedule.json';
    if (file_exists($epg_json_path)) {
        $epg_data = json_decode(file_get_contents($epg_json_path), true);
        if (isset($epg_data['programs'][$channel_id])) {
            $all_programs_for_channel = $epg_data['programs'][$channel_id];
            foreach ($all_programs_for_channel as $program) {
                $program_end_time = DateTime::createFromFormat('YmdHis O', $program['stop']);
                if ($program_end_time < $now && $program_end_time->format('Y-m-d') == $now->format('Y-m-d')) {
                    $catchup_programs[] = $program;
                }
            }
            $catchup_programs = array_reverse($catchup_programs);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title><?= htmlspecialchars($channel_title) ?> - JioTV+</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.iconify.design/2/2.2.1/iconify.min.js"></script>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                    animation: {
                        'blob': 'blob 7s infinite',
                        'fade-in-up': 'fadeInUp 0.6s ease-out forwards',
                    },
                    keyframes: {
                        blob: {
                            '0%': { transform: 'translate(0px, 0px) scale(1)' },
                            '33%': { transform: 'translate(30px, -50px) scale(1.1)' },
                            '66%': { transform: 'translate(-20px, 20px) scale(0.9)' },
                            '100%': { transform: 'translate(0px, 0px) scale(1)' },
                        },
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body { background-color: #0f172a; overflow-x: hidden; }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #1e293b; }
        ::-webkit-scrollbar-thumb { background: #4f46e5; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #6366f1; }

        /* Glass Utility */
        .glass-panel {
            background: rgba(30, 41, 59, 0.4);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }
        
        .glass-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0.01) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .glass-card:hover {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.02) 100%);
            border-color: rgba(99, 102, 241, 0.5);
            transform: translateY(-5px);
            box-shadow: 0 20px 40px -5px rgba(0, 0, 0, 0.3), 0 0 15px rgba(99, 102, 241, 0.2);
        }
    </style>
</head>
<body class="text-slate-200 selection:bg-indigo-500 selection:text-white">

    <div class="fixed inset-0 z-[-1]">
        <div class="absolute top-0 -left-4 w-72 h-72 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 animate-blob"></div>
        <div class="absolute top-0 -right-4 w-72 h-72 bg-indigo-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 animate-blob animation-delay-2000"></div>
        <div class="absolute -bottom-8 left-20 w-72 h-72 bg-pink-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 animate-blob animation-delay-4000"></div>
    </div>

    <nav class="fixed top-0 w-full z-50 glass-panel border-b-0 border-b-white/5">
        <div class="container mx-auto px-6 h-20 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <div class="relative group cursor-pointer">
                    <div class="absolute -inset-1 bg-gradient-to-r from-pink-600 to-indigo-600 rounded-lg blur opacity-25 group-hover:opacity-75 transition duration-1000 group-hover:duration-200"></div>
                    <div class="relative bg-slate-900 rounded-lg p-1">
                        <img src="https://ik.imagekit.io/techiesneh/tv_logo/jtv-plus_TMaGGk6N0.png" class="h-8 md:h-10" alt="JioTV+">
                    </div>
                </div>
            </div>
            
            <div class="flex items-center gap-3">
                <button onclick="window.location.href='../'" class="group relative p-2 rounded-full bg-white/5 hover:bg-white/10 transition-all border border-white/5 hover:border-indigo-500/50">
                    <span class="iconify text-xl text-slate-400 group-hover:text-indigo-400 transition-colors" data-icon="solar:home-smile-bold-duotone"></span>
                </button>
                <button onclick="location.reload()" class="group relative p-2 rounded-full bg-white/5 hover:bg-white/10 transition-all border border-white/5 hover:border-cyan-500/50">
                    <span class="iconify text-xl text-slate-400 group-hover:text-cyan-400 transition-colors" data-icon="solar:restart-bold-duotone"></span>
                </button>
                <button onclick="window.location.href='login/logout.php'" class="group relative p-2 rounded-full bg-white/5 hover:bg-red-500/10 transition-all border border-white/5 hover:border-red-500/50">
                    <span class="iconify text-xl text-slate-400 group-hover:text-red-400 transition-colors" data-icon="solar:logout-3-bold-duotone"></span>
                </button>
            </div>
        </div>
    </nav>

    <main class="container mx-auto px-4 pt-28 pb-12">
        
        <div class="glass-panel rounded-3xl p-8 md:p-12 mb-12 relative overflow-hidden animate-fade-in-up">
            <div class="absolute top-0 right-0 -mr-20 -mt-20 w-64 h-64 bg-indigo-600 rounded-full blur-[80px] opacity-20"></div>

            <div class="flex flex-col md:flex-row items-center gap-8 md:gap-12 relative z-10">
                <div class="relative group">
                    <div class="absolute -inset-0.5 bg-gradient-to-r from-pink-500 to-indigo-500 rounded-2xl blur opacity-30 group-hover:opacity-75 transition duration-500"></div>
                    <div class="relative bg-slate-900 rounded-2xl p-4 w-40 h-40 flex items-center justify-center border border-white/10">
                        <img src="<?= htmlspecialchars($channel_logo) ?>" alt="<?= htmlspecialchars($channel_title) ?>" class="w-full h-full object-contain drop-shadow-lg">
                    </div>
                    <div class="absolute -top-3 -right-3 bg-red-600 text-white text-xs font-bold px-3 py-1 rounded-full shadow-lg border-2 border-slate-900 flex items-center gap-1">
                        <span class="w-2 h-2 bg-white rounded-full animate-pulse"></span> LIVE
                    </div>
                </div>

                <div class="text-center md:text-left flex-1">
                    <h1 class="text-4xl md:text-6xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-white to-slate-400 mb-4 tracking-tight">
                        <?= htmlspecialchars($channel_title) ?>
                    </h1>
                    
                    <div class="flex flex-wrap justify-center md:justify-start gap-4 mb-8 text-sm font-medium text-slate-400">
                        <div class="flex items-center gap-2 bg-slate-800/50 px-4 py-2 rounded-full border border-white/5">
                            <span class="iconify text-indigo-400" data-icon="solar:calendar-bold-duotone"></span>
                            <?= $currentDate ?>
                        </div>
                        <div class="flex items-center gap-2 bg-slate-800/50 px-4 py-2 rounded-full border border-white/5">
                            <span class="iconify text-cyan-400" data-icon="solar:clock-circle-bold-duotone"></span>
                            <span id="live-clock" class="tabular-nums"><?= $currentTime ?></span>
                        </div>
                    </div>

                    <a href="<?= htmlspecialchars($play_url) ?>" class="group relative inline-flex items-center justify-center px-8 py-4 font-bold text-white transition-all duration-200 bg-indigo-600 font-lg rounded-full hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-600 overflow-hidden">
                        <div class="absolute inset-0 w-full h-full -mt-1 rounded-lg opacity-30 bg-gradient-to-b from-transparent via-transparent to-black"></div>
                        <span class="relative flex items-center gap-3">
                            WATCH LIVE 
                            <span class="iconify text-2xl group-hover:translate-x-1 transition-transform" data-icon="solar:play-circle-bold-duotone"></span>
                        </span>
                    </a>
                </div>
            </div>
        </div>

        <div class="animate-fade-in-up" style="animation-delay: 0.2s">
            <div class="flex items-center gap-3 mb-8">
                <div class="p-2 bg-indigo-500/10 rounded-lg">
                    <span class="iconify text-2xl text-indigo-400" data-icon="solar:history-bold-duotone"></span>
                </div>
                <h2 class="text-2xl font-bold text-white tracking-wide">Previous Programs</h2>
            </div>

            <?php if (!empty($catchup_programs)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($catchup_programs as $program): ?>
                        <?php
                            $start_time_obj = DateTime::createFromFormat('YmdHis O', $program['start']);
                            $start_time_formatted = $start_time_obj ? $start_time_obj->format('g:i A') : 'N/A';
                        ?>
                        
                        <div class="glass-card group relative rounded-2xl p-5 flex flex-col justify-between min-h-[140px] overflow-hidden">
                            <div class="absolute inset-0 bg-gradient-to-br from-indigo-600/20 to-purple-600/0 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                            
                            <div class="relative z-10">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="text-xs font-bold text-indigo-400 bg-indigo-500/10 px-2 py-1 rounded border border-indigo-500/20">
                                        <?= $start_time_formatted ?>
                                    </span>
                                </div>
                                <h3 class="text-lg font-semibold text-slate-100 group-hover:text-white transition-colors line-clamp-2 leading-snug">
                                    <?= htmlspecialchars($program['title']) ?>
                                </h3>
                            </div>

                            <div class="relative z-10 mt-4 pt-4 border-t border-white/5 flex justify-between items-center">
                                <span class="text-xs text-slate-500 group-hover:text-slate-400 transition-colors">Catch-up available</span>
                                
                                <a href="#" class="flex items-center gap-2 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-500 px-4 py-2 rounded-lg transform translate-y-12 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition-all duration-300 shadow-lg shadow-indigo-500/30">
                                    Play <span class="iconify" data-icon="solar:play-bold"></span>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="glass-panel rounded-2xl p-12 text-center border-dashed border-2 border-slate-700">
                    <div class="inline-block p-4 bg-slate-800 rounded-full mb-4">
                        <span class="iconify text-4xl text-slate-500" data-icon="solar:sleep-circle-bold-duotone"></span>
                    </div>
                    <h3 class="text-xl font-semibold text-slate-300">No Catch-up Content</h3>
                    <p class="text-slate-500 mt-2">There are no previous programs listed for today.</p>
                </div>
            <?php endif; ?>
        </div>

    </main>

    <script>
        // Live Clock
        const clockElement = document.getElementById('live-clock');
        if (clockElement) {
            setInterval(() => {
                const now = new Date();
                const h = now.getHours() % 12 || 12;
                const m = now.getMinutes().toString().padStart(2, '0');
                const s = now.getSeconds().toString().padStart(2, '0');
                const ampm = now.getHours() >= 12 ? 'PM' : 'AM';
                clockElement.textContent = `${h}:${m}:${s} ${ampm}`;
            }, 1000);
        }
    </script>
</body>
</html>