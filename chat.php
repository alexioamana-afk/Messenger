<?php
require_once __DIR__ . '/config/config.php';
$user = requireAuth();
$db = getDB();
updateUserStatus($user['id'], 'online');
$stmt = $db->prepare("SELECT id,username,display_name,avatar_url,bio,status,is_admin FROM users WHERE id=?");
$stmt->execute([$user['id']]);
$me = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nexus Messenger</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#09090f;--surface:#111118;--surface2:#1a1a24;--surface3:#22222e;
  --border:rgba(255,255,255,0.07);--border2:rgba(255,255,255,0.12);
  --accent:#7c5cfc;--accent2:#c15cfc;--accent-glow:rgba(124,92,252,0.25);
  --text:#f0f0f8;--muted:#8888aa;--muted2:#5a5a7a;
  --success:#4ade80;--error:#f87171;--warn:#fbbf24;
  --msg-out:linear-gradient(135deg,#7c5cfc,#9d5cfc);
  --msg-in:var(--surface3);
  --radius:16px;--sidebar:300px;
}
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html,body{height:100%;overflow:hidden;background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif}
button{cursor:pointer;font-family:'DM Sans',sans-serif}
input,textarea{font-family:'DM Sans',sans-serif}
a{color:inherit;text-decoration:none}

/* ===== APP SHELL ===== */
.app{display:flex;height:100vh;position:relative}

/* ===== SIDEBAR ===== */
.sidebar{
  width:var(--sidebar);flex-shrink:0;
  background:var(--surface);border-right:1px solid var(--border);
  display:flex;flex-direction:column;height:100vh;
}
.sidebar-header{
  padding:18px 16px 14px;border-bottom:1px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;gap:10px;
}
.logo{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;letter-spacing:-0.5px;
  background:linear-gradient(135deg,var(--accent),var(--accent2));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.sidebar-actions{display:flex;gap:4px}
.icon-btn{
  width:34px;height:34px;border:none;background:transparent;color:var(--muted);
  border-radius:8px;display:flex;align-items:center;justify-content:center;
  font-size:16px;transition:all 0.15s;position:relative;
}
.icon-btn:hover{background:var(--surface2);color:var(--text)}
.badge{
  position:absolute;top:2px;right:2px;min-width:16px;height:16px;
  background:var(--error);border-radius:8px;font-size:9px;font-weight:600;
  color:#fff;display:flex;align-items:center;justify-content:center;padding:0 3px;
  display:none;
}
.badge.show{display:flex}

.search-wrap{padding:10px 12px;border-bottom:1px solid var(--border)}
.search-box{
  display:flex;align-items:center;gap:8px;background:var(--surface2);
  border:1px solid var(--border);border-radius:10px;padding:8px 12px;
}
.search-box input{background:none;border:none;outline:none;color:var(--text);width:100%;font-size:13px}
.search-box input::placeholder{color:var(--muted2)}
.search-icon{color:var(--muted2);font-size:13px;flex-shrink:0}

/* ===== TABS ===== */
.tabs{display:flex;border-bottom:1px solid var(--border);padding:0 12px;gap:2px}
.stab{
  flex:1;padding:10px 6px;border:none;background:transparent;color:var(--muted);
  font-size:12px;font-weight:500;border-bottom:2px solid transparent;
  transition:all 0.15s;display:flex;align-items:center;justify-content:center;gap:4px;
}
.stab.active{color:var(--accent);border-bottom-color:var(--accent)}
.stab:hover{color:var(--text)}

/* ===== CONVERSATIONS ===== */
.conv-list{flex:1;overflow-y:auto;padding:6px}
.conv-list::-webkit-scrollbar{width:3px}
.conv-list::-webkit-scrollbar-thumb{background:var(--border2);border-radius:2px}
.conv-item{
  display:flex;align-items:center;gap:10px;padding:10px 10px;
  border-radius:10px;cursor:pointer;transition:background 0.12s;position:relative;
}
.conv-item:hover{background:var(--surface2)}
.conv-item.active{background:rgba(124,92,252,0.12)}
.conv-item.active .conv-name{color:var(--accent)}
.avatar{width:40px;height:40px;border-radius:50%;object-fit:cover;background:var(--surface3);
  flex-shrink:0;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:16px;color:var(--accent)}
.avatar-wrap{position:relative;flex-shrink:0}
.status-dot{
  position:absolute;bottom:1px;right:1px;width:10px;height:10px;
  border-radius:50%;border:2px solid var(--surface);
}
.status-dot.online{background:var(--success)}
.status-dot.away{background:var(--warn)}
.status-dot.busy{background:var(--error)}
.status-dot.offline{background:var(--muted2)}
.conv-info{flex:1;min-width:0}
.conv-name{font-size:13px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:2px}
.conv-preview{font-size:11px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.conv-meta{display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex-shrink:0}
.conv-time{font-size:10px;color:var(--muted2)}
.unread-badge{background:var(--accent);color:#fff;border-radius:8px;font-size:10px;font-weight:600;padding:1px 6px;min-width:18px;text-align:center}

.empty-state{padding:30px 16px;text-align:center;color:var(--muted);font-size:13px}
.empty-state .emoji{font-size:32px;margin-bottom:8px}

/* ===== SIDEBAR BOTTOM ===== */
.sidebar-bottom{
  border-top:1px solid var(--border);padding:12px;
  display:flex;align-items:center;gap:10px;
}
.my-avatar{width:36px;height:36px;border-radius:50%;object-fit:cover;background:var(--surface3);
  cursor:pointer;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:15px;color:var(--accent);font-weight:600}
.my-name{flex:1;min-width:0}
.my-name strong{font-size:13px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.my-name span{font-size:11px;color:var(--muted)}
.status-select{background:none;border:none;color:var(--muted);font-size:11px;cursor:pointer;outline:none}

/* ===== MAIN CHAT ===== */
.chat-main{flex:1;display:flex;flex-direction:column;height:100vh;min-width:0;position:relative}
.chat-header{
  padding:14px 20px;border-bottom:1px solid var(--border);
  display:flex;align-items:center;gap:12px;background:var(--surface);flex-shrink:0;
}
.chat-header-info{flex:1;min-width:0}
.chat-header-info h3{font-size:15px;font-weight:500;margin-bottom:2px}
.chat-header-info span{font-size:11px;color:var(--muted)}
.chat-header-actions{display:flex;gap:4px}

.messages-area{flex:1;overflow-y:auto;padding:16px 20px;display:flex;flex-direction:column;gap:6px}
.messages-area::-webkit-scrollbar{width:4px}
.messages-area::-webkit-scrollbar-thumb{background:var(--border2);border-radius:2px}

/* Date separator */
.date-sep{text-align:center;margin:10px 0;position:relative}
.date-sep span{background:var(--surface2);color:var(--muted);font-size:11px;padding:4px 12px;border-radius:20px;position:relative;z-index:1}

/* Messages */
.msg-row{display:flex;align-items:flex-end;gap:8px;max-width:80%;animation:msgIn 0.2s ease}
.msg-row.out{margin-left:auto;flex-direction:row-reverse}
.msg-row.in{margin-right:auto}
@keyframes msgIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
.msg-avatar{width:28px;height:28px;border-radius:50%;background:var(--surface3);flex-shrink:0;
  display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:var(--accent)}
.msg-avatar img{width:100%;height:100%;border-radius:50%;object-fit:cover}
.msg-bubble{
  padding:10px 14px;border-radius:18px;max-width:100%;
  font-size:14px;line-height:1.5;word-break:break-word;position:relative;
}
.msg-row.out .msg-bubble{
  background:var(--msg-out);color:#fff;border-bottom-right-radius:4px;
}
.msg-row.in .msg-bubble{background:var(--surface2);color:var(--text);border-bottom-left-radius:4px}
.msg-time{font-size:10px;opacity:0.6;display:block;margin-top:4px;text-align:right}
.msg-row.in .msg-time{text-align:left}
.msg-read{font-size:10px;color:rgba(255,255,255,0.7)}

/* Image message */
.msg-image img{max-width:220px;max-height:200px;border-radius:12px;display:block;cursor:pointer;object-fit:cover}
/* File message */
.msg-file{display:flex;align-items:center;gap:10px;padding:2px 0;min-width:200px}
.msg-file-icon{font-size:24px}
.msg-file-info{flex:1;min-width:0}
.msg-file-name{font-size:13px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.msg-file-size{font-size:11px;opacity:0.6}
.msg-file a{font-size:11px;color:var(--accent)}
.msg-row.out .msg-file a{color:rgba(255,255,255,0.8)}

/* Reply quote */
.reply-quote{
  background:rgba(0,0,0,0.2);border-radius:8px;padding:6px 10px;
  margin-bottom:6px;border-left:3px solid rgba(255,255,255,0.3);font-size:12px;
}
.reply-quote .rq-sender{font-weight:600;margin-bottom:2px;opacity:0.8}
.reply-quote .rq-content{opacity:0.7;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

/* Context menu */
.ctx-menu{
  position:fixed;background:var(--surface2);border:1px solid var(--border2);
  border-radius:10px;padding:4px;z-index:1000;box-shadow:0 8px 30px rgba(0,0,0,0.4);
  min-width:140px;display:none;
}
.ctx-item{padding:8px 14px;font-size:13px;cursor:pointer;border-radius:7px;transition:background 0.1s;display:flex;align-items:center;gap:8px}
.ctx-item:hover{background:var(--surface3)}
.ctx-item.danger{color:var(--error)}

/* ===== INPUT AREA ===== */
.chat-input-area{border-top:1px solid var(--border);padding:14px 20px;background:var(--surface);flex-shrink:0}
.reply-bar{
  display:none;align-items:center;gap:8px;background:var(--surface2);
  border-radius:8px;padding:8px 12px;margin-bottom:10px;font-size:12px;color:var(--muted);
}
.reply-bar.show{display:flex}
.reply-bar strong{color:var(--text)}
.reply-bar-close{margin-left:auto;cursor:pointer;opacity:0.6;font-size:16px}
.input-row{display:flex;align-items:flex-end;gap:10px}
.input-box{
  flex:1;display:flex;align-items:flex-end;
  background:var(--surface2);border:1px solid var(--border);border-radius:14px;
  padding:10px 14px;gap:10px;transition:border-color 0.2s;
}
.input-box:focus-within{border-color:rgba(124,92,252,0.5)}
#msgInput{
  flex:1;background:none;border:none;outline:none;color:var(--text);
  font-size:14px;resize:none;max-height:120px;min-height:22px;line-height:1.5;
}
#msgInput::placeholder{color:var(--muted2)}
.attach-btn{background:none;border:none;color:var(--muted);font-size:18px;cursor:pointer;padding:0;flex-shrink:0;transition:color 0.15s}
.attach-btn:hover{color:var(--accent)}
#fileInput{display:none}
.send-btn{
  width:44px;height:44px;border:none;border-radius:12px;flex-shrink:0;
  background:linear-gradient(135deg,var(--accent),var(--accent2));
  color:#fff;font-size:18px;display:flex;align-items:center;justify-content:center;
  transition:all 0.2s;box-shadow:0 4px 15px var(--accent-glow);
}
.send-btn:hover{transform:scale(1.05)}
.send-btn:active{transform:scale(0.97)}

/* ===== WELCOME SCREEN ===== */
.chat-welcome{
  flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;
  gap:16px;color:var(--muted);text-align:center;padding:40px;
}
.chat-welcome .big-icon{font-size:64px;margin-bottom:10px}
.chat-welcome h2{font-family:'Syne',sans-serif;font-size:22px;color:var(--text)}

/* ===== PANELS (right side) ===== */
.panel{
  width:320px;flex-shrink:0;background:var(--surface);border-left:1px solid var(--border);
  display:none;flex-direction:column;height:100vh;overflow-y:auto;
}
.panel.show{display:flex}
.panel-header{padding:18px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.panel-header h3{font-size:15px;font-weight:600;flex:1}
.panel-close{background:none;border:none;color:var(--muted);font-size:20px;cursor:pointer;padding:0}
.panel-body{flex:1;padding:16px;overflow-y:auto;display:flex;flex-direction:column;gap:12px}

/* Profile panel */
.profile-avatar-wrap{text-align:center;margin-bottom:10px}
.profile-big-avatar{
  width:80px;height:80px;border-radius:50%;margin:0 auto 12px;
  display:flex;align-items:center;justify-content:center;font-size:32px;
  background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;font-weight:700;
  position:relative;cursor:pointer;
}
.profile-big-avatar img{width:100%;height:100%;border-radius:50%;object-fit:cover}
.avatar-edit-overlay{
  position:absolute;inset:0;border-radius:50%;background:rgba(0,0,0,0.5);
  display:flex;align-items:center;justify-content:center;font-size:18px;
  opacity:0;transition:opacity 0.2s;
}
.profile-big-avatar:hover .avatar-edit-overlay{opacity:1}
.profile-field{display:flex;flex-direction:column;gap:5px}
.profile-label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;font-weight:500}
.profile-input{
  background:var(--surface2);border:1px solid var(--border);color:var(--text);
  padding:10px 12px;border-radius:9px;font-size:13px;outline:none;width:100%;
  transition:border-color 0.2s;
}
.profile-input:focus{border-color:var(--accent)}
.profile-select{
  background:var(--surface2);border:1px solid var(--border);color:var(--text);
  padding:10px 12px;border-radius:9px;font-size:13px;outline:none;width:100%;
}
.save-btn{
  background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;
  border:none;border-radius:9px;padding:11px;font-size:13px;font-weight:600;
  width:100%;cursor:pointer;transition:all 0.2s;margin-top:4px;
}
.save-btn:hover{opacity:0.9}

/* Notification item */
.notif-item{
  display:flex;gap:10px;padding:10px;border-radius:10px;cursor:pointer;
  transition:background 0.12s;border:1px solid transparent;
}
.notif-item:hover{background:var(--surface2)}
.notif-item.unread{background:rgba(124,92,252,0.06);border-color:rgba(124,92,252,0.15)}
.notif-icon{width:36px;height:36px;border-radius:50%;background:var(--surface3);
  display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.notif-content{flex:1;min-width:0}
.notif-title{font-size:13px;font-weight:500;margin-bottom:2px}
.notif-body{font-size:12px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.notif-time{font-size:10px;color:var(--muted2);margin-top:3px}

/* Contacts panel */
.contact-item{display:flex;align-items:center;gap:10px;padding:10px;border-radius:10px;cursor:pointer;transition:background 0.12s}
.contact-item:hover{background:var(--surface2)}
.contact-actions{display:flex;gap:4px;margin-left:auto}
.ca-btn{padding:5px 10px;border:none;border-radius:7px;font-size:11px;font-weight:500;cursor:pointer;transition:all 0.15s}
.ca-accept{background:rgba(74,222,128,0.15);color:var(--success)}
.ca-accept:hover{background:rgba(74,222,128,0.25)}
.ca-decline{background:rgba(248,113,113,0.12);color:var(--error)}
.ca-decline:hover{background:rgba(248,113,113,0.2)}
.ca-chat{background:var(--surface3);color:var(--text)}
.ca-chat:hover{background:rgba(124,92,252,0.2);color:var(--accent)}

/* Search results */
.search-result-item{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;cursor:pointer;transition:background 0.12s}
.search-result-item:hover{background:var(--surface2)}
.add-btn{padding:5px 12px;border:1px solid var(--accent);border-radius:7px;font-size:11px;color:var(--accent);background:none;cursor:pointer;white-space:nowrap;transition:all 0.15s}
.add-btn:hover{background:var(--accent);color:#fff}
.add-btn:disabled{opacity:0.5;cursor:default}

/* Image lightbox */
.lightbox{position:fixed;inset:0;background:rgba(0,0,0,0.9);z-index:2000;display:none;align-items:center;justify-content:center}
.lightbox.show{display:flex}
.lightbox img{max-width:90vw;max-height:90vh;border-radius:8px;object-fit:contain}
.lightbox-close{position:absolute;top:20px;right:20px;color:#fff;font-size:30px;cursor:pointer;background:rgba(255,255,255,0.1);border:none;border-radius:50%;width:40px;height:40px;display:flex;align-items:center;justify-content:center}

/* Typing indicator */
.typing-indicator{display:none;align-items:center;gap:6px;padding:8px 14px;color:var(--muted);font-size:12px}
.typing-indicator.show{display:flex}
.typing-dots span{display:inline-block;width:6px;height:6px;border-radius:50%;background:var(--muted);animation:bounce 1.2s infinite;margin:0 1px}
.typing-dots span:nth-child(2){animation-delay:0.2s}
.typing-dots span:nth-child(3){animation-delay:0.4s}
@keyframes bounce{0%,60%,100%{transform:translateY(0)}30%{transform:translateY(-6px)}}

/* Toast */
.toast{
  position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(20px);
  background:var(--surface2);border:1px solid var(--border2);color:var(--text);
  padding:10px 20px;border-radius:10px;font-size:13px;z-index:3000;
  opacity:0;transition:all 0.3s;pointer-events:none;white-space:nowrap;
  box-shadow:0 8px 30px rgba(0,0,0,0.4);
}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}

/* Mobile overlay */
.mobile-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:99}
@media(max-width:768px){
  :root{--sidebar:100%}
  .sidebar{position:absolute;left:-100%;z-index:100;transition:left 0.3s}
  .sidebar.mobile-open{left:0}
  .mobile-overlay.show{display:block}
  .panel{position:absolute;right:-100%;z-index:100;transition:right 0.3s;width:100%}
  .panel.show{right:0}
  .hamburger{display:flex!important}
}
.hamburger{display:none;background:none;border:none;color:var(--text);font-size:20px;padding:0;align-items:center;justify-content:center;width:34px;height:34px}

/* Loading spinner */
.loading{display:flex;align-items:center;justify-content:center;padding:40px;color:var(--muted)}
.spinner{width:24px;height:24px;border:2px solid var(--border2);border-top-color:var(--accent);border-radius:50%;animation:spin 0.6s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}

/* File preview */
.file-preview{display:flex;align-items:center;gap:10px;background:var(--surface2);border-radius:10px;padding:10px 14px;margin-bottom:10px;display:none}
.file-preview.show{display:flex}
.fp-icon{font-size:22px}
.fp-info{flex:1;min-width:0}
.fp-name{font-size:13px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.fp-size{font-size:11px;color:var(--muted)}
.fp-remove{background:none;border:none;color:var(--muted);cursor:pointer;font-size:16px;padding:0}
</style>
</head>
<body>
<div class="toast" id="toast"></div>
<div class="mobile-overlay" id="mobileOverlay" onclick="closeMobile()"></div>
<div class="lightbox" id="lightbox" onclick="closeLightbox()">
  <button class="lightbox-close" onclick="closeLightbox()">✕</button>
  <img id="lightboxImg" src="" alt="">
</div>
<div class="ctx-menu" id="ctxMenu">
  <div class="ctx-item" onclick="ctxReply()">↩ Reply</div>
  <div class="ctx-item" onclick="ctxCopy()">📋 Copy</div>
  <div class="ctx-item danger" onclick="ctxDelete()">🗑 Delete</div>
</div>

<div class="app">
  <!-- ===== SIDEBAR ===== -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <span class="logo">⚡ Nexus</span>
      <div class="sidebar-actions">
        <button class="icon-btn" onclick="showPanel('contacts')" title="Contacts">👥<span class="badge" id="pendingBadge"></span></button>
        <button class="icon-btn" onclick="showPanel('notifications')" title="Notifications">🔔<span class="badge" id="notifBadge"></span></button>
        <?php if($me['is_admin']): ?><button class="icon-btn" onclick="location.href='admin/'" title="Admin">⚙️</button><?php endif; ?>
      </div>
    </div>

    <div class="search-wrap">
      <div class="search-box">
        <span class="search-icon">🔍</span>
        <input type="text" placeholder="Search or add contacts..." id="globalSearch" oninput="handleGlobalSearch(this.value)" autocomplete="off">
      </div>
    </div>

    <div class="tabs">
      <button class="stab active" onclick="switchSidebarTab('chats',this)">💬 Chats</button>
      <button class="stab" onclick="switchSidebarTab('contacts',this)">👥 Contacts</button>
    </div>

    <div class="conv-list" id="convList">
      <div class="loading"><div class="spinner"></div></div>
    </div>

    <div class="sidebar-bottom">
      <?php if($me['avatar_url']): ?>
        <img src="<?=htmlspecialchars($me['avatar_url'])?>" class="my-avatar" onclick="showPanel('profile')" alt="me">
      <?php else: ?>
        <div class="my-avatar" onclick="showPanel('profile')"><?=strtoupper(mb_substr($me['display_name'],0,1))?></div>
      <?php endif; ?>
      <div class="my-name">
        <strong><?=htmlspecialchars($me['display_name'])?></strong>
        <span>@<?=htmlspecialchars($me['username'])?></span>
      </div>
      <select class="status-select" onchange="setStatus(this.value)" id="myStatusSelect">
        <option value="online" <?=$me['status']==='online'?'selected':''?>>🟢</option>
        <option value="away" <?=$me['status']==='away'?'selected':''?>>🟡</option>
        <option value="busy" <?=$me['status']==='busy'?'selected':''?>>🔴</option>
        <option value="offline" <?=$me['status']==='offline'?'selected':''?>>⚫</option>
      </select>
      <button class="icon-btn" onclick="doLogout()" title="Sign out">🚪</button>
    </div>
  </aside>

  <!-- ===== CHAT MAIN ===== -->
  <main class="chat-main" id="chatMain">
    <div id="chatHeader" class="chat-header" style="display:none">
      <button class="hamburger" id="hamburger" onclick="openMobile()">☰</button>
      <div class="avatar-wrap">
        <div class="avatar" id="chatAvatar" style="width:38px;height:38px"></div>
        <div class="status-dot" id="chatStatusDot"></div>
      </div>
      <div class="chat-header-info">
        <h3 id="chatContactName">—</h3>
        <span id="chatContactStatus">offline</span>
      </div>
      <div class="chat-header-actions">
        <button class="icon-btn" onclick="showPanel('profile',currentContactId)" title="Profile">👤</button>
      </div>
    </div>

    <div class="chat-welcome" id="chatWelcome">
      <div class="big-icon">⚡</div>
      <h2>Nexus Messenger</h2>
      <p style="color:var(--muted);font-size:14px;max-width:300px">Select a conversation or add a new contact to start messaging.</p>
      <button class="save-btn" style="width:auto;padding:10px 24px" onclick="showPanel('contacts')">Find Contacts</button>
    </div>

    <div id="messagesArea" class="messages-area" style="display:none"></div>
    <div class="typing-indicator" id="typingIndicator">
      <div class="typing-dots"><span></span><span></span><span></span></div>
      <span id="typingName"></span> is typing...
    </div>

    <div class="chat-input-area" id="chatInputArea" style="display:none">
      <div class="reply-bar" id="replyBar">
        <span>↩</span>
        <div><strong id="replyToName"></strong><br><span id="replyToContent" style="font-size:11px"></span></div>
        <button class="reply-bar-close" onclick="clearReply()">✕</button>
      </div>
      <div class="file-preview" id="filePreview">
        <span class="fp-icon" id="fpIcon">📎</span>
        <div class="fp-info"><div class="fp-name" id="fpName"></div><div class="fp-size" id="fpSize"></div></div>
        <button class="fp-remove" onclick="clearFile()">✕</button>
      </div>
      <div class="input-row">
        <div class="input-box">
          <button class="attach-btn" onclick="document.getElementById('fileInput').click()" title="Attach file">📎</button>
          <input type="file" id="fileInput" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip" onchange="onFileSelect(this)">
          <textarea id="msgInput" placeholder="Type a message…" rows="1" oninput="autoResize(this)" onkeydown="handleKey(event)"></textarea>
        </div>
        <button class="send-btn" onclick="sendMessage()" title="Send">➤</button>
      </div>
    </div>
  </main>

  <!-- ===== SIDE PANELS ===== -->

  <!-- NOTIFICATIONS PANEL -->
  <div class="panel" id="panelNotifications">
    <div class="panel-header">
      <h3>🔔 Notifications</h3>
      <button onclick="markAllNotifRead()" style="background:none;border:none;color:var(--accent);font-size:12px;cursor:pointer">Mark all read</button>
      <button class="panel-close" onclick="hidePanel()">✕</button>
    </div>
    <div class="panel-body" id="notifList"><div class="loading"><div class="spinner"></div></div></div>
  </div>

  <!-- CONTACTS PANEL -->
  <div class="panel" id="panelContacts">
    <div class="panel-header">
      <h3>👥 Contacts</h3>
      <button class="panel-close" onclick="hidePanel()">✕</button>
    </div>
    <div class="panel-body">
      <div style="margin-bottom:4px">
        <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px">Find People</div>
        <div class="search-box" style="margin-bottom:8px"><span class="search-icon">🔍</span><input type="text" placeholder="Search by username or name" id="contactSearch" oninput="searchContacts(this.value)"></div>
        <div id="searchResults"></div>
      </div>
      <div>
        <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px">Pending Requests</div>
        <div id="pendingList"></div>
      </div>
      <div>
        <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px">My Contacts</div>
        <div id="contactList"></div>
      </div>
    </div>
  </div>

  <!-- PROFILE PANEL -->
  <div class="panel" id="panelProfile">
    <div class="panel-header">
      <h3>👤 Profile</h3>
      <button class="panel-close" onclick="hidePanel()">✕</button>
    </div>
    <div class="panel-body" id="profileBody">
      <div class="profile-avatar-wrap">
        <div class="profile-big-avatar" id="profileAvatarEl" onclick="document.getElementById('avatarInput').click()">
          <span id="profileAvatarInitial"></span>
          <div class="avatar-edit-overlay">✏️</div>
        </div>
        <input type="file" id="avatarInput" accept="image/*" style="display:none" onchange="uploadAvatar(this)">
        <div id="profileDisplayName" style="font-weight:600;font-size:16px;margin-bottom:4px"></div>
        <div id="profileUsername" style="font-size:13px;color:var(--muted)"></div>
      </div>
      <div class="profile-field"><label class="profile-label">Display Name</label><input class="profile-input" id="editDisplayName" type="text"></div>
      <div class="profile-field"><label class="profile-label">Bio</label><textarea class="profile-input" id="editBio" rows="3" style="resize:none"></textarea></div>
      <div class="profile-field"><label class="profile-label">Status</label>
        <select class="profile-select" id="editStatus">
          <option value="online">🟢 Online</option>
          <option value="away">🟡 Away</option>
          <option value="busy">🔴 Busy</option>
          <option value="offline">⚫ Offline</option>
        </select>
      </div>
      <div style="border-top:1px solid var(--border);padding-top:14px;margin-top:4px">
        <div style="font-size:12px;color:var(--muted);margin-bottom:10px;font-weight:500">Change Password</div>
        <div class="profile-field" style="margin-bottom:8px"><label class="profile-label">Current Password</label><input class="profile-input" id="editCurrentPw" type="password"></div>
        <div class="profile-field" style="margin-bottom:8px"><label class="profile-label">New Password</label><input class="profile-input" id="editNewPw" type="password"></div>
      </div>
      <button class="save-btn" onclick="saveProfile()">Save Changes</button>
      <div style="text-align:center;margin-top:8px">
        <div id="profileStats" style="font-size:12px;color:var(--muted);display:flex;gap:20px;justify-content:center;margin-top:10px"></div>
      </div>
    </div>
  </div>
</div>

<script>
const ME = {id:<?=$me['id']?>,username:'<?=addslashes($me['username'])?>',displayName:'<?=addslashes($me['display_name'])?>',isAdmin:<?=$me['is_admin']?>};
let currentContactId = null, currentContactName = '';
let lastMsgId = 0, pollTimer = null, convTimer = null, notifTimer = null, heartbeatTimer = null;
let replyToId = null, selectedFile = null;
let currentPanel = null;
let ctxMsgId = null, ctxMsgContent = '';
const API = {
  auth: 'api/auth.php', msg: 'api/messages.php',
  contacts: 'api/contacts.php', notif: 'api/notifications.php',
  profile: 'api/profile.php'
};

// ===== FETCH HELPER =====
async function api(url, method='GET', body=null, isForm=false) {
  const opts = {method, headers:{'X-Requested-With':'XMLHttpRequest'}};
  if (body && !isForm) { opts.headers['Content-Type']='application/json'; opts.body=JSON.stringify(body); }
  if (body && isForm) opts.body = body;
  try {
    const res = await fetch(url, opts);
    if (res.status===401) { location.href='index.php'; return null; }
    return await res.json();
  } catch(e) { return null; }
}

// ===== TOAST =====
function toast(msg, dur=3000) {
  const el=document.getElementById('toast');
  el.textContent=msg; el.classList.add('show');
  setTimeout(()=>el.classList.remove('show'),dur);
}

// ===== AVATAR HELPER =====
function avatarEl(name, url, size=40) {
  if (url) return `<img src="${url}" style="width:${size}px;height:${size}px;border-radius:50%;object-fit:cover">`;
  const initial = (name||'?').charAt(0).toUpperCase();
  return `<div style="width:${size}px;height:${size}px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));display:flex;align-items:center;justify-content:center;font-weight:600;font-size:${Math.floor(size*0.4)}px;color:#fff;flex-shrink:0">${initial}</div>`;
}

// ===== CONVERSATIONS =====
async function loadConversations() {
  const data = await api(API.msg+'?action=conversations');
  if (!data) return;
  const list = document.getElementById('convList');
  if (!data.conversations || !data.conversations.length) {
    list.innerHTML=`<div class="empty-state"><div class="emoji">💬</div><p>No conversations yet.<br>Add a contact to start!</p></div>`;
    return;
  }
  list.innerHTML = data.conversations.map(c=>{
    const preview = c.last_type==='image'?'📷 Photo':c.last_type==='file'?'📎 File':(c.last_message||'No messages yet');
    const isMe = c.last_sender_id==ME.id;
    return `<div class="conv-item${currentContactId==c.id?' active':''}" onclick="openChat(${c.id},'${escHtml(c.display_name)}','${escHtml(c.avatar_url||'')}','${c.status}')">
      <div class="avatar-wrap">
        ${avatarEl(c.display_name,c.avatar_url,40)}
        <div class="status-dot ${c.status||'offline'}"></div>
      </div>
      <div class="conv-info">
        <div class="conv-name">${escHtml(c.display_name)}</div>
        <div class="conv-preview">${isMe?'You: ':''}${escHtml(preview)}</div>
      </div>
      <div class="conv-meta">
        <span class="conv-time">${c.last_time?timeAgo(c.last_time):''}</span>
        ${c.unread_count>0?`<span class="unread-badge">${c.unread_count}</span>`:''}
      </div>
    </div>`;
  }).join('');
}

async function loadContactsList() {
  const data = await api(API.contacts+'?action=list&status=accepted');
  if (!data) return;
  const list = document.getElementById('contactList');
  if (!data.contacts||!data.contacts.length) { list.innerHTML=`<div class="empty-state" style="padding:16px 0"><p>No contacts yet</p></div>`; return; }
  list.innerHTML = data.contacts.map(c=>`
    <div class="contact-item">
      <div class="avatar-wrap">${avatarEl(c.display_name,c.avatar_url,36)}<div class="status-dot ${c.online_status||'offline'}" style="width:9px;height:9px"></div></div>
      <div style="flex:1;min-width:0"><div style="font-size:13px;font-weight:500">${escHtml(c.display_name)}</div><div style="font-size:11px;color:var(--muted)">@${escHtml(c.username)}</div></div>
      <div class="contact-actions">
        <button class="ca-btn ca-chat" onclick="openChat(${c.id},'${escHtml(c.display_name)}','${escHtml(c.avatar_url||'')}','${c.online_status}');hidePanel()">💬</button>
      </div>
    </div>`).join('');
}

async function loadPendingRequests() {
  const data = await api(API.contacts+'?action=pending');
  if (!data) return;
  const badge = document.getElementById('pendingBadge');
  if (data.requests&&data.requests.length) { badge.textContent=data.requests.length; badge.classList.add('show'); }
  else badge.classList.remove('show');
  const list = document.getElementById('pendingList');
  if (!list) return;
  if (!data.requests||!data.requests.length) { list.innerHTML=`<div class="empty-state" style="padding:8px 0"><p>No pending requests</p></div>`; return; }
  list.innerHTML = data.requests.map(r=>`
    <div class="contact-item">
      ${avatarEl(r.display_name,r.avatar_url,36)}
      <div style="flex:1;min-width:0"><div style="font-size:13px;font-weight:500">${escHtml(r.display_name)}</div><div style="font-size:11px;color:var(--muted)">@${escHtml(r.username)}</div></div>
      <div class="contact-actions">
        <button class="ca-btn ca-accept" onclick="respondContact(${r.contact_row_id},'accept')">✓</button>
        <button class="ca-btn ca-decline" onclick="respondContact(${r.contact_row_id},'decline')">✕</button>
      </div>
    </div>`).join('');
}

// ===== OPEN CHAT =====
function openChat(contactId, name, avatarUrl, status) {
  closeMobile();
  currentContactId = contactId; currentContactName = name;
  lastMsgId = 0;
  clearInterval(pollTimer);

  // Update header
  document.getElementById('chatHeader').style.display='flex';
  document.getElementById('chatWelcome').style.display='none';
  document.getElementById('messagesArea').style.display='flex';
  document.getElementById('chatInputArea').style.display='block';

  const av=document.getElementById('chatAvatar');
  if (avatarUrl) av.innerHTML=`<img src="${avatarUrl}" style="width:38px;height:38px;border-radius:50%;object-fit:cover">`;
  else { av.innerHTML=name.charAt(0).toUpperCase(); av.style.background='linear-gradient(135deg,var(--accent),var(--accent2))'; av.style.color='#fff'; av.style.display='flex'; av.style.alignItems='center'; av.style.justifyContent='center'; av.style.fontWeight='600'; }
  document.getElementById('chatContactName').textContent=name;
  document.getElementById('chatStatusDot').className='status-dot '+(status||'offline');
  document.getElementById('chatContactStatus').textContent = status||'offline';
  document.getElementById('msgInput').focus();

  // Mark active in sidebar
  document.querySelectorAll('.conv-item').forEach(el=>el.classList.remove('active'));

  fetchMessages(true);
  pollTimer = setInterval(()=>pollMessages(), 3000);
  loadConversations();
}

// ===== FETCH MESSAGES =====
async function fetchMessages(scroll=false) {
  const area = document.getElementById('messagesArea');
  if (scroll) area.innerHTML=`<div class="loading"><div class="spinner"></div></div>`;
  const data = await api(API.msg+`?action=get&contact_id=${currentContactId}`);
  if (!data) return;
  if (!data.messages) return;
  renderMessages(data.messages);
  if (data.messages.length) lastMsgId = Math.max(...data.messages.map(m=>m.id));
  if (scroll) area.scrollTop=area.scrollHeight;
}

function renderMessages(messages) {
  const area = document.getElementById('messagesArea');
  area.innerHTML='';
  let lastDate='';
  messages.forEach(m=>{
    const d=new Date(m.created_at).toLocaleDateString();
    if(d!==lastDate){ area.innerHTML+=`<div class="date-sep"><span>${d}</span></div>`; lastDate=d; }
    area.innerHTML+=buildMsgHTML(m);
  });
}

function buildMsgHTML(m) {
  const isOut = m.sender_id==ME.id;
  let content='';
  if (m.reply_content) content+=`<div class="reply-quote"><div class="rq-sender">${escHtml(m.reply_sender||'')}</div><div class="rq-content">${escHtml(m.reply_content)}</div></div>`;
  if (m.message_type==='image'&&m.file_url) content+=`<div class="msg-image"><img src="${escHtml(m.file_url)}" onclick="openLightbox('${escHtml(m.file_url)}')" loading="lazy"></div>`;
  else if (m.message_type==='file'&&m.file_url) content+=`<div class="msg-file"><span class="msg-file-icon">📎</span><div class="msg-file-info"><div class="msg-file-name">${escHtml(m.file_name||'File')}</div><div class="msg-file-size">${fmtSize(m.file_size)}</div></div><a href="${escHtml(m.file_url)}" target="_blank" download>⬇ Download</a></div>`;
  else content+=`<span>${escHtml(m.content||'')}</span>`;
  content+=`<span class="msg-time">${fmtTime(m.created_at)}${isOut?` <span class="msg-read">${m.is_read?'✓✓':'✓'}</span>`:''}</span>`;
  const av=isOut?'':avatarEl(m.sender_name,m.sender_avatar,28);
  return `<div class="msg-row ${isOut?'out':'in'}" data-id="${m.id}" data-content="${escHtml(m.content||m.file_name||'')}" oncontextmenu="showCtx(event,${m.id},'${escHtml(m.content||'')}')">
    ${!isOut?`<div class="msg-avatar">${av}</div>`:''}
    <div class="msg-bubble">${content}</div>
  </div>`;
}

// ===== POLL =====
async function pollMessages() {
  if (!currentContactId) return;
  const data = await api(API.msg+`?action=poll&contact_id=${currentContactId}&last_id=${lastMsgId}`);
  if (!data||!data.messages||!data.messages.length) return;
  const area=document.getElementById('messagesArea');
  const atBottom = area.scrollHeight-area.scrollTop-area.clientHeight < 80;
  data.messages.forEach(m=>{
    area.innerHTML+=buildMsgHTML(m);
    lastMsgId=Math.max(lastMsgId,m.id);
  });
  if (atBottom) area.scrollTop=area.scrollHeight;
}

// ===== SEND MESSAGE =====
async function sendMessage() {
  const input=document.getElementById('msgInput');
  const content=input.value.trim();
  if(!content && !selectedFile) return;

  const fd=new FormData();
  fd.append('action','send');
  fd.append('receiver_id',currentContactId);
  if(content) fd.append('content',content);
  if(replyToId) fd.append('reply_to',replyToId);
  if(selectedFile) fd.append('file',selectedFile);

  input.value=''; input.style.height='auto';
  clearReply(); clearFile();

  const data=await api(API.msg,'POST',fd,true);
  if(!data||!data.success){toast(data?.error||'Failed to send');return;}

  const area=document.getElementById('messagesArea');
  area.innerHTML+=buildMsgHTML(data.message);
  lastMsgId=Math.max(lastMsgId,data.message.id);
  area.scrollTop=area.scrollHeight;
  loadConversations();
}

// ===== FILE =====
function onFileSelect(input) {
  const file=input.files[0]; if(!file) return;
  selectedFile=file;
  const isImg=file.type.startsWith('image/');
  document.getElementById('fpIcon').textContent=isImg?'🖼️':'📎';
  document.getElementById('fpName').textContent=file.name;
  document.getElementById('fpSize').textContent=fmtSize(file.size);
  document.getElementById('filePreview').classList.add('show');
  input.value='';
}
function clearFile(){selectedFile=null;document.getElementById('filePreview').classList.remove('show')}

// ===== REPLY =====
function clearReply(){replyToId=null;document.getElementById('replyBar').classList.remove('show')}

// ===== KEYBOARD =====
function handleKey(e){
  if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();sendMessage()}
}
function autoResize(el){el.style.height='auto';el.style.height=Math.min(el.scrollHeight,120)+'px'}

// ===== CONTEXT MENU =====
function showCtx(e,id,content){
  e.preventDefault(); ctxMsgId=id; ctxMsgContent=content;
  const m=document.getElementById('ctxMenu');
  m.style.display='block';
  m.style.left=Math.min(e.clientX,window.innerWidth-160)+'px';
  m.style.top=Math.min(e.clientY,window.innerHeight-120)+'px';
}
document.addEventListener('click',()=>document.getElementById('ctxMenu').style.display='none');
function ctxReply(){
  replyToId=ctxMsgId;
  document.getElementById('replyToName').textContent='Message';
  document.getElementById('replyToContent').textContent=ctxMsgContent.substring(0,80);
  document.getElementById('replyBar').classList.add('show');
  document.getElementById('msgInput').focus();
}
function ctxCopy(){navigator.clipboard&&navigator.clipboard.writeText(ctxMsgContent);toast('Copied!')}
async function ctxDelete(){
  const data=await api(API.msg,'POST',{action:'delete',message_id:ctxMsgId});
  if(data?.success){fetchMessages();toast('Message deleted')}
}

// ===== SEARCH =====
let searchTimeout;
function handleGlobalSearch(q){
  clearTimeout(searchTimeout);
  if(!q.trim()){loadConversations();return}
  searchTimeout=setTimeout(()=>performSearch(q),400);
}
async function performSearch(q){
  const data=await api(API.contacts+`?action=search&q=${encodeURIComponent(q)}`);
  if(!data) return;
  const list=document.getElementById('convList');
  if(!data.users||!data.users.length){list.innerHTML=`<div class="empty-state"><div class="emoji">🔍</div><p>No results for "${escHtml(q)}"</p></div>`;return}
  list.innerHTML=data.users.map(u=>`
    <div class="search-result-item">
      ${avatarEl(u.display_name,u.avatar_url,36)}
      <div style="flex:1;min-width:0"><div style="font-size:13px;font-weight:500">${escHtml(u.display_name)}</div><div style="font-size:11px;color:var(--muted)">@${escHtml(u.username)}</div></div>
      ${u.contact_status==='accepted'?`<button class="ca-btn ca-chat" onclick="openChat(${u.id},'${escHtml(u.display_name)}','${escHtml(u.avatar_url||'')}','${u.status}')">💬</button>`:
       u.contact_status==='pending'?`<button class="add-btn" disabled>Pending</button>`:
       `<button class="add-btn" onclick="addContact(${u.id},this)">+ Add</button>`}
    </div>`).join('');
}

async function searchContacts(q){
  clearTimeout(searchTimeout);
  if(!q.trim()){document.getElementById('searchResults').innerHTML='';return}
  searchTimeout=setTimeout(async()=>{
    const data=await api(API.contacts+`?action=search&q=${encodeURIComponent(q)}`);
    if(!data) return;
    const el=document.getElementById('searchResults');
    if(!data.users||!data.users.length){el.innerHTML=`<div style="font-size:12px;color:var(--muted);padding:8px 0">No users found</div>`;return}
    el.innerHTML=data.users.map(u=>`
      <div class="search-result-item">
        ${avatarEl(u.display_name,u.avatar_url,32)}
        <div style="flex:1;min-width:0"><div style="font-size:12px;font-weight:500">${escHtml(u.display_name)}</div><div style="font-size:11px;color:var(--muted)">@${escHtml(u.username)}</div></div>
        ${u.contact_status==='accepted'?`<span style="font-size:11px;color:var(--success)">✓ Connected</span>`:
         u.contact_status==='pending'?`<span style="font-size:11px;color:var(--warn)">Pending</span>`:
         `<button class="add-btn" onclick="addContact(${u.id},this)">+ Add</button>`}
      </div>`).join('');
  },400);
}

async function addContact(id,btn){
  btn.disabled=true; btn.textContent='Sending…';
  const data=await api(API.contacts,'POST',{action:'request',contact_id:id});
  if(data?.success){btn.textContent='Sent ✓';toast('Request sent!')}
  else{btn.disabled=false;btn.textContent='+ Add';toast(data?.error||'Failed')}
}

async function respondContact(rowId,response){
  const data=await api(API.contacts,'POST',{action:'respond',contact_row_id:rowId,response});
  if(data?.success){toast(response==='accept'?'Contact accepted!':'Request declined');loadPendingRequests();loadContactsList();loadConversations()}
}

// ===== NOTIFICATIONS =====
async function loadNotifications(){
  const data=await api(API.notif+'?action=list');
  if(!data) return;
  const badge=document.getElementById('notifBadge');
  if(data.unread>0){badge.textContent=data.unread;badge.classList.add('show')}else badge.classList.remove('show');
  const list=document.getElementById('notifList');
  if(!list) return;
  if(!data.notifications||!data.notifications.length){list.innerHTML=`<div class="empty-state"><div class="emoji">🔔</div><p>No notifications</p></div>`;return}
  const icons={new_message:'💬',contact_request:'👋',contact_accepted:'✅',file_shared:'📎',system:'⚡'};
  list.innerHTML=data.notifications.map(n=>`
    <div class="notif-item${n.is_read?'':' unread'}" onclick="markNotifRead(${n.id})">
      <div class="notif-icon">${icons[n.type]||'🔔'}</div>
      <div class="notif-content">
        <div class="notif-title">${escHtml(n.title)}</div>
        <div class="notif-body">${escHtml(n.body)}</div>
        <div class="notif-time">${timeAgo(n.created_at)}</div>
      </div>
    </div>`).join('');
}
async function markNotifRead(id){await api(API.notif,'POST',{action:'mark_read',id})}
async function markAllNotifRead(){await api(API.notif,'POST',{action:'mark_read',id:'all'});loadNotifications()}
async function pollNotifs(){
  const data=await api(API.notif+'?action=unread_count');
  if(!data) return;
  const badge=document.getElementById('notifBadge');
  if(data.count>0){badge.textContent=data.count;badge.classList.add('show')}else badge.classList.remove('show');
}

// ===== PROFILE =====
async function loadProfile(userId=null){
  const url=userId?API.profile+`?action=get&user_id=${userId}`:API.profile+'?action=get';
  const data=await api(url);
  if(!data||!data.user) return;
  const u=data.user;
  document.getElementById('profileDisplayName').textContent=u.display_name;
  document.getElementById('profileUsername').textContent='@'+u.username;
  document.getElementById('profileAvatarInitial').textContent=u.display_name.charAt(0).toUpperCase();
  const el=document.getElementById('profileAvatarEl');
  if(u.avatar_url){el.innerHTML=`<img src="${u.avatar_url}" style="width:100%;height:100%;border-radius:50%;object-fit:cover"><div class="avatar-edit-overlay">✏️</div>`}
  document.getElementById('editDisplayName').value=u.display_name||'';
  document.getElementById('editBio').value=u.bio||'';
  document.getElementById('editStatus').value=u.status||'online';
  document.getElementById('profileStats').innerHTML=`<span>💬 ${u.messages_sent} msgs</span><span>👥 ${u.contact_count} contacts</span>`;
}

async function saveProfile(){
  const data=await api(API.profile,'POST',{
    action:'update',
    display_name:document.getElementById('editDisplayName').value,
    bio:document.getElementById('editBio').value,
    status:document.getElementById('editStatus').value,
    current_password:document.getElementById('editCurrentPw').value||undefined,
    new_password:document.getElementById('editNewPw').value||undefined,
  });
  if(data?.success){toast('Profile saved!');document.getElementById('editCurrentPw').value='';document.getElementById('editNewPw').value=''}
  else toast(data?.error||'Failed to save');
}

async function uploadAvatar(input){
  const file=input.files[0]; if(!file) return;
  const fd=new FormData(); fd.append('action','avatar'); fd.append('avatar',file);
  const data=await api(API.profile,'POST',fd,true);
  if(data?.success){toast('Avatar updated!');loadProfile();input.value=''}
  else toast(data?.error||'Upload failed');
}

async function setStatus(s){
  await api(API.profile,'POST',{action:'status',status:s});
  document.getElementById('myStatusSelect').value=s;
}

// ===== PANELS =====
function showPanel(name,userId=null){
  hidePanel(false);
  const panel=document.getElementById('panel'+name.charAt(0).toUpperCase()+name.slice(1));
  if(!panel) return;
  panel.classList.add('show'); currentPanel=name;
  if(name==='notifications') loadNotifications();
  if(name==='contacts'){loadContactsList();loadPendingRequests()}
  if(name==='profile') loadProfile(userId===ME.id||!userId?null:userId);
  if(window.innerWidth<=768){document.getElementById('mobileOverlay').classList.add('show')}
}
function hidePanel(resetOverlay=true){
  document.querySelectorAll('.panel').forEach(p=>p.classList.remove('show'));
  currentPanel=null;
  if(resetOverlay)document.getElementById('mobileOverlay').classList.remove('show');
}

// ===== SIDEBAR TABS =====
function switchSidebarTab(tab,btn){
  document.querySelectorAll('.stab').forEach(t=>t.classList.remove('active'));
  btn.classList.add('active');
  if(tab==='chats') loadConversations();
  else if(tab==='contacts'){
    const list=document.getElementById('convList');
    list.innerHTML=`<div class="loading"><div class="spinner"></div></div>`;
    loadContactsList().then(()=>{});
    // show contacts in conv list space
    loadContactsList();
  }
}

// ===== MOBILE =====
function openMobile(){
  document.getElementById('sidebar').classList.add('mobile-open');
  document.getElementById('mobileOverlay').classList.add('show');
}
function closeMobile(){
  document.getElementById('sidebar').classList.remove('mobile-open');
  if(!currentPanel) document.getElementById('mobileOverlay').classList.remove('show');
}

// ===== LIGHTBOX =====
function openLightbox(url){document.getElementById('lightboxImg').src=url;document.getElementById('lightbox').classList.add('show')}
function closeLightbox(){document.getElementById('lightbox').classList.remove('show')}

// ===== LOGOUT =====
async function doLogout(){
  await api(API.auth,'POST',{action:'logout'});
  location.href='index.php';
}

// ===== UTILS =====
function escHtml(s){return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#x27;')}
function timeAgo(ts){
  const diff=(Date.now()-new Date(ts))/1000;
  if(diff<60) return 'just now';
  if(diff<3600) return Math.floor(diff/60)+'m';
  if(diff<86400) return Math.floor(diff/3600)+'h';
  return Math.floor(diff/86400)+'d';
}
function fmtTime(ts){return new Date(ts).toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}
function fmtSize(b){if(!b)return'';if(b<1024)return b+' B';if(b<1048576)return(b/1024).toFixed(1)+' KB';return(b/1048576).toFixed(1)+' MB'}

// ===== INIT =====
loadConversations();
loadPendingRequests();
convTimer=setInterval(loadConversations,8000);
notifTimer=setInterval(pollNotifs,5000);
heartbeatTimer=setInterval(()=>api(API.profile,'POST',{action:'heartbeat'}),30000);
pollNotifs();

// Add hamburger to header on mobile
document.querySelector('.chat-header .hamburger');
</script>
</body>
</html>
