<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>🏓 Padel Live Stream</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & Video.js -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://unpkg.com/video.js/dist/video-js.css" rel="stylesheet">

    <style>
        /* === General Layout === */
        body {
            background: radial-gradient(circle at center, #1b1b1b, #000);
            color: #eee;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            margin: 0;
            font-family: "Segoe UI", Roboto, sans-serif;
        }

        h1 {
            font-weight: 700;
            letter-spacing: 1px;
            color: #00bcd4;
            margin-bottom: 0.3rem;
        }

        .subtitle {
            font-size: 1rem;
            color: #aaa;
            margin-bottom: 1.5rem;
        }

        /* === Stream Status Indicator === */
        .status {
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .dot {
            height: 14px;
            width: 14px;
            border-radius: 50%;
            display: inline-block;
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        .dot.online {
            background-color: #28a745;
            box-shadow: 0 0 10px 2px #28a745;
            animation: pulse 1.5s infinite;
        }

        .dot.offline {
            background-color: #dc3545;
            box-shadow: 0 0 10px 2px #dc3545;
        }

        @keyframes pulse {
            0%   { transform: scale(1); opacity: 0.9; }
            50%  { transform: scale(1.2); opacity: 0.5; }
            100% { transform: scale(1); opacity: 0.9; }
        }

        /* === Video Container === */
        .video-container {
            width: 95%;
            max-width: 1280px;
            aspect-ratio: 16/9;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.6);
            position: relative;
            background: #000;
        }

        video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0;
            transition: opacity 0.5s ease;
        }

        /* === Overlay === */
        #noStreamOverlay {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #000;
            color: #aaa;
            font-size: 1.2rem;
            z-index: 10;
            animation: fadePulse 2s infinite;
        }

        @keyframes fadePulse {
            0%, 100% { opacity: 0.8; }
            50% { opacity: 0.4; }
        }

        /* === Fullscreen Button === */
        .fullscreen-btn {
            position: absolute;
            bottom: 12px;
            right: 12px;
            background: rgba(0,0,0,0.5);
            border: 1px solid rgba(255,255,255,0.3);
            color: #fff;
            border-radius: 6px;
            padding: 6px 10px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.3s ease;
        }

        .fullscreen-btn:hover {
            background: rgba(255,255,255,0.15);
        }

        @media (max-width: 768px) {
            .video-container {
                aspect-ratio: 4/3;
                border-radius: 12px;
            }
            h1 {
                font-size: 1.4rem;
            }
        }
    </style>
</head>

<body>
    <h1>Padel Court Live</h1>
    <div class="subtitle">Real-time streaming powered by MediaMTX</div>

    <!-- === Stream Status === -->
    <div id="stream-status" class="status">
        <span class="dot offline"></span> Stream Offline 🔴
    </div>
    
    <!-- === Control Buttons === -->
    <div class="mb-4">
        <button id="startBtn" class="btn btn-success me-2">▶️ Start Stream</button>
        <button id="highlightBtn" class="btn btn-warning me-2">🎥 Take Highlight</button>
        <button id="stopBtn" class="btn btn-danger">⏹ Stop Stream</button>
    </div>

    <!-- === Video Container === -->
    <div class="video-container">
        <div id="noStreamOverlay">📡 Waiting for live stream...</div>

        <video id="liveVideo" controls preload="none"></video>

        <div class="fullscreen-btn" onclick="toggleFullscreen()">⛶ Fullscreen</div>
    </div>

    <!-- === JS === -->
    <script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>
    <script>
        const video = document.getElementById('liveVideo');
        const overlay = document.getElementById('noStreamOverlay');
        const statusElem = document.getElementById('stream-status');
        const src = 'http://localhost:8888/padel_live/index.m3u8';
        let hlsInstance = null;
        let checkTimer = null;

        /* --- HLS Setup --- */
        function playStream() {
            overlay.style.display = 'none';
            video.style.opacity = '1';

            if (Hls.isSupported()) {
                hlsInstance = new Hls();
                hlsInstance.loadSource(src);
                hlsInstance.attachMedia(video);
                hlsInstance.on(Hls.Events.MANIFEST_PARSED, () => video.play());
            } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                video.src = src;
                video.play();
            } else {
                alert('Your browser does not support HLS.');
            }
        }

        /* --- Stop Playback --- */
        function stopStreamPlayback() {
            if (hlsInstance) {
                hlsInstance.destroy();
                hlsInstance = null;
            }
            video.pause();
            video.src = '';
            video.style.opacity = '0';
            overlay.style.display = 'flex';
        }

        /* --- Fullscreen Toggle --- */
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                video.requestFullscreen().catch(err => console.error(err));
            } else {
                document.exitFullscreen();
            }
        }

        /* --- Check MediaMTX Stream Status --- */
        async function checkStatus() {
            try {
                const res = await fetch('{{ route("stream.status") }}');
                const data = await res.json();

                if (data.status === 'online') {
                    statusElem.innerHTML = '<span class="dot online"></span> Stream Online 🟢';
                    playStream();
                    clearInterval(checkTimer);
                } else {
                    statusElem.innerHTML = '<span class="dot offline"></span> Stream Offline 🔴';
                }
            } catch {
                statusElem.innerHTML = '<span class="dot offline"></span> Error checking status ❌';
            }
        }

        /* --- Button Events --- */
        document.getElementById('startBtn').addEventListener('click', async () => {
            overlay.innerHTML = '🔄 Starting stream... please wait';
            overlay.style.display = 'flex';
            stopStreamPlayback();

            const res = await fetch('{{ route("stream.control.start") }}');
            const data = await res.json();

            if (data.status === 'started' || data.status === 'already_running') {
                statusElem.innerHTML = '<span class="dot offline"></span> Connecting... 🟡';
                checkTimer = setInterval(checkStatus, 2000);
            } else {
                overlay.innerHTML = '❌ Failed to start stream';
            }
        });
        
        document.getElementById('highlightBtn').addEventListener('click', async () => {
            const res = await fetch('{{ route("stream.control.highlight") }}');
            const data = await res.json();

            if (data.status === 'highlight_started') {
                alert('🎬 Highlight is being recorded and will be saved automatically!');
            } else {
                alert('❌ Failed to take highlight.');
            }
        });

        document.getElementById('stopBtn').addEventListener('click', async () => {
            const res = await fetch('{{ route("stream.control.stop") }}');
            const data = await res.json();

            if (data.status === 'stopped') {
                stopStreamPlayback();
                statusElem.innerHTML = '<span class="dot offline"></span> Stream Offline 🔴';
                overlay.innerHTML = '📡 Waiting for live stream...';
            }
        });
    </script>
</body>
</html>
