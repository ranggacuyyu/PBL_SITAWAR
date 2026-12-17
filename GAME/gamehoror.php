<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Silent Corridor</title>
    <style>
        body {
            margin: 0;
            overflow: hidden;
            background: #000;
            font-family: 'Courier New', monospace;
            user-select: none;
        }

        #ui {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        #hud {
            padding: 20px;
            color: rgba(255, 255, 255, 0.7);
            display: flex;
            justify-content: space-between;
            text-shadow: 0 0 5px #000;
            font-size: 14px;
        }

        .stat-item {
            margin-bottom: 10px;
        }

        #sanity-display {
            font-weight: bold;
            transition: color 0.3s;
        }

        .bar-container {
            width: 200px;
            height: 10px;
            border: 1px solid #555;
            background: rgba(0, 0, 0, 0.5);
            margin-top: 5px;
        }

        #battery-bar {
            width: 100%;
            height: 100%;
            background: #fff;
            box-shadow: 0 0 10px #fff;
            transition: width 0.2s, background 0.2s;
        }

        #interaction-prompt {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, 50px);
            color: #fff;
            font-size: 14px;
            opacity: 0;
            transition: opacity 0.3s;
        }

        #overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            pointer-events: auto;
            color: #fff;
            z-index: 100;
        }

        h1 {
            color: #a00;
            font-size: 3rem;
            text-shadow: 0 0 20px #f00;
            letter-spacing: 5px;
            margin: 0;
        }

        p {
            max-width: 500px;
            text-align: center;
            line-height: 1.5;
            color: #aaa;
        }

        button {
            background: #300;
            color: #fff;
            border: 1px solid #600;
            padding: 15px 40px;
            font-family: inherit;
            font-size: 1.2rem;
            cursor: pointer;
            margin-top: 30px;
            transition: all 0.2s;
        }

        button:hover {
            background: #500;
            box-shadow: 0 0 15px #a00;
        }

        .difficulty-select {
            margin: 20px 0;
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .difficulty-btn {
            background: #111;
            color: #888;
            border: 2px solid #333;
            padding: 10px 25px;
            cursor: pointer;
            transition: all 0.3s;
            margin: 0;
        }

        .difficulty-btn.active {
            background: #300;
            border-color: #600;
            color: #fff;
            box-shadow: 0 0 10px #600;
        }

        .difficulty-btn:hover {
            border-color: #600;
            color: #fff;
        }

        .hidden {
            display: none !important;
        }

        #vignette {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, transparent 50%, #000 150%);
            opacity: 0.8;
            pointer-events: none;
        }

        #noise {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0.05;
            pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)'/%3E%3C/svg%3E");
        }

        .red-flash {
            animation: flashRed 2s infinite;
        }

        @keyframes flashRed {
            0% {
                box-shadow: inset 0 0 0 #500;
            }

            50% {
                box-shadow: inset 0 0 100px #500;
            }

            100% {
                box-shadow: inset 0 0 0 #500;
            }
        }
    </style>
    <!-- Three.js CDN updated to 0.160.0 for CapsuleGeometry support -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/0.160.0/three.min.js"></script>
</head>

<body>

    <div id="game-container"></div>
    <div id="vignette"></div>
    <div id="noise"></div>

    <div id="ui">
        <div id="hud">
            <div>
                <div class="stat-item">PAGES: <span id="notes-count">0</span>/5</div>
                <div class="stat-item">TIME: <span id="time-display">0:00</span></div>
                <div class="stat-item">SANITY: <span id="sanity-display">100%</span></div>
            </div>
            <div>
                <div class="stat-item">DIFFICULTY: <span id="difficulty-display">NORMAL</span></div>
                <div class="stat-item">
                    BATTERY
                    <div class="bar-container">
                        <div id="battery-bar"></div>
                    </div>
                </div>
            </div>
        </div>
        <div id="interaction-prompt">[E] Collect Page</div>
    </div>

    <div id="overlay">
        <h1>SILENT CORRIDOR</h1>
        <p>Find 5 pages to escape. Keep your flashlight charged. Don't look at IT for too long.</p>
        <p>Controls: WASD to Move | Mouse to Look | F for Flashlight | Shift to Run</p>
        <div class="difficulty-select">
            <button class="difficulty-btn" data-difficulty="easy">EASY</button>
            <button class="difficulty-btn active" data-difficulty="normal">NORMAL</button>
            <button class="difficulty-btn" data-difficulty="hard">HARD</button>
        </div>
        <button id="start-btn">ENTER DARKNESS</button>
    </div>

    <script>
        // --- AUDIO SYSTEM (Procedural) ---
        class AudioController {
            constructor() {
                this.ctx = new (window.AudioContext || window.webkitAudioContext)();
                this.volume = 0.5;
                this.isScreaming = false;
            }

            resume() {
                if (this.ctx.state === 'suspended') this.ctx.resume();
            }

            playHum() {
                if (this.ctx.state === 'suspended') return;

                // Ambient creepy hum
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.value = 50;
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                gain.gain.value = 0.02;

                osc.start();

                // Modulate pitch slightly
                setInterval(() => {
                    osc.frequency.linearRampToValueAtTime(50 + Math.random() * 20, this.ctx.currentTime + 2);
                }, 2000);
            }

            playStep() {
                if (this.ctx.state === 'suspended') return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.frequency.setValueAtTime(100, this.ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(10, this.ctx.currentTime + 0.1);
                gain.gain.setValueAtTime(0.1, this.ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, this.ctx.currentTime + 0.1);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start();
                osc.stop(this.ctx.currentTime + 0.1);
            }

            playJumpscare() {
                if (this.ctx.state === 'suspended') return;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(100, this.ctx.currentTime);
                osc.frequency.linearRampToValueAtTime(800, this.ctx.currentTime + 0.1);

                // Distortion
                const dist = this.ctx.createWaveShaper();
                dist.curve = this.makeDistortionCurve(400);

                osc.connect(dist);
                dist.connect(gain);
                gain.connect(this.ctx.destination);

                gain.gain.setValueAtTime(0.5, this.ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, this.ctx.currentTime + 1.5);

                osc.start();
                osc.stop(this.ctx.currentTime + 1.5);
            }

            makeDistortionCurve(amount) {
                const k = typeof amount === 'number' ? amount : 50;
                const n_samples = 44100;
                const curve = new Float32Array(n_samples);
                for (let i = 0; i < n_samples; ++i) {
                    const x = (i * 2) / n_samples - 1;
                    curve[i] = (3 + k) * x * 20 * (Math.PI / 180) / (Math.PI + k * Math.abs(x));
                }
                return curve;
            }
        }

        // --- GAME ENGINE ---
        class Game {
            constructor() {
                this.notesCollected = 0;
                this.isGameOver = false;
                this.difficulty = 'normal'; // easy, normal, hard
                this.gameStartTime = 0;
                this.currentTime = 0;

                this.camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
                this.scene = new THREE.Scene();
                this.scene.background = new THREE.Color(0x050505);
                this.scene.fog = new THREE.FogExp2(0x000000, 0.15);

                this.renderer = new THREE.WebGLRenderer({ antialias: false });
                this.renderer.setSize(window.innerWidth, window.innerHeight);
                this.renderer.shadowMap.enabled = true;
                document.getElementById('game-container').appendChild(this.renderer.domElement);

                this.audio = new AudioController();

                this.ui = {
                    notes: document.getElementById('notes-count'),
                    batteryBar: document.getElementById('battery-bar'),
                    prompt: document.getElementById('interaction-prompt'),
                    overlay: document.getElementById('overlay'),
                    vignette: document.getElementById('vignette'),
                    sanityDisplay: document.getElementById('sanity-display'),
                    timeDisplay: document.getElementById('time-display'),
                    difficultyDisplay: document.getElementById('difficulty-display')
                };

                // Player State
                this.moveForward = false;
                this.moveBackward = false;
                this.moveLeft = false;
                this.moveRight = false;
                this.canJump = false;
                this.isRunning = false;
                this.velocity = new THREE.Vector3();
                this.direction = new THREE.Vector3();
                this.battery = 100;
                this.isFlashlightOn = true;
                this.sanity = 100;
                this.entityAggression = 0; // Increases over time

                this.init();
                this.animate();
            }

            init() {
                // Lighting
                this.ambientLight = new THREE.AmbientLight(0x111111);
                this.scene.add(this.ambientLight);

                // Flashlight - Brighter and wider range
                this.flashlight = new THREE.SpotLight(0xffffff, 2.5, 40, Math.PI / 3.5, 0.4, 1);
                this.flashlight.position.set(0, 0, 0); // Attached to camera
                this.flashlight.castShadow = true;
                this.camera.add(this.flashlight);
                this.flashlightTarget = new THREE.Object3D();
                this.flashlightTarget.position.set(0, 0, -5);
                this.camera.add(this.flashlightTarget);
                this.flashlight.target = this.flashlightTarget;

                this.scene.add(this.camera);

                // Level Generation
                this.walls = [];
                this.notes = [];
                this.generateMaze();

                // Entity
                this.entity = this.createEntity();
                this.scene.add(this.entity);

                // Input
                document.addEventListener('keydown', (e) => this.onKeyDown(e));
                document.addEventListener('keyup', (e) => this.onKeyUp(e));
                document.addEventListener('mousemove', (e) => this.onMouseMove(e));

                // Difficulty selection
                const difficultyBtns = document.querySelectorAll('.difficulty-btn');
                difficultyBtns.forEach(btn => {
                    btn.addEventListener('click', () => {
                        difficultyBtns.forEach(b => b.classList.remove('active'));
                        btn.classList.add('active');
                        this.difficulty = btn.dataset.difficulty;
                        this.ui.difficultyDisplay.innerText = this.difficulty.toUpperCase();
                    });
                });

                document.getElementById('start-btn').addEventListener('click', () => this.start());

                // Resize
                window.addEventListener('resize', () => this.onWindowResize());
            }

            generateMaze() {
                // Generate procedural noise texture for walls
                const canvas = document.createElement('canvas');
                canvas.width = 64; canvas.height = 64;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#222'; ctx.fillRect(0, 0, 64, 64);
                ctx.fillStyle = '#333';
                for (let i = 0; i < 50; i++) ctx.fillRect(Math.random() * 64, Math.random() * 64, 2, 2);
                const wallTex = new THREE.CanvasTexture(canvas);
                wallTex.wrapS = THREE.RepeatWrapping;
                wallTex.wrapT = THREE.RepeatWrapping;

                const wallMat = new THREE.MeshStandardMaterial({ map: wallTex, roughness: 0.8 });
                const floorMat = new THREE.MeshStandardMaterial({ color: 0x1a1a1a, roughness: 0.9 });

                const geometry = new THREE.BoxGeometry(4, 4, 4);
                const floorGeo = new THREE.PlaneGeometry(100, 100);

                // Floor
                const floor = new THREE.Mesh(floorGeo, floorMat);
                floor.rotation.x = -Math.PI / 2;
                this.scene.add(floor);

                // Simple procedural corridor maze
                const map = [
                    [1, 1, 1, 1, 1, 1, 1, 1, 1, 1],
                    [1, 0, 0, 0, 1, 0, 0, 0, 0, 1],
                    [1, 0, 1, 0, 1, 0, 1, 1, 0, 1],
                    [1, 0, 1, 0, 0, 0, 0, 1, 0, 1],
                    [1, 0, 1, 1, 1, 1, 0, 1, 0, 1],
                    [1, 0, 0, 0, 0, 0, 0, 0, 0, 1],
                    [1, 1, 1, 1, 1, 1, 1, 1, 1, 1]
                ];

                for (let z = 0; z < map.length; z++) {
                    for (let x = 0; x < map[z].length; x++) {
                        if (map[z][x] === 1) {
                            const wall = new THREE.Mesh(geometry, wallMat);
                            wall.position.set((x - 5) * 4, 2, (z - 5) * 4);
                            this.scene.add(wall);
                            this.walls.push(wall);
                        } else if (Math.random() > 0.9 && this.notes.length < 5) {
                            this.createNote((x - 5) * 4, 1.5, (z - 5) * 4);
                        }
                    }
                }
            }

            createNote(x, y, z) {
                const noteGeo = new THREE.PlaneGeometry(0.5, 0.7);
                const noteMat = new THREE.MeshBasicMaterial({ color: 0xffffff, side: THREE.DoubleSide });
                const note = new THREE.Mesh(noteGeo, noteMat);
                note.position.set(x, y, z);
                note.rotation.y = Math.random() * Math.PI;
                this.scene.add(note);
                this.notes.push(note);
            }

            createEntity() {
                const geo = new THREE.CapsuleGeometry(0.5, 2, 4, 8);
                const mat = new THREE.MeshBasicMaterial({ color: 0x000000 });
                const mesh = new THREE.Mesh(geo, mat);
                mesh.position.set(0, -10, 0); // Hide initially

                // Eyes
                const eyeGeo = new THREE.SphereGeometry(0.05);
                const eyeMat = new THREE.MeshBasicMaterial({ color: 0xff0000 });
                const leftEye = new THREE.Mesh(eyeGeo, eyeMat);
                leftEye.position.set(-0.15, 0.8, 0.4);
                const rightEye = new THREE.Mesh(eyeGeo, eyeMat);
                rightEye.position.set(0.15, 0.8, 0.4);
                mesh.add(leftEye);
                mesh.add(rightEye);

                return mesh;
            }

            start() {
                document.body.requestPointerLock();
                this.ui.overlay.classList.add('hidden');
                this.audio.resume();
                this.audio.playHum();
                this.camera.position.set(0, 1.6, 0);
                this.gameStartTime = Date.now();

                // Set difficulty parameters
                switch (this.difficulty) {
                    case 'easy':
                        this.batteryDrain = 1;
                        this.entitySpeedMultiplier = 0.5;
                        this.sanityDrainMultiplier = 0.5;
                        break;
                    case 'hard':
                        this.batteryDrain = 3;
                        this.entitySpeedMultiplier = 1.5;
                        this.sanityDrainMultiplier = 2;
                        break;
                    default: // normal
                        this.batteryDrain = 2;
                        this.entitySpeedMultiplier = 1;
                        this.sanityDrainMultiplier = 1;
                }
            }

            onKeyDown(event) {
                switch (event.code) {
                    case 'ArrowUp':
                    case 'KeyW': this.moveForward = true; break;
                    case 'ArrowLeft':
                    case 'KeyA': this.moveLeft = true; break;
                    case 'ArrowDown':
                    case 'KeyS': this.moveBackward = true; break;
                    case 'ArrowRight':
                    case 'KeyD': this.moveRight = true; break;
                    case 'ShiftLeft': this.isRunning = true; break;
                    case 'KeyF':
                        this.isFlashlightOn = !this.isFlashlightOn;
                        this.flashlight.intensity = this.isFlashlightOn ? (Math.max(0, this.battery / 100) * 2.5) : 0;
                        break;
                    case 'KeyE': this.checkInteraction(); break;
                }
            }

            onKeyUp(event) {
                switch (event.code) {
                    case 'ArrowUp':
                    case 'KeyW': this.moveForward = false; break;
                    case 'ArrowLeft':
                    case 'KeyA': this.moveLeft = false; break;
                    case 'ArrowDown':
                    case 'KeyS': this.moveBackward = false; break;
                    case 'ArrowRight':
                    case 'KeyD': this.moveRight = false; break;
                    case 'ShiftLeft': this.isRunning = false; break;
                }
            }

            onMouseMove(event) {
                if (document.pointerLockElement === document.body) {
                    this.camera.rotation.y -= event.movementX * 0.002;
                    this.camera.rotation.x -= event.movementY * 0.002;
                    this.camera.rotation.x = Math.max(-1.5, Math.min(1.5, this.camera.rotation.x));
                }
            }

            checkInteraction() {
                const raycaster = new THREE.Raycaster();
                raycaster.setFromCamera(new THREE.Vector2(0, 0), this.camera);
                const intersects = raycaster.intersectObjects(this.notes);

                if (intersects.length > 0 && intersects[0].distance < 4) {
                    const note = intersects[0].object;
                    this.scene.remove(note);
                    this.notes = this.notes.filter(n => n !== note);
                    this.notesCollected++;
                    this.ui.notes.innerText = this.notesCollected;

                    // Audio hint
                    this.audio.playStep();

                    if (this.notesCollected >= 5) {
                        this.gameOver("YOU ESCAPED", true);
                    }
                }
            }

            updateMovement(delta) {
                // Smoother movement with lower friction
                this.velocity.x -= this.velocity.x * 8.0 * delta;
                this.velocity.z -= this.velocity.z * 8.0 * delta;

                this.direction.z = Number(this.moveForward) - Number(this.moveBackward);
                this.direction.x = Number(this.moveRight) - Number(this.moveLeft);
                this.direction.normalize();

                // Faster movement speeds
                const speed = this.isRunning ? 550.0 : 250.0;

                if (this.moveForward || this.moveBackward) this.velocity.z -= this.direction.z * speed * delta;
                if (this.moveLeft || this.moveRight) this.velocity.x -= this.direction.x * speed * delta;

                // Apply camera rotation to movement direction
                const moveX = this.velocity.x * Math.cos(this.camera.rotation.y) - this.velocity.z * Math.sin(this.camera.rotation.y);
                const moveZ = this.velocity.x * Math.sin(this.camera.rotation.y) + this.velocity.z * Math.cos(this.camera.rotation.y);

                const nextX = this.camera.position.x + moveX * delta * 0.02;
                const nextZ = this.camera.position.z + moveZ * delta * 0.02;

                if (!this.checkCollision(nextX, this.camera.position.z)) {
                    this.camera.position.x = nextX;
                }
                if (!this.checkCollision(this.camera.position.x, nextZ)) {
                    this.camera.position.z = nextZ;
                }

                // Smoother head bob
                if (this.moveForward || this.moveBackward || this.moveLeft || this.moveRight) {
                    this.camera.position.y = 1.6 + Math.sin(Date.now() * (this.isRunning ? 0.012 : 0.008)) * 0.08;
                }
            }

            checkCollision(x, z) {
                for (let wall of this.walls) {
                    const minX = wall.position.x - 2.2;
                    const maxX = wall.position.x + 2.2;
                    const minZ = wall.position.z - 2.2;
                    const maxZ = wall.position.z + 2.2;

                    if (x > minX && x < maxX && z > minZ && z < maxZ) return true;
                }
                return false;
            }

            updateLogic(delta) {
                if (this.isGameOver) return;

                // Update time
                this.currentTime = Math.floor((Date.now() - this.gameStartTime) / 1000);
                const minutes = Math.floor(this.currentTime / 60);
                const seconds = this.currentTime % 60;
                this.ui.timeDisplay.innerText = `${minutes}:${seconds.toString().padStart(2, '0')}`;

                // Battery
                if (this.isFlashlightOn) {
                    this.battery -= delta * this.batteryDrain;
                    if (this.battery <= 0) {
                        this.battery = 0;
                        this.isFlashlightOn = false;
                        this.flashlight.intensity = 0;
                    }
                } else {
                    this.battery = Math.min(100, this.battery + delta * 1);
                }

                if (this.isFlashlightOn && this.battery < 30) {
                    this.flashlight.intensity = Math.random() > 0.8 ? 0 : (this.battery / 100) * 2.5;
                } else if (this.isFlashlightOn) {
                    this.flashlight.intensity = (this.battery / 100) * 2.5;
                }

                this.ui.batteryBar.style.width = this.battery + '%';
                this.ui.batteryBar.style.background = this.battery < 20 ? '#f00' : '#fff';

                // Entity Logic - More aggressive AI
                this.entityAggression += delta * 0.5;

                if (Math.random() < 0.003 * (1 + this.entityAggression * 0.1)) {
                    const angle = Math.random() * Math.PI * 2;
                    const dist = (10 + Math.random() * 10) * (this.isFlashlightOn ? 1.2 : 0.8);
                    this.entity.position.x = this.camera.position.x + Math.cos(angle) * dist;
                    this.entity.position.z = this.camera.position.z + Math.sin(angle) * dist;
                    this.entity.position.y = 1;
                }

                // Entity chases player when close
                const distToEntity = this.camera.position.distanceTo(this.entity.position);
                if (distToEntity < 15) {
                    const dirToPlayer = new THREE.Vector3(
                        this.camera.position.x - this.entity.position.x,
                        0,
                        this.camera.position.z - this.entity.position.z
                    ).normalize();

                    const speed = 0.02 * this.entitySpeedMultiplier * (1 + this.entityAggression * 0.1);
                    this.entity.position.x += dirToPlayer.x * speed;
                    this.entity.position.z += dirToPlayer.z * speed;
                    this.entity.lookAt(this.camera.position);
                }

                if (distToEntity < 5) {
                    this.sanity -= delta * 10 * this.sanityDrainMultiplier;
                    this.ui.vignette.classList.add('red-flash');
                    if (!this.audio.isScreaming) {
                        this.audio.playJumpscare();
                        this.audio.isScreaming = true;
                        setTimeout(() => this.audio.isScreaming = false, 2000);
                    }
                } else {
                    this.ui.vignette.classList.remove('red-flash');
                }

                // Update sanity display with color coding
                this.ui.sanityDisplay.innerText = Math.max(0, Math.floor(this.sanity)) + '%';
                if (this.sanity > 70) {
                    this.ui.sanityDisplay.style.color = '#0f0';
                } else if (this.sanity > 40) {
                    this.ui.sanityDisplay.style.color = '#ff0';
                } else {
                    this.ui.sanityDisplay.style.color = '#f00';
                }

                if (this.sanity <= 0) {
                    this.gameOver("THE SHADOW TOOK YOU", false);
                }

                // Interaction Prompt
                const raycaster = new THREE.Raycaster();
                raycaster.setFromCamera(new THREE.Vector2(0, 0), this.camera);
                const noteIntersects = raycaster.intersectObjects(this.notes);

                if (noteIntersects.length > 0 && noteIntersects[0].distance < 4) {
                    this.ui.prompt.style.opacity = 1;
                } else {
                    this.ui.prompt.style.opacity = 0;
                }
            }

            gameOver(msg, win) {
                this.isGameOver = true;
                document.exitPointerLock();
                this.ui.overlay.classList.remove('hidden');
                const stats = `
                    <p style="margin-top:20px; color: #aaa;">
                        Time Survived: ${this.ui.timeDisplay.innerText}<br>
                        Pages Collected: ${this.notesCollected}/5<br>
                        Difficulty: ${this.difficulty.toUpperCase()}
                    </p>
                `;
                this.ui.overlay.innerHTML = `<h1>${msg}</h1>${stats}<button onclick="location.reload()">TRY AGAIN</button>`;
                this.ui.overlay.style.color = win ? '#0f0' : '#f00';
            }

            animate() {
                requestAnimationFrame(() => this.animate());
                const delta = 0.016;

                if (!this.isGameOver && document.pointerLockElement === document.body) {
                    this.updateMovement(delta);
                    this.updateLogic(delta);
                }

                this.renderer.render(this.scene, this.camera);
            }

            onWindowResize() {
                this.camera.aspect = window.innerWidth / window.innerHeight;
                this.camera.updateProjectionMatrix();
                this.renderer.setSize(window.innerWidth, window.innerHeight);
            }
        }

        const game = new Game();
    </script>
</body>

</html>