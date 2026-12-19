<?php
require_once 'config.php';
$user = null;
$logs = [];

if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    $l_stmt = $conn->prepare("SELECT log_date, flow_intensity, symptoms, notes FROM cycle_logs WHERE user_id = ?");
    $l_stmt->bind_param("i", $_SESSION['user_id']);
    $l_stmt->execute();
    $res = $l_stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $logs[$row['log_date']] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EasyFlow - Menstrual Cycle Tracker</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-container">

<?php if (!$user): ?>
    <!-- AUTH SCREEN -->
    <div class="card" style="max-width: 440px; margin: 50px auto;">
        <h2 style="text-align:center; color:#ec4899;">🌸 EasyFlow</h2>
        <div class="nav-tabs" style="justify-content:center;">
            <button id="tab-login" class="active" onclick="showAuth('login')">Login</button>
            <button id="tab-signup" onclick="showAuth('signup')">Sign Up (Arkesel OTP)</button>
        </div>

        <form id="login-form" onsubmit="handleLogin(event)">
            <label>Phone Number (Ghana)</label>
            <input type="text" name="phone" placeholder="024XXXXXXX" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <button class="btn" type="submit">Login</button>
        </form>

        <form id="signup-form" style="display:none;" onsubmit="handleRegister(event)">
            <label>Full Name</label>
            <input type="text" name="full_name" required>
            <label>Phone Number (WhatsApp/SMS)</label>
            <input type="text" id="reg_phone" name="phone" placeholder="024XXXXXXX" required>
            <button type="button" class="btn btn-secondary" style="margin-bottom:12px;" onclick="sendOTP()">Send OTP via Arkesel</button>
            <label>OTP Code</label>
            <input type="text" name="otp" placeholder="6-digit code" required>
            <label>Create Password</label>
            <input type="password" name="password" required>
            <label>Last Period Start Date</label>
            <input type="date" name="last_period_date" value="<?= date('Y-m-d') ?>" required>
            <label>Average Cycle Length (Days)</label>
            <input type="number" name="cycle_length" value="28" min="20" max="45" required>
            <label>Period Duration (Days)</label>
            <input type="number" name="period_duration" value="5" min="2" max="10" required>
            <button class="btn" type="submit">Verify & Create Account</button>
        </form>
        <p id="auth-msg" style="color:red; text-align:center;"></p>
    </div>

    <script>
        function showAuth(type) {
            document.getElementById('login-form').style.display = type === 'login' ? 'block' : 'none';
            document.getElementById('signup-form').style.display = type === 'signup' ? 'block' : 'none';
            document.getElementById('tab-login').classList.toggle('active', type === 'login');
            document.getElementById('tab-signup').classList.toggle('active', type === 'signup');
        }
        async function sendOTP() {
            const phone = document.getElementById('reg_phone').value;
            const fd = new FormData();
            fd.append('action', 'send_otp');
            fd.append('phone', phone);
            const r = await fetch('api.php', { method: 'POST', body: fd });
            const d = await r.json();
            if (d.ok) {
                alert(d.demo_otp ? `DEMO MODE OTP: ${d.demo_otp}` : 'OTP sent via Arkesel!');
            } else {
                alert(d.error);
            }
        }
        async function handleRegister(e) {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append('action', 'register');
            const r = await fetch('api.php', { method: 'POST', body: fd });
            const d = await r.json();
            if (d.ok) location.reload();
            else document.getElementById('auth-msg').innerText = d.error;
        }
        async function handleLogin(e) {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append('action', 'login');
            const r = await fetch('api.php', { method: 'POST', body: fd });
            const d = await r.json();
            if (d.ok) location.reload();
            else document.getElementById('auth-msg').innerText = d.error;
        }
    </script>

<?php else: ?>
    <!-- LOGGED-IN APP -->
    <header>
        <h1>🌸 EasyFlow</h1>
        <div>
            <span>Hi, <?= htmlspecialchars($user['full_name']) ?></span>
            <a href="api.php?action=logout" style="color:white; margin-left:15px; font-weight:bold;">Logout</a>
        </div>
    </header>

    <div class="nav-tabs">
        <button class="active" onclick="openTab('dashboard', this)">Dashboard</button>
        <button onclick="openTab('calendar', this)">Monthly Calendar</button>
        <button onclick="openTab('year', this)">12-Month Outlook</button>
        <button onclick="openTab('settings', this)">Settings</button>
    </div>

    <!-- DASHBOARD -->
    <div id="tab-dashboard" class="tab-content">
        <div class="grid-4" id="summary-cards"></div>
        <div class="card" style="margin-top:20px;">
            <h3>Today's Log</h3>
            <form onsubmit="saveLog(event)">
                <input type="hidden" id="log_date" value="<?= date('Y-m-d') ?>">
                <label>Flow Intensity</label>
                <select id="flow_intensity">
                    <option value="none">None</option>
                    <option value="light">Light</option>
                    <option value="medium">Medium</option>
                    <option value="heavy">Heavy</option>
                </select>
                <label>Symptoms</label>
                <input type="text" id="symptoms" placeholder="e.g., cramps, headache, mood swing">
                <label>Notes</label>
                <textarea id="notes" rows="2"></textarea>
                <button class="btn" type="submit">Save Log</button>
            </form>
        </div>
    </div>

    <!-- MONTHLY CALENDAR -->
    <div id="tab-calendar" class="tab-content card" style="display:none;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <button class="btn btn-secondary" style="width:auto;" onclick="changeMonth(-1)">◀ Prev</button>
            <h3 id="cal-title"></h3>
            <button class="btn btn-secondary" style="width:auto;" onclick="changeMonth(1)">Next ▶</button>
        </div>
        <div class="legend" style="margin-top:12px;">
            <span><i class="dot" style="background:#ef4444;"></i>Period</span>
            <span><i class="dot" style="background:#f97316;"></i>Danger Zone</span>
            <span><i class="dot" style="background:#8b5cf6;"></i>Ovulation</span>
            <span><i class="dot" style="background:#10b981;"></i>Free/Safe</span>
        </div>
        <div class="calendar-grid" id="cal-grid"></div>
    </div>

    <!-- FULL YEAR OUTLOOK -->
    <div id="tab-year" class="tab-content" style="display:none;">
        <div class="year-grid" id="year-grid"></div>
    </div>

    <!-- SETTINGS -->
    <div id="tab-settings" class="tab-content card" style="display:none;">
        <h3>Update Cycle Settings</h3>
        <form onsubmit="updateSettings(event)">
            <label>Last Period Start Date</label>
            <input type="date" name="last_period_date" value="<?= $user['last_period_date'] ?>" required>
            <label>Average Cycle Length (Days)</label>
            <input type="number" name="cycle_length" value="<?= $user['cycle_length'] ?>" min="20" max="45" required>
            <label>Period Duration (Days)</label>
            <input type="number" name="period_duration" value="<?= $user['period_duration'] ?>" min="2" max="10" required>
            <button class="btn" type="submit">Save & Recalculate</button>
        </form>
    </div>

    <script>
        const userConfig = {
            lastPeriod: new Date("<?= $user['last_period_date'] ?>T00:00:00"),
            cycleLen: <?= intval($user['cycle_length']) ?>,
            periodDur: <?= intval($user['period_duration']) ?>
        };
        let currentView = new Date();

        function getDayType(date) {
            const diffDays = Math.floor((date - userConfig.lastPeriod) / (1000 * 60 * 60 * 24));
            const dayInCycle = ((diffDays % userConfig.cycleLen) + userConfig.cycleLen) % userConfig.cycleLen;
            const ovulationDay = userConfig.cycleLen - 14;

            if (dayInCycle < userConfig.periodDur) return 'period';
            if (dayInCycle === ovulationDay) return 'ovulation';
            if (dayInCycle >= ovulationDay - 5 && dayInCycle <= ovulationDay + 1) return 'danger';
            return 'safe';
        }

        function renderDashboard() {
            const today = new Date();
            today.setHours(0,0,0,0);
            const diffDays = Math.floor((today - userConfig.lastPeriod) / (1000 * 60 * 60 * 24));
            const dayInCycle = ((diffDays % userConfig.cycleLen) + userConfig.cycleLen) % userConfig.cycleLen;
            const daysToNext = userConfig.cycleLen - dayInCycle;
            const status = getDayType(today).toUpperCase();

            document.getElementById('summary-cards').innerHTML = `
                <div class="stat-card stat-period"><h4>Next Period</h4><h2>In ${daysToNext} Days</h2></div>
                <div class="stat-card stat-ovul"><h4>Cycle Day</h4><h2>Day ${dayInCycle + 1} / ${userConfig.cycleLen}</h2></div>
                <div class="stat-card stat-danger"><h4>Status Today</h4><h2>${status}</h2></div>
                <div class="stat-card stat-safe"><h4>Period Length</h4><h2>${userConfig.periodDur} Days</h2></div>
            `;
        }

        function renderCalendar() {
            const year = currentView.getFullYear(), month = currentView.getMonth();
            document.getElementById('cal-title').innerText = currentView.toLocaleString('default', { month: 'long', year: 'numeric' });
            const grid = document.getElementById('cal-grid');
            grid.innerHTML = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(d => `<strong>${d}</strong>`).join('');
            const firstDay = new Date(year, month, 1).getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();

            for (let i = 0; i < firstDay; i++) grid.innerHTML += '<div></div>';
            for (let d = 1; d <= daysInMonth; d++) {
                const dateObj = new Date(year, month, d);
                const type = getDayType(dateObj);
                grid.innerHTML += `<div class="cal-day ${type}">${d}</div>`;
            }
        }

        function renderYear() {
            const year = new Date().getFullYear();
            const container = document.getElementById('year-grid');
            container.innerHTML = '';
            for (let m = 0; m < 12; m++) {
                const mName = new Date(year, m, 1).toLocaleString('default', { month: 'long' });
                const firstDay = new Date(year, m, 1).getDay();
                const daysInMonth = new Date(year, m + 1, 0).getDate();
                let html = `<div class="mini-month"><h4>${mName} ${year}</h4><div class="mini-days">`;
                for (let i = 0; i < firstDay; i++) html += `<div></div>`;
                for (let d = 1; d <= daysInMonth; d++) {
                    const type = getDayType(new Date(year, m, d));
                    const colors = { period:'#fee2e2', danger:'#ffedd5', ovulation:'#ede9fe', safe:'#d1fae5' };
                    html += `<div style="background:${colors[type]}">${d}</div>`;
                }
                html += `</div></div>`;
                container.innerHTML += html;
            }
        }

        function changeMonth(step) { currentView.setMonth(currentView.getMonth() + step); renderCalendar(); }
        function openTab(id, btn) {
            document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
            document.getElementById('tab-' + id).style.display = 'block';
            document.querySelectorAll('.nav-tabs button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }

        async function updateSettings(e) {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append('action', 'update_settings');
            await fetch('api.php', { method: 'POST', body: fd });
            location.reload();
        }
        async function saveLog(e) {
            e.preventDefault();
            const fd = new FormData();
            fd.append('action', 'save_log');
            fd.append('log_date', document.getElementById('log_date').value);
            fd.append('flow_intensity', document.getElementById('flow_intensity').value);
            fd.append('symptoms', document.getElementById('symptoms').value);
            fd.append('notes', document.getElementById('notes').value);
            await fetch('api.php', { method: 'POST', body: fd });
            alert('Daily log saved!');
        }

        renderDashboard();
        renderCalendar();
        renderYear();
    </script>
<?php endif; ?>
</div>
</body>
</html>