<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALAMATH - Math Poker</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
</head>
<body id="body-main">
<?php if (isset($_SESSION['username'])): ?>
<script>
// push server session info into a JS object
window.serverUserData = {
    username: <?php echo json_encode($_SESSION['username']); ?>,
    email: <?php echo json_encode($_SESSION['email'] ?? ''); ?>,
    birthday: <?php echo json_encode($_SESSION['bday'] ?? ''); ?>,
    totalCorrect: <?php echo json_encode($_SESSION['total_correct'] ?? 0); ?>,
    totalWrong: <?php echo json_encode($_SESSION['total_wrong'] ?? 0); ?>,
    totalScore: <?php echo json_encode($_SESSION['total_score'] ?? 0); ?>,
    rankScore: <?php echo json_encode($_SESSION['rank_score'] ?? 0); ?>,
    recentMatches: <?php echo json_encode($_SESSION['recent_matches'] ?? '[]'); ?>,
    avatarSeed: <?php echo json_encode($_SESSION['avatar_seed'] ?? 'Felix'); ?>
};

// when the page loads and session indicates logged-in user, show game UI
window.addEventListener('DOMContentLoaded', function() {
    var authSection = document.getElementById('auth-section');
    if (authSection) authSection.style.display = 'none';
    var game = document.getElementById('game-interface');
    if (game) game.style.display = 'block';
    // merge server data into global userData
    if (typeof userData !== 'undefined' && window.serverUserData) {
        Object.assign(userData, window.serverUserData);
        // Parse recentMatches if it's a JSON string
        if (typeof userData.recentMatches === 'string') {
            try {
                userData.recentMatches = JSON.parse(userData.recentMatches);
            } catch (e) {
                userData.recentMatches = [];
            }
        }
    }
    // call previously defined function to initialize UI/data
    if (typeof enterGame === 'function') {
        enterGame();
    }
});
</script>
<?php endif; ?>

     <div id="auth-section" class="bg-poker">
        <div class="auth-container">
            <h1 class="title">ALAMATH</h1>
            <div id="login-box">
                <h2 class="wrapper-text" style="text-align: center;">Login</h2>
                <form id="loginForm" method ="POST" action="login_register.php">
<div class="input-group"><label>👤</label><input type="text" id="logUser" name="logUser" placeholder="Username" required autocomplete="off" value=""></div>
                    <div class="input-group">
                        <label>🔒</label>
                        <input type="password" id="logPass" name="logPassword" placeholder="Password" autocomplete="off">
                        <span class="toggle-eye" id="eye-icon-login" onclick="togglePasswordVisibility('logPass', 'eye-icon-login')">👁️</span>
                    </div>
                    <?php if(isset($_SESSION['error'])): ?>
                    <div style="color: #ff4d4d; font-size: 0.9rem; margin-top: -8px; margin-bottom: 10px; font-weight: bold;">
                        <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                    </div>
                    <?php endif; ?>
                    <?php if(isset($_SESSION['message'])): ?>
                    <div style="color: #2ecc71; font-size: 0.9rem; margin-top: -8px; margin-bottom: 10px; font-weight: bold;">
                        <?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
                    </div>
                    <?php endif; ?>
                    <button type="submit" class="btn-action" name="login" value="1">Login</button>
                    <p class="switch-link">Don't have an account? <a onclick="toggleAuth('signup')">Sign-up</a></p>
                </form>
            </div>
            <div id="signup-box" style="display: none;">
                <h2 class="wrapper-text" style="text-align: center;">Sign-up</h2>
                <form id="signupForm" method="POST" action="login_register.php">
                    <div class="input-group"><label>👤</label><input type="text" id="regUser" name="regUser" placeholder="Username" required></div>
                    <div class="input-group"><label>✉</label><input type="email" id="regEmail" name="regEmail" placeholder="Email" required></div>
                    <div class="input-group"><label>📅</label><input type="date" id="regBirth" name="regBirth" required></div>
                    <div id="birthdayErrorMessage" style="display:none; color: #ff4d4d; font-size: 0.9rem; margin-top: -8px; margin-bottom: 10px; font-weight: bold;">❌ Put your real birthday</div>
                    
                    <div class="input-group">
                        <label>🔒</label>
                        <input type="password" id="regPass" name="regPassword" placeholder="Password" required>
                        <span class="toggle-eye" id="eye-icon-reg" onclick="togglePasswordVisibility('regPass', 'eye-icon-reg')">👁️</span>
                    </div>

                    <div id="pw-checklist">
                        <div id="chk-8" class="chk-item">❌ 8+ characters</div>
                        <div id="chk-upper" class="chk-item">❌ Uppercase letter</div>
                        <div id="chk-lower" class="chk-item">❌ Lowercase letter</div>
                        <div id="chk-num" class="chk-item">❌ A number</div>
                        <div id="chk-spec" class="chk-item">❌ Special symbol (@$!%*?&-_)</div>
                    </div>

                    <button type="submit" class="btn-action" name="register" value="1">Sign-up</button>
                    
                    <p class="switch-link">Already have an account? <a onclick="toggleAuth('login')">Login</a></p>
                </form>
            </div>
        </div>
        
        <div class="mute-btn-auth" id="muteBtnAuth" onclick="toggleMute()">🔊</div>
    </div> 

    <div id="game-interface">
        <nav class="top-drawer" id="topNav">
            <ul class="nav-links">
                <li><a onclick="openModal('dashboardModal'); toggleNav();">Dashboard</a></li>
                <li><a onclick="openModal('leaderboardModal'); toggleNav();">Leaderboard</a></li>
                <li><a onclick="openModal('aboutModal'); toggleNav();">About</a></li>
                <li><a onclick="openModal('contactModal'); toggleNav();">Contact</a></li>
            </ul>
            <div class="close-trigger" onclick="toggleNav()"><div class="arrow-up"></div></div>
        </nav>

        <div class="burger-menu" onclick="toggleNav()"><div></div><div></div><div></div></div>

        <div class="user-profile" onclick="openModal('profileModal')">
            <span class="username" id="displayUser">PLAYER</span>
            <div class="avatar-circle"><img id="userAvatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=Felix"></div>
        </div>

        <div class="settings-btn" onclick="openModal('settingsModal')">⚙️</div>

        <div class="mute-btn" id="muteBtn" onclick="toggleMute()">🔊</div>

        <div class="modal-overlay" id="profileModal">
            <div class="modal-content">
                <h2>PLAYER PROFILE</h2>
                <div class="avatar-circle" style="width:70px; height:70px; margin: 0 auto 10px; border-width: 3px;">
                    <img id="profilePreviewAvatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=Felix">
                </div>
                <div class="profile-info">
                    <div><label>Username</label><span id="profUser">Admin</span></div>
                    <div><label>Birthday</label><span id="profBirth">N/A</span></div>
                    <div><label>Email</label><span id="profEmail">admin@alamath.com</span></div>
                </div>
                <div class="menu-item" onclick="openModal('avatarSelectModal')">CHANGE AVATAR</div>
                <div class="menu-item" onclick="closeModal('profileModal')">CLOSE</div>
            </div>
        </div>

        <div class="modal-overlay" id="avatarSelectModal" style="z-index: 6000;">
            <div class="modal-content">
                <h2>SELECT AVATAR</h2>
                <div class="avatar-grid" id="avatarList"></div>
                <div class="menu-item" onclick="closeModal('avatarSelectModal')" style="margin-top:15px;">BACK</div>
            </div>
        </div>

        <div class="modal-overlay" id="dashboardModal">
            <div class="modal-content" style="width: 400px;">
                <h2 style="color:#f1c40f;">PLAYER DASHBOARD</h2>
                
                <div class="info-grid">
                    <div class="info-card"><h5>Current Rank</h5><p id="dashRankDisplay" style="color:#f1c40f; font-weight: bold;">IRON</p></div>
                    <div class="info-card"><h5>Global Rank</h5><p id="dashRank">#0</p></div>
                    
                    <div class="info-card" style="grid-column: span 2;">
                        <div class="progress-container">
                            <div class="progress-label"><span>RANK PROGRESS</span> <span id="rankPercentText">0%</span></div>
                            <div class="bar-bg"><div id="rankProgressBar" class="bar-fill rank-fill"></div></div>
                            <p style="font-size: 0.7rem; margin: 0; color: #aaa;" id="playTimeText">RANK PROGRESS</p>
                        </div>
                    </div>  

                    <div class="info-card" style="grid-column: span 2;" id="accuracyCard">
                        <h5>Right vs Wrong (Accuracy)</h5>
                        <p style="font-size: 0.75rem;"><span style="color:#2ecc71" id="correctCount">0 Correct</span> / <span style="color:#e74c3c" id="wrongCount">0 Wrong</span> (<span id="accuracyPercent">0</span>%)</p>
                        <div class="bar-bg"><div class="bar-fill accuracy-fill" id="accuracyBar" style="width: 0%;"></div></div>
                    </div>
                </div>
                
                <h4 style="text-align: left; color: #f1c40f; margin: 15px 0 5px; font-size: 0.8rem;">RECENT MATCHES</h4>
                <div class="history-wrap">
                    <table class="history-table">
                        <thead>
                            <tr><th>Mode</th><th>Result</th><th>Points</th></tr>
                        </thead>
                        <tbody id="recentMatchesBody">
                            <tr><td style="text-align: center; color: #999;" colspan="3">No recent matches</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="menu-item" onclick="closeModal('dashboardModal')" style="margin-top:20px;">BACK TO GAME</div>
            </div>
        </div>

        <div class="modal-overlay" id="aboutModal">
            <div class="modal-content" style="width: 400px;">
                <h2 style="color:#f1c40f; letter-spacing: 2px;">ABOUT ALAMATH</h2>
                <div class="about-box">
                    <h4><span>🃏</span> THE ARENA</h4>
                    <p style="font-size: 0.8rem; margin:0; line-height: 1.4; color: #ccc;">Alamath is an innovative arena where the thrill of poker meets the power of mathematics. We believe strategy and numbers go hand-in-hand.</p>
                </div>
                <div class="about-box">
                    <h4><span>🎯</span> OUR MISSION</h4>
                    <p style="font-size: 0.8rem; margin:0; line-height: 1.4; color: #ccc;">To help players sharpen arithmetic and logical thinking through high-stakes competitive gameplay. Solve to win, play to learn.</p>
                </div>
                <div class="about-box">
                    <h4><span>💎</span> THE EXPERIENCE</h4>
                    <p style="font-size: 0.8rem; margin:0; line-height: 1.4; color: #ccc;">Whether you're a math wizard or a beginner, Alamath offers a unique environment to test your speed against players worldwide.</p>
                </div>
                <div class="menu-item" onclick="closeModal('aboutModal')">CLOSE</div>
            </div>
        </div>

        <div class="modal-overlay" id="contactModal">
            <div class="modal-content">
                <h2 style="color:#f1c40f;">CONTACT US</h2>
                <div class="info-grid">
                    <div class="info-card"><h5>📍 Address</h5><p>Poker Street, Math City</p></div>
                    <div class="info-card"><h5>📞 Phone</h5><p>+63 912 345 6789</p></div>
                    <div class="info-card"><h5>📧 Email</h5><p>support@alamath.com</p></div>
                    <div class="info-card"><h5>👤 Facebook</h5><p>AlamathOfficial</p></div>
                </div>
                <div class="menu-item" onclick="closeModal('contactModal')" style="margin-top:20px;">CLOSE</div>
            </div>
        </div>

        <div class="modal-overlay" id="leaderboardModal">
            <div class="modal-content" style="width: 420px; padding: 20px;">
                <h2 style="color: #f1c40f; margin-bottom: 20px;">🏆 LEADERBOARD</h2>
                
                <div id="leaderboardPodium" style="display: flex; justify-content: space-around; align-items: flex-end; margin-bottom: 25px; padding: 15px 10px; background: rgba(0,0,0,0.4); border-radius: 15px; border: 1px solid rgba(241, 196, 15, 0.2);">
                </div>

                <table class="leaderboard-table">
                    <thead>
                        <tr><th>RANK</th><th>PLAYER</th><th>TIER</th><th>POINTS</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>1</td><td>Loading...</td><td>-</td><td>-</td></tr>
                    </tbody>
                </table>
                <div class="menu-item" onclick="closeModal('leaderboardModal')" style="margin-top:20px;">BACK TO GAME</div>
            </div>
        </div>

        <div class="modal-overlay" id="settingsModal">
            <div class="modal-content">
                <h2 id="settingsTitle">SETTINGS</h2>
                <div id="mainSettings">
                    <div class="menu-item" onclick="showSub('soundMenu')">SOUND</div>
                    <div class="menu-item" onclick="showSub('helpMenu')">HELP</div>
                    <div class="menu-item" style="color:#ff4d4d; border: 1px solid #ff4d4d;" onclick="logout()">LOG OUT</div>
                    <div class="menu-item" onclick="closeModal('settingsModal')">CLOSE</div>
                </div>
                <div id="soundMenu" class="sub-menu">
                    <div class="sound-wrap"><label>MUSIC</label><input type="range" id="musicVolume" min="0" max="100" value="50"></div>
                    <div class="menu-item" onclick="backToSettingsMain()">BACK</div>
                </div>
                <div id="helpMenu" class="sub-menu">
                    <p style="font-size: 0.85rem; color: #ccc;">Solve equations to win chips!</p>
                    <div class="menu-item" onclick="backToSettingsMain()">BACK</div>
                </div>
            </div>
        </div>

        <div class="modal-overlay" id="rankUpModal" style="z-index: 7000;">
            <div class="modal-content" style="text-align: center; padding: 40px 30px;">
                <div style="font-size: 3.5rem; margin-bottom: 20px;">🎉</div>
                <h2 style="color: #f1c40f; font-size: 2rem; margin-bottom: 15px;">RANK UP!</h2>
                <div style="font-size: 1.5rem; color: #fff; margin: 20px 0;">Congratulations!</div>
                <div style="font-size: 2rem; color: #2ecc71; font-weight: bold; margin: 20px 0;" id="newRankDisplay">BRONZE</div>
                <p style="color: #bdc3c7; margin-bottom: 25px;">You've earned a new rank!</p>
                <div class="menu-item" onclick="closeModal('rankUpModal')" style="margin-top: 20px;">AWESOME!</div>
            </div>
        </div>

        <div class="modal-overlay" id="pvpModal" style="z-index: 8000;">
            <div class="modal-content" style="text-align: center; padding: 20px 15px; max-width: 350px;">
                <div style="position: absolute; top: 10px; right: 15px; cursor: pointer; font-size: 1.5rem; color: #fff;" onclick="closeModal('pvpModal')">✕</div>
                <h2 style="color: #1a4d7a; font-size: 2rem; margin-bottom: 20px;">⚔️ FINDING OPPONENTS</h2>
                <div style="display: flex; justify-content: center; align-items: center; margin: 20px 0;">
                    <div style="text-align: center; margin-right: 20px; min-height: 100px; display: flex; flex-direction: column; align-items: center;">
                        <div class="avatar-circle" style="width: 60px; height: 60px; margin: 0 auto 8px;">
                            <img id="pvpUserAvatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=Felix">
                        </div>
                        <div style="color: #fff; font-weight: bold; font-size: 0.75rem; text-align: center;">YOU</div>
                    </div>
                    <div style="font-size: 3rem; color: #ffd700; margin: 0 10px;" id="pvpRandomizer">⚔️</div>
                    <div style="text-align: center; margin-left: 20px; min-height: 100px; display: flex; flex-direction: column; align-items: center;">
                        <div class="avatar-circle" style="width: 60px; height: 60px; margin: 0 auto 8px;">
                            <img id="pvpOpponentAvatar" src="" style="display: none;">
                        </div>
                        <div style="color: #fff; font-weight: bold; font-size: 0.75rem; text-align: center;" id="opponentLabel">OPPONENT</div>
                    </div>
                </div>
                <div id="pvpStatusText" style="color: #bdc3c7; margin: 20px 0; font-size: 1.1rem;">Searching for worthy opponents...</div>
                <div id="pvpSearchSpinner" style="display: none; margin: 0 auto 12px; width: 50px; height: 50px; border: 6px solid rgba(255,255,255,0.2); border-top-color: #ffd700; border-radius: 50%; animation: pvp-spin 1s linear infinite;"></div>
                <div id="pvpModeSelection" style="display: none;">
                    <h3 style="color: #fff; margin: 20px 0;">Choose Your Battle Mode:</h3>
                    <div style="display: flex; justify-content: center; gap: 20px;">
                        <button class="btn-action" onclick="startPVPGame('expert')" style="background: #e74c3c;">EXPERT MODE</button>
                        <button class="btn-action" onclick="startPVPGame('god')" style="background: #9b59b6;">GOD MODE</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-overlay" id="pvpLoadingOverlay" style="z-index: 9000; display: none;">
            <div class="modal-content" style="text-align: center; padding: 20px 15px; max-width: 350px;">
                <h2 style="color: #1a4d7a; font-size: 2rem; margin-bottom: 20px;">⚔️ MATCHMAKING</h2>
                <div id="pvpLoadingStatus" style="color: #bdc3c7; margin: 20px 0; font-size: 1.1rem;">Searching for worthy opponents...</div>
                <div id="pvpLoadingSpinner" style="margin: 0 auto 12px; width: 50px; height: 50px; border: 6px solid rgba(255,255,255,0.2); border-top-color: #ffd700; border-radius: 50%; animation: pvp-spin 1s linear infinite;"></div>
                <div id="pvpLoadingActions" style="margin-top: 30px; display: flex; flex-direction: column; align-items: center; gap: 12px;">
                    <button type="button" class="pvp-action-btn" onclick="cancelPvpSearch()">CANCEL</button>
                </div>
            </div>
        </div>
    </div>
    <style>
        @keyframes pvp-spin { 0% { transform: rotate(0deg);} 100% { transform: rotate(360deg);} }
    </style>


<div id="Home">
    <div id="status-indicator" class="hidden">
        <span class="letter">M</span><span class="letter">A</span><span class="letter">T</span><span class="letter">H</span><span class="letter">G</span><span class="letter">A</span><span class="letter">L</span><span class="letter">I</span><span class="letter">N</span><span class="letter">G</span>
    </div>

    <div id="countdown-overlay">
        <div id="countdown-text"></div>
    </div>

    <div class="main-container" id="menu">
        <h1 class="game-title">ALAMATH</h1>
        
        <div class="deck-area">
            <div class="card-container" id="stack-easy" onclick="selectMode('easy')">
                <div class="fire-aura"></div><div class="suit-particle-fx">♥</div>
                <div class="deck-shadow1 deck-left-1"></div><div class="deck-shadow1 deck-right-1"></div>
                <div class="deck-shadow1 deck-top"></div>
                <div class="playing-card easy-card">
                    <div class="suit-shadow">♥</div><div class="card-corner top-left">2<br>♥</div>
                    <div class="emoji-center">😊</div><div class="label-text">Easy</div>
                    <div class="card-corner bottom-right">2<br>♥</div>
                </div>
            </div>

            <div class="card-container" id="stack-normal" onclick="selectMode('normal')">
                <div class="fire-aura"></div><div class="suit-particle-fx">♠</div>
                <div class="deck-shadow2 deck-left-1"></div><div class="deck-shadow2 deck-right-1"></div>
                <div class="deck-shadow2 deck-top"></div>
                <div class="playing-card normal-card">
                    <div class="suit-shadow">♠</div><div class="card-corner top-left">8<br>♠</div>
                    <div class="emoji-center">🤓</div><div class="label-text">Normal</div>
                    <div class="card-corner bottom-right">8<br>♠</div>
                </div>
            </div>

            <div class="card-container" id="stack-hard" onclick="selectMode('hard')">
                <div class="fire-aura"></div><div class="suit-particle-fx">♦</div>
                <div class="deck-shadow3 deck-left-1"></div><div class="deck-shadow3 deck-right-1"></div>
                <div class="deck-shadow3 deck-top"></div>
                <div class="playing-card hard-card">
                    <div class="suit-shadow">♦</div><div class="card-corner top-left">A<br>♦</div>
                    <div class="emoji-center">😡</div><div class="label-text">Hard</div>
                    <div class="card-corner bottom-right">A<br>♦</div>
                </div>
            </div>

            <div class="card-container" id="stack-expert" onclick="selectMode('expert')">
                <div class="fire-aura"></div><div class="suit-particle-fx">🃏</div>
                <div class="deck-shadow4 deck-left-1"></div><div class="deck-shadow4 deck-right-1"></div>
                <div class="deck-shadow4 deck-top"></div>
                <div class="playing-card expert-card-main">
                    <div class="suit-shadow">🃏</div><div class="card-corner top-left">J<br>🃏</div>
                    <div class="emoji-center">😈</div><div class="label-text">Expert</div>
                    <div class="card-corner bottom-right">J<br>🃏</div>
                </div>
            </div>

            <div class="card-container" id="stack-god" onclick="selectMode('god')">
                <div class="fire-aura"></div><div class="suit-particle-fx">⚡</div>
                <div class="deck-shadow5 deck-left-1"></div><div class="deck-shadow5 deck-right-1"></div>
                <div class="deck-shadow5 deck-top"></div>
                <div class="playing-card god-card">
                    <div class="suit-shadow god-suit">⚡</div>
                    <div class="card-corner top-left">G<br>⚡</div>
                    <div class="emoji-center">⚡</div><div class="label-text god-label">God</div>
                    <div class="card-corner bottom-right">G<br>⚡</div>
                </div>
            </div>

            <div class="card-container" id="stack-pvp" onclick="selectMode('pvp')">
                <div class="fire-aura"></div><div class="suit-particle-fx">👑</div>
                <div class="deck-shadow6 deck-left-1"></div><div class="deck-shadow6 deck-right-1"></div>
                <div class="deck-shadow6 deck-top"></div>
                <div class="playing-card pvp-card">
                    <div class="suit-shadow">👑</div><div class="card-corner top-left">K<br>♦</div>
                    <div class="emoji-center">⚔️</div><div class="label-text">PVP</div>
                    <div class="card-corner bottom-right">K<br>♠︎</div>
                </div>
            </div>

        </div>
        <button class="start-btn" onclick="initCountdown()">START DEAL</button>
    </div>

    <div class="main-container hidden" id="game">
        <div class="game-box">
            <div id="time">02:00</div>
            <div id="standard-mode">
                <div class="question" id="question"></div>
                <div id="input-area">
                    <input id="input" type="number" onkeydown="if(event.key==='Enter')submitAnswer()" placeholder="?" />
                    <button class="start-btn submit-btn" onclick="submitAnswer()">SUBMIT</button>
                </div>
                <div id="choices"></div>
            </div>
            <div id="expert-mode-view" class="hidden">
                <h3 id="mode-subtitle">Solve all!</h3>
                <div id="expert-view"></div>
                <button class="start-btn" onclick="submitExpertGame()" style="margin-top: 20px; background: #cfdb1f; box-shadow: 0 8px 0 #dbe918;">Submit</button>
            </div>
            <div class="game-stats" id="gameStats">
                <span id="scoreDisplay" style="display: none;">Score: <span id="score">0</span></span>
                <span id="lives-display" class="hidden">Lives: <span id="lives-count"></span></span>
            </div>
            <button class="surrender-link" onclick="goHome()">Surrender Hand</button>
        </div>
    </div>

    <div class="main-container hidden" id="end">
        <div class="game-box" style="position: relative;">
            <div id="rankUpSection" style="display:none; position: absolute; top: 10px; right: 10px; text-align: center; padding: 10px 15px; border: 2px solid #f1c40f; border-radius: 10px; background: rgba(20, 30, 48, 0.9); width: 150px; box-shadow: 0 0 20px rgba(241, 196, 15, 0.4); z-index: 100;">
                <div style="font-size: 2rem; margin-bottom: 8px; line-height: 1;" id="rankUpBadge">👑</div>
                <h2 style="color: #f1c40f; margin: 6px 0; font-size: 1.2rem; font-weight: bold;">RANK UP!</h2>
                <div style="font-size: 0.8rem; color: #bdc3c7; margin: 6px 0;">New Rank Achieved</div>
                <div style="font-size: 1.4rem; color: #2ecc71; font-weight: bold; margin: 8px 0; text-transform: uppercase;" id="endGameNewRank">Bronze</div>
            </div>
            <div id="pvpWinnerDisplay" style="display: none; background: rgba(46, 204, 113, 0.2); padding: 15px; border-radius: 8px; margin: 15px 0; border: 1px solid #2ecc71; text-align: center;">
                <div style="font-size: 2rem; color: #2ecc71; margin-bottom: 10px;">🎉</div>
                <h3 style="color: #2ecc71; margin: 0 0 10px 0;">YOU WIN!</h3>
                <p style="color: #bdc3c7; margin: 0;">Congratulations on your victory!</p>
            </div>
            
            <div id="pvpLoserDisplay" style="display: none; background: rgba(231, 76, 60, 0.2); padding: 15px; border-radius: 8px; margin: 15px 0; border: 1px solid #e74c3c; text-align: center;">
                <div style="font-size: 2rem; color: #e74c3c; margin-bottom: 10px;">💀</div>
                <h3 style="color: #e74c3c; margin: 0 0 10px 0;">YOU LOST!</h3>
                <p style="color: #bdc3c7; margin: 0;">Better luck next time!</p>
            </div>
            
            <div id="pvpScoresDisplay" style="display: none; background: rgba(255, 215, 0, 0.1); padding: 15px; border-radius: 8px; margin: 15px 0; border: 1px solid #f1c40f;">
                <div id="pvpResultText" style="text-align: center; font-size: 1.5rem; font-weight: bold; margin-bottom: 12px; color: #2ecc71;">🎉 YOU WIN! 🎉</div>
                <div style="font-size: 0.9rem; color: #bdc3c7; margin-bottom: 8px;">Final Scores</div>
                <div style="display: flex; justify-content: space-around; align-items: center;">
                    <div style="text-align: center;">
                        <div style="font-size: 0.8rem; color: #bdc3c7; margin-bottom: 5px;">YOUR SCORE</div>
                        <div style="font-size: 2rem; font-weight: bold;" id="pvpYourScore">0</div>
                    </div>
                    <div style="font-size: 1.5rem; color: #ffd700;">⚔️</div>
                    <div style="text-align: center;">
                        <div style="font-size: 0.8rem; color: #bdc3c7; margin-bottom: 5px;" id="opponentNameDisplay">OPPONENT</div>
                        <div style="font-size: 2rem; font-weight: bold;" id="pvpOpponentScore">0</div>
                    </div>
                </div>
            </div>
            <div id="celebration-msg"></div>
            <h1 id="gameOverTitle" style="margin: 10px 0;">GAME OVER</h1>
            <h2 id="final" style="color:#ffd700; margin: 10px 0;">0</h2>
            
            <div style="background: rgba(255, 215, 0, 0.1); padding: 15px; border-radius: 8px; margin: 15px 0; border: 1px solid #f1c40f;">
                <div style="font-size: 0.9rem; color: #bdc3c7; margin-bottom: 5px;">Current Rank Progress</div>
                <div style="font-size: 0.85rem; color: #ffd700; margin-bottom: 8px;">Points Earned This Game: <span id="pointsEarned" style="font-weight: bold;">0</span></div>
                <div style="font-size: 1.1rem; color: #2ecc71; font-weight: bold; margin-bottom: 8px;"><span id="endGameRankName">Iron</span></div>
                <div style="font-size: 0.9rem; color: #bdc3c7; margin-bottom: 8px;">Total Rank Points: <span id="endGameRankPoints" style="color: #ffd700; font-weight: bold;">0</span></div>
                <div style="width: 100%; height: 16px; background: #34495e; border-radius: 6px; margin: 10px 0; overflow: hidden; border: 1px solid #2c3e50;">
                    <div id="endGameRankBar" style="height: 100%; width: 0%; background: #f1c40f; border-radius: 5px; transition: width 0.5s ease;"></div>
                </div>
                <div style="font-size: 0.75rem; color: #bdc3c7;">Rank Progress: <span id="endGameRankProgressText" style="color: #ffd700; font-weight: bold;">0%</span></div>
            </div>
            
            <div id="endRecap" style="margin-top: 20px; display: none;">
                <h3 style="color: #d4af37; text-align: center;">Match Results</h3>
                <p id="endRecapSummary" style="font-weight: bold; text-align: center;"></p>
                <div id="endRecapList" class="recap-list" style="max-height: 200px; overflow-y: auto;"></div>
            </div>
            
            <button class="start-btn" style="background: #3498db; box-shadow: 0 8px 0 #2980b9; color: white; margin-top: 15px;" onclick="showRecap()">VIEW SCORE AND ANSWER</button>
            <div style="display: flex; gap: 10px; justify-content: center; margin-top: 15px;">
                <button class="start-btn" onclick="initCountdown()">PLAY AGAIN</button>
                <button id="rematchBtn" class="start-btn" style="background: #e67e22; box-shadow: 0 8px 0 #d35400; display: none;" onclick="requestRematch()">REMATCH</button>
            </div>
            <button onclick="goHome()" class="surrender-link">Main Menu</button>
        </div>
    </div>
</div>

<div id="recap-overlay">
    <div class="recap-container">
        <div class="recap-header">
            <h2 style="margin:0; color:#d4af37;">Match Results</h2>
            <p id="recap-summary" style="font-weight: bold; margin-top: 10px;"></p>
        </div>
        <div id="recap-list" class="recap-list"></div>
        <button class="start-btn" onclick="closeRecap()" style="width:100%; margin-top: 25px;">CLOSE</button>
    </div>
</div>

<audio id="song" preload="auto" loop>
    <source src="Bg.mp3" type="audio/mpeg">
</audio>



    <script src="script.js?v=<?php echo time(); ?>"></script>
</body>