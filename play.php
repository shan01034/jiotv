<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>JIO-HOTSTAR | Christmas Edition</title>
  
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
  
  <script src="https://cdnjs.cloudflare.com/ajax/libs/shaka-player/4.6.0/shaka-player.ui.min.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/shaka-player/4.6.0/controls.min.css" />

  <style>
    /* --- CSS Variables --- */
    :root {
      --primary-color: #ff0657; /* Neon Pink */
      --christmas-red: #d42426;
      --christmas-green: #2f5a2e;
      --glass-bg: rgba(20, 20, 30, 0.65);
      --glass-border: rgba(255, 255, 255, 0.1);
      --font-main: 'Poppins', sans-serif;
    }

    body, html {
      margin: 0;
      padding: 0;
      background: #000;
      height: 100%;
      font-family: var(--font-main);
      overflow: hidden;
      color: #fff;
    }

    #video-container {
      width: 100%;
      height: 100%;
      position: relative;
      background: radial-gradient(circle at center, #0f2027 0%, #203a43 50%, #2c5364 100%); /* Wintry Gradient */
    }

    video {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }

    /* --- Glassmorphism Components --- */
    .glass-panel {
      position: absolute;
      z-index: 1000;
      background: var(--glass-bg);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border: 1px solid var(--glass-border);
      border-radius: 12px;
      padding: 8px 16px;
      transition: all 0.3s ease;
    }

    /* Channel Logo */
    #channel-logo {
      top: 20px;
      right: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    #channel-logo img {
      height: 35px;
      max-width: 120px;
      object-fit: contain;
    }

    /* Switch Player Button */
    #jw-button {
      top: 20px;
      left: 20px;
      color: white;
      border: 1px solid rgba(255, 255, 255, 0.2);
      cursor: pointer;
      font-weight: 600;
      font-size: 14px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    #jw-button:hover {
      background: rgba(255, 255, 255, 0.2);
      transform: translateY(-2px);
    }

    /* --- Christmas Loader (Fixed) --- */
    #loader {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.7);
      z-index: 2000; /* High z-index to sit on top */
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      transition: opacity 0.4s ease;
    }
    
    .snowflake {
      font-size: 80px;
      color: #fff;
      text-shadow: 0 0 20px #00d2ff, 0 0 40px #00d2ff; /* Icy Glow */
      animation: spin-snow 3s linear infinite;
    }

    .loading-text {
      margin-top: 15px;
      font-size: 16px;
      letter-spacing: 2px;
      color: #ddd;
      animation: pulse 1.5s infinite alternate;
    }

    @keyframes spin-snow { 
      0% { transform: rotate(0deg); } 
      100% { transform: rotate(360deg); } 
    }
    @keyframes pulse {
      from { opacity: 0.6; }
      to { opacity: 1; }
    }

    /* --- Unmute Overlay --- */
    #unmute-overlay {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      z-index: 1500;
      background: rgba(255, 6, 87, 0.9);
      color: white;
      padding: 15px 30px;
      border-radius: 50px;
      font-weight: bold;
      font-size: 16px;
      cursor: pointer;
      display: none; /* Hidden by default */
      box-shadow: 0 0 20px rgba(255, 6, 87, 0.5);
      animation: bounce 2s infinite;
    }
    #unmute-overlay .material-icons-round {
      vertical-align: middle;
      margin-right: 8px;
    }
    @keyframes bounce {
      0%, 20%, 50%, 80%, 100% {transform: translate(-50%, -50%);}
      40% {transform: translate(-50%, -60%);}
      60% {transform: translate(-50%, -55%);}
    }

    /* --- Shaka UI Customization --- */
    .shaka-controls-container {
      background: linear-gradient(to top, rgba(0,0,0,0.9), transparent);
    }
    .shaka-seek-bar-container input[type=range]::-webkit-slider-thumb {
      background: var(--primary-color) !important;
    }
    .shaka-overflow-menu {
      background-color: rgba(20, 20, 30, 0.95) !important;
      border-radius: 8px !important;
    }

  </style>
</head>
<body>

<div id="video-container">
  <div id="loader">
    <div class="snowflake">❄️</div>
    <div class="loading-text">LOADING STREAM...</div>
  </div>

  <div id="unmute-overlay">
    <span class="material-icons-round">volume_off</span> TAP TO UNMUTE
  </div>

  <video id="video" autoplay muted></video>
  
  <div id="controls" class="shaka-controls"></div>
  
  <div id="channel-logo" class="glass-panel" style="display:none;">
    <img id="logo-img" src="" alt="Logo">
  </div>

  <button id="jw-button" class="glass-panel">
    <span class="material-icons-round">open_in_new</span>
    <span>Switch Player</span>
  </button>
</div>

<script>
  // --- UI Logic ---
  const loader = document.getElementById('loader');
  const unmuteBtn = document.getElementById('unmute-overlay');
  
  function toggleLoader(show) {
    if (show) {
      loader.style.opacity = '1';
      loader.style.pointerEvents = 'auto';
    } else {
      loader.style.opacity = '0';
      loader.style.pointerEvents = 'none';
    }
  }

  function showUnmuteButton() {
    unmuteBtn.style.display = 'block';
  }

  function hideUnmuteButton() {
    unmuteBtn.style.display = 'none';
  }

  // --- Main Logic ---

  function getQueryParams() {
    const params = new URLSearchParams(window.location.search);
    const drmParam = params.get("drm");
    let drm = null;

    if (drmParam && drmParam.includes(":")) {
      const [kid, key] = drmParam.split(":");
      drm = {};
      drm[kid.toLowerCase()] = key.toLowerCase();
    }

    return {
      url: params.get("url"),
      token: params.get("token"),
      drm: drm,
      rawDrm: params.get("drm") || ''
    };
  }

  async function showChannelLogoByURL(mpdUrl) {
    try {
      const response = await fetch("app/assets/js/auto.php");
      if (!response.ok) return;
      const channels = await response.json();
      const matched = channels.find(c => c.url && mpdUrl.includes(c.url.split('/output/')[0]));
      if (matched && matched.logo) {
        document.getElementById("logo-img").src = matched.logo;
        document.getElementById("channel-logo").style.display = "flex";
      }
    } catch (e) {
      // Silent fail
    }
  }

  document.addEventListener("DOMContentLoaded", async () => {
    // Show loader initially
    toggleLoader(true);

    const { url, token, drm, rawDrm } = getQueryParams();

    if (!url || !token || !drm) {
      alert("Missing parameters");
      toggleLoader(false);
      return;
    }

    const videoData = { url, token, drm, ua: navigator.userAgent, referer: "https://watch.tataplay.com/" };
    localStorage.setItem("__hdnea__", JSON.stringify(videoData));
    showChannelLogoByURL(videoData.url);

    document.getElementById("jw-button").onclick = () => {
      const p = encodeURIComponent;
      window.location.href = `jwplayer.php?url=${p(videoData.url)}&token=${p(videoData.token)}&drm=${p(rawDrm)}`;
    };

    shaka.polyfill.installAll();

    if (!shaka.Player.isBrowserSupported()) {
      alert("Browser not supported");
      return;
    }

    const video = document.getElementById("video");
    const uiContainer = document.getElementById("controls");
    const player = new shaka.Player(video);
    const ui = new shaka.ui.Overlay(player, uiContainer, video);

    ui.configure({
      controlPanelElements: ["play_pause", "time_and_duration", "spacer", "mute", "volume", "quality", "fullscreen", "picture_in_picture"],
      seekBarColors: { base: 'rgba(255,255,255,0.2)', buffered: 'rgba(255,255,255,0.5)', played: '#ff0657' }
    });

    player.configure({
      drm: {
        clearKeys: videoData.drm,
        advanced: { 
          'audio/mp4': { robustness: 'SW_SECURE_DECODE' }, 
          'video/mp4': { robustness: 'SW_SECURE_DECODE' } 
        }
      },
      streaming: {
        bufferingGoal: 30,
        rebufferingGoal: 5,
        retryParameters: { timeout: 15000, maxAttempts: 3, baseDelay: 500, backoffFactor: 1.5 }
      }
    });

    player.getNetworkingEngine().registerRequestFilter((type, request) => {
      if (type === shaka.net.NetworkingEngine.RequestType.SEGMENT || type === shaka.net.NetworkingEngine.RequestType.MANIFEST) {
        request.headers["Referer"] = videoData.referer;
        request.headers["User-Agent"] = videoData.ua;
        request.headers["Cookie"] = videoData.token;
        if (!request.uris[0].includes(videoData.token)) {
          request.uris[0] += (request.uris[0].includes("?") ? "&" : "?") + videoData.token;
        }
      }
    });

    // Buffering Event to Toggle Loader
    player.addEventListener('buffering', (event) => {
      toggleLoader(event.buffering);
    });

    try {
      await player.load(videoData.url);
      toggleLoader(false); // Hide loader when content is loaded
      
      // Handle Autoplay & Mute
      const playPromise = video.play();
      if (playPromise !== undefined) {
        playPromise.then(() => {
          // If playing but muted, show the big unmute button
          if (video.muted) {
            showUnmuteButton();
          }
        }).catch(() => {
          // If autoplay blocked completely, show unmute button to trigger play
          showUnmuteButton();
        });
      }
    } catch (error) {
      console.error("Error code", error.code, "object", error);
      toggleLoader(false);
    }

    // Unmute Button Logic
    unmuteBtn.addEventListener('click', () => {
      video.muted = false;
      video.play();
      hideUnmuteButton();
    });

    // Also hide button if user unmutes via default controls
    video.addEventListener('volumechange', () => {
      if (!video.muted) hideUnmuteButton();
    });
  });
</script>

</body>
</html>