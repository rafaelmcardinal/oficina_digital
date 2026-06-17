<?php
// includes/sidebar.php
include_once __DIR__.'/../../config/Config.php';
include_once __DIR__.'/../../policies/Auth.php';

Config::load();
$env = Config::get('app.env');
$diagxteamLink = Config::get('app.diagxteam_link', 'https://www.diagxteam.com');
$loginLink = Config::get('app.login_link', '/login');
if($env != "local"){
  if (session_status() === PHP_SESSION_NONE) {
    session_name('DIAGXTEAMSESSID');
    ini_set('session.cookie_domain', '.diagxteam.com');
    ini_set('session.cookie_secure', 1);
    ini_set('session.cookie_samesite', 'None');
  }
}
$uid = Auth::requireAuth();

$uid = Auth::userId();

$stylesheet = __DIR__.'./../assets/css/sidebar.css';
?>

<!-- === SIDEBAR COMPONENT === -->

<!-- Include sidebar CSS -->
<link rel="stylesheet" href="view/assets/css/sidebar.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Bootstrap JS (optional, for interactive components like modals, dropdowns, tooltips) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Sidebar Toggle Button -->
<button class="sidebar-toggle" id="sidebarToggle">☰</button>

<!-- Sidebar -->
<div class="sidebar" id="appSidebar">
  <h2>Oficina Digital</h2>
  <a href="dashboard"><span class="material-symbols-outlined menu-icon" aria-hidden="true">dashboard</span><span class="menu-label">Dashboard</span></a>
  <a href="<?= htmlspecialchars($diagxteamLink, ENT_QUOTES, 'UTF-8') ?>"><span class="material-symbols-outlined menu-icon" aria-hidden="true">home</span><span class="menu-label">DiagXTeam</span></a>
  <a href="clientes"><span class="material-symbols-outlined menu-icon" aria-hidden="true">groups</span><span class="menu-label">Clientes</span></a>
  <a href="veiculos"><span class="material-symbols-outlined menu-icon" aria-hidden="true">directions_car</span><span class="menu-label">Veículos</span></a>
  <a href="casos"><span class="material-symbols-outlined menu-icon" aria-hidden="true">build</span><span class="menu-label">Casos de Reparação</span></a>
  <!-- <a href="settings.php"><span class="material-symbols-outlined menu-icon" aria-hidden="true">settings</span><span class="menu-label">Settings</span></a> -->
</div>


