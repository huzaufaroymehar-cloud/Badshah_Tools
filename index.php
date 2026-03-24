<?php
session_start();
$file = 'tools.json';
$settings_file = 'settings.json';
$stats_file = 'stats.json'; 
$correct_password = "Roy333"; 
$developer_name = "BADSHAH HACKER"; 

// Initialize Files
if (!file_exists($file)) { file_put_contents($file, json_encode([])); }
if (!file_exists($settings_file)) { 
    file_put_contents($settings_file, json_encode(['wa_chan' => 'https://whatsapp.com/channel/0029VbBWysw4tRrvuME7DK1P'])); 
}
if (!file_exists($stats_file)) { file_put_contents($stats_file, json_encode(['total_views' => 0, 'visitors' => []])); }

$tools = json_decode(file_get_contents($file), true);
$settings = json_decode(file_get_contents($settings_file), true);
$stats = json_decode(file_get_contents($stats_file), true);

// --- Visitor Tracking ---
if (!isset($_GET['admin']) && !isset($_SESSION['viewed'])) {
    $stats['total_views']++;
    $visitor_ip = $_SERVER['REMOTE_ADDR'];
    $time = date("Y-m-d H:i:s");
    array_unshift($stats['visitors'], ["ip" => $visitor_ip, "time" => $time]);
    $stats['visitors'] = array_slice($stats['visitors'], 0, 50); 
    file_put_contents($stats_file, json_encode($stats));
    $_SESSION['viewed'] = true; 
}

$is_admin = isset($_GET['admin']);
$toast = "";

if ($is_admin) {
    if (isset($_POST['login'])) {
        if ($_POST['pass'] === $correct_password) { $_SESSION['auth'] = true; $toast = "Access Granted!"; }
        else { $toast = "Invalid Password!"; }
    }
    if (isset($_GET['logout'])) { session_destroy(); header("Location: index.php"); exit; }

    if (isset($_SESSION['auth'])) {
        if (isset($_POST['save_settings'])) {
            $settings['wa_chan'] = $_POST['wa_chan']; // Ab sirf Channel link save hoga
            file_put_contents($settings_file, json_encode($settings));
            $toast = "Settings Updated!";
        }
        if (isset($_POST['save_tool'])) {
            $new_tool = ['id' => $_POST['id'] ?: time(), 'name' => $_POST['name'], 'link' => $_POST['link'], 'icon' => $_POST['icon'], 'type' => $_POST['type']];
            if ($_POST['id']) {
                foreach ($tools as $key => $t) { if ($t['id'] == $_POST['id']) $tools[$key] = $new_tool; }
            } else { $tools[] = $new_tool; }
            file_put_contents($file, json_encode(array_values($tools)));
            $toast = "Tool Saved!";
        }
        if (isset($_GET['del'])) {
            $tools = array_filter($tools, function($t) { return $t['id'] != $_GET['del']; });
            file_put_contents($file, json_encode(array_values($tools)));
            $toast = "Tool Removed!";
        }
    }
}
$edit_data = null;
if (isset($_GET['edit']) && isset($_SESSION['auth'])) {
    foreach ($tools as $t) { if ($t['id'] == $_GET['edit']) $edit_data = $t; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BADSHAH TOOLS</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root { --bg: #050505; --neon: #00d4ff; --shadow: rgba(0, 212, 255, 0.4); }
        body { background: var(--bg); font-family: 'Orbitron', sans-serif; color: #fff; min-height: 100vh; display: flex; flex-direction: column; }
        .neon-text { color: var(--neon); text-shadow: 0 0 15px var(--neon); }
        .tool-card { background: #0f172a; border: 1px solid #1e293b; border-radius: 20px; padding: 20px; display: flex; flex-direction: column; align-items: center; text-decoration: none !important; transition: 0.4s; height: 160px; margin-bottom: 10px; }
        .tool-card:hover { border-color: var(--neon); box-shadow: 0 0 20px var(--shadow); transform: translateY(-5px); }
        .icon-box { width: 60px; height: 60px; background: #1e293b; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin-bottom: 12px; border: 1px solid #334155; }
        .icon-box img { max-width: 70%; filter: drop-shadow(0 0 5px var(--neon)); }
        .tool-name { font-size: 0.75rem; font-weight: 700; color: #fff; text-align: center; text-transform: uppercase; letter-spacing: 1px; }
        .btn-neon { background: transparent; border: 2px solid var(--neon); color: var(--neon); font-weight: 700; border-radius: 12px; padding: 10px; transition: 0.3s; box-shadow: 0 0 10px var(--shadow); }
        .btn-neon:hover { background: var(--neon); color: #000; box-shadow: 0 0 25px var(--neon); }
        .inp { width: 100%; padding: 12px; margin: 8px 0; border: 1px solid #1e293b; border-radius: 10px; background: #0f172a; color: #fff; outline: none; transition: 0.3s; }
        .inp:focus { border-color: var(--neon); box-shadow: 0 0 10px var(--shadow); }
        .log-container { max-height: 250px; overflow-y: auto; background: #0a0a0a; border-radius: 10px; padding: 10px; border: 1px solid #222; }
        .log-entry { font-size: 0.7rem; border-bottom: 1px solid #222; padding: 5px 0; display: flex; justify-content: space-between; }
        footer { margin-top: auto; padding: 20px; text-align: center; border-top: 1px solid #1e293b; background: #050505; width: 100%; }
        .dev-name { font-size: 0.8rem; letter-spacing: 2px; color: #888; }
        .dev-name span { color: var(--neon); font-weight: bold; }
        #toast { visibility: hidden; min-width: 200px; background: var(--neon); color: #000; font-weight: bold; text-align: center; border-radius: 10px; padding: 10px; position: fixed; z-index: 999; left: 50%; bottom: 30px; transform: translateX(-50%); }
        #toast.show { visibility: visible; animation: fadein 0.5s, fadeout 0.5s 2.5s; }
        @keyframes fadein { from {bottom: 0; opacity: 0;} to {bottom: 30px; opacity: 1;} }
        @keyframes fadeout { from {bottom: 30px; opacity: 1;} to {bottom: 0; opacity: 0;} }
    </style>
</head>
<body>

<div id="toast"><?= $toast ?></div>

<?php if (!$is_admin): ?>
    <div class="container py-5 flex-grow-1" style="max-width: 600px;">
        <div class="text-center mb-5">
            <h1 class="neon-text" style="font-weight:900; letter-spacing:3px; font-size: 2rem;">BADSHAH MOD</h1>
            <p style="font-size:0.65rem; color:#aaa; letter-spacing: 2px;">TOTAL SYSTEM VISITS: <span class="neon-text"><?= $stats['total_views'] ?></span></p>
            
            <a href="<?= $settings['wa_chan'] ?>" target="_blank" class="btn btn-neon mt-2 w-100">
                <i class="bi bi-broadcast me-2"></i> JOIN WHATSAPP CHANNEL
            </a>
        </div>

        <input type="text" id="toolSearch" class="inp" placeholder="Search for tools..." onkeyup="filter()">
        
        <div id="grid" class="row g-3 mt-3">
            <?php foreach($tools as $t): ?>
            <div class="col-6 item">
                <a href="<?= $t['link'] ?>" target="_blank" class="tool-card">
                    <div class="icon-box"><img src="<?= $t['icon'] ?>" onerror="this.src='https://cdn-icons-png.flaticon.com/512/1243/1243420.png'"></div>
                    <span class="tool-name"><?= $t['name'] ?></span>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

<?php else: ?>
    <div class="container py-5 flex-grow-1" style="max-width: 600px;">
        <div class="p-4 rounded-4" style="background:#0f172a; border: 1px solid var(--neon);">
            <?php if (!isset($_SESSION['auth'])): ?>
                <h3 class="text-center neon-text mb-4">ADMIN LOGIN</h3>
                <form method="POST">
                    <input type="password" name="pass" class="inp" placeholder="Enter Admin Password" required>
                    <button name="login" class="btn btn-neon w-100 mt-3">DASHBOARD ACCESS</button>
                </form>
            <?php else: ?>
                <div class="text-center mb-4">
                    <div class="p-3 border border-info rounded">
                        <h2 class="neon-text m-0"><?= $stats['total_views'] ?></h2>
                        <small class="text-info">TOTAL WEBSITE VIEWS</small
                        