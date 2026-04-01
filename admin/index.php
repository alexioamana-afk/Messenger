<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$db = getDB();

// Stats
$stats = $db->query("SELECT * FROM admin_stats")->fetch();
$recentUsers = $db->query("SELECT id,username,display_name,avatar_url,email,status,created_at,last_seen,is_active FROM users ORDER BY created_at DESC LIMIT 20")->fetchAll();
$recentMessages = $db->query("SELECT m.id,m.content,m.message_type,m.created_at,s.display_name AS sender,r.display_name AS receiver FROM messages m JOIN users s ON s.id=m.sender_id JOIN users r ON r.id=m.receiver_id ORDER BY m.created_at DESC LIMIT 20")->fetchAll();

// Messages per day (last 7 days)
$msgChart = $db->query("SELECT DATE(created_at) AS d, COUNT(*) AS c FROM messages WHERE created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY d")->fetchAll();
$userChart = $db->query("SELECT DATE(created_at) AS d, COUNT(*) AS c FROM users WHERE created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY d")->fetchAll();
$totalStorage = $db->query("SELECT SUM(file_size) AS total FROM files")->fetchColumn();
$totalFiles = $db->query("SELECT COUNT(*) FROM files")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Nexus Messenger</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root{--bg:#09090f;--surface:#111118;--surface2:#1a1a24;--surface3:#22222e;--border:rgba(255,255,255,0.07);--border2:rgba(255,255,255,0.12);--accent:#7c5cfc;--accent2:#c15cfc;--text:#f0f0f8;--muted:#8888aa;--success:#4ade80;--error:#f87171;--warn:#fbbf24}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif;min-height:100vh}
.layout{display:flex;min-height:100vh}
.sidebar{width:220px;background:var(--surface);border-right:1px solid var(--border);padding:24px 16px;display:flex;flex-direction:column;gap:4px;flex-shrink:0}
.logo{font-family:'Syne',sans-serif;font-size:16px;font-weight:700;background:linear-gradient(135deg,var(--accent),var(--accent2));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;margin-bottom:20px;padding:0 8px}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:9px;font-size:13px;color:var(--muted);cursor:pointer;text-decoration:none;transition:all 0.15s}
.nav-item:hover,.nav-item.active{background:rgba(124,92,252,0.12);color:var(--accent)}
.nav-back{margin-top:auto;border-top:1px solid var(--border);padding-top:12px}
.main{flex:1;padding:28px 32px;overflow-y:auto}
h1{font-family:'Syne',sans-serif;font-size:24px;font-weight:700;margin-bottom:6px}
.subtitle{color:var(--muted);font-size:13px;margin-bottom:28px}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:16px;margin-bottom:28px}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:20px;transition:border-color 0.2s}
.stat-card:hover{border-color:rgba(124,92,252,0.3)}
.stat-icon{font-size:24px;margin-bottom:10px}
.stat-val{font-family:'Syne',sans-serif;font-size:28px;font-weight:700;margin-bottom:4px}
.stat-label{font-size:12px;color:var(--muted)}
.stat-card.accent .stat-val{color:var(--accent)}
.stat-card.green .stat-val{color:var(--success)}
.stat-card.red .stat-val{color:var(--error)}
.stat-card.warn .stat-val{color:var(--warn)}
.section{background:var(--surface);border:1px solid var(--border);border-radius:14px;margin-bottom:20px;overflow:hidden}
.section-header{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.section-header h2{font-size:15px;font-weight:600}
.section-body{padding:0}
table{width:100%;border-collapse:collapse;font-size:13px}
th{padding:10px 16px;text-align:left;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:0.5px;font-weight:500;border-bottom:1px solid var(--border)}
td{padding:11px 16px;border-bottom:1px solid var(--border)}
tr:last-child td{border-bottom:none}
tr:hover td{background:rgba(255,255,255,0.02)}
.status-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 8px;border-radius:20px;font-size:11px;font-weight:500}
.pill-online{background:rgba(74,222,128,0.12);color:var(--success)}
.pill-away{background:rgba(251,191,36,0.12);color:var(--warn)}
.pill-offline{background:rgba(136,136,170,0.12);color:var(--muted)}
.pill-busy{background:rgba(248,113,113,0.12);color:var(--error)}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px}
@media(max-width:900px){.grid2{grid-template-columns:1fr}}
.chart-wrap{padding:20px}
canvas{width:100%!important}
.action-btn{padding:5px 12px;border:1px solid var(--border2);border-radius:7px;background:none;color:var(--muted);font-size:11px;cursor:pointer;transition:all 0.15s}
.action-btn:hover{border-color:var(--error);color:var(--error)}
.action-btn.primary{border-color:var(--accent);color:var(--accent)}
.action-btn.primary:hover{background:var(--accent);color:#fff}
.badge{display:inline-flex;align-items:center;justify-content:center;background:var(--surface3);border-radius:6px;padding:2px 8px;font-size:11px;color:var(--muted)}
</style>
</head>
<body>
<div class="layout">
  <nav class="sidebar">
    <div class="logo">⚡ Nexus Admin</div>
    <a href="#overview" class="nav-item active">📊 Overview</a>
    <a href="#users" class="nav-item">👥 Users</a>
    <a href="#messages" class="nav-item">💬 Messages</a>
    <a href="#files" class="nav-item">📎 Files</a>
    <div class="nav-back">
      <a href="../chat.php" class="nav-item">← Back to App</a>
    </div>
  </nav>

  <main class="main">
    <h1>Dashboard</h1>
    <div class="subtitle">Real-time Nexus Messenger analytics & monitoring</div>

    <!-- Stats Grid -->
    <div class="stats-grid" id="overview">
      <div class="stat-card accent">
        <div class="stat-icon">👥</div>
        <div class="stat-val"><?=number_format($stats['total_users']??0)?></div>
        <div class="stat-label">Total Users</div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon">🟢</div>
        <div class="stat-val"><?=number_format($stats['online_users']??0)?></div>
        <div class="stat-label">Online Now</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">🌅</div>
        <div class="stat-val"><?=number_format($stats['new_users_today']??0)?></div>
        <div class="stat-label">New Users Today</div>
      </div>
      <div class="stat-card accent">
        <div class="stat-icon">💬</div>
        <div class="stat-val"><?=number_format($stats['total_messages']??0)?></div>
        <div class="stat-label">Total Messages</div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon">📩</div>
        <div class="stat-val"><?=number_format($stats['messages_today']??0)?></div>
        <div class="stat-label">Messages Today</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">📎</div>
        <div class="stat-val"><?=number_format($totalFiles??0)?></div>
        <div class="stat-label">Files Shared</div>
      </div>
      <div class="stat-card warn">
        <div class="stat-icon">💾</div>
        <div class="stat-val"><?=round(($totalStorage??0)/1048576,1)?> MB</div>
        <div class="stat-label">Storage Used</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">🤝</div>
        <div class="stat-val"><?=number_format($stats['total_connections']??0)?></div>
        <div class="stat-label">Connections</div>
      </div>
    </div>

    <!-- Charts -->
    <div class="grid2">
      <div class="section">
        <div class="section-header"><h2>Messages (Last 7 Days)</h2></div>
        <div class="chart-wrap"><canvas id="msgChart" height="160"></canvas></div>
      </div>
      <div class="section">
        <div class="section-header"><h2>New Users (Last 7 Days)</h2></div>
        <div class="chart-wrap"><canvas id="userChart" height="160"></canvas></div>
      </div>
    </div>

    <!-- Users Table -->
    <div class="section" id="users">
      <div class="section-header">
        <h2>Recent Users</h2>
        <span class="badge"><?=$stats['total_users']??0?> total</span>
      </div>
      <div class="section-body">
        <table>
          <thead><tr><th>User</th><th>Email</th><th>Status</th><th>Joined</th><th>Last Seen</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach($recentUsers as $u): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <div style="width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#7c5cfc,#c15cfc);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:600;color:#fff;flex-shrink:0">
                  <?php if($u['avatar_url']): ?><img src="<?=htmlspecialchars($u['avatar_url'])?>" style="width:100%;height:100%;border-radius:50%;object-fit:cover"><?php else: echo strtoupper(mb_substr($u['display_name'],0,1)); endif; ?>
                </div>
                <div>
                  <div style="font-size:13px;font-weight:500"><?=htmlspecialchars($u['display_name'])?></div>
                  <div style="font-size:11px;color:var(--muted)">@<?=htmlspecialchars($u['username'])?></div>
                </div>
              </div>
            </td>
            <td style="color:var(--muted);font-size:12px"><?=htmlspecialchars($u['email'])?></td>
            <td><span class="status-pill pill-<?=htmlspecialchars($u['status']??'offline')?>"><?=htmlspecialchars($u['status']??'offline')?></span></td>
            <td style="color:var(--muted);font-size:12px"><?=date('M j, Y',strtotime($u['created_at']))?></td>
            <td style="color:var(--muted);font-size:12px"><?=timeAgo($u['last_seen']??$u['created_at'])?></td>
            <td>
              <form method="post" style="display:inline" onsubmit="return confirm('Toggle this user?')">
                <input type="hidden" name="toggle_user" value="<?=$u['id']?>">
                <input type="hidden" name="active" value="<?=$u['is_active']?0:1?>">
                <button type="submit" class="action-btn"><?=$u['is_active']?'Suspend':'Activate'?></button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Messages Table -->
    <div class="section" id="messages">
      <div class="section-header">
        <h2>Recent Messages</h2>
        <span class="badge"><?=$stats['total_messages']??0?> total</span>
      </div>
      <div class="section-body">
        <table>
          <thead><tr><th>From</th><th>To</th><th>Content</th><th>Type</th><th>Time</th></tr></thead>
          <tbody>
          <?php foreach($recentMessages as $m): ?>
          <tr>
            <td style="font-size:13px"><?=htmlspecialchars($m['sender'])?></td>
            <td style="font-size:13px"><?=htmlspecialchars($m['receiver'])?></td>
            <td style="color:var(--muted);font-size:12px;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
              <?=htmlspecialchars(mb_substr($m['content']??'['.strtoupper($m['message_type']).']',0,80))?>
            </td>
            <td><span class="badge"><?=htmlspecialchars($m['message_type'])?></span></td>
            <td style="color:var(--muted);font-size:12px"><?=timeAgo($m['created_at'])?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Auto-refresh notice -->
    <div style="text-align:center;color:var(--muted);font-size:12px;padding:20px">
      ↻ Dashboard auto-refreshes every 30 seconds &nbsp;|&nbsp; <span id="lastRefresh"></span>
    </div>
  </main>
</div>

<?php
// Handle suspend/activate
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['toggle_user'])) {
    $db->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([$_POST['active'],$_POST['toggle_user']]);
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
const chartDefaults = {
  responsive:true, maintainAspectRatio:false,
  plugins:{legend:{display:false}},
  scales:{
    x:{grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#8888aa',font:{size:11}}},
    y:{grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#8888aa',font:{size:11},precision:0}}
  }
};

const msgData = <?=json_encode($msgChart)?>;
const userData = <?=json_encode($userChart)?>;

new Chart(document.getElementById('msgChart'),{
  type:'bar',
  data:{
    labels:msgData.map(r=>r.d),
    datasets:[{data:msgData.map(r=>r.c),backgroundColor:'rgba(124,92,252,0.5)',borderColor:'#7c5cfc',borderWidth:2,borderRadius:6}]
  },
  options:{...chartDefaults,plugins:{...chartDefaults.plugins}}
});

new Chart(document.getElementById('userChart'),{
  type:'line',
  data:{
    labels:userData.map(r=>r.d),
    datasets:[{data:userData.map(r=>r.c),borderColor:'#4ade80',backgroundColor:'rgba(74,222,128,0.1)',tension:0.4,fill:true,borderWidth:2,pointRadius:4,pointBackgroundColor:'#4ade80'}]
  },
  options:{...chartDefaults}
});

document.getElementById('lastRefresh').textContent='Last refresh: '+new Date().toLocaleTimeString();
setTimeout(()=>location.reload(),30000);
</script>
</body>
</html>
