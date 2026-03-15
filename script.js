 let mode = "", score = 0, time = 0, correct = 0, qCount = 0, interval, lives = 3, targetItems = 0;
let expertAnswers = [];
let gameHistory = []; // Stores the log of each question
let currentOpponent = null;
let isPvPMode = false;

// PvP loading overlay timing helpers
let pvpLoadingMinVisibleUntil = 0;
let pvpLoadingHideTimeout = null;
let pvpSearchStartTime = null; // used to ensure loading stays visible for a minimum duration
let pvpPollTimeout = null; // to clear polling timeout

let userData = { 
    username: "Player", 
    email: "player@test.com", 
    password: "123", 
    birthday: "2000-01-01",
    avatarSeed: "Felix",
    rankScore: 0,
    totalScore: 0,
    gamesPlayed: 0,
    totalCorrect: 0,
    totalWrong: 0,
    recentMatches: []
};

let leaderboardRefreshInterval;

function initParticles() {
    const body = document.getElementById('body-main');
    const mathSymbols = ['+', '-', '×', '÷', '%', 'π', 'Σ', '√', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    const cardSuits = ['♥', '♦', '♣', '♠'];
    
    setInterval(() => {
        const p = document.createElement('div');
        p.className = 'bg-particle';
        p.innerText = mathSymbols[Math.floor(Math.random() * mathSymbols.length)];
        p.style.left = Math.random() * 100 + 'vw';
        const size = (Math.random() * 20 + 10);
        p.style.fontSize = size + 'px';
        p.style.color = 'rgba(255, 215, 0, 0.08)';
        p.style.animationDuration = (Math.random() * 5 + 5) + 's';
        body.appendChild(p);
        setTimeout(() => p.remove(), 10000);
    }, 300);

    setInterval(() => {
        const cp = document.createElement('div');
        cp.className = 'card-particle';
        const suit = cardSuits[Math.floor(Math.random() * cardSuits.length)];
        cp.innerText = suit;
        cp.style.color = (suit === '♥' || suit === '♦') ? 'rgba(231, 76, 60, 0.15)' : 'rgba(255, 255, 255, 0.1)';
        cp.style.left = Math.random() * 100 + 'vw';
        const size = (Math.random() * 40 + 20);
        cp.style.fontSize = size + 'px';
        cp.style.animationDuration = (Math.random() * 7 + 4) + 's';
        body.appendChild(cp);
        setTimeout(() => cp.remove(), 10000);
    }, 500);
}

function selectMode(m) {
    mode = m;
    isPvPMode = (m === 'pvp');
    // clear opponent data when not selecting PvP
    if (!isPvPMode) {
        currentOpponent = null;
        // also hide any lingering PvP elements
        const scoreEl = document.getElementById('pvpScoresDisplay');
        if (scoreEl) scoreEl.style.display = 'none';
    }
    document.querySelectorAll('.card-container').forEach(s => s.classList.remove('selected'));
    document.getElementById('stack-' + m).classList.add('selected');
}

function initCountdown() {
    // Ensure the PvP mode flag matches the current selection.
    isPvPMode = (mode === 'pvp');

    if (!mode) { alert("Pick your card first!"); return; }
    if (isPvPMode) {
        // Ensure the PvP loading overlay is visible while matching
        showPvpLoading('Searching for worthy opponents...');
        startPVPFinding();
        return;
    }
    hide('menu'); hide('end'); show('game'); 
    if (mode !== 'expert' && mode !== 'god') show('status-indicator');

    // Start periodic auto-save so progress is preserved even if user logs out mid-game
    startPeriodicAutoSave();

    const overlay = document.getElementById('countdown-overlay');
    const text = document.getElementById('countdown-text');
    overlay.style.display = "flex";
    let count = 3; text.innerText = count;
    let cd = setInterval(() => {
        count--;
        if (count > 0) text.innerText = count;
        else if (count === 0) text.innerText = "GO!";
        else { clearInterval(cd); overlay.style.display = "none"; beginGame(); }
    }, 1000);
}

function beginGame() { 
    // ensure PvP flag reset for non-pvp runs
    if (!isPvPMode) {
        currentOpponent = null;
        const scoreEl = document.getElementById('pvpScoresDisplay');
        if (scoreEl) scoreEl.style.display = 'none';
    }
    score = 0; qCount = 0; lives = 3; gameHistory = [];
    document.getElementById('score').innerText = score;
    document.querySelectorAll('.letter').forEach(l => l.className = 'letter');
    
    // Clear rank-up section for new game
    const rankUpSection = document.getElementById('rankUpSection');
    if (rankUpSection) rankUpSection.style.display = 'none';

    // Default UI states
    hide('expert-mode-view');
    show('standard-mode');
    document.getElementById('scoreDisplay').style.display = 'inline';
    document.getElementById('time').style.display = 'block';
    hide('lives-display');
    
    switch (mode) {
        case 'easy':
            time = 20; // 20 seconds
            nextQuestion();
            break;
        case 'normal':
            time = 15; // 15 seconds
            nextQuestion();
            break;
        case 'hard':
            time = 180; // 3 minutes
            show('lives-display');
            document.getElementById('lives-count').innerText = "❤️❤️❤️";
            nextQuestion();
            break;
        case 'expert':
            time = 120; // 2 minutes
            targetItems = 100;
            document.getElementById('mode-subtitle').innerText = `Solve all ${targetItems}!`;
            hide('standard-mode');
            show('expert-mode-view');
            document.getElementById('scoreDisplay').style.display = 'none';
            generateStaticQuestions();
            break;
        case 'god':
            time = 90; // 1 minute 30 seconds
            targetItems = 100;
            document.getElementById('mode-subtitle').innerText = `Solve all ${targetItems}!`;
            hide('standard-mode');
            show('expert-mode-view');
            document.getElementById('scoreDisplay').style.display = 'none';
            generateStaticQuestions();
            break;
    }

    if (mode !== 'expert' && mode !== 'god') {
        show('status-indicator');
    } else {
        hide('status-indicator');
    }
    
    startTimer(); 
}

function generateStaticQuestions() {
    const container = document.getElementById('expert-view');
    container.innerHTML = "";
    expertAnswers = [];
    for (let i = 0; i < targetItems; i++) {
        let a, b, op, ans;
        if (mode === 'expert') {
            a = r(1, 20); b = r(1, 20); op = Math.random() < 0.5 ? '+' : '-';
            ans = eval(`${a}${op}${b}`);
        } else { 
            let type = Math.random() < 0.5 ? '*' : '/';
            if (type === '*') { a = r(1, 10); b = r(1, 10); ans = a * b; op = '×'; } 
            else { ans = r(1, 9); b = r(1, 10); a = ans * b; op = '÷'; }
        }
        expertAnswers.push({ ans: ans, solved: false, qText: `${a}${op === '*' ? '×' : op === '/' ? '÷' : op}${b}` });
        let div = document.createElement('div');
        div.className = "expert-card";
        div.innerHTML = `<span>${a}${op}${b}</span><input type="number" oninput="checkStatic(this, ${i})">`;
        container.appendChild(div);
    }
}

function checkStatic(el, idx) {
    let val = parseInt(el.value);
    if (val === expertAnswers[idx].ans && !expertAnswers[idx].solved) {
        expertAnswers[idx].solved = true; el.disabled = true;
        gameHistory.push({ q: expertAnswers[idx].qText, user: val, correct: expertAnswers[idx].ans, status: true });
        score++; document.getElementById('score').innerText = score;
        if (score === targetItems) endGame();
    }
}

function submitExpertGame() {
    // Get all input fields and process them
    const inputs = document.querySelectorAll('#expert-view .expert-card input');
    score = 0;
    gameHistory = [];
    
    inputs.forEach((input, idx) => {
        const val = parseInt(input.value);
        const question = expertAnswers[idx];
        
        if (input.value !== '') {
            // User entered an answer
            const isCorrect = val === question.ans;
            gameHistory.push({
                q: question.qText,
                user: val,
                correct: question.ans,
                status: isCorrect
            });
            
            if (isCorrect) {
                score++;
                // Track total correct/wrong
                userData.totalCorrect++;
            } else {
                userData.totalWrong++;
            }
        } else {
            // User didn't answer
            gameHistory.push({
                q: question.qText,
                user: 'No answer',
                correct: question.ans,
                status: false
            });
            userData.totalWrong++;
        }
    });
    
    // Save dashboard data and update UI
    saveDashboardData();
    updateDashboardRealTime();
    updateRankUI();
    
    // End the game with the calculated score
    endGame();
}


function startTimer() {
    clearInterval(interval);
    interval = setInterval(() => {
        time--; 
        let m = Math.floor(time / 60); let s = time % 60;
        document.getElementById('time').innerText = (m < 10 ? "0" + m : m) + ":" + (s < 10 ? "0" + s : s);
        if (time <= 0) endGame();
    }, 1000);
}

function nextQuestion() {
    if (mode !== 'hard' && qCount >= 10) { endGame(); return; }
    
    // Reset time for each question in easy mode
    if (mode === 'easy') time = 20;
    
    let a, b, op;
    if (mode === 'easy') {
        a = r(1, 9); b = r(1, 9); op = Math.random() < 0.5 ? '+' : '-';
        correct = eval(`${a}${op}${b}`);
        document.getElementById('question').innerText = `${a} ${op} ${b}`;
    } else if (mode === 'normal') {
        let ops = ['+', '-', '*', '/']; op = ops[r(0, 3)];
        if (op === '+' || op === '-') { a = r(1, 20); b = r(1, 20); } 
        else { a = r(1, 12); b = r(1, 12); }
        if (op === '/') a = a * b;
        correct = eval(`${a}${op}${b}`);
        document.getElementById('question').innerText = `${a} ${op === '*' ? '×' : op === '/' ? '÷' : op} ${b}`;
    } else if (mode === 'hard') {
        let hardOps = ['+', '-', '*', '/']; op = hardOps[r(0, 3)];
        if (op === '+') { a = r(10, 80); b = r(10, 19); } 
        else if (op === '-') { a = r(20, 99); b = r(10, a - 1); } 
        else if (op === '*') { a = r(10, 30); b = r(2, 3); } 
        else { b = r(2, 12); let quotient = r(5, 8); a = b * quotient; }
        correct = eval(`${a}${op === '*' ? '*' : op === '/' ? '/' : op}${b}`);
        document.getElementById('question').innerText = `${a} ${op === '*' ? '×' : op === '/' ? '÷' : op} ${b}`;
    }
    
    document.getElementById('choices').innerHTML = '';
    document.getElementById('input-area').classList.add('hidden');
    if (mode === 'easy') {
        let options = [correct];
        while (options.length < 4) {
            let wrong = correct + r(-5, 5);
            if (wrong !== correct && !options.includes(wrong)) {
                options.push(wrong);
            }
        }
        options.sort(() => Math.random() - 0.5).forEach(v => {
            let btn = document.createElement('button');
            btn.style.cssText = "padding:18px; border-radius:12px; border:none; cursor:pointer; font-weight:bold; font-size:20px; background:#fff; color:#333; margin: 0 auto; width: 100%;";
            btn.innerText = v; btn.onclick = () => checkAnswer(v); document.getElementById('choices').appendChild(btn);
        });
    } else {
        document.getElementById('input-area').classList.remove('hidden');
        document.getElementById('input').value = ''; document.getElementById('input').focus();
    }
}

function checkAnswer(v) { 
    const isCorrect = (v === correct);
    gameHistory.push({
        q: document.getElementById('question').innerText,
        user: v,
        correct: correct,
        status: isCorrect
    });

    // Track total correct/wrong
    if (isCorrect) {
        userData.totalCorrect++;
    } else {
        userData.totalWrong++;
    }
    saveDashboardData();
    updateDashboardRealTime();
    updateDashboardRealTime();

    if (qCount < 10) document.querySelectorAll('.letter')[qCount].className = isCorrect ? 'letter correct-letter' : 'letter wrong-letter';
    if (isCorrect) {
        score++; 
        if (mode === 'normal') time += 3;
    } else if (mode === 'hard') {
        lives--; let h = ""; for (let i = 0; i < lives; i++) h += "❤️";
        document.getElementById('lives-count').innerText = h || "💀";
        if (lives <= 0) endGame();
    }
    qCount++; document.getElementById('score').innerText = score; nextQuestion(); 
}

function submitAnswer() { 
    let val = document.getElementById('input').value;
    if (val !== "") checkAnswer(Number(val)); 
}

function showRecap() {
    const list = document.getElementById('recap-list');
    const summary = document.getElementById('recap-summary');
    list.innerHTML = "";
    
    let rights = gameHistory.filter(h => h.status).length;
    let wrongs = gameHistory.length - rights;
    let acc = gameHistory.length > 0 ? Math.round((rights / gameHistory.length) * 100) : 0;
    
    summary.innerHTML = `<span style="color:#2ecc71">Rights: ${rights}</span> | <span style="color:#e74c3c">Wrongs: ${wrongs}</span> | <span>Accuracy: ${acc}%</span>`;

    gameHistory.forEach((item, i) => {
        let row = document.createElement('div');
        row.className = `recap-row ${item.status ? 'recap-correct' : 'recap-wrong'}`;
        row.innerHTML = `<span>#${i+1}. ${item.q}</span> <span>You: ${item.user} | Ans: ${item.correct}</span>`;
        list.appendChild(row);
    });
    document.getElementById('recap-overlay').style.display = "block";
}

function closeRecap() {
    document.getElementById('recap-overlay').style.display = "none";
}

function endGame() { 
    clearInterval(interval); hide('game'); show('end'); 
    document.getElementById('final').innerText = "Total Score: " + score;
    const msg = document.getElementById('celebration-msg');
    
    // Load saved data to ensure we have the latest rank score before updating
    loadDashboardData();
    
    // Hide all status displays initially
    document.getElementById('pvpWinnerDisplay').style.display = 'none';
    document.getElementById('pvpLoserDisplay').style.display = 'none';
    document.getElementById('pvpScoresDisplay').style.display = 'none';
    
    // Special handling for PVP surrender
    if ((mode === 'expert' || mode === 'god') && score === 0 && qCount === 0) {
        msg.innerText = "DEFEAT - You surrendered!";
    } else {
        msg.innerText = (score === targetItems || (qCount === 10 && score === 10)) ? "PERFECT SCORE !!!" : "Nice Try";
    }
    
    // Calculate points earned based on mode
    let pointsEarned = 0;
    let isPVP = currentOpponent != null;
    
    if (isPVP) {
        // Hide generic game over elements for PVP
        document.getElementById('celebration-msg').style.display = 'none';
        document.getElementById('gameOverTitle').style.display = 'none';
        document.getElementById('final').style.display = 'none';
        // Show rematch button for PVP
        document.getElementById('rematchBtn').style.display = 'inline-block';
        
        // PVP mode: ±1000 points based on win/loss
        // Generate opponent score (randomized so it's competitive)
        let opponentScore;
        if (score > 0) {
            // Player won - opponent score should be lower
            opponentScore = Math.max(0, score - r(1, 5));
            pointsEarned = 1000;
            document.getElementById('pvpWinnerDisplay').style.display = 'block';
            document.getElementById('pvpLoserDisplay').style.display = 'none';
        } else {
            // Player lost - opponent score should be higher
            opponentScore = r(score + 5, score + 15);
            pointsEarned = -1000;
            document.getElementById('pvpWinnerDisplay').style.display = 'none';
            document.getElementById('pvpLoserDisplay').style.display = 'block';
        }
        
        // Show scores display for PVP with color coding
        document.getElementById('pvpScoresDisplay').style.display = 'block';
        document.getElementById('pvpYourScore').innerText = score;
        document.getElementById('pvpOpponentScore').innerText = opponentScore;
        document.getElementById('opponentNameDisplay').innerText = currentOpponent.name.toUpperCase();
        
        // Set colors based on win/loss
        if (score > opponentScore) {
            // Player won
            document.getElementById('pvpYourScore').style.color = '#2ecc71'; // Green for winner
            document.getElementById('pvpOpponentScore').style.color = '#e74c3c'; // Red for loser
        } else {
            // Player lost
            document.getElementById('pvpYourScore').style.color = '#e74c3c'; // Red for loser
            document.getElementById('pvpOpponentScore').style.color = '#2ecc71'; // Green for winner
        }
    } else {
        // Show them for regular games
        document.getElementById('celebration-msg').style.display = 'block';
        document.getElementById('gameOverTitle').style.display = 'block';
        document.getElementById('final').style.display = 'block';
        // Hide rematch button for non-PVP
        document.getElementById('rematchBtn').style.display = 'none';
        
        // Regular game modes: calculate points based on score and mode
        if (mode === 'expert' || mode === 'god') {
            // Expert/God mode: 50 points per correct answer
            pointsEarned = score * 50;
        } else if (mode === 'hard') {
            // Hard mode: 50 points per correct answer
            pointsEarned = score * 50;
        } else if (mode === 'normal') {
            // Normal mode: 50 points per correct answer
            pointsEarned = score * 50;
        } else if (mode === 'easy') {
            // Easy mode: 50 points per correct answer
            pointsEarned = score * 50;
        }
    }
    
    // Display points earned
    const pointsElement = document.getElementById('pointsEarned');
    if (pointsElement) {
        pointsElement.innerText = (pointsEarned > 0 ? '+' : '') + pointsEarned;
        // Ensure the element is visible
        pointsElement.style.display = 'inline';
        console.log('Points earned displayed:', pointsEarned);
    } else {
        console.error('pointsEarned element not found!');
    }
    
    // Animate the rank points addition
    const oldRankScore = userData.rankScore;
    const newRankScore = Math.max(0, oldRankScore + pointsEarned);
    
    // Update local state immediately so saves always include the latest points (prevents loss on quick logout)
    userData.rankScore = newRankScore;
    userData.totalScore = (userData.totalScore || 0) + pointsEarned;

    // Record recent match immediately
    let maxScore = (mode === 'expert' || mode === 'god') ? targetItems : 10;
    const matchMode = isPVP ? "PVP:" + mode.charAt(0).toUpperCase() + mode.slice(1) : mode.charAt(0).toUpperCase() + mode.slice(1);
    const matchResult = {
        mode: matchMode,
        score: `${score}/${maxScore}`,
        actualScore: score,
        maxScore: maxScore,
        points: pointsEarned,
        won: isPVP ? (pointsEarned > 0) : null,
        timestamp: new Date().toLocaleTimeString()
    };
    userData.recentMatches.unshift(matchResult);
    if (userData.recentMatches.length > 3) userData.recentMatches.pop();

    // Persist state immediately (prevents logout from losing progress)
    saveDashboardData().then(() => {
        // Refresh leaderboard from server so it reflects the latest rank/score values
        initLeaderboardData();
    });

    // Update UI immediately
    updateRankUI();
    updateDashboardRealTime();
    updateRecentMatches();

    // Immediately show the final points value
    document.getElementById('endGameRankPoints').innerText = newRankScore.toLocaleString();

    // Play animation
    animateRankProgress(oldRankScore, newRankScore, pointsEarned);

    // After animation, show rank-up modal if needed
    setTimeout(() => {
        const newRank = getCurrentRankName(newRankScore);
        if (newRank !== getCurrentRankName(oldRankScore)) {
            showRankUpCongratsModal(newRank);
        }
    }, 2000); // Wait for animation to complete (2 seconds)
}

function animateRankProgress(oldScore, newScore, pointsEarned) {
    const duration = 2000; // 2 seconds
    const startTime = Date.now();
    const difference = newScore - oldScore;
    
    function updateProgress() {
        const elapsed = Date.now() - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const currentScore = Math.round(oldScore + (difference * progress));
        
        // Update rank name and points
        const currentRank = getCurrentRankName(currentScore);
        document.getElementById('endGameRankName').innerText = currentRank;
        document.getElementById('endGameRankPoints').innerText = currentScore.toLocaleString();
        
        // Update progress bar
        const rankIndex = ranks.indexOf(currentRank);
        const pointsInCurrentRank = currentScore % pointsPerRank;
        let barProgress = (pointsInCurrentRank / pointsPerRank) * 100;
        
        if (rankIndex === ranks.length - 1) {
            barProgress = 100;
        }
        
        document.getElementById('endGameRankBar').style.width = barProgress + "%";
        document.getElementById('endGameRankProgressText').innerText = Math.round(barProgress) + "%";
        
        if (progress < 1) {
            requestAnimationFrame(updateProgress);
        }
    }
    
    updateProgress();
}

function goHome() {
    clearInterval(interval);
    
    // Check if we're on the end screen (just navigating back to menu)
    if (!document.getElementById('end').classList.contains('hidden')) {
        hide('game'); hide('end'); hide('status-indicator'); show('menu');
        hide('expert-mode-view'); show('standard-mode');
        return;
    }
    
    // Check if we're surrendering during a PVP game
    if (mode === 'expert' || mode === 'god') {
        // PVP surrender - treat as loss with 0 points
        score = 0;
        endGame();
    } else {
        // Regular surrender or menu navigation
        hide('game'); hide('end'); hide('status-indicator'); show('menu');
        hide('expert-mode-view'); show('standard-mode');
    }
}

function hide(id) { document.getElementById(id).classList.add('hidden'); }
function show(id) { document.getElementById(id).classList.remove('hidden'); }
function r(min, max) { return Math.floor(Math.random() * (max - min + 1)) + min; }

// PVP Functions
function startPVPGame(selectedMode) {
    // Close PVP modal
    document.getElementById('pvpModal').style.display = 'none';
    
    // Set the mode and start the game
    mode = selectedMode;
    isPvPMode = true; // Keep PvP mode active
    hide('menu'); hide('end'); show('game');
    const overlay = document.getElementById('countdown-overlay');
    const text = document.getElementById('countdown-text');
    overlay.style.display = "flex";
    let count = 3; text.innerText = count;
    let cd = setInterval(() => {
        count--;
        if (count > 0) text.innerText = count;
        else if (count === 0) text.innerText = "GO!";
        else { clearInterval(cd); overlay.style.display = "none"; beginGame(); }
    }, 1000);
}

function requestRematch() {
    // Show rematch request modal
    const rematchModal = document.createElement('div');
    rematchModal.id = 'rematchModal';
    rematchModal.style.cssText = `
        position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.8); display: flex; align-items: center;
        justify-content: center; z-index: 1000; font-family: Arial, sans-serif;
    `;
    rematchModal.innerHTML = `
        <div style="background: #2c3e50; padding: 30px; border-radius: 10px; text-align: center; max-width: 400px; width: 90%;">
            <h2 style="color: #ffd700; margin-bottom: 20px;">Rematch Request</h2>
            <p style="color: #ecf0f1; margin-bottom: 20px;">Waiting for ${currentOpponent.name} to respond...</p>
            <div style="display: flex; justify-content: center; margin-bottom: 20px;">
                <div id="rematchSpinner" style="width: 40px; height: 40px; border: 4px solid #34495e; border-top: 4px solid #f1c40f; border-radius: 50%; animation: spin 1s linear infinite;"></div>
            </div>
            <button onclick="cancelRematch()" style="background: #e74c3c; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Cancel</button>
        </div>
        <style>
            @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        </style>
    `;
    document.body.appendChild(rematchModal);
    
    // Simulate opponent response after 2-4 seconds
    setTimeout(() => {
        const accepted = Math.random() < 0.7; // 70% chance of acceptance
        if (accepted) {
            // Opponent accepted
            document.getElementById('rematchModal').innerHTML = `
                <div style="background: #2c3e50; padding: 30px; border-radius: 10px; text-align: center; max-width: 400px; width: 90%;">
                    <h2 style="color: #2ecc71; margin-bottom: 20px;">Rematch Accepted!</h2>
                    <p style="color: #ecf0f1; margin-bottom: 20px;">${currentOpponent.name} wants to fight again!</p>
                    <button onclick="startRematch()" style="background: #27ae60; color: white; border: none; padding: 12px 24px; border-radius: 5px; cursor: pointer; font-size: 16px;">START REMATCH</button>
                </div>
            `;
        } else {
            // Opponent declined
            document.getElementById('rematchModal').innerHTML = `
                <div style="background: #2c3e50; padding: 30px; border-radius: 10px; text-align: center; max-width: 400px; width: 90%;">
                    <h2 style="color: #e74c3c; margin-bottom: 20px;">Rematch Declined</h2>
                    <p style="color: #ecf0f1; margin-bottom: 20px;">${currentOpponent.name} is not available for a rematch.</p>
                    <button onclick="cancelRematch()" style="background: #3498db; color: white; border: none; padding: 12px 24px; border-radius: 5px; cursor: pointer; font-size: 16px;">OK</button>
                </div>
            `;
        }
    }, 2000 + Math.random() * 2000); // 2-4 seconds
}

function cancelRematch() {
    document.body.removeChild(document.getElementById('rematchModal'));
}

function startRematch() {
    // Close modal
    document.body.removeChild(document.getElementById('rematchModal'));
    
    // Start the game with the same opponent (skip opponent selection)
    hide('menu'); hide('end'); show('game');
    const overlay = document.getElementById('countdown-overlay');
    const text = document.getElementById('countdown-text');
    overlay.style.display = "flex";
    let count = 3; text.innerText = count;
    let cd = setInterval(() => {
        count--;
        if (count > 0) text.innerText = count;
        else if (count === 0) text.innerText = "GO!";
        else { clearInterval(cd); overlay.style.display = "none"; beginGame(); }
    }, 1000);
}

function showPvpLoading(message, actionsHtml, resetTimer = true) {
    const overlay = document.getElementById('pvpLoadingOverlay');
    if (!overlay) return;

    const statusText = document.getElementById('pvpLoadingStatus');
    if (statusText) statusText.innerText = message;

    const spinner = document.getElementById('pvpLoadingSpinner');
    if (spinner) spinner.style.display = 'block';

    const actions = document.getElementById('pvpLoadingActions');
    if (actions) {
        actions.innerHTML = actionsHtml || `
            <button type="button" class="pvp-action-btn" onclick="cancelPvpSearch()" style="width: 100%; max-width: 280px;">CANCEL</button>
        `;
    }

    overlay.style.display = 'flex';

    // Set search duration to 30-60 seconds before showing "no match"
    // Only reset the timer when explicitly requested (start of search).
    if (resetTimer) {
        const searchDuration = 30000 + Math.floor(Math.random() * 30001); // 30s-60s
        pvpSearchStartTime = Date.now();
        pvpLoadingMinVisibleUntil = pvpSearchStartTime + searchDuration;

        // Ensure we show "No match found" even if polling stops.
        if (pvpNoMatchTimeout) {
            clearTimeout(pvpNoMatchTimeout);
            pvpNoMatchTimeout = null;
        }
        pvpNoMatchTimeout = setTimeout(() => {
            showNoMatchFound();
        }, searchDuration);

        if (pvpLoadingHideTimeout) {
            clearTimeout(pvpLoadingHideTimeout);
            pvpLoadingHideTimeout = null;
        }
    }
}

function hidePvpLoading(force = false) {
    const overlay = document.getElementById('pvpLoadingOverlay');
    if (!overlay) return;

    const now = Date.now();
    // force = true (from Cancel button) overrides the 30-60s timer
    if (force || now >= pvpLoadingMinVisibleUntil) {
        overlay.style.display = 'none';
        if (pvpLoadingHideTimeout) {
            clearTimeout(pvpLoadingHideTimeout);
            pvpLoadingHideTimeout = null;
        }
    } else {
        if (pvpLoadingHideTimeout) clearTimeout(pvpLoadingHideTimeout);
        pvpLoadingHideTimeout = setTimeout(() => {
            overlay.style.display = 'none';
            pvpLoadingHideTimeout = null;
        }, pvpLoadingMinVisibleUntil - now);
    }
}

function cancelPvpSearch() {
    // 1. Force close UI immediately
    hidePvpLoading(true); 
    
    // 2. Kill background polling
    if (window.pvpPollTimeout) {
        clearTimeout(window.pvpPollTimeout);
        window.pvpPollTimeout = null;
    }

    // 3. Reset state
    mode = "";
    isPvPMode = false;
    currentOpponent = null;
    pvpSearchStartTime = null;
    pvpLoadingMinVisibleUntil = 0;
    if (pvpNoMatchTimeout) {
        clearTimeout(pvpNoMatchTimeout);
        pvpNoMatchTimeout = null;
    }

    fetch('stats.php?action=leavePvpQueue', { method: 'POST' })
        .catch(err => console.error('Error leaving PvP queue:', err));
}

function startPVPFinding() {
    // Begin matchmaking by joining the PvP queue on the server
    showPvpLoading('Searching for worthy opponents...');
    pvpSearchStartTime = Date.now();

    fetch('stats.php?action=joinPvpQueue', { method: 'POST' })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (data.opponent) {
                currentOpponent = { name: data.opponent, avatar: data.opponent, rank: 'Opponent', match_id: data.match_id };
                handlePvpMatchFound();
            } else {
                // Still waiting for opponent
                window.pvpPollTimeout = setTimeout(pollForMatch, 2000);
            }
        } else {
            hidePvpLoading(true);
            alert('Failed to join PvP queue: ' + (data.message || data.error || 'Unknown error'));
        }
    })
    .catch(err => {
        hidePvpLoading(true);
        console.error('Error joining PvP queue:', err);
    });
}

function pollForMatch() {
    if (!pvpSearchStartTime) return; 

    fetch('stats.php?action=checkPvpQueue', { method: 'POST' })
    .then(r => r.json())
    .then(data => {
        if (data.success && data.opponent) {
            currentOpponent = { name: data.opponent, avatar: data.opponent, rank: 'Opponent', match_id: data.match_id };
            handlePvpMatchFound();
        } else {
            const now = Date.now();
            // If the 30-60s window has passed, stop searching and show AI option
            if (now >= pvpLoadingMinVisibleUntil) {
                pvpSearchStartTime = null; 
                showNoMatchFound();
            } else {
                // Keep showing the searching status but DO NOT reset the timer
                showPvpLoading('Searching for worthy opponents...', null, false);
                window.pvpPollTimeout = setTimeout(pollForMatch, 2000);
            }
        }
    })
    .catch(err => {
        console.error('Error polling PvP queue:', err);
        window.pvpPollTimeout = setTimeout(pollForMatch, 2000);
    });
}

function showNoMatchFound() {
    pvpLoadingMinVisibleUntil = 0; 
    if (pvpNoMatchTimeout) {
        clearTimeout(pvpNoMatchTimeout);
        pvpNoMatchTimeout = null;
    }

    // Using display: block and margin to ensure buttons stack nicely without overlap
    // Do not reset the 30s timer here; this is the "no match" state.
    showPvpLoading('No match found. Wanna play AI instead?', `
        <button class="pvp-action-btn" onclick="startAIGame()" style="font-size: 0.9rem;">PLAY AI</button>
        <button class="pvp-action-btn" onclick="resumePvpSearch()" style="font-size: 0.9rem;">KEEP SEARCHING</button>
        <button class="pvp-action-btn" onclick="cancelPvpSearch()" style="font-size: 0.8rem; opacity: 0.8;">CANCEL</button>
    `, null, false);
}

function handlePvpMatchFound() {
    // Ensure we keep the loading screen visible for the full 30-60s window,
    // even if a match is found early.
    const now = Date.now();
    const remaining = Math.max(0, pvpLoadingMinVisibleUntil - now);

    if (remaining > 0) {
        showPvpLoading('Match found! Starting soon...', null, false);
        setTimeout(handlePvpMatchFound, remaining);
        return;
    }

    // Start the game once the minimum loading time has passed
    startPVPGame('normal');
}

initParticles();
        // --- RANK SYSTEM CONFIG ---
        const ranks = ["Iron", "Bronze", "Silver", "Gold", "Plat", "Diamond", "Grand Master"];
        const rankColors = ["#a8a8a8", "#cd7f32", "#c0c0c0", "#ffd700", "#b894e6", "#24b2f7", "#ff6b6b"];
        const rankBadges = [
            "⚙️",  // Iron
            "🥉",   // Bronze
            "🥈",   // Silver
            "🥇",   // Gold
            "✨",   // Plat
            "💎",   // Diamond
            "🏆"    // Grand Master
        ];
        const pointsPerRank = 3000; // 3000 points per rank tier
        let realtimeUpdateInterval;
        let serverSyncInterval; // keeps server stats in sync for all accounts
        
        function getRankBadgeHTML(rankName) {
            const index = ranks.indexOf(rankName);
            if (index < 0) return "⚔️";
            
            const color = rankColors[index];
            const emoji = rankBadges[index];
            
            // Create a styled badge similar to League of Legends rank emblems
            return `<div style="width: 100px; height: 100px; margin: 0 auto; position: relative; display: flex; align-items: center; justify-content: center; font-size: 50px; text-shadow: 0 0 10px ${color};">
                ${emoji}
            </div>`;
        }
        
        function getRankIcon(rankName) {
            const index = ranks.indexOf(rankName);
            return index >= 0 ? rankBadges[index] : "⚔️";
        }
        
        function getCurrentRankName(rankScore) {
            let rankIndex = Math.floor(rankScore / pointsPerRank);
            if (rankIndex >= ranks.length) rankIndex = ranks.length - 1;
            return ranks[rankIndex];
        }
        
function showRankUpCongratsModal(newRank) {
            setTimeout(() => {
                const rankUpSection = document.getElementById('rankUpSection');
                document.getElementById('endGameNewRank').innerText = newRank;
                const badgeHTML = getRankBadgeHTML(newRank);
                document.getElementById('rankUpBadge').innerHTML = badgeHTML;
                rankUpSection.style.display = 'block';
                
                // Also show the modal overlay for consistency with dashboard
                const rankUpModal = document.getElementById('rankUpModal');
                if (rankUpModal) {
                    document.getElementById('newRankDisplay').innerText = newRank;
                    rankUpModal.style.display = 'flex';
                }
            }, 500);
        }
        
        function updateEndGameRankProgress() {
            // Ensure userData.rankScore is a number
            if (userData.rankScore === undefined || userData.rankScore === null) {
                userData.rankScore = 0;
            }
            
            const rankName = getCurrentRankName(userData.rankScore);
            const rankIndex = ranks.indexOf(rankName);
            const pointsInCurrentRank = userData.rankScore % pointsPerRank;
            let progress = (pointsInCurrentRank / pointsPerRank) * 100;
            
            // Update rank name and total points
            document.getElementById('endGameRankName').innerText = rankName;
            document.getElementById('endGameRankPoints').innerText = userData.rankScore.toLocaleString();
            
            // For Grand Master, show 100% progress
            if (rankIndex === ranks.length - 1) {
                progress = 100;
            }
            
            // Update progress bar and text
            document.getElementById('endGameRankBar').style.width = progress + "%";
            document.getElementById('endGameRankProgressText').innerText = Math.round(progress) + "%";
            
            // Calculate points needed for next rank
            if (rankIndex < ranks.length - 1) {
                const pointsNeeded = pointsPerRank - pointsInCurrentRank;
                const nextRank = ranks[rankIndex + 1];
                console.log(`Current: ${rankName} (${userData.rankScore}/${rankIndex * pointsPerRank + pointsPerRank}) | Need ${pointsNeeded} more for ${nextRank}`);
            }
        }

        // --- LEADERBOARD SYSTEM ---
        
        let leaderboardData = [];
        
        function initLeaderboardData() {
            return fetch('stats.php?action=leaderboard', { cache: 'no-store' })
                .then(r => r.json())
                .then(arr => {
                    // Filter out players with 0 points, keep only active players
                    leaderboardData = arr
                        .filter(u => parseInt(u.rank_score) >= 100)
                        .map(u => ({
                            username: u.username,
                            score: Math.max(parseInt(u.rank_score), parseInt(u.total_score) || 0),
                            avatar: u.avatar_seed // Keep as 'avatar' for display compatibility
                        }));
                    updateLeaderboardDisplay();
                    // Ensure dashboard rank stays in sync with leaderboard
                    updateRankUI();
                    return leaderboardData;
                }).catch(err => {
                    console.log('failed to load leaderboard', err);
                    // Keep existing leaderboard data (avoid clearing everything on transient errors)
                    return leaderboardData;
                });
        }
        
        function saveLeaderboard() {
            // no-op; server maintains leaderboard
        }

        function addScoreToLeaderboard(username, scoreEarned, avatarSeed) {
            // update server stats - addScore increments both total_score and rank_score
            fetch('stats.php?action=updateStats', {
                method: 'POST',
                cache: 'no-store',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username: userData.username, addScore: scoreEarned, avatarSeed: avatarSeed })
            }).then(r => r.json())
              .then(data => {
                  if (data.error) {
                      console.error('Error updating score on server:', data.error);
                      return;
                  }
                  console.log('Score updated on server:', data);
                  // Refresh leaderboard after score is saved to ensure it shows latest points
                  setTimeout(() => {
                      initLeaderboardData();
                  }, 200);
              })
              .catch(err => console.error('failed to update score', err));
        }

        function getPlayerRank(username) {
            return leaderboardData.findIndex(p => p.username === username) + 1;
        }

        function updateLeaderboardDisplay() {
            const tableBody = document.querySelector('#leaderboardModal .leaderboard-table tbody');
            const podiumDiv = document.getElementById('leaderboardPodium');
            const playerRankDisplay = document.getElementById('dashRank');
            
            if (!tableBody || !podiumDiv) return;
            
            // Get top 3 for podium
            const top3 = leaderboardData.slice(0, 3);
            
            // Update podium display
            let podiumHTML = '';
            
            // Silver (2nd)
            if (top3[1]) {
                let rankIndex = Math.floor(top3[1].score / pointsPerRank);
                if (rankIndex >= ranks.length) rankIndex = ranks.length - 1;
                const rankName = ranks[rankIndex];
                const rankBadge = rankBadges[rankIndex];
                
                podiumHTML += `<div style="text-align: center; flex: 1;">
                    <div style="font-size: 1.5rem; filter: drop-shadow(0 0 5px silver);">🥈</div>
                    <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=${top3[1].avatar}" style="width: 50px; height: 50px; margin: 5px 0; border-color: silver; border-radius: 50%; border: 2px solid silver;">
                    <div style="font-size: 0.75rem; font-weight: bold; white-space: nowrap; margin-top: 5px;">${top3[1].username}</div>
                    <div style="font-size: 0.7rem; color: #f1c40f;">${rankBadge} ${rankName}</div>
                    <div style="font-size: 0.7rem; color: #f1c40f;">${top3[1].score.toLocaleString()} pts</div>
                </div>`;
            } else {
                podiumHTML += `<div style="text-align: center; flex: 1;"><div style="font-size: 1.5rem; opacity: 0.3;">🥈</div><div style="font-size: 0.7rem; color: #999;">-</div></div>`;
            }
            
            // Gold (1st)
            if (top3[0]) {
                let rankIndex = Math.floor(top3[0].score / pointsPerRank);
                if (rankIndex >= ranks.length) rankIndex = ranks.length - 1;
                const rankName = ranks[rankIndex];
                const rankBadge = rankBadges[rankIndex];
                
                podiumHTML += `<div style="text-align: center; flex: 1.2; transform: translateY(-15px);">
                    <div style="font-size: 2.2rem; filter: drop-shadow(0 0 10px #f1c40f);">🥇</div>
                    <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=${top3[0].avatar}" style="width: 70px; height: 70px; border-width: 3px; border-color: #f1c40f; margin: 5px 0; border-radius: 50%; box-shadow: 0 0 15px rgba(241, 196, 15, 0.4);">
                    <div style="font-size: 0.9rem; font-weight: bold; color: #f1c40f; white-space: nowrap; margin-top: 5px;">${top3[0].username}</div>
                    <div style="font-size: 0.8rem; font-weight: bold; color: #f1c40f;">${rankBadge} ${rankName}</div>
                    <div style="font-size: 0.8rem; font-weight: bold;">${top3[0].score.toLocaleString()} pts</div>
                </div>`;
            } else {
                podiumHTML += `<div style="text-align: center; flex: 1.2; transform: translateY(-15px);"><div style="font-size: 2rem; opacity: 0.3;">🥇</div><div style="font-size: 0.7rem; color: #999;">-</div></div>`;
            }
            
            // Bronze (3rd)
            if (top3[2]) {
                let rankIndex = Math.floor(top3[2].score / pointsPerRank);
                if (rankIndex >= ranks.length) rankIndex = ranks.length - 1;
                const rankName = ranks[rankIndex];
                const rankBadge = rankBadges[rankIndex];
                
                podiumHTML += `<div style="text-align: center; flex: 1;">
                    <div style="font-size: 1.5rem; filter: drop-shadow(0 0 5px #cd7f32);">🥉</div>
                    <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=${top3[2].avatar}" style="width: 50px; height: 50px; margin: 5px 0; border-color: #cd7f32; border-radius: 50%; border: 2px solid #cd7f32;">
                    <div style="font-size: 0.75rem; font-weight: bold; white-space: nowrap; margin-top: 5px;">${top3[2].username}</div>
                    <div style="font-size: 0.7rem; color: #f1c40f;">${rankBadge} ${rankName}</div>
                    <div style="font-size: 0.7rem; color: #f1c40f;">${top3[2].score.toLocaleString()} pts</div>
                </div>`;
            } else {
                podiumHTML += `<div style="text-align: center; flex: 1;"><div style="font-size: 1.5rem; opacity: 0.3;">🥉</div><div style="font-size: 0.7rem; color: #999;">-</div></div>`;
            }
            
            podiumDiv.innerHTML = podiumHTML;
            
            // Update full leaderboard table
            tableBody.innerHTML = '';
            leaderboardData.forEach((player, index) => {
                const row = document.createElement('tr');
                const isCurrentPlayer = player.username === userData.username;
                
                // Calculate rank tier based on score
                let rankIndex = Math.floor(player.score / pointsPerRank);
                if (rankIndex >= ranks.length) rankIndex = ranks.length - 1;
                const rankName = ranks[rankIndex];
                const rankBadge = rankBadges[rankIndex];
                
                if (isCurrentPlayer) {
                    row.style.backgroundColor = 'rgba(241, 196, 15, 0.15)';
                    row.style.borderLeft = '3px solid #f1c40f';
                    
                    // Update dashboard rank display with current player's rank
                    if (playerRankDisplay) {
                        playerRankDisplay.innerText = `#${index + 1}`;
                    }
                }
                
                row.innerHTML = `
                    <td style="color: ${index === 0 ? '#f1c40f' : 'inherit'}; font-weight: bold;">#${index + 1}</td>
                    <td>
                        <span style="display: inline-flex; align-items: center; gap: 8px;">
                            <img src="https://api.dicebear.com/7.x/bottts/svg?seed=${player.avatar}" style="width: 25px; height: 25px; border-radius: 50%; border: 1px solid #f1c40f;">
                            <span class="rank-highlight" style="color: ${isCurrentPlayer ? '#f1c40f' : '#fff'};">${player.username}</span>
                        </span>
                    </td>
                    <td style="font-weight: bold; text-align: center;">
                        <span style="font-size: 1.3rem;">${rankBadge}</span> 
                        <span style="color: #f1c40f; font-size: 0.9rem;">${rankName}</span>
                    </td>
                    <td style="color: ${isCurrentPlayer ? '#f1c40f' : '#ff9f43'}; font-weight: bold;">${player.score.toLocaleString()} pts</td>
                `;
                tableBody.appendChild(row);
            });
            
            // If current player is not in top 100, show their rank separately
            if (playerRankDisplay && !leaderboardData.some(p => p.username === userData.username)) {
                const playerRank = getPlayerRank(userData.username);
                if (playerRank > 0) {
                    playerRankDisplay.innerText = `#${playerRank}`;
                } else {
                    playerRankDisplay.innerText = '#-';
                }
            }
        }

        const avatarSeeds = ["Felix", "Luna", "Oliver", "Milo", "Bella", "Max", "Jasper", "Maya", "Charlie", "Nova"];

        // --- NEW PASSWORD INTERACTION LOGIC ---
        const regPassInput = document.getElementById('regPass');
        const checklist = document.getElementById('pw-checklist');

        function togglePasswordVisibility(id, iconId) {
            const el = document.getElementById(id);
            const isPassword = el.type === 'password';
            el.type = isPassword ? 'text' : 'password';
            if (iconId) {
                const iconEl = document.getElementById(iconId);
                iconEl.innerText = isPassword ? '🙈' : '👁️';
            }
        }

        regPassInput.addEventListener('input', function() {
            const p = this.value;
            
            // 1. Define the status of each requirement
            const checks = {
                "chk-8": p.length >= 8,
                "chk-upper": /[A-Z]/.test(p),
                "chk-lower": /[a-z]/.test(p),
                "chk-num": /[0-9]/.test(p),
                "chk-spec": /[@$!%*?&_ \-]/.test(p) 
            };

            const descriptions = {
                "chk-8": "At least 8 characters",
                "chk-upper": "One uppercase letter",
                "chk-lower": "One lowercase letter",
                "chk-num": "One number",
                "chk-spec": "One special symbol (@$!%*?&-_)"
            };

            // 2. Update UI
            for (const [id, met] of Object.entries(checks)) {
                const el = document.getElementById(id);
                if (el) {
                    if (met) {
                        el.classList.add('valid');
                        el.innerText = "✅ " + descriptions[id];
                        el.style.color = "#2ecc71"; 
                    } else {
                        el.classList.remove('valid');
                        el.innerText = "❌ " + descriptions[id];
                        el.style.color = "#e74c3c"; 
                    }
                }
            }
        });

        regPassInput.addEventListener('focus', () => { checklist.style.display = 'block'; });
        regPassInput.addEventListener('blur', (e) => { checklist.style.display = 'block'; });

        // Update this function as well to match the fix
        function validatePassword(pass) {
            // Moved hyphen to the end here too
            return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&_\-])[A-Za-z\d@$!%*?&_\-]{8,}$/.test(pass);
        }

       

        // Birthday validation listener
        document.getElementById('regBirth').addEventListener('change', (e) => {
            const selectedDate = new Date(e.target.value);
            const today = new Date();
            const errorMsg = document.getElementById('birthdayErrorMessage');
            
            // Check if date is in the future
            if (selectedDate > today) {
                errorMsg.style.display = 'block';
            } else {
                errorMsg.style.display = 'none';
            }
        });

        // submission is now handled by PHP on the server side; the old
        // front-end event listeners have been removed so the form can post
        // normally.


        function enterGame() {
            document.getElementById('auth-section').style.display = 'none';
            document.getElementById('game-interface').style.display = 'block';
            document.getElementById('displayUser').innerText = userData.username.toUpperCase();
            document.getElementById('profUser').innerText = userData.username;
            document.getElementById('profEmail').innerText = userData.email;
            document.getElementById('profBirth').innerText = userData.birthday;
            document.getElementById('lbCurrentPlayer').innerText = userData.username;

            // Load dashboard + leaderboard together so the rank display stays in sync
            loadUserDataWithRetry()
                .then(() => {
                    console.log('✅ Dashboard + leaderboard data loaded successfully:', {
                        rankScore: userData.rankScore,
                        totalScore: userData.totalScore,
                        totalCorrect: userData.totalCorrect,
                        totalWrong: userData.totalWrong,
                        recentMatches: userData.recentMatches.length,
                        avatar: userData.avatarSeed
                    });
                    // Update UI after data is loaded
                    updateAvatarDisplay();
                    updateRankUI();
                    updateDashboardRealTime();
                    updateRecentMatches();
                    // Save immediately to ensure data is persisted
                    autoSaveProgress();
                })
                .catch(err => {
                    console.error('❌ Failed to load dashboard/leaderboard data:', err);
                    // Keep existing userData (from session or previous load) so progress isn't wiped.
                    // Update UI with whatever we have cached locally.
                    updateAvatarDisplay();
                    updateRankUI();
                    updateDashboardRealTime();
                    updateRecentMatches();
                });
            
            // Initialize avatar UI
            initAvatarList();
            
// Real-time dashboard updates every second (UI-only)
        realtimeUpdateInterval = setInterval(() => {
            updateDashboardRealTime();
        }, 1000);

        // Start periodic auto-save
        startPeriodicAutoSave();

        // Periodically refresh stats from the database so all accounts stay in sync
        if (typeof serverSyncInterval !== 'undefined' && serverSyncInterval) {
            clearInterval(serverSyncInterval);
        }
        serverSyncInterval = setInterval(() => {
            loadDashboardData();
        }, 5000); // every 5 seconds
            
            // Initialize audio settings
            const song = document.getElementById("song");
            const muteBtn = document.getElementById("muteBtn");
            const muteBtnAuth = document.getElementById("muteBtnAuth");
            if (song) {
                const savedVolume = localStorage.getItem('musicVolume') || 50;
                const isMuted = localStorage.getItem('isMuted') === 'true';
                
                if (isMuted) {
                    song.volume = 0;
                    if (muteBtn) muteBtn.innerText = "🔇";
                    if (muteBtnAuth) muteBtnAuth.innerText = "🔇";
                } else {
                    song.volume = savedVolume / 100;
                    if (muteBtn) muteBtn.innerText = "🔊";
                    if (muteBtnAuth) muteBtnAuth.innerText = "🔊";
                    // Start music when entering game (if not muted)
                    song.play().catch(err => console.log('Music autoplay prevented:', err));
                }
            }
        }

        function loadUserDataWithRetry() {
            return new Promise((resolve, reject) => {
                let attempts = 0;
                const maxAttempts = 3;
                
                function attemptLoad() {
                    attempts++;
                    console.log(`🔄 Attempting to load user data (attempt ${attempts}/${maxAttempts})`);
                    
                    Promise.all([loadDashboardData(), initLeaderboardData()])
                        .then(() => {
                            console.log('✅ User data loaded successfully');
                            resolve();
                        })
                        .catch(err => {
                            console.error(`❌ Load attempt ${attempts} failed:`, err);
                            
                            if (attempts < maxAttempts) {
                                console.log(`⏳ Waiting 1 second before retry...`);
                                setTimeout(attemptLoad, 1000);
                            } else {
                                console.error('❌ All load attempts failed');
                                reject(err);
                            }
                        });
                }
                
                attemptLoad();
            });
        }

        function updateRankUI() {
            // Use the highest relevant score for rank display so dashboard matches leaderboard.
            // The leaderboard is based on total_score; rank_score may lag or be unset.
            const displayScore = Math.max(userData.totalScore || 0, userData.rankScore || 0);

            let rankIndex = Math.floor(displayScore / pointsPerRank);
            if (rankIndex >= ranks.length) rankIndex = ranks.length - 1;
            const currentRank = ranks[rankIndex];
            
            let progress;
            if (rankIndex === ranks.length - 1) {
                // Grand Master: show accumulated points
                progress = 100;
            } else {
                // Other ranks: show progress to next rank
                progress = ((displayScore % pointsPerRank) / pointsPerRank) * 100;
            }

            if (document.getElementById('dashRankDisplay')) {
                document.getElementById('dashRankDisplay').innerText = currentRank.toUpperCase();
            }
            if (document.getElementById('rankProgressBar')) {
                document.getElementById('rankProgressBar').style.width = progress + "%";
            }
            if (document.getElementById('rankPercentText')) {
                document.getElementById('rankPercentText').innerText = Math.floor(progress) + "%";
            }
            
            let pointsText;
            if (rankIndex === ranks.length - 1) {
                pointsText = `Total Points: ${displayScore}`;
            } else {
                const pointsInCurrentRank = displayScore % pointsPerRank;
                const pointsNeeded = pointsPerRank - pointsInCurrentRank;
                pointsText = `Points: ${pointsInCurrentRank} / ${pointsPerRank} (Need ${pointsNeeded} more)`;
            }
            if (document.getElementById('playTimeText')) {
                document.getElementById('playTimeText').innerText = pointsText;
            }
            
            // Update global rank - sync with leaderboard
            updatePlayerRank();
        }

        function updatePlayerRank() {
            // Refresh leaderboard data to get current rank
            initLeaderboardData().then(() => {
                const playerRank = getPlayerRank(userData.username);
                if (document.getElementById('dashRank')) {
                    document.getElementById('dashRank').innerText = `#${playerRank}`;
                }

                checkScoreMilestones();
            });
        }

        function checkScoreMilestones() {
            const score = userData.totalScore || 0;
            if (score < 100) return;

            const milestones = [100, 1000, 2000, 3000, 4000, 5000, 10000];
            let hit = null;
            for (const m of milestones) {
                if (score >= m) hit = m;
                else break;
            }
            if (!hit) return;

            const key = `milestone_${hit}_shown`;
            if (!localStorage.getItem(key)) {
                showMilestoneNotification(hit);
                localStorage.setItem(key, '1');
            }
        }

        function showMilestoneNotification(milestone) {
            // Avoid showing multiple instances
            if (document.getElementById('milestoneNotification')) return;

            // Create a notification element centered at the top
            const notification = document.createElement('div');
            notification.id = 'milestoneNotification';
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                left: 50%;
                transform: translateX(-50%);
                background: linear-gradient(135deg, #f1c40f, #e67e22);
                color: #2c3e50;
                padding: 20px;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.3);
                z-index: 10000;
                font-weight: bold;
                font-size: 18px;
                display: flex;
                align-items: center;
                gap: 15px;
                animation: slideIn 0.5s ease-out;
                border: 3px solid #f39c12;
            `;
            notification.innerHTML = `
                <span style="font-size: 24px;">🎉</span>
                <div>
                    <div style="font-size: 20px;">Milestone Reached!</div>
                    <div style="font-size: 14px; opacity: 0.9;">You've earned ${milestone} points!</div>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.style.animation = 'slideOut 0.5s ease-in forwards';
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.parentNode.removeChild(notification);
                        }
                    }, 500);
                }
            }, 5000);

            // Ensure animation styles exist only once
            if (!document.getElementById('milestoneStyles')) {
                const style = document.createElement('style');
                style.id = 'milestoneStyles';
                style.textContent = `
                    @keyframes slideIn {
                        from { transform: translate(-50%, -100%); opacity: 0; }
                        to { transform: translate(-50%, 0); opacity: 1; }
                    }
                    @keyframes slideOut {
                        from { transform: translate(-50%, 0); opacity: 1; }
                        to { transform: translate(-50%, -100%); opacity: 0; }
                    }
                `;
                document.head.appendChild(style);
            }
        }

        function updateDashboardRealTime() {
            // Update accuracy in real-time
            const total = userData.totalCorrect + userData.totalWrong;
            if (total > 0) {
                const accuracy = Math.round((userData.totalCorrect / total) * 100);
                if (document.getElementById('correctCount')) {
                    document.getElementById('correctCount').innerText = `${userData.totalCorrect} Correct`;
                }
                if (document.getElementById('wrongCount')) {
                    document.getElementById('wrongCount').innerText = `${userData.totalWrong} Wrong`;
                }
                if (document.getElementById('accuracyPercent')) {
                    document.getElementById('accuracyPercent').innerText = accuracy;
                }
                if (document.getElementById('accuracyBar')) {
                    document.getElementById('accuracyBar').style.width = accuracy + "%";
                }
            }
        }

        // Flags indicating whether we've successfully loaded data at least once
        let hasLoadedDashboard = false;
        let hasLoadedLeaderboard = false;

        function saveDashboardData() {
            // Always allow saving data, even if dashboard hasn't been loaded yet
            // This ensures logout saves current session data regardless of load state

            // Keep totalScore in sync with rankScore to avoid overwriting server-side progress
            userData.totalScore = Math.max(userData.totalScore || 0, userData.rankScore || 0);

            // send current user stats to server for persistence
            const dashboardData = {
                username: userData.username,
                totalCorrect: userData.totalCorrect,
                totalWrong: userData.totalWrong,
                recentMatches: userData.recentMatches,
                totalScore: userData.totalScore,
                rankScore: userData.rankScore,
                avatarSeed: userData.avatarSeed   // persist avatar choice
            };
            console.log('Saving dashboard data:', dashboardData);
            return fetch('stats.php?action=updateStats', {
                method: 'POST',
                cache: 'no-store',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(dashboardData)
            })
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    console.error('Error saving stats:', data.error);
                    return false;
                }

                // If server responds with authoritative stats, sync local cache.
                if (data.total_score !== undefined) userData.totalScore = parseInt(data.total_score) || userData.totalScore;
                if (data.rank_score !== undefined) userData.rankScore = parseInt(data.rank_score) || userData.rankScore;
                if (data.total_correct !== undefined) userData.totalCorrect = parseInt(data.total_correct) || userData.totalCorrect;
                if (data.total_wrong !== undefined) userData.totalWrong = parseInt(data.total_wrong) || userData.totalWrong;
                if (data.avatar_seed !== undefined) userData.avatarSeed = data.avatar_seed;
                if (data.recent_matches !== undefined) {
                    try {
                        userData.recentMatches = JSON.parse(data.recent_matches);
                    } catch (e) {
                        // if it's already an array or invalid JSON, keep existing
                        if (Array.isArray(data.recent_matches)) {
                            userData.recentMatches = data.recent_matches;
                        }
                    }
                }

                console.log('Stats saved successfully to database');

                // Sync leaderboard with dashboard after saving data
                updatePlayerRank();

                return true;
            })
            .catch(err => {
                console.error('failed to save stats', err);
                return false;
            });
        }

        // Enhanced auto-saving system with better error handling
        function autoSaveProgress() {
            // Only save if user is logged in (has username)
            if (!userData.username || userData.username === "") {
                console.log('Auto-save skipped: user not logged in');
                return Promise.resolve(false);
            }
            
            // Validate data before saving
            const dashboardData = {
                username: userData.username,
                totalCorrect: userData.totalCorrect || 0,
                totalWrong: userData.totalWrong || 0,
                recentMatches: userData.recentMatches || [],
                totalScore: userData.totalScore || 0,
                rankScore: userData.rankScore || 0,
                avatarSeed: userData.avatarSeed || "Felix"
            };
            
            // Ensure recentMatches is an array
            if (!Array.isArray(dashboardData.recentMatches)) {
                dashboardData.recentMatches = [];
            }
            
            console.log('Auto-saving dashboard data:', dashboardData);
            
            return fetch('stats.php?action=updateStats', {
                method: 'POST',
                cache: 'no-store',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(dashboardData)
            })
            .then(r => {
                if (!r.ok) {
                    throw new Error(`HTTP error! status: ${r.status}`);
                }
                return r.json();
            })
            .then(data => {
                if (data.error) {
                    console.error('Error saving stats:', data.error);
                    return false;
                }

                // If server responds with authoritative stats, sync local cache.
                if (data.total_score !== undefined) userData.totalScore = parseInt(data.total_score) || userData.totalScore;
                if (data.rank_score !== undefined) userData.rankScore = parseInt(data.rank_score) || userData.rankScore;
                if (data.total_correct !== undefined) userData.totalCorrect = parseInt(data.total_correct) || userData.totalCorrect;
                if (data.total_wrong !== undefined) userData.totalWrong = parseInt(data.total_wrong) || userData.totalWrong;
                if (data.avatar_seed !== undefined) userData.avatarSeed = data.avatar_seed;
                if (data.recent_matches !== undefined) {
                    try {
                        userData.recentMatches = JSON.parse(data.recent_matches);
                    } catch (e) {
                        if (Array.isArray(data.recent_matches)) {
                            userData.recentMatches = data.recent_matches;
                        }
                    }
                }

                console.log('Auto-save completed successfully');
                
                // Sync leaderboard with dashboard after saving data
                updatePlayerRank();
                
                return true;
            })
            .catch(err => {
                console.error('Auto-save failed:', err);
                return false;
            });
        }

        // Save progress when game ends
        function saveProgressOnGameEnd() {
            console.log('Saving progress after game completion...');
            return autoSaveProgress();
        }

        // Save progress when user changes avatar
        function saveProgressOnAvatarChange() {
            console.log('Saving progress after avatar change...');
            return autoSaveProgress();
        }

        // Save progress when user updates recent matches
        function saveProgressOnMatchUpdate() {
            console.log('Saving progress after match update...');
            return autoSaveProgress();
        }

        // Periodic auto-save every 30 seconds during gameplay
        let autoSaveInterval = null;
        
        function startPeriodicAutoSave() {
            if (autoSaveInterval) {
                clearInterval(autoSaveInterval);
            }
            
            autoSaveInterval = setInterval(() => {
                // Auto-save if user is logged in
                if (userData.username && userData.username !== "") {
                    autoSaveProgress();
                }
            }, 2000); // 2 seconds
        }

        function stopPeriodicAutoSave() {
            if (autoSaveInterval) {
                clearInterval(autoSaveInterval);
                autoSaveInterval = null;
            }
        }

        // Save progress before page unload
        function setupPageUnloadHandler() {
            window.addEventListener('beforeunload', (e) => {
                // Try to save progress before page closes
                if (userData.username && userData.username !== "") {
                    // Use synchronous fetch for beforeunload (limited support)
                    try {
                        navigator.sendBeacon('stats.php?action=updateStats', JSON.stringify({
                            totalCorrect: userData.totalCorrect,
                            totalWrong: userData.totalWrong,
                            recentMatches: userData.recentMatches,
                            totalScore: userData.totalScore,
                            rankScore: userData.rankScore,
                            avatarSeed: userData.avatarSeed
                        }));
                    } catch (err) {
                        console.warn('Beacon save failed:', err);
                    }
                }
            });

            // Also handle page visibility changes
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden') {
                    // Page is being hidden (user switching tabs/apps)
                    autoSaveProgress();
                }
            });
        }

        function loadDashboardData() {
            // request stats from server - returns promise so caller can wait
            console.log('🔄 loadDashboardData() called for user:', userData.username);
            const queryUser = userData.username ? `&username=${encodeURIComponent(userData.username)}` : '';
            return fetch(`stats.php?action=getStats${queryUser}`, { cache: 'no-store', credentials: 'include' })
                .then(r => r.json())
                .then(data => {
                    console.log('Response from getStats:', data);
                    if (data.error) {
                        console.error('❌ Error loading stats:', data.error);
                        throw new Error(data.error);
                    }
                    // Use the database values as authoritative (persisted in login_db)
                    userData.totalCorrect = parseInt(data.total_correct) || 0;
                    userData.totalWrong = parseInt(data.total_wrong) || 0;
                    userData.totalScore = parseInt(data.total_score) || 0;
                    userData.rankScore = parseInt(data.rank_score) || 0;
                    if (data.avatar_seed) userData.avatarSeed = data.avatar_seed;
                    try {
                        const serverMatches = JSON.parse(data.recent_matches || '[]');
                        userData.recentMatches = serverMatches; // Always use server value as authoritative
                    } catch (e) {
                        console.error('Error parsing recent_matches:', e);
                    }
                    hasLoadedDashboard = true; // mark we have valid data
                    console.log('✅ userData loaded successfully:', {
                        totalScore: userData.totalScore,
                        rankScore: userData.rankScore,
                        totalCorrect: userData.totalCorrect,
                        totalWrong: userData.totalWrong,
                        recentMatches: userData.recentMatches.length,
                        avatar: userData.avatarSeed
                    });
                    return userData;
                })
                .catch(err => {
                    console.error('❌ failed to load stats:', err);
                    // Keep existing values (don't reset them) so the dashboard doesn't flash back to defaults.
                    hasLoadedDashboard = true; // allow saving even if load fails
                    console.log('⚠️ Using existing cached userData (load failed)');
                    return userData;
                });
        }

        function updateRecentMatches() {
            const historyBody = document.getElementById('recentMatchesBody');
            if (!historyBody) return;
            historyBody.innerHTML = '';
            if (userData.recentMatches.length === 0) {
                historyBody.innerHTML = '<tr><td style="text-align: center; color: #999;" colspan="3">No recent matches</td></tr>';
            } else {
                userData.recentMatches.forEach((match) => {
                    const row = document.createElement('tr');
                    // Calculate performance percentage
                    const accuracy = Math.round((match.actualScore / match.maxScore) * 100);
                    let scoreColor = '#e74c3c'; // Red for low performance
                    if (match.won === true) {
                        scoreColor = '#2ecc71'; // Green for PVP win
                    } else if (match.won === false) {
                        scoreColor = '#e74c3c'; // Red for PVP loss
                    } else {
                        // Non-PVP: color based on accuracy
                        if (accuracy >= 80) scoreColor = '#2ecc71'; // Green for great
                        else if (accuracy >= 60) scoreColor = '#f39c12'; // Orange for good
                        else if (accuracy >= 40) scoreColor = '#e67e22'; // Dark orange for okay
                    }
                    
                    // Style for PVP wins
                    if (match.won === true) {
                        row.style.backgroundColor = 'rgba(46, 204, 113, 0.2)'; // Light green background
                        row.style.borderLeft = '3px solid #2ecc71';
                    } else if (match.won === false) {
                        row.style.backgroundColor = 'rgba(231, 76, 60, 0.2)'; // Light red background
                        row.style.borderLeft = '3px solid #e74c3c';
                    }
                    
                    // Add opponent name for PVP matches
                    let opponentInfo = '';
                    if (match.isPVP && match.opponentName) {
                        opponentInfo = ` vs ${match.opponentName}`;
                    }
                    
                    row.innerHTML = `<td>${match.mode}${opponentInfo}</td><td style="color: ${scoreColor}; font-weight: bold;">${match.score}</td><td style="color: #f1c40f; font-weight: bold;">${match.points > 0 ? '+' : ''}${match.points}</td>`;
                    historyBody.appendChild(row);
                });
            }
        }

        function initAvatarList(containerId = 'avatarList') {
            const list = document.getElementById(containerId);
            if (!list) return;
            list.innerHTML = "";
            avatarSeeds.forEach(seed => {
                const div = document.createElement('div');
                div.className = 'avatar-opt';
                if (seed === userData.avatarSeed) div.classList.add('selected');
                div.innerHTML = `<img src="https://api.dicebear.com/7.x/bottts/svg?seed=${seed}">`;
                div.onclick = () => {
                    userData.avatarSeed = seed;
                    updateAvatarDisplay();
                    // refresh selection state in all avatar grids
                    document.querySelectorAll('.avatar-opt').forEach(el => el.classList.remove('selected'));
                    if (document.getElementById('avatarList')) {
                        document.querySelectorAll('#avatarList .avatar-opt').forEach(el => {
                            if (el.querySelector('img').src.includes(seed)) el.classList.add('selected');
                        });
                    }
                    if (document.getElementById('profileAvatarList')) {
                        document.querySelectorAll('#profileAvatarList .avatar-opt').forEach(el => {
                            if (el.querySelector('img').src.includes(seed)) el.classList.add('selected');
                        });
                    }
                    // update leaderboard avatar if present
                    const existing = leaderboardData.find(p => p.username === userData.username);
                    if (existing) {
                        existing.avatar = seed;
                    }
                    saveDashboardData();
                    // close only avatarSelectModal not profile grid selection
                    if (containerId === 'avatarList') closeModal('avatarSelectModal');
                };
                list.appendChild(div);
            });
        }

        function updateAvatarDisplay() {
            const url = `https://api.dicebear.com/7.x/bottts/svg?seed=${userData.avatarSeed}`;
            document.getElementById('userAvatar').src = url;
            document.getElementById('profilePreviewAvatar').src = url;
        }

        async function logout() {
            const confirmed = confirm("Are you sure you want to log out?");
            if (!confirmed) return;

            // Keep totalScore in sync with rankScore, but do not overwrite it downward.
            userData.totalScore = Math.max(userData.totalScore || 0, userData.rankScore || 0);
            const dashboardData = {
                username: userData.username,
                totalCorrect: userData.totalCorrect,
                totalWrong: userData.totalWrong,
                recentMatches: userData.recentMatches,
                totalScore: userData.totalScore,
                rankScore: userData.rankScore,
                avatarSeed: userData.avatarSeed
            };

            // Send update to server and wait for it to complete before redirecting
            try {
                const resp = await fetch('stats.php?action=updateStats', {
                    method: 'POST',
                    cache: 'no-store',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(dashboardData)
                });
                const json = await resp.json();
                if (json && json.success) {
                    console.log('✅ Data saved before logout');
                } else {
                    console.warn('⚠️ Logout save did not return success:', json);
                }
            } catch (err) {
                console.warn('⚠️ Logout save failed:', err);
            }

        // Immediately clear all form fields BEFORE redirect
        const formFields = ['logUser', 'logPass', 'regUser', 'regEmail', 'regBirth', 'regPass'];
        formFields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field) {
                field.value = '';
                field.setAttribute('autocomplete', 'off');
            }
        });

        // 1. Clear the previous user's data from memory (but data is saved in database)
        userData = {
            username: "",
            email: "",
            birthday: "",
            password: "",
            totalCorrect: 0,
            totalWrong: 0,
            recentMatches: [],
            totalScore: 0,
            rankScore: 0,
            avatarSeed: "default"
        };
        // dashboard flag reset so next login reloads data from database
        hasLoadedDashboard = false;

        // 2. Stop all background timers immediately
        if (typeof realtimeUpdateInterval !== 'undefined') {
            clearInterval(realtimeUpdateInterval);
        }
        if (typeof leaderboardRefreshInterval !== 'undefined' && leaderboardRefreshInterval) {
            clearInterval(leaderboardRefreshInterval);
            leaderboardRefreshInterval = null;
        }
        if (typeof serverSyncInterval !== 'undefined' && serverSyncInterval) {
            clearInterval(serverSyncInterval);
            serverSyncInterval = null;
        }
        // Stop periodic auto-save when logging out
        stopPeriodicAutoSave();

        // 3. Reset leaderboard data
        leaderboardData = [];

        // 4. Reset the Scene: Hide Game, Show Auth
        document.getElementById('game-interface').style.display = 'none';
        
        const authSection = document.getElementById('auth-section');
        if (authSection) {
            authSection.style.display = 'block';
        }

        toggleAuth('login');

        if (document.getElementById('topNav')) {
            document.getElementById('topNav').classList.remove('active');
        }

        // Destroy server session and redirect (delay slightly to ensure beacon is sent)
        setTimeout(() => {
            window.location.href = 'login_register.php?logout=1';
        }, 250);
    }


        function toggleAuth(type) {
            // Show the auth section container
            document.getElementById('auth-section').style.display = 'block';
    
            // Switch between the two boxes
            document.getElementById('login-box').style.display = type === 'login' ? 'block' : 'none';
            document.getElementById('signup-box').style.display = type === 'signup' ? 'block' : 'none';
        }

        function toggleNav() { document.getElementById('topNav').classList.toggle('active'); }
        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
            // when opening relevant modals, ensure avatar grids are populated
            if (id === 'avatarSelectModal' || id === 'profileModal') {
                if (document.getElementById('avatarList')) initAvatarList('avatarList');
                if (document.getElementById('profileAvatarList')) initAvatarList('profileAvatarList');
            }
            if (id === 'leaderboardModal') {
                // Refresh leaderboard data from server when opening
                initLeaderboardData();
                leaderboardRefreshInterval = setInterval(initLeaderboardData, 1000); // Refresh every 1 second
            }
            if (id === 'dashboardModal') {
                // Ensure dashboard shows the latest leaderboard position and stats
                Promise.all([loadDashboardData(), initLeaderboardData()])
                    .then(() => {
                        updateRankUI();
                        updateDashboardRealTime();
                        updateRecentMatches();
                    });
            }
            if (id === 'settingsModal') {
                // Initialize volume slider
                const musicVolumeSlider = document.getElementById('musicVolume');
                const savedVolume = localStorage.getItem('musicVolume') || 50;
                musicVolumeSlider.value = savedVolume;
                const song = document.getElementById("song");
                if (song) {
                    song.volume = savedVolume / 100;
                }
                // Update mute button state
                const muteBtn = document.getElementById("muteBtn");
                if (muteBtn) {
                    if (savedVolume > 0) {
                        muteBtn.innerText = "🔊";
                    } else {
                        muteBtn.innerText = "🔇";
                    }
                }
            }
        }
        function closeModal(id) { 
            document.getElementById(id).style.display = 'none'; 
            if(id === 'settingsModal') backToSettingsMain();
            if(id === 'pvpModal') {
                // Reset mode selection when canceling PVP
                mode = "";
                isPvPMode = false;
                currentOpponent = null;
                document.querySelectorAll('.card-container').forEach(s => s.classList.remove('selected'));
            }
            if(id === 'leaderboardModal') {
                // Stop real-time leaderboard refresh
                if (typeof leaderboardRefreshInterval !== 'undefined' && leaderboardRefreshInterval) {
                    clearInterval(leaderboardRefreshInterval);
                    leaderboardRefreshInterval = null;
                }
            }
        }
        
        function showSub(id) {
            document.getElementById('mainSettings').style.display = 'none';
            document.getElementById(id).style.display = 'block';
            document.getElementById('settingsTitle').innerText = id.replace('Menu', '').toUpperCase();
        }
        
        function backToSettingsMain() {
            document.getElementById('mainSettings').style.display = 'block';
            document.querySelectorAll('.sub-menu').forEach(m => m.style.display = 'none');
            document.getElementById('settingsTitle').innerText = 'SETTINGS';
        }

        window.addEventListener('click', () => {
            // Only start music if we're in the game interface (not login screen)
            const gameInterface = document.getElementById('game-interface');
            if (gameInterface && gameInterface.style.display !== 'none') {
                document.getElementById("song").play();
            }
        })

        // Volume control for music
        document.getElementById('musicVolume').addEventListener('input', function() {
            const volume = this.value;
            const song = document.getElementById("song");
            const muteBtn = document.getElementById("muteBtn");
            const muteBtnAuth = document.getElementById("muteBtnAuth");
            const volumeSlider = document.getElementById('musicVolume');
            
            if (song) {
                song.volume = volume / 100;
                // Update visual feedback on slider
                volumeSlider.style.setProperty('--value', volume + '%');
                // Update mute button states
                if (volume > 0) {
                    if (muteBtn) muteBtn.innerText = "🔊";
                    if (muteBtnAuth) muteBtnAuth.innerText = "🔊";
                    localStorage.setItem('isMuted', 'false');
                } else {
                    if (muteBtn) muteBtn.innerText = "🔇";
                    if (muteBtnAuth) muteBtnAuth.innerText = "🔇";
                    localStorage.setItem('isMuted', 'true');
                }
            }
            localStorage.setItem('musicVolume', volume);
        });

        // Mute toggle function
        function toggleMute() {
            const song = document.getElementById("song");
            const muteBtn = document.getElementById("muteBtn");
            const muteBtnAuth = document.getElementById("muteBtnAuth");
            
            if (!song) return;
            
            if (song.volume > 0) {
                // Mute the audio
                song.dataset.previousVolume = song.volume;
                song.volume = 0;
                if (muteBtn) muteBtn.innerText = "🔇";
                if (muteBtnAuth) muteBtnAuth.innerText = "🔇";
                localStorage.setItem('isMuted', 'true');
            } else {
                // Unmute the audio
                const previousVolume = song.dataset.previousVolume || 0.5;
                song.volume = previousVolume;
                if (muteBtn) muteBtn.innerText = "🔊";
                if (muteBtnAuth) muteBtnAuth.innerText = "🔊";
                localStorage.setItem('isMuted', 'false');
            }
        }

        // Initialize mute state on page load and clear form fields
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page DOMContentLoaded - clearing form fields and initializing');
            // Clear all form fields on page load (for security after logout)
            document.getElementById('logUser').value = '';
            document.getElementById('logPass').value = '';
            document.getElementById('regUser').value = '';
            document.getElementById('regEmail').value = '';
            document.getElementById('regBirth').value = '';
            document.getElementById('regPass').value = '';
            
            const song = document.getElementById("song");
            const muteBtn = document.getElementById("muteBtn");
            const muteBtnAuth = document.getElementById("muteBtnAuth");
            
            if (song) {
                const isMuted = localStorage.getItem('isMuted') === 'true';
                if (isMuted) {
                    song.volume = 0;
                    if (muteBtn) muteBtn.innerText = "🔇";
                    if (muteBtnAuth) muteBtnAuth.innerText = "🔇";
                } else {
                    const savedVolume = localStorage.getItem('musicVolume') || 50;
                    song.volume = savedVolume / 100;
                    if (muteBtn) muteBtn.innerText = "🔊";
                    if (muteBtnAuth) muteBtnAuth.innerText = "🔊";
                }
            }
            
            // Setup page unload handler for auto-saving
            setupPageUnloadHandler();
        });
