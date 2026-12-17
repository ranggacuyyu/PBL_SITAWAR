<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neon Reflex: Tangkap Kotak</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0ff;
            --secondary: #f0f;
            --danger: #f00;
            --gold: #ffd700;
            --bg: #111;
            --glass: rgba(255, 255, 255, 0.1);
        }

        body {
            font-family: 'Orbitron', sans-serif;
            text-align: center;
            background: radial-gradient(circle at center, #1a1a1a 0%, #000 100%);
            color: #fff;
            margin: 0;
            height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            cursor: none; /* Hide default cursor */
            user-select: none;
        }

        h1 {
            text-shadow: 0 0 10px var(--primary), 0 0 20px var(--primary);
            margin-bottom: 20px;
            letter-spacing: 2px;
            pointer-events: none;
        }

        .hud {
            display: flex;
            gap: 2rem;
            margin-bottom: 20px;
            font-size: 1.2rem;
            background: var(--glass);
            padding: 10px 30px;
            border-radius: 50px;
            border: 1px solid rgba(255,255,255,0.2);
            backdrop-filter: blur(5px);
            pointer-events: none;
            z-index: 20;
        }

        .hud span {
            font-weight: bold;
        }

        #score-val { color: var(--primary); }
        #combo-val { color: var(--gold); }
        #lives-val { color: var(--danger); }
        #time-val { color: var(--secondary); }

        #max-score {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 1rem;
            color: rgba(255,255,255,0.5);
            pointer-events: none;
        }

        #gameArea {
            width: 800px;
            height: 600px;
            background: rgba(0, 0, 0, 0.5);
            border: 2px solid var(--primary);
            box-shadow: 0 0 15px var(--primary), inset 0 0 20px rgba(0, 255, 255, 0.1);
            position: relative;
            border-radius: 10px;
            overflow: hidden;
        }

        /* Custom Crosshair */
        #crosshair {
            width: 40px;
            height: 40px;
            border: 2px solid var(--primary);
            border-radius: 50%;
            position: absolute;
            pointer-events: none;
            transform: translate(-50%, -50%);
            z-index: 100;
            transition: width 0.1s, height 0.1s;
        }
        
        #crosshair::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 4px;
            height: 4px;
            background: var(--primary);
            transform: translate(-50%, -50%);
            border-radius: 50%;
        }

        #crosshair.shooting {
            width: 20px;
            height: 20px;
            border-color: #fff;
        }

        .target {
            width: 50px;
            height: 50px;
            position: absolute;
            border-radius: 8px;
            transition: transform 0.1s;
            box-shadow: 0 0 10px currentColor;
            z-index: 5;
        }

        .type-normal {
            background: var(--primary);
            color: var(--primary);
        }

        .type-gold {
            background: var(--gold);
            color: var(--gold);
            box-shadow: 0 0 20px var(--gold);
            animation: pulse 0.5s infinite alternate;
        }

        .type-bomb {
            background: var(--danger);
            color: var(--danger);
            border-radius: 50%;
        }

        @keyframes pulse {
            from { transform: scale(1); }
            to { transform: scale(1.1); }
        }

        .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.85);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 50;
            backdrop-filter: blur(5px);
            cursor: default; /* Show default cursor on overlay */
        }

        .hidden {
            display: none !important;
        }

        button {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 15px 30px;
            font-size: 1.2rem;
            font-family: inherit;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 2px;
            transition: all 0.3s;
            box-shadow: 0 0 10px var(--primary);
            margin-top: 20px;
        }

        button:hover {
            background: var(--primary);
            color: #000;
            box-shadow: 0 0 20px var(--primary);
        }

        .miss-effect {
            position: absolute;
            width: 100%;
            height: 100%;
            background: rgba(255, 0, 0, 0.2);
            pointer-events: none;
            animation: flash 0.2s linear;
            z-index: 10;
        }

        @keyframes flash {
            0% { opacity: 1; }
            100% { opacity: 0; }
        }

        /* Particles */
        .particle {
            position: absolute;
            pointer-events: none;
            background: #fff;
            border-radius: 50%;
            animation: fadeOut 0.6s linear forwards;
        }
        
        @keyframes fadeOut {
            to { opacity: 0; transform: scale(0); }
        }

        /* Floating text */
        .float-text {
            position: absolute;
            font-weight: bold;
            font-size: 1.5rem;
            pointer-events: none;
            animation: floatUp 0.8s ease-out forwards;
            z-index: 20;
            text-shadow: 0 0 5px #000;
        }

        @keyframes floatUp {
            0% { transform: translateY(0); opacity: 1; }
            100% { transform: translateY(-40px); opacity: 0; }
        }
    </style>
</head>
<body>

<h1>🎯 Neon Reflex</h1>
<div id="max-score">High Score: <span id="high-score-val">0</span></div>

<div class="hud">
    <div>SKOR: <span id="score-val">0</span></div>
    <div>COMBO: x<span id="combo-val">1</span></div>
    <div>NYAWA: <span id="lives-val">3</span></div>
    <div>WAKTU: <span id="time-val">30</span></div>
</div>

<div id="gameArea">
    <div id="crosshair"></div>

    <div id="startScreen" class="overlay">
        <h2>PANDUAN</h2>
        <p>Gerakkan Mouse untuk membidik</p>
        <p>Tekan <strong style="color:var(--primary)">'A'</strong>, <strong style="color:var(--primary)">'SPASI'</strong>, atau <strong style="color:var(--primary)">KLIK</strong> untuk menembak</p>
        <p>Hindari Bom (Merah) | Tembak Meleset = Combo Reset & -1 Nyawa</p>
        <button onclick="game.start()">MULAI MISI</button>
    </div>

    <div id="gameOverScreen" class="overlay hidden">
        <h2 id="end-title">GAME OVER</h2>
        <p>Skor Akhir: <span id="final-score">0</span></p>
        <p>High Score: <span id="final-high-score">0</span></p>
        <button onclick="game.start()">RESTART</button>
    </div>
</div>

<script>
class ParticleSystem {
    static spawn(x, y, color) {
        const count = 8;
        for (let i = 0; i < count; i++) {
            const p = document.createElement('div');
            p.className = 'particle';
            const size = Math.random() * 8 + 4;
            p.style.width = size + 'px';
            p.style.height = size + 'px';
            p.style.background = color;
            p.style.left = x + 'px';
            p.style.top = y + 'px';
            
            const gameArea = document.getElementById('gameArea');
            gameArea.appendChild(p);

            const angle = Math.random() * Math.PI * 2;
            const velocity = Math.random() * 100 + 50;
            const moveX = Math.cos(angle) * velocity;
            const moveY = Math.sin(angle) * velocity;

            p.animate([
                { transform: `translate(0, 0)` },
                { transform: `translate(${moveX}px, ${moveY}px)` }
            ], {
                duration: 500,
                easing: 'ease-out'
            });

            setTimeout(() => p.remove(), 500);
        }
    }
}

class Game {
    constructor() {
        this.score = 0;
        this.highScore = parseInt(localStorage.getItem('neon_reflex_hs')) || 0;
        this.time = 30;
        this.lives = 3;
        this.combo = 1;
        this.isPlaying = false;
        this.spawnTimer = null;
        this.gameTimer = null;
        this.difficultySpeed = 800;
        
        this.gameArea = document.getElementById('gameArea');
        this.crosshair = document.getElementById('crosshair');
        
        this.ui = {
            score: document.getElementById('score-val'),
            highScore: document.getElementById('high-score-val'),
            combo: document.getElementById('combo-val'),
            lives: document.getElementById('lives-val'),
            time: document.getElementById('time-val'),
            start: document.getElementById('startScreen'),
            gameOver: document.getElementById('gameOverScreen'),
            finalScore: document.getElementById('final-score'),
            finalHighScore: document.getElementById('final-high-score'),
            endTitle: document.getElementById('end-title')
        };
        
        this.ui.highScore.innerText = this.highScore;

        // Audio Context
        this.audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        
        this.setupControls();
    }

    setupControls() {
        // Mouse movement for custom crosshair
        document.addEventListener('mousemove', (e) => {
            const rect = this.gameArea.getBoundingClientRect();
            // Check if inside game area
            if (e.clientX >= rect.left && e.clientX <= rect.right &&
                e.clientY >= rect.top && e.clientY <= rect.bottom) {
                
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                this.crosshair.style.opacity = 1;
                this.crosshair.style.left = x + 'px';
                this.crosshair.style.top = y + 'px';
            } else {
                // Keep crosshair active but maybe dim it or freeze at edge?
                // For now let's just let it track roughly or hide if desired.
                // We'll keep it tracking relative to window for smooth reentry
            }
        });

        // Click / Keyboard Input
        const shoot = () => this.tryShoot();
        
        document.addEventListener('keydown', (e) => {
            if (!this.isPlaying) return;
            if (e.code === 'KeyA' || e.code === 'Space') {
                shoot();
            }
        });

        this.gameArea.addEventListener('mousedown', (e) => {
            if (!this.isPlaying) return;
            // Only Left Click
            if (e.button === 0) shoot();
        });
    }

    playSound(type) {
        if (this.audioCtx.state === 'suspended') this.audioCtx.resume();
        const osc = this.audioCtx.createOscillator();
        const gain = this.audioCtx.createGain();
        osc.connect(gain);
        gain.connect(this.audioCtx.destination);

        const now = this.audioCtx.currentTime;
        
        if (type === 'hit') {
            osc.type = 'sine';
            osc.frequency.setValueAtTime(400 + (this.combo * 50), now); // Pitch up with combo
            osc.frequency.exponentialRampToValueAtTime(100, now + 0.15);
            gain.gain.setValueAtTime(0.1, now);
            gain.gain.linearRampToValueAtTime(0.01, now + 0.15);
            osc.start(now);
            osc.stop(now + 0.15);
        } else if (type === 'bonus') {
            osc.type = 'square';
            osc.frequency.setValueAtTime(800, now);
            osc.frequency.linearRampToValueAtTime(1200, now + 0.1);
            gain.gain.setValueAtTime(0.05, now);
            gain.gain.linearRampToValueAtTime(0.01, now + 0.2);
            osc.start(now);
            osc.stop(now + 0.2);
        } else if (type === 'shoot') {
            // Laser sound
            osc.type = 'sawtooth';
            osc.frequency.setValueAtTime(800, now);
            osc.frequency.exponentialRampToValueAtTime(100, now + 0.1);
            gain.gain.setValueAtTime(0.05, now);
            gain.gain.linearRampToValueAtTime(0.01, now + 0.1);
            osc.start(now);
            osc.stop(now + 0.1);
        } else if (type === 'error') {
            osc.type = 'sawtooth';
            osc.frequency.setValueAtTime(150, now);
            osc.frequency.linearRampToValueAtTime(100, now + 0.2);
            gain.gain.setValueAtTime(0.1, now);
            gain.gain.linearRampToValueAtTime(0.01, now + 0.2);
            osc.start(now);
            osc.stop(now + 0.2);
        }
    }

    tryShoot() {
        this.playSound('shoot');
        
        // Visual feedback on crosshair
        this.crosshair.classList.add('shooting');
        setTimeout(() => this.crosshair.classList.remove('shooting'), 100);

        // Collision Check
        // Get crosshair position relative to gameArea
        const cx = parseFloat(this.crosshair.style.left);
        const cy = parseFloat(this.crosshair.style.top);

        // Find elements under crosshair
        // Since we are managing absolute positions, we can check overlap manually or use coordinate matching
        const targets = document.querySelectorAll('.target');
        let hit = false;

        targets.forEach(target => {
            if (hit) return; // Can only hit one at a time

            const tx = parseFloat(target.style.left);
            const ty = parseFloat(target.style.top);
            const size = 50; // Target size

            // Box collision
            if (cx >= tx && cx <= tx + size && cy >= ty && cy <= ty + size) {
                hit = true;
                const type = target.classList.contains('type-gold') ? 'gold' : 
                             target.classList.contains('type-bomb') ? 'bomb' : 'normal';
                
                this.handleHit(type, cx, cy);
                target.remove();
                
                // Reschedule for pace
                clearTimeout(this.spawnTimer);
                this.scheduleNextSpawn();
            }
        });

        if (!hit) {
            this.handleMiss(cx, cy);
        }
    }

    start() {
        this.score = 0;
        this.combo = 1;
        this.time = 30;
        this.lives = 3;
        this.difficultySpeed = 900;
        this.isPlaying = true;
        
        this.updateUI();
        this.ui.start.classList.add('hidden');
        this.ui.gameOver.classList.add('hidden');
        
        // Force crosshair visible
        this.crosshair.style.display = 'block';

        this.startTimers();
        this.spawnTarget();
    }

    startTimers() {
        clearInterval(this.gameTimer);
        this.gameTimer = setInterval(() => {
            this.time--;
            this.updateUI();
            if (this.time <= 0) this.endGame(true);
        }, 1000);

        this.scheduleNextSpawn();
    }

    scheduleNextSpawn() {
        clearTimeout(this.spawnTimer);
        if (!this.isPlaying) return;

        const oldTarget = document.querySelector('.target');
        if (oldTarget) oldTarget.remove();

        // Spawn timer gets faster
        this.spawnTarget();
        this.spawnTimer = setTimeout(() => this.scheduleNextSpawn(), this.difficultySpeed);
    }

    spawnTarget() {
        if (!this.isPlaying) return;

        const target = document.createElement('div');
        target.className = 'target';
        
        const rand = Math.random();
        let type = 'normal';
        if (rand > 0.92) type = 'gold'; 
        else if (rand > 0.85) type = 'bomb'; 

        target.classList.add(`type-${type}`);
        
        const maxX = this.gameArea.clientWidth - 50;
        const maxY = this.gameArea.clientHeight - 50;
        const x = Math.random() * maxX;
        const y = Math.random() * maxY;
        
        target.style.left = `${x}px`;
        target.style.top = `${y}px`;
        
        // Disable default click on targets, we handle it globally via Crosshair collision
        target.style.pointerEvents = 'none';

        this.gameArea.appendChild(target);
    }

    handleHit(type, x, y) {
        if (type === 'bomb') {
            this.processMiss(x, y, true);
        } else {
            // Success
            this.combo = Math.min(this.combo + 1, 10); // Cap combo at 10x
            const points = (type === 'gold' ? 5 : 1) * this.combo;
            
            this.score += points;
            this.time = Math.min(this.time + 1, 60); // Cap time boost
            
            this.playSound(type === 'gold' ? 'bonus' : 'hit');
            ParticleSystem.spawn(x, y, type === 'gold' ? '#ffd700' : '#0ff');
            
            const color = type === 'gold' ? 'gold' : '#0ff';
            this.showFloatText(`+${points}`, x, y, color);
            
            // Difficulty curve
            if (this.score % 20 === 0 && this.difficultySpeed > 300) {
                this.difficultySpeed -= 50;
            }
        }
        this.updateUI();
    }

    handleMiss(x, y) {
        // Only punish if aiming inside game area logic is usually forgiving, 
        // but for this game, missing IS the punishment for spamming.
        this.processMiss(x, y, false);
    }

    processMiss(x, y, isBomb) {
        this.combo = 1; // Reset combo
        this.lives--;
        
        this.playSound('error');
        this.flashScreen();
        
        const msg = isBomb ? "BOMB!" : "MISS!";
        this.showFloatText(msg, x, y, 'red');
        ParticleSystem.spawn(x, y, 'red');

        this.updateUI();

        if (this.lives <= 0) this.endGame(false);
    }

    flashScreen() {
        const flash = document.createElement('div');
        flash.className = 'miss-effect';
        this.gameArea.appendChild(flash);
        setTimeout(() => flash.remove(), 200);
    }

    showFloatText(text, x, y, color) {
        const float = document.createElement('div');
        float.className = 'float-text';
        float.innerText = text;
        float.style.left = `${x}px`;
        float.style.top = `${y}px`;
        float.style.color = color;
        this.gameArea.appendChild(float);
        setTimeout(() => float.remove(), 800);
    }

    updateUI() {
        this.ui.score.innerText = this.score;
        this.ui.lives.innerText = this.lives;
        this.ui.time.innerText = this.time;
        this.ui.combo.innerText = this.combo;
        
        // Pulse combo if high
        if (this.combo >= 5) this.ui.combo.style.color = '#fff';
        else this.ui.combo.style.color = 'var(--gold)';
    }

    endGame(timeUp) {
        this.isPlaying = false;
        clearInterval(this.gameTimer);
        clearTimeout(this.spawnTimer);
        
        if (this.score > this.highScore) {
            this.highScore = this.score;
            localStorage.setItem('neon_reflex_hs', this.highScore);
            this.ui.highScore.innerText = this.highScore;
        }

        setTimeout(() => {
            const targets = document.querySelectorAll('.target');
            targets.forEach(t => t.remove());

            this.ui.finalScore.innerText = this.score;
            this.ui.finalHighScore.innerText = this.highScore;
            this.ui.endTitle.innerText = timeUp ? "WAKTU HABIS!" : "GAME OVER!";
            this.ui.gameOver.classList.remove('hidden');
        }, 100);
    }
}

const game = new Game();
</script>

</body>
</html>