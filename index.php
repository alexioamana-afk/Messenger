<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nexus Messenger — Connect Instantly</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,400&display=swap" rel="stylesheet">
<style>
:root {
  --bg: #09090f;
  --surface: #111118;
  --surface2: #1a1a24;
  --border: rgba(255,255,255,0.08);
  --accent: #7c5cfc;
  --accent2: #c15cfc;
  --accent-glow: rgba(124,92,252,0.3);
  --text: #f0f0f8;
  --muted: #8888aa;
  --success: #4ade80;
  --error: #f87171;
  --radius: 14px;
}
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif;overflow:hidden}

/* --- Animated Background --- */
.bg-mesh {
  position:fixed;inset:0;z-index:0;
  background: radial-gradient(ellipse 80% 60% at 20% 30%, rgba(124,92,252,0.15) 0%, transparent 60%),
              radial-gradient(ellipse 60% 80% at 80% 70%, rgba(193,92,252,0.1) 0%, transparent 60%),
              var(--bg);
}
.bg-grid {
  position:fixed;inset:0;z-index:0;
  background-image: linear-gradient(rgba(124,92,252,0.04) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(124,92,252,0.04) 1px, transparent 1px);
  background-size:60px 60px;
}
.orb {
  position:fixed;border-radius:50%;filter:blur(80px);z-index:0;pointer-events:none;
  animation:float 8s ease-in-out infinite;
}
.orb1{width:400px;height:400px;background:rgba(124,92,252,0.12);top:-100px;left:-100px;animation-delay:0s}
.orb2{width:300px;height:300px;background:rgba(193,92,252,0.1);bottom:-50px;right:-50px;animation-delay:3s}
@keyframes float{0%,100%{transform:translate(0,0)}50%{transform:translate(20px,20px)}}

/* --- Layout --- */
.page {
  position:relative;z-index:1;
  display:flex;height:100vh;
}
.hero {
  flex:1;display:flex;flex-direction:column;justify-content:center;padding:60px;
  background: linear-gradient(135deg, rgba(124,92,252,0.05) 0%, transparent 100%);
  border-right:1px solid var(--border);
}
@media(max-width:860px){.hero{display:none}}
.hero-logo{display:flex;align-items:center;gap:14px;margin-bottom:60px}
.logo-icon{
  width:48px;height:48px;border-radius:14px;
  background:linear-gradient(135deg,var(--accent),var(--accent2));
  display:flex;align-items:center;justify-content:center;font-size:22px;
  box-shadow:0 0 30px var(--accent-glow);
}
.logo-text{font-family:'Syne',sans-serif;font-size:22px;font-weight:700;letter-spacing:-0.5px}
.hero h1{font-family:'Syne',sans-serif;font-size:clamp(36px,4vw,56px);font-weight:800;
  line-height:1.1;letter-spacing:-2px;margin-bottom:20px}
.hero h1 span{background:linear-gradient(135deg,var(--accent),var(--accent2));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.hero p{color:var(--muted);font-size:17px;line-height:1.7;max-width:420px;margin-bottom:50px}
.feature-list{display:flex;flex-direction:column;gap:18px}
.feature{display:flex;align-items:center;gap:14px;color:var(--muted);font-size:14px}
.feature-dot{width:8px;height:8px;border-radius:50%;background:var(--accent);flex-shrink:0;box-shadow:0 0 10px var(--accent-glow)}
.feature strong{color:var(--text)}

/* --- Auth Panel --- */
.auth-panel {
  width:460px;min-width:320px;display:flex;flex-direction:column;justify-content:center;
  padding:50px 50px;overflow-y:auto;
}
@media(max-width:860px){.auth-panel{width:100%;padding:30px 24px}}

.tabs{display:flex;gap:4px;background:var(--surface2);border-radius:12px;padding:4px;margin-bottom:36px}
.tab{flex:1;padding:10px;border:none;background:transparent;color:var(--muted);font-family:'DM Sans',sans-serif;
  font-size:14px;font-weight:500;cursor:pointer;border-radius:9px;transition:all 0.2s}
.tab.active{background:var(--accent);color:#fff;box-shadow:0 4px 15px var(--accent-glow)}

.auth-title{font-family:'Syne',sans-serif;font-size:26px;font-weight:700;margin-bottom:6px}
.auth-subtitle{color:var(--muted);font-size:14px;margin-bottom:30px}

.form{display:none;flex-direction:column;gap:16px}
.form.active{display:flex}

.field{display:flex;flex-direction:column;gap:6px}
.field label{font-size:12px;font-weight:500;color:var(--muted);letter-spacing:0.5px;text-transform:uppercase}
.field input,.field textarea{
  background:var(--surface2);border:1px solid var(--border);color:var(--text);
  padding:13px 16px;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:15px;
  transition:all 0.2s;outline:none;width:100%;
}
.field input:focus,.field textarea:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-glow)}
.field input::placeholder,.field textarea::placeholder{color:var(--muted)}

.btn{
  padding:14px;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;
  font-size:15px;font-weight:600;cursor:pointer;transition:all 0.2s;width:100%;
  display:flex;align-items:center;justify-content:center;gap:8px;
}
.btn-primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;box-shadow:0 4px 20px var(--accent-glow)}
.btn-primary:hover{transform:translateY(-1px);box-shadow:0 8px 30px var(--accent-glow)}
.btn-primary:active{transform:translateY(0)}
.btn:disabled{opacity:0.6;cursor:not-allowed;transform:none!important}

.alert{padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:4px;display:none}
.alert.error{background:rgba(248,113,113,0.12);border:1px solid rgba(248,113,113,0.3);color:var(--error)}
.alert.success{background:rgba(74,222,128,0.1);border:1px solid rgba(74,222,128,0.3);color:var(--success)}

.divider{display:flex;align-items:center;gap:12px;color:var(--muted);font-size:12px}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border)}

.input-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
@media(max-width:400px){.input-row{grid-template-columns:1fr}}

.spinner{
  width:16px;height:16px;border:2px solid rgba(255,255,255,0.3);
  border-top-color:#fff;border-radius:50%;animation:spin 0.6s linear infinite;display:none;
}
@keyframes spin{to{transform:rotate(360deg)}}

.stats{display:flex;gap:20px;margin-top:auto;padding-top:30px;border-top:1px solid var(--border)}
.stat{text-align:center}
.stat-num{font-family:'Syne',sans-serif;font-size:22px;font-weight:700;color:var(--text)}
.stat-label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px}
</style>
</head>
<body>
<div class="bg-mesh"></div>
<div class="bg-grid"></div>
<div class="orb orb1"></div>
<div class="orb orb2"></div>

<div class="page">
  <!-- Hero Side -->
  <div class="hero">
    <div class="hero-logo">
      <div class="logo-icon">⚡</div>
      <span class="logo-text">Nexus Messenger</span>
    </div>
    <h1>Connect.<br><span>Communicate.</span><br>Collaborate.</h1>
    <p>A secure, lightning-fast messaging platform with file sharing, real-time notifications, and seamless contact management.</p>
    <div class="feature-list">
      <div class="feature"><div class="feature-dot"></div><span><strong>Real-time messaging</strong> with instant delivery</span></div>
      <div class="feature"><div class="feature-dot"></div><span><strong>File & image sharing</strong> up to 10MB per file</span></div>
      <div class="feature"><div class="feature-dot"></div><span><strong>Smart notifications</strong> so you never miss a message</span></div>
      <div class="feature"><div class="feature-dot"></div><span><strong>Secure authentication</strong> with encrypted sessions</span></div>
      <div class="feature"><div class="feature-dot"></div><span><strong>Contact management</strong> with request system</span></div>
    </div>
    <div class="stats" id="stats">
      <div class="stat"><div class="stat-num" id="statUsers">–</div><div class="stat-label">Users</div></div>
      <div class="stat"><div class="stat-num" id="statMessages">–</div><div class="stat-label">Messages</div></div>
      <div class="stat"><div class="stat-num" id="statOnline">–</div><div class="stat-label">Online Now</div></div>
    </div>
  </div>

  <!-- Auth Panel -->
  <div class="auth-panel">
    <div class="tabs">
      <button class="tab active" onclick="switchTab('login')">Sign In</button>
      <button class="tab" onclick="switchTab('register')">Create Account</button>
    </div>

    <!-- Alerts -->
    <div class="alert error" id="alertError"></div>
    <div class="alert success" id="alertSuccess"></div>

    <!-- Login Form -->
    <div class="form active" id="formLogin">
      <div class="auth-title">Welcome back</div>
      <div class="auth-subtitle">Sign in to your Nexus account</div>
      <div class="field">
        <label>Email or Username</label>
        <input type="text" id="loginIdentifier" placeholder="you@example.com" autocomplete="username">
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" id="loginPassword" placeholder="••••••••" autocomplete="current-password">
      </div>
      <button class="btn btn-primary" onclick="doLogin()" id="btnLogin">
        <span class="spinner" id="spinnerLogin"></span>
        <span id="btnLoginText">Sign In</span>
      </button>
      <div class="divider">or</div>
      <div style="text-align:center;color:var(--muted);font-size:13px">
        No account? <a href="#" onclick="switchTab('register')" style="color:var(--accent)">Create one free</a>
      </div>
    </div>

    <!-- Register Form -->
    <div class="form" id="formRegister">
      <div class="auth-title">Create account</div>
      <div class="auth-subtitle">Join Nexus Messenger today</div>
      <div class="input-row">
        <div class="field">
          <label>First Name</label>
          <input type="text" id="regFirstName" placeholder="Alice">
        </div>
        <div class="field">
          <label>Last Name</label>
          <input type="text" id="regLastName" placeholder="Johnson">
        </div>
      </div>
      <div class="field">
        <label>Username</label>
        <input type="text" id="regUsername" placeholder="alice_j">
      </div>
      <div class="field">
        <label>Email</label>
        <input type="email" id="regEmail" placeholder="alice@example.com">
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" id="regPassword" placeholder="Min. 8 characters">
      </div>
      <button class="btn btn-primary" onclick="doRegister()" id="btnRegister">
        <span class="spinner" id="spinnerRegister"></span>
        <span id="btnRegisterText">Create Account</span>
      </button>
      <div style="text-align:center;color:var(--muted);font-size:12px">
        Already have an account? <a href="#" onclick="switchTab('login')" style="color:var(--accent)">Sign in</a>
      </div>
    </div>
  </div>
</div>

<script>
function switchTab(tab) {
  document.querySelectorAll('.tab').forEach((t,i) => t.classList.toggle('active', (i===0&&tab==='login')||(i===1&&tab==='register')));
  document.getElementById('formLogin').classList.toggle('active', tab==='login');
  document.getElementById('formRegister').classList.toggle('active', tab==='register');
  hideAlerts();
}

function showAlert(msg, type) {
  hideAlerts();
  const el = document.getElementById(type==='error'?'alertError':'alertSuccess');
  el.textContent = msg; el.style.display='block';
}
function hideAlerts() {
  document.getElementById('alertError').style.display='none';
  document.getElementById('alertSuccess').style.display='none';
}

function setLoading(btn, spinner, text, loading) {
  document.getElementById(btn).disabled = loading;
  document.getElementById(spinner).style.display = loading?'block':'none';
  document.getElementById(text).textContent = loading ? 'Please wait...' : (btn==='btnLogin'?'Sign In':'Create Account');
}

async function doLogin() {
  hideAlerts();
  const identifier = document.getElementById('loginIdentifier').value.trim();
  const password = document.getElementById('loginPassword').value;
  if (!identifier || !password) return showAlert('Please fill in all fields.','error');
  setLoading('btnLogin','spinnerLogin','btnLoginText',true);
  try {
    const res = await fetch('api/auth.php', {
      method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
      body: JSON.stringify({action:'login', identifier, password})
    });
    const data = await res.json();
    if (data.success) { showAlert('Login successful! Redirecting...','success'); setTimeout(()=>location.href='chat.php',800); }
    else showAlert(data.error||'Login failed','error');
  } catch(e) { showAlert('Network error. Please try again.','error'); }
  setLoading('btnLogin','spinnerLogin','btnLoginText',false);
}

async function doRegister() {
  hideAlerts();
  const firstName = document.getElementById('regFirstName').value.trim();
  const lastName = document.getElementById('regLastName').value.trim();
  const username = document.getElementById('regUsername').value.trim();
  const email = document.getElementById('regEmail').value.trim();
  const password = document.getElementById('regPassword').value;
  if (!firstName||!username||!email||!password) return showAlert('Please fill in all required fields.','error');
  if (password.length < 8) return showAlert('Password must be at least 8 characters.','error');
  setLoading('btnRegister','spinnerRegister','btnRegisterText',true);
  try {
    const res = await fetch('api/auth.php', {
      method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
      body: JSON.stringify({action:'register', firstName, lastName, username, email, password})
    });
    const data = await res.json();
    if (data.success) { showAlert('Account created! Redirecting...','success'); setTimeout(()=>location.href='chat.php',800); }
    else showAlert(data.error||'Registration failed','error');
  } catch(e) { showAlert('Network error. Please try again.','error'); }
  setLoading('btnRegister','spinnerRegister','btnRegisterText',false);
}

// Enter key support
document.addEventListener('keydown', e => {
  if (e.key==='Enter') {
    if (document.getElementById('formLogin').classList.contains('active')) doLogin();
    else doRegister();
  }
});

// Load stats
async function loadStats() {
  try {
    const res = await fetch('api/stats.php');
    const data = await res.json();
    if (data.total_users) {
      document.getElementById('statUsers').textContent = data.total_users;
      document.getElementById('statMessages').textContent = data.total_messages || 0;
      document.getElementById('statOnline').textContent = data.online_users || 0;
    }
  } catch(e) {}
}
loadStats();
setInterval(loadStats, 15000);
</script>
</body>
</html>
