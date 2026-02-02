<?php
// Backend Logic - Save Score Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_score') {
    header('Content-Type: application/json');
    
    $playerName = isset($_POST['playerName']) ? htmlspecialchars($_POST['playerName']) : 'Anonymous';
    $wpm = isset($_POST['wpm']) ? floatval($_POST['wpm']) : 0;
    $accuracy = isset($_POST['accuracy']) ? floatval($_POST['accuracy']) : 0;
    $time = isset($_POST['time']) ? floatval($_POST['time']) : 0;
    $rank = isset($_POST['rank']) ? intval($_POST['rank']) : 0;
    
    $scoreData = [
        'playerName' => $playerName,
        'wpm' => $wpm,
        'accuracy' => $accuracy,
        'time' => $time,
        'rank' => $rank,
        'date' => date('Y-m-d H:i:s')
    ];
    
    $filename = 'race_scores.json';
    $scores = [];
    
    if (file_exists($filename)) {
        $jsonData = file_get_contents($filename);
        $scores = json_decode($jsonData, true) ?: [];
    }
    
    $scores[] = $scoreData;
    
    // Keep only last 100 scores
    if (count($scores) > 100) {
        $scores = array_slice($scores, -100);
    }
    
    if (file_put_contents($filename, json_encode($scores, JSON_PRETTY_PRINT))) {
        echo json_stringify(['success' => true, 'message' => 'Score saved successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save score']);
    }
    exit;
}

// Get leaderboard
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_leaderboard') {
    header('Content-Type: application/json');
    
    $filename = 'race_scores.json';
    
    if (file_exists($filename)) {
        $jsonData = file_get_contents($filename);
        $scores = json_decode($jsonData, true) ?: [];
        
        // Sort by WPM descending
        usort($scores, function($a, $b) {
            return $b['wpm'] <=> $a['wpm'];
        });
        
        // Get top 10
        $topScores = array_slice($scores, 0, 10);
        
        echo json_encode(['success' => true, 'scores' => $topScores]);
    } else {
        echo json_encode(['success' => true, 'scores' => []]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏁 Type Race Championship</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0a0e27 0%, #1a1f3a 50%, #2d1b4e 100%);
            color: #fff;
            overflow-x: hidden;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        header {
            text-align: center;
            padding: 20px 0;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        h1 {
            font-size: 3em;
            background: linear-gradient(45deg, #ff6b6b, #4ecdc4, #45b7d1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
            text-shadow: 0 0 30px rgba(255, 107, 107, 0.5);
        }

        .subtitle {
            color: #aaa;
            font-size: 1.2em;
        }

        /* Start Screen */
        #startScreen {
            text-align: center;
            padding: 40px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            max-width: 600px;
            margin: 50px auto;
        }

        #startScreen h2 {
            font-size: 2.5em;
            margin-bottom: 30px;
            color: #4ecdc4;
        }

        #playerNameInput {
            width: 100%;
            padding: 15px;
            font-size: 1.2em;
            border: 2px solid #4ecdc4;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        #playerNameInput:focus {
            outline: none;
            border-color: #45b7d1;
            box-shadow: 0 0 20px rgba(69, 183, 209, 0.5);
        }

        .btn {
            padding: 15px 40px;
            font-size: 1.3em;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .btn-start {
            background: linear-gradient(45deg, #ff6b6b, #ee5a6f);
            color: white;
            box-shadow: 0 5px 25px rgba(255, 107, 107, 0.4);
        }

        .btn-start:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 35px rgba(255, 107, 107, 0.6);
        }

        .btn-restart {
            background: linear-gradient(45deg, #4ecdc4, #45b7d1);
            color: white;
            box-shadow: 0 5px 25px rgba(78, 205, 196, 0.4);
        }

        .btn-restart:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 35px rgba(78, 205, 196, 0.6);
        }

        /* Game Screen */
        #gameScreen {
            display: none;
        }

        /* Stats Panel */
        .stats-panel {
            display: flex;
            justify-content: space-around;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 20px 30px;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(78, 205, 196, 0.3);
            flex: 1;
            min-width: 150px;
            text-align: center;
        }

        .stat-label {
            font-size: 0.9em;
            color: #aaa;
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 2em;
            font-weight: bold;
            color: #4ecdc4;
        }

        /* Countdown */
        #countdown {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 10em;
            font-weight: bold;
            color: #ff6b6b;
            text-shadow: 0 0 50px rgba(255, 107, 107, 0.8);
            z-index: 1000;
            animation: pulse 1s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: translate(-50%, -50%) scale(1); }
            50% { transform: translate(-50%, -50%) scale(1.1); }
        }

        /* Race Track */
        .race-track {
            background: linear-gradient(to bottom, #1a1f3a 0%, #0a0e27 100%);
            border: 3px solid #4ecdc4;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            min-height: 400px;
        }

        .track-lines {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
        }

        .track-line {
            position: absolute;
            left: 0;
            right: 0;
            height: 1px;
            background: rgba(78, 205, 196, 0.2);
        }

        .racer {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
            position: relative;
            height: 60px;
        }

        .racer-lane {
            position: relative;
            width: 100%;
            height: 50px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 25px;
            overflow: visible;
        }

        .racer-progress {
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(78, 205, 196, 0.2));
            border-radius: 25px;
            width: 0%;
            transition: width 0.3s ease;
        }

        .racer-icon {
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            font-size: 2.5em;
            z-index: 10;
            transition: left 0.3s ease;
            filter: drop-shadow(0 0 10px rgba(255, 255, 255, 0.5));
        }

        .racer-name {
            position: absolute;
            left: 10px;
            top: -25px;
            font-size: 0.9em;
            font-weight: bold;
            white-space: nowrap;
        }

        .racer.human .racer-name {
            color: #ff6b6b;
        }

        .racer.robot .racer-name {
            color: #45b7d1;
        }

        .finish-line {
            position: absolute;
            right: 20px;
            top: 0;
            bottom: 0;
            width: 4px;
            background: repeating-linear-gradient(
                45deg,
                #fff,
                #fff 10px,
                #000 10px,
                #000 20px
            );
            z-index: 5;
        }

        /* Typing Area */
        .typing-area {
            background: rgba(255, 255, 255, 0.05);
            padding: 30px;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            margin-bottom: 20px;
        }

        .text-display {
            font-size: 1.5em;
            line-height: 2em;
            margin-bottom: 20px;
            padding: 20px;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 10px;
            min-height: 150px;
            letter-spacing: 1px;
        }

        .text-display span {
            position: relative;
        }

        .text-display .correct {
            color: #4ecdc4;
        }

        .text-display .incorrect {
            color: #ff6b6b;
            background: rgba(255, 107, 107, 0.2);
        }

        .text-display .current {
            background: rgba(255, 255, 255, 0.2);
            animation: blink 1s infinite;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }

        #typingInput {
            width: 100%;
            padding: 15px;
            font-size: 1.3em;
            border: 2px solid #4ecdc4;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            font-family: 'Courier New', monospace;
        }

        #typingInput:focus {
            outline: none;
            border-color: #45b7d1;
            box-shadow: 0 0 20px rgba(69, 183, 209, 0.5);
        }

        #typingInput:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Result Screen */
        #resultScreen {
            display: none;
            text-align: center;
            padding: 40px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            max-width: 800px;
            margin: 50px auto;
        }

        .result-title {
            font-size: 3em;
            margin-bottom: 30px;
        }

        .result-title.winner {
            color: #ffd700;
            text-shadow: 0 0 30px rgba(255, 215, 0, 0.8);
        }

        .result-title.podium {
            color: #4ecdc4;
        }

        .result-title.other {
            color: #aaa;
        }

        .results-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .result-card {
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 15px;
            border: 2px solid rgba(78, 205, 196, 0.3);
        }

        .result-card h3 {
            color: #4ecdc4;
            margin-bottom: 10px;
        }

        .result-card .value {
            font-size: 2em;
            font-weight: bold;
        }

        .rankings {
            margin: 30px 0;
            text-align: left;
        }

        .rank-item {
            display: flex;
            align-items: center;
            padding: 15px;
            margin-bottom: 10px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            border-left: 4px solid;
        }

        .rank-item.rank-1 { border-color: #ffd700; }
        .rank-item.rank-2 { border-color: #c0c0c0; }
        .rank-item.rank-3 { border-color: #cd7f32; }
        .rank-item.rank-other { border-color: #666; }

        .rank-position {
            font-size: 2em;
            font-weight: bold;
            margin-right: 20px;
            min-width: 60px;
        }

        .rank-info {
            flex: 1;
        }

        .rank-name {
            font-size: 1.2em;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .rank-stats {
            color: #aaa;
            font-size: 0.9em;
        }

        /* Leaderboard */
        .leaderboard {
            margin-top: 30px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
        }

        .leaderboard h3 {
            text-align: center;
            color: #4ecdc4;
            margin-bottom: 20px;
            font-size: 1.5em;
        }

        .leaderboard-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            margin-bottom: 5px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 5px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            h1 {
                font-size: 2em;
            }

            .text-display {
                font-size: 1.2em;
            }

            #typingInput {
                font-size: 1em;
            }

            .racer-icon {
                font-size: 2em;
            }

            .stat-value {
                font-size: 1.5em;
            }
        }

        /* Animations */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-in {
            animation: slideIn 0.5s ease;
        }

        /* Hidden class */
        .hidden {
            display: none !important;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🏁 Type Race Championship</h1>
            <p class="subtitle">Race against AI robots and prove your typing speed!</p>
        </header>

        <!-- Start Screen -->
        <div id="startScreen" class="animate-in">
            <h2>🎮 Ready to Race?</h2>
            <p style="margin-bottom: 20px; color: #aaa;">Enter your name and challenge the robots!</p>
            <input type="text" id="playerNameInput" placeholder="Enter your name..." maxlength="20" value="Player">
            <button class="btn btn-start" onclick="startGame()">🚀 Start Race</button>
        </div>

        <!-- Game Screen -->
        <div id="gameScreen">
            <!-- Stats Panel -->
            <div class="stats-panel">
                <div class="stat-card">
                    <div class="stat-label">⏱️ Time</div>
                    <div class="stat-value" id="timerDisplay">0s</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">⚡ WPM</div>
                    <div class="stat-value" id="wpmDisplay">0</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">🎯 Accuracy</div>
                    <div class="stat-value" id="accuracyDisplay">100%</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">📊 Progress</div>
                    <div class="stat-value" id="progressDisplay">0%</div>
                </div>
            </div>

            <!-- Race Track -->
            <div class="race-track">
                <div class="finish-line"></div>
                <div class="track-lines" id="trackLines"></div>
                <div id="racersContainer"></div>
            </div>

            <!-- Typing Area -->
            <div class="typing-area">
                <div class="text-display" id="textDisplay"></div>
                <input 
                    type="text" 
                    id="typingInput" 
                    placeholder="Start typing to begin the race..."
                    autocomplete="off"
                    autocorrect="off"
                    autocapitalize="off"
                    spellcheck="false"
                >
            </div>
        </div>

        <!-- Result Screen -->
        <div id="resultScreen">
            <h2 class="result-title" id="resultTitle">Race Complete!</h2>
            
            <div class="results-grid">
                <div class="result-card">
                    <h3>🏆 Rank</h3>
                    <div class="value" id="finalRank">-</div>
                </div>
                <div class="result-card">
                    <h3>⏱️ Time</h3>
                    <div class="value" id="finalTime">-</div>
                </div>
                <div class="result-card">
                    <h3>⚡ WPM</h3>
                    <div class="value" id="finalWPM">-</div>
                </div>
                <div class="result-card">
                    <h3>🎯 Accuracy</h3>
                    <div class="value" id="finalAccuracy">-</div>
                </div>
            </div>

            <div class="rankings" id="rankingsContainer"></div>

            <button class="btn btn-restart" onclick="restartGame()">🔄 Race Again</button>

            <div class="leaderboard" id="leaderboardContainer">
                <h3>🏆 Top 10 Leaderboard</h3>
                <div id="leaderboardList"></div>
            </div>
        </div>

        <!-- Countdown Overlay -->
        <div id="countdown" class="hidden"></div>
    </div>

    <script>
        // Game State
        const gameState = {
            playerName: 'Player',
            isRacing: false,
            startTime: null,
            endTime: null,
            currentText: '',
            currentIndex: 0,
            correctChars: 0,
            incorrectChars: 0,
            racers: [],
            finished: []
        };

        // Race texts pool
        const raceTexts = [
            "The quick brown fox jumps over the lazy dog. Every moment counts in this exciting race against time and artificial intelligence. Speed and accuracy are the keys to victory.",
            "Practice makes perfect. Typing fast requires concentration, muscle memory, and consistent practice. Challenge yourself every day to improve your skills and beat your personal records.",
            "Technology has revolutionized the way we communicate. From typewriters to keyboards, from letters to emails, our methods of written communication continue to evolve rapidly.",
            "Racing games test your reflexes and decision-making skills. Whether on a track or typing on a keyboard, speed and precision determine who crosses the finish line first.",
            "The digital age demands proficiency in typing. Fast and accurate typing is no longer just a skill but a necessity for productivity in modern professional environments."
        ];

        // Robot configurations
        const robotConfigs = [
            { name: 'SpeedBot 3000', icon: '🤖', minWPM: 45, maxWPM: 65, errorRate: 0.05 },
            { name: 'TypeMaster AI', icon: '🦾', minWPM: 50, maxWPM: 70, errorRate: 0.04 },
            { name: 'RoboTyper', icon: '🦿', minWPM: 40, maxWPM: 60, errorRate: 0.06 },
            { name: 'CyberKeys', icon: '👾', minWPM: 48, maxWPM: 68, errorRate: 0.045 }
        ];

        // Initialize game
        function initGame() {
            // Select random text
            gameState.currentText = raceTexts[Math.floor(Math.random() * raceTexts.length)];
            
            // Display text
            displayText();
            
            // Create racers
            createRacers();
            
            // Setup typing input
            const typingInput = document.getElementById('typingInput');
            typingInput.value = '';
            typingInput.disabled = false;
            typingInput.focus();
            
            // Prevent copy-paste
            typingInput.addEventListener('paste', (e) => e.preventDefault());
            typingInput.addEventListener('copy', (e) => e.preventDefault());
            typingInput.addEventListener('cut', (e) => e.preventDefault());
            
            // Typing event
            typingInput.addEventListener('input', handleTyping);
        }

        // Display text with spans
        function displayText() {
            const textDisplay = document.getElementById('textDisplay');
            textDisplay.innerHTML = gameState.currentText
                .split('')
                .map((char, index) => {
                    const className = index === 0 ? 'current' : '';
                    return `<span class="${className}">${char}</span>`;
                })
                .join('');
        }

        // Create racers
        function createRacers() {
            const container = document.getElementById('racersContainer');
            container.innerHTML = '';
            
            gameState.racers = [];
            
            // Human player
            const humanRacer = {
                name: gameState.playerName,
                icon: '🏃',
                isHuman: true,
                progress: 0,
                finished: false,
                wpm: 0,
                accuracy: 100,
                time: 0
            };
            gameState.racers.push(humanRacer);
            
            // Robot racers
            robotConfigs.forEach(config => {
                const robot = {
                    name: config.name,
                    icon: config.icon,
                    isHuman: false,
                    progress: 0,
                    finished: false,
                    config: config,
                    currentIndex: 0,
                    correctChars: 0,
                    incorrectChars: 0,
                    wpm: 0,
                    accuracy: 100,
                    time: 0
                };
                gameState.racers.push(robot);
            });
            
            // Render racers
            gameState.racers.forEach((racer, index) => {
                const racerDiv = document.createElement('div');
                racerDiv.className = `racer ${racer.isHuman ? 'human' : 'robot'}`;
                racerDiv.innerHTML = `
                    <div class="racer-lane">
                        <div class="racer-progress" id="progress-${index}"></div>
                        <div class="racer-icon" id="icon-${index}">${racer.icon}</div>
                        <div class="racer-name">${racer.name}</div>
                    </div>
                `;
                container.appendChild(racerDiv);
            });
        }

        // Start game
        function startGame() {
            const playerNameInput = document.getElementById('playerNameInput');
            gameState.playerName = playerNameInput.value.trim() || 'Player';
            
            // Switch screens
            document.getElementById('startScreen').classList.add('hidden');
            document.getElementById('gameScreen').style.display = 'block';
            
            // Initialize game
            initGame();
            
            // Show countdown
            showCountdown();
        }

        // Countdown
        function showCountdown() {
            const countdownEl = document.getElementById('countdown');
            const typingInput = document.getElementById('typingInput');
            typingInput.disabled = true;
            
            let count = 3;
            countdownEl.textContent = count;
            countdownEl.classList.remove('hidden');
            
            const countdownInterval = setInterval(() => {
                count--;
                if (count > 0) {
                    countdownEl.textContent = count;
                } else if (count === 0) {
                    countdownEl.textContent = 'GO!';
                } else {
                    clearInterval(countdownInterval);
                    countdownEl.classList.add('hidden');
                    typingInput.disabled = false;
                    typingInput.focus();
                }
            }, 1000);
        }

        // Handle typing
        function handleTyping(e) {
            const input = e.target.value;
            
            // Start race on first input
            if (!gameState.isRacing && input.length > 0) {
                startRace();
            }
            
            if (!gameState.isRacing) return;
            
            // Update current index
            gameState.currentIndex = input.length;
            
            // Validate characters
            let correctChars = 0;
            let incorrectChars = 0;
            
            const textDisplay = document.getElementById('textDisplay');
            const spans = textDisplay.querySelectorAll('span');
            
            for (let i = 0; i < gameState.currentText.length; i++) {
                const span = spans[i];
                span.className = '';
                
                if (i < input.length) {
                    if (input[i] === gameState.currentText[i]) {
                        span.classList.add('correct');
                        correctChars++;
                    } else {
                        span.classList.add('incorrect');
                        incorrectChars++;
                    }
                } else if (i === input.length) {
                    span.classList.add('current');
                }
            }
            
            gameState.correctChars = correctChars;
            gameState.incorrectChars = incorrectChars;
            
            // Update stats
            updateStats();
            
            // Update player progress
            const progress = (input.length / gameState.currentText.length) * 100;
            gameState.racers[0].progress = progress;
            updateRacerPosition(0, progress);
            
            // Check if finished
            if (input.length >= gameState.currentText.length) {
                finishRace(0);
            }
        }

        // Start race
        function startRace() {
            gameState.isRacing = true;
            gameState.startTime = Date.now();
            gameState.finished = [];
            
            // Start timer
            updateTimer();
            
            // Start robot racers
            startRobotRacers();
        }

        // Update timer
        function updateTimer() {
            if (!gameState.isRacing) return;
            
            const elapsed = (Date.now() - gameState.startTime) / 1000;
            document.getElementById('timerDisplay').textContent = elapsed.toFixed(1) + 's';
            
            requestAnimationFrame(updateTimer);
        }

        // Update stats
        function updateStats() {
            const elapsed = (Date.now() - gameState.startTime) / 1000;
            const minutes = elapsed / 60;
            
            // Calculate WPM (words = characters / 5)
            const words = gameState.correctChars / 5;
            const wpm = minutes > 0 ? Math.round(words / minutes) : 0;
            
            // Calculate accuracy
            const totalChars = gameState.correctChars + gameState.incorrectChars;
            const accuracy = totalChars > 0 ? Math.round((gameState.correctChars / totalChars) * 100) : 100;
            
            // Calculate progress
            const progress = Math.round((gameState.currentIndex / gameState.currentText.length) * 100);
            
            document.getElementById('wpmDisplay').textContent = wpm;
            document.getElementById('accuracyDisplay').textContent = accuracy + '%';
            document.getElementById('progressDisplay').textContent = progress + '%';
            
            // Update racer stats
            gameState.racers[0].wpm = wpm;
            gameState.racers[0].accuracy = accuracy;
        }

        // Start robot racers
        function startRobotRacers() {
            gameState.racers.forEach((racer, index) => {
                if (!racer.isHuman) {
                    updateRobotProgress(racer, index);
                }
            });
        }

        // Update robot progress
        function updateRobotProgress(racer, index) {
            if (!gameState.isRacing || racer.finished) return;
            
            const config = racer.config;
            
            // Random WPM within range
            const wpm = config.minWPM + Math.random() * (config.maxWPM - config.minWPM);
            racer.wpm = Math.round(wpm);
            
            // Characters per second
            const cps = (wpm * 5) / 60;
            
            // Update progress
            racer.currentIndex += cps / 10; // Update 10 times per second
            
            // Add random errors
            if (Math.random() < config.errorRate) {
                racer.incorrectChars++;
            } else {
                racer.correctChars++;
            }
            
            // Calculate accuracy
            const totalChars = racer.correctChars + racer.incorrectChars;
            racer.accuracy = totalChars > 0 ? Math.round((racer.correctChars / totalChars) * 100) : 100;
            
            // Update progress percentage
            const progress = Math.min((racer.currentIndex / gameState.currentText.length) * 100, 100);
            racer.progress = progress;
            updateRacerPosition(index, progress);
            
            // Check if finished
            if (racer.currentIndex >= gameState.currentText.length) {
                finishRace(index);
            } else {
                setTimeout(() => updateRobotProgress(racer, index), 100);
            }
        }

        // Update racer position
        function updateRacerPosition(index, progress) {
            const progressBar = document.getElementById(`progress-${index}`);
            const icon = document.getElementById(`icon-${index}`);
            
            if (progressBar) {
                progressBar.style.width = progress + '%';
            }
            
            if (icon) {
                // Calculate position (max 95% to keep icon visible)
                const maxLeft = 95;
                const leftPercent = Math.min((progress / 100) * maxLeft, maxLeft);
                icon.style.left = leftPercent + '%';
            }
        }

        // Finish race
        function finishRace(racerIndex) {
            const racer = gameState.racers[racerIndex];
            
            if (racer.finished) return;
            
            racer.finished = true;
            racer.time = ((Date.now() - gameState.startTime) / 1000).toFixed(2);
            gameState.finished.push(racerIndex);
            
            // If human finished or all robots finished
            if (racer.isHuman || gameState.finished.length === gameState.racers.length) {
                // Wait a moment for all to finish
                setTimeout(() => {
                    if (racer.isHuman) {
                        // Stop race immediately when human finishes
                        endRace();
                    } else if (gameState.finished.length === gameState.racers.length) {
                        // Or when all finish
                        endRace();
                    }
                }, racer.isHuman ? 1000 : 0);
            }
        }

        // End race
        function endRace() {
            gameState.isRacing = false;
            
            // Ensure all racers have time
            gameState.racers.forEach(racer => {
                if (!racer.time) {
                    racer.time = ((Date.now() - gameState.startTime) / 1000).toFixed(2);
                }
            });
            
            // Sort by finish time
            const sortedRacers = [...gameState.racers].sort((a, b) => {
                if (a.finished && !b.finished) return -1;
                if (!a.finished && b.finished) return 1;
                return parseFloat(a.time) - parseFloat(b.time);
            });
            
            // Display results
            showResults(sortedRacers);
            
            // Save score
            const humanRacer = gameState.racers[0];
            const rank = sortedRacers.findIndex(r => r.isHuman) + 1;
            saveScore(gameState.playerName, humanRacer.wpm, humanRacer.accuracy, humanRacer.time, rank);
        }

        // Show results
        function showResults(sortedRacers) {
            const humanRank = sortedRacers.findIndex(r => r.isHuman) + 1;
            const humanRacer = gameState.racers[0];
            
            // Set title based on rank
            const resultTitle = document.getElementById('resultTitle');
            if (humanRank === 1) {
                resultTitle.textContent = '🏆 Champion! You Win!';
                resultTitle.className = 'result-title winner';
            } else if (humanRank <= 3) {
                resultTitle.textContent = `🥈 Great Job! ${getOrdinal(humanRank)} Place!`;
                resultTitle.className = 'result-title podium';
            } else {
                resultTitle.textContent = `📊 Race Complete! ${getOrdinal(humanRank)} Place`;
                resultTitle.className = 'result-title other';
            }
            
            // Set stats
            document.getElementById('finalRank').textContent = getOrdinal(humanRank);
            document.getElementById('finalTime').textContent = humanRacer.time + 's';
            document.getElementById('finalWPM').textContent = humanRacer.wpm;
            document.getElementById('finalAccuracy').textContent = humanRacer.accuracy + '%';
            
            // Rankings
            const rankingsContainer = document.getElementById('rankingsContainer');
            rankingsContainer.innerHTML = '<h3 style="text-align: center; margin-bottom: 20px; color: #4ecdc4;">📊 Race Results</h3>';
            
            sortedRacers.forEach((racer, index) => {
                const rankClass = index === 0 ? 'rank-1' : index === 1 ? 'rank-2' : index === 2 ? 'rank-3' : 'rank-other';
                const medal = index === 0 ? '🥇' : index === 1 ? '🥈' : index === 2 ? '🥉' : '';
                
                const rankItem = document.createElement('div');
                rankItem.className = `rank-item ${rankClass}`;
                rankItem.innerHTML = `
                    <div class="rank-position">${medal} ${getOrdinal(index + 1)}</div>
                    <div class="rank-info">
                        <div class="rank-name">${racer.icon} ${racer.name}</div>
                        <div class="rank-stats">
                            ⚡ ${racer.wpm} WPM | 🎯 ${racer.accuracy}% | ⏱️ ${racer.time}s
                        </div>
                    </div>
                `;
                rankingsContainer.appendChild(rankItem);
            });
            
            // Switch screens
            document.getElementById('gameScreen').style.display = 'none';
            document.getElementById('resultScreen').style.display = 'block';
            
            // Load leaderboard
            loadLeaderboard();
        }

        // Save score
        function saveScore(playerName, wpm, accuracy, time, rank) {
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=save_score&playerName=${encodeURIComponent(playerName)}&wpm=${wpm}&accuracy=${accuracy}&time=${time}&rank=${rank}`
            })
            .then(response => response.json())
            .then(data => {
                console.log('Score saved:', data);
            })
            .catch(error => {
                console.error('Error saving score:', error);
            });
        }

        // Load leaderboard
        function loadLeaderboard() {
            fetch('?action=get_leaderboard')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.scores.length > 0) {
                        const leaderboardList = document.getElementById('leaderboardList');
                        leaderboardList.innerHTML = '';
                        
                        data.scores.forEach((score, index) => {
                            const item = document.createElement('div');
                            item.className = 'leaderboard-item';
                            item.innerHTML = `
                                <span><strong>${index + 1}.</strong> ${score.playerName}</span>
                                <span>${score.wpm} WPM | ${score.accuracy}% | ${score.time}s</span>
                            `;
                            leaderboardList.appendChild(item);
                        });
                    } else {
                        document.getElementById('leaderboardList').innerHTML = '<p style="text-align: center; color: #aaa;">No scores yet. Be the first!</p>';
                    }
                })
                .catch(error => {
                    console.error('Error loading leaderboard:', error);
                    document.getElementById('leaderboardList').innerHTML = '<p style="text-align: center; color: #aaa;">Failed to load leaderboard</p>';
                });
        }

        // Restart game
        function restartGame() {
            // Reset game state
            gameState.isRacing = false;
            gameState.startTime = null;
            gameState.endTime = null;
            gameState.currentIndex = 0;
            gameState.correctChars = 0;
            gameState.incorrectChars = 0;
            gameState.racers = [];
            gameState.finished = [];
            
            // Switch screens
            document.getElementById('resultScreen').style.display = 'none';
            document.getElementById('gameScreen').style.display = 'block';
            
            // Reinitialize
            initGame();
            showCountdown();
        }

        // Get ordinal suffix
        function getOrdinal(n) {
            const s = ['th', 'st', 'nd', 'rd'];
            const v = n % 100;
            return n + (s[(v - 20) % 10] || s[v] || s[0]);
        }

        // Focus input when clicking on text display
        document.addEventListener('DOMContentLoaded', () => {
            const textDisplay = document.getElementById('textDisplay');
            if (textDisplay) {
                textDisplay.addEventListener('click', () => {
                    document.getElementById('typingInput').focus();
                });
            }
        });
    </script>
</body>
</html>
