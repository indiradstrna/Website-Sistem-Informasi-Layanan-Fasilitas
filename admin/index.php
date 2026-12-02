<?php
// ============================================================
// admin/index.php — Dashboard Admin
// Setara dengan: app/admin/page.tsx
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin', 'superadmin', 'super admin');
require_once __DIR__ . '/../includes/layout.php';

$session   = getSession();
$userName  = $session['fullName'];
$userRole  = $session['role'];
$userLogin = $session['username'];
$userDept  = $session['department'] ?? '';
$userEmpId = $_SESSION['employee_id'] ?? 0;
$userRoleTitle = $_SESSION['role_title'] ?? '';
if (empty($userRoleTitle) && $userEmpId) {
    $stmtEmpTitle = $conn->prepare("SELECT role_title, department FROM employees WHERE id = ?");
    if ($stmtEmpTitle) {
        $stmtEmpTitle->bind_param("i", $userEmpId);
        $stmtEmpTitle->execute();
        $resEmpTitle = $stmtEmpTitle->get_result()->fetch_assoc();
        if ($resEmpTitle) {
            $userRoleTitle = $resEmpTitle['role_title'] ?? '';
            if (empty($userDept)) $userDept = $resEmpTitle['department'] ?? '';
        }
        $stmtEmpTitle->close();
    }
}

renderPageHead('Dashboard Admin');
?>

<style>
/* Notif Dropdown */

/* Notif Dropdown */
/* Notif Dropdown */
.card-shadow {
  box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15) !important;
}
.card-header-stats {
  background-color: #f8f9fc;
  border-bottom: 1px solid #e3e6f0;
  padding: 0.75rem 1.25rem;
}
.text-primary-stats {
  color: #4e73df !important;
}
.text-success-stats {
  color: #1cc88a !important;
}
.text-info-stats {
  color: #36b9cc !important;
}
.text-warning-stats {
  color: #f6c23e !important;
}
.font-weight-bold-stats {
  font-weight: 700 !important;
}
.notif-dropdown {
  position: absolute;
  top: 100%;
  right: -50px;
  width: 340px;
  background: #fff;
  border: 1px solid #e3e6f0;
  border-radius: 0.35rem;
  box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
  margin-top: 1.15rem;
  display: none;
  z-index: 1060;
  overflow: hidden;
}
.notif-dropdown::after {
  content: '';
  position: absolute;
  top: -10px;
  right: 58px;
  border-left: 10px solid transparent;
  border-right: 10px solid transparent;
  border-bottom: 10px solid #fff;
}
.notif-dropdown.open {
  display: block;
  animation: slideDown .2s ease-out;
}
@keyframes slideDown {
  from { opacity: 0; transform: translateY(-8px); }
  to { opacity: 1; transform: translateY(0); }
}
.notif-header {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #fff;
}
.notif-header h3 {
  font-size: 0.85rem;
  font-weight: 700;
  margin: 0;
  color: #1e293b;
}
.notif-header .count {
  font-size: 0.8rem;
  color: #64748b;
}
.notif-list {
  max-height: 400px;
  overflow-y: auto;
  overflow-x: hidden;
}
.notif-list::-webkit-scrollbar {
  width: 5px;
}
.notif-list::-webkit-scrollbar-thumb {
  background: #e3e6f0;
  border-radius: 10px;
}
.notif-item {
  padding: 0.85rem 1.25rem;
  border-bottom: 1px solid #f1f5f9;
  cursor: pointer;
  transition: all 0.2s;
  display: block;
  width: 100%;
  text-decoration: none !important;
}
.notif-item:hover {
  background: #f8fafc;
}
.notif-item:last-child {
  border-bottom: none;
}
.notif-item-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.4rem;
}
.notif-type-badge {
  padding: 0.15rem 0.5rem;
  border-radius: 0.25rem;
  font-size: 0.6rem;
  font-weight: 800;
  text-transform: uppercase;
  background: #eff6ff;
  color: #2563eb;
}
.notif-date {
  font-size: 0.75rem;
  color: #94a3b8;
}
.notif-title {
  font-weight: 700;
  font-size: 0.85rem;
  color: #334155;
  margin-bottom: 0.25rem;
  line-height: 1.3;
  display: block;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.notif-subtitle {
  font-size: 0.72rem;
  color: #858796;
}

/* Global Minimalist UI Polishing */
.sidebar-menu-item {
  border-radius: 10px;
  margin: 0.2rem 0.75rem;
  padding: 0.65rem 1rem;
  color: #64748b;
  font-weight: 600;
  font-size: 0.875rem;
  transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
  border: 1px solid transparent;
}

.sidebar-menu-item:hover {
  background: #f1f5f9;
  color: #0f172a;
  transform: translateX(4px);
}

.sidebar-menu-item.active {
  background: #fff;
  color: var(--color-emerald-600);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
  border-color: #f1f5f9;
}

/* Topbar & Profile Refinements */
/* Removed redundant topbar classes - already in style.css */
.topbar-user-name {
  font-size: 0.8rem;
  font-weight: 700;
  color: #5a5c69;
}
#notif-badge {
  position: absolute;
  top: 1px;
  right: 1px;
  font-size: 0.6rem;
  padding: 2px 4px;
  min-width: 16px;
  height: 16px;
  border: 1px solid #fff;
  border-radius: 999px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-weight: 800;
  line-height: 1;
}
.chart-tooltip {
  position: fixed;
  display: none;
  background: rgba(0, 0, 0, 0.85);
  color: #fff;
  padding: 0.5rem 0.75rem;
  border-radius: 4px;
  font-size: 0.75rem;
  pointer-events: none;
  z-index: 10000;
  box-shadow: 0 4px 12px rgba(0,0,0,0.3);
  line-height: 1.4;
  white-space: nowrap;
}
</style>

  <!-- TOPBAR -->
  <div class="topbar">
    <div class="topbar-content">
      <div class="topbar-left">
        <div class="topbar-logo">
          <img src="../assets/img/logo.png" alt="SEAMEO BIOTROP" />
        </div>
        <button class="btn btn-ghost btn-sm" id="sidebar-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Toggle Sidebar">☰</button>
        <span class="topbar-title" id="page-title">Admin Dashboard</span>
      </div>
      <div class="topbar-user">
        <div style="display:flex; align-items:center;">
          <!-- Notifications -->
          <div id="notification-area" style="cursor:pointer; position:relative; display:flex; align-items:center; padding: 0.5rem; color: #d1d3e2;" onclick="toggleNotifDropdown(event)">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
            <span id="notif-badge" class="nav-badge-count" style="display:none; background-color: #e74a3b;">0</span>
            
            <div id="notif-dropdown" class="notif-dropdown">
              <div class="notif-header">
                <h3>Notifikasi Pengajuan</h3>
                <span class="count" id="notif-header-count">0 Baru</span>
              </div>
              <div id="notif-list" class="notif-list">
                <!-- Items rendered by JS -->
              </div>
            </div>
          </div>

          <div class="topbar-divider"></div>

          <!-- User Info -->
          <div class="topbar-user-link" onclick="switchView('profile')">
            <span class="topbar-user-name"><?= htmlspecialchars($userName) ?></span>
            <div class="user-avatar-sm">
              <?= strtoupper(mb_substr($userName, 0, 1)) ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

<div class="app-layout">

  <?php renderSidebar($userRole, 'dashboard', $userName, '../'); ?>

  <!-- Sidebar Overlay for Mobile -->
  <div class="sidebar-overlay" onclick="document.getElementById('sidebar').classList.remove('open')"></div>

  <!-- MAIN CONTENT -->
  <div class="main-content">

    <!-- PAGE CONTENT -->
    <div class="page-content">
      <div class="page-content-inner" id="view-container">
        <!-- JS will render the active view here -->
        <div style="text-align:center;padding:3rem;color:var(--color-slate-400);">
          <div class="spinner" style="border-color:rgba(16,185,129,.2);border-top-color:var(--color-emerald-600);width:2.5rem;height:2.5rem;"></div>
          <p style="margin-top:1rem;">Memuat data...</p>
        </div>
      </div>
    </div>
  </div>
</div>


<!-- ===== MODAL: ADD/EDIT USER ===== -->
<div class="modal-overlay" id="modal-user">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="modal-user-title">Tambah User</h3>
      <button class="modal-close modal-close-btn">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <form id="user-form">
        <input type="hidden" id="edit-user-id" name="id" value="" />
        <div class="grid-2">
          <div class="form-group" style="grid-column: 1/3;">
            <label class="form-label" for="user-employee-id">Pilih Karyawan *</label>
            <select id="user-employee-id" name="employee_id" class="form-select" required onchange="onEmployeeSelect(this)">
              <option value="">-- Pilih Karyawan --</option>
            </select>
            <p style="font-size:0.75rem; color:var(--color-slate-500); margin-top:0.25rem;">NIP/NIK karyawan ini akan otomatis menjadi Username login.</p>
          </div>
          <div class="form-group">
            <label class="form-label" for="user-fullname">Nama Lengkap Akun *</label>
            <input type="text" id="user-fullname" name="full_name" class="form-input" required placeholder="Contoh: Admin Utama" />
          </div>
          <div class="form-group">
            <label class="form-label" for="user-role">Role Akses *</label>
            <select id="user-role" name="role" class="form-select" required>
              <option value="user">User Standar</option>
              <option value="admin">Administrator</option>
              <option value="supervisor">Supervisor FMD</option>
              <option value="pic_repair">PIC Repair</option>
              <option value="managerFMD">Manager FMD</option>
              <option value="bod">BOD / Director</option>
              <option value="ppk">PPK</option>
              <option value="managerFAD">Manager FAD</option>
              <option value="bendahara">Bendahara</option>
            </select>
          </div>
          <div class="form-group" style="grid-column: 1/3;">
            <label class="form-label" for="user-password">Password Login <span id="pw-hint" style="font-weight:400;color:var(--color-slate-400);">(wajib isi)</span></label>
            <input type="password" id="user-password" name="password" class="form-input" placeholder="••••••••" />
          </div>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline modal-close-btn">Batal</button>
      <button class="btn btn-primary" onclick="submitUserForm()">Simpan</button>
    </div>
  </div>
</div>

<!-- ===== MODAL: RAB (Budget) ===== -->
<div class="modal-overlay" id="modal-rab">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3 class="modal-title">Input RAB (Rincian Anggaran Biaya)</h3>
      <button class="modal-close modal-close-btn">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="rab-jenis" value="Tidak memungkinkan dikerjakan sendiri (pihak ketiga/vendor)">
      <div class="grid-3" style="margin-bottom:1rem;">
        <div class="form-group" style="grid-column:1/3;">
          <label class="form-label">Nama Item</label>
          <input type="text" id="rab-item-name" class="form-input" placeholder="Contoh: Cat Tembok" />
        </div>
        <div class="form-group">
          <label class="form-label">Qty</label>
          <input type="number" id="rab-item-qty" class="form-input" value="1" min="1" />
        </div>
        <div class="form-group">
          <label class="form-label">Harga Satuan (Rp)</label>
          <input type="number" id="rab-item-price" class="form-input" value="0" min="0" />
        </div>
        <div style="display:flex;align-items:flex-end;">
          <button class="btn btn-primary btn-full" onclick="addRabItem()">+ Tambah</button>
        </div>
      </div>
      <div class="rab-table-wrap">
        <table>
          <thead><tr><th>Item</th><th style="text-align:right">Qty</th><th style="text-align:right">Harga</th><th style="text-align:right">Total</th><th></th></tr></thead>
          <tbody id="rab-table-body"><tr><td colspan="5" style="text-align:center;color:var(--color-slate-400);padding:1.5rem;">Belum ada item</td></tr></tbody>
        </table>
      </div>
      <div style="margin-top:1rem;text-align:right;font-weight:700;font-size:1rem;">
        Total RAB: <span id="rab-total" style="color:var(--color-blue-600);">Rp 0</span>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline modal-close-btn">Batal</button>
      <button class="btn btn-primary" onclick="submitRAB()">Diteruskan ke Manager FMD</button>
    </div>
  </div>
</div>

<!-- ===== MODAL: FORM GUDANG ===== -->
<div class="modal-overlay" id="modal-gudang">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3 class="modal-title">Form Pengerjaan Sendiri</h3>
      <button class="modal-close modal-close-btn">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div class="form-group" style="margin-bottom:1rem;">
        <label class="form-label">Jenis Pengerjaan</label>
        <select id="gudang-jenis" class="form-select" onchange="toggleGudangItems(this.value)">
          <option value="Sparepart tersedia di gudang">Sparepart tersedia di gudang</option>
          <option value="Tidak perlu sparepart (jasa)">Tidak perlu sparepart (jasa)</option>
          <option value="Perlu mengajukan pembelian sparepart (dikerjakan sendiri)">Perlu mengajukan pembelian sparepart (dikerjakan sendiri)</option>
        </select>
      </div>
      <div id="gudang-item-inputs">
        <div class="grid-3" style="margin-bottom:1rem;">
          <div class="form-group" style="grid-column:1/3; position:relative;">
            <label class="form-label">Nama Barang</label>
            <input type="text" id="gudang-item-name" class="form-input" placeholder="Cari nama atau kode barang..." autocomplete="off" />
            <input type="hidden" id="gudang-item-id" />
            <input type="hidden" id="gudang-item-stock" />
            <div id="gudang-item-dropdown" style="display:none; position:absolute; top:100%; left:0; right:0; background:white; border:1px solid var(--border); border-radius:4px; max-height:200px; overflow-y:auto; z-index:1000; box-shadow:0 4px 6px rgba(0,0,0,0.1);"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Jumlah</label>
            <input type="number" id="gudang-item-qty" class="form-input" value="1" min="1" />
          </div>
          <div style="grid-column:1/4; display:flex; justify-content:flex-end;">
            <button class="btn btn-primary" onclick="addGudangItem()">+ Tambah</button>
          </div>
        </div>
        <div class="rab-table-wrap" id="gudang-item-table">
          <table>
            <thead><tr><th>Barang</th><th style="text-align:right">Jumlah</th><th></th></tr></thead>
            <tbody id="gudang-table-body"><tr><td colspan="3" style="text-align:center;color:var(--color-slate-400);padding:1.5rem;">Belum ada barang</td></tr></tbody>
          </table>
        </div>
      </div>
      
      <!-- INTERNAL RAB FORM -->
      <div id="gudang-rab-inputs" style="display:none;">
        <div class="grid-3" style="margin-bottom:1rem;">
          <div class="form-group" style="grid-column:1/3;">
            <label class="form-label">Nama Item</label>
            <input type="text" id="gr-item-name" class="form-input" placeholder="Contoh: Cat Tembok" />
          </div>
          <div class="form-group">
            <label class="form-label">Qty</label>
            <input type="number" id="gr-item-qty" class="form-input" value="1" min="1" />
          </div>
          <div class="form-group">
            <label class="form-label">Harga Satuan (Rp)</label>
            <input type="number" id="gr-item-price" class="form-input" value="0" min="0" />
          </div>
          <div style="display:flex;align-items:flex-end;">
            <button class="btn btn-primary btn-full" onclick="addGrItem()">+ Tambah</button>
          </div>
        </div>
        <div class="rab-table-wrap">
          <table>
            <thead><tr><th>Item</th><th style="text-align:right">Qty</th><th style="text-align:right">Harga</th><th style="text-align:right">Total</th><th></th></tr></thead>
            <tbody id="gr-table-body"><tr><td colspan="5" style="text-align:center;color:var(--color-slate-400);padding:1.5rem;">Belum ada item</td></tr></tbody>
          </table>
        </div>
        <div style="margin-top:1rem;text-align:right;font-weight:700;font-size:1rem;">
          Total RAB: <span id="gr-total" style="color:var(--color-blue-600);">Rp 0</span>
        </div>
      </div>
      <div class="form-group" style="margin-top:1rem;">
        <label class="form-label">Catatan Pengerjaan / Proses Internal</label>
        <textarea id="gudang-note" class="form-input" rows="2" placeholder="Catatan tambahan..."></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline modal-close-btn">Batal</button>
      <button class="btn btn-primary" onclick="submitGudang()">Diteruskan ke Manager FMD</button>
    </div>
  </div>
</div>
<!-- ===== TOAST ===== -->
<div id="toast-container"></div>

<script src="../assets/js/main.js"></script>
<script>
// ============================================================
// ADMIN DASHBOARD — JavaScript
// Setara dengan: seluruh logic di app/admin/page.tsx
// ============================================================
window.BASE_URL = '<?= BASE_URL ?>';
const ADMIN_NAME = <?= json_encode($userName) ?>;
const ADMIN_USERNAME = <?= json_encode($userLogin) ?>;
const CURRENT_ROLE = <?= json_encode($userRole) ?>;
const ADMIN_DEPT = <?= json_encode($userDept) ?>;
const ADMIN_ROLE_TITLE = <?= json_encode($userRoleTitle) ?>;
const API_BASE   = '<?= BASE_URL ?>/api/';

function isManagerForDept(applicantUnit) {
  if (CURRENT_ROLE === 'superadmin' || CURRENT_ROLE === 'super admin') return true;
  if (!applicantUnit) return false;
  const myDept = (ADMIN_DEPT || '').toLowerCase().trim();
  const myTitle = (ADMIN_ROLE_TITLE || '').toLowerCase().trim();
  const reqUnit = (applicantUnit || '').toLowerCase().trim();
  let cleanReq = reqUnit.replace(/^(divisi|bagian|unit|departemen|department)\s+/i, '').trim();
  if (cleanReq === 'fmd' && (CURRENT_ROLE === 'managerFMD' || ADMIN_USERNAME === '197707072025211067')) return true;
  
  const isManagerTitle = myTitle.includes('manajer') || myTitle.includes('manager') || myTitle.includes('direktur') || myTitle.includes('pejabat');
  
  if (isManagerTitle && myDept) {
    let cleanMy = myDept.replace(/^(divisi|bagian|unit|departemen|department)\s+/i, '').trim();
    if (cleanReq === 'hrd') cleanReq = 'hrad';
    if (cleanMy === 'hrd') cleanMy = 'hrad';
    
    if (reqUnit.includes(myDept) || myDept.includes(reqUnit) || cleanReq === cleanMy || cleanReq.includes(cleanMy) || cleanMy.includes(cleanReq)) {
      return true;
    }
  }
  return false;
}

// --- STATE ---
let allRequests = [];
let allUsers    = [];
let allEmployees= [];
let picPendingRequests = [];
let currentView = 'dashboard';
let currentPage = 1;
let itemsPerPage = 10;

// RAB state
let rabItems = [];
let currentRequestId = null;
let currentRequestNote = '';

// PIC Mapping for highlighting
const PIC_MAP = {
  'Vehicle':   ['198605082025211053'], // Alfi Dwi Nugroho
  'Item':      ['198902222025211044', '198605082025211053'], // Indra & Alfi
  'Item2':     ['198902222025211044', '198605082025211053'], // Indra & Alfi
  'Zoom':      ['198902222025211044'], // Indra Septian
  'Room':      ['199008092025212052', '16268300055'], // Lastiah & Dhany
  'Dormitory': ['199008092025212052', '16268300055'], // Lastiah & Dhany
  'Repair':    ['198605082025211053', '197212162014091003', '198902222025211044', '16268000027'] // Alfi, Agus Sujadi, Indra, Saripudin
};

// Daftar Teknisi Resmi untuk Permintaan Perbaikan
const REPAIR_TECHNICIAN_CONFIG = [
  { nip: '198902222025211044', name: 'Indra Septian, A.Md', alias: 'indra septian' },
  { nip: '198605082025211053', name: 'Alfi Dwi Nugroho, A.Md', alias: 'alfi dwi nugroho' },
  { nip: '197212162014091003', name: 'Agus Sujadi', alias: 'agus sujadi' },
  { nip: '16268000027', name: 'SARIPUDIN', alias: 'saripudin' }
];

function getRepairTechnicians(employees) {
  const empArr = Array.isArray(employees) ? employees : [];
  return REPAIR_TECHNICIAN_CONFIG.map(cfg => {
    const found = empArr.find(e => {
      const nik = String(e.nip_nik || e.nik || '').trim();
      if (nik && nik === cfg.nip) return true;
      const fn = (e.full_name || '').toLowerCase();
      return fn.includes(cfg.alias) || (cfg.alias.includes('septian') && (fn.includes('septian') || fn.includes('septiawan')));
    });
    const fullName = found ? found.full_name : cfg.name;
    const nip = (found && found.nip_nik) ? found.nip_nik : cfg.nip;
    return {
      nip_nik: nip,
      full_name: fullName,
      display_label: `${fullName} (${nip})`,
      position: found ? found.position : 'Teknisi'
    };
  });
}

function parseRepairTechnicians(techStr, employees = allEmployees) {
  const raw = String(techStr || '').trim();
  if (!raw || raw.toUpperCase() === 'TANPA_TEKNISI') return [];

  const knownSet = new Map();
  getRepairTechnicians(employees).forEach(t => {
    const nm = String(t.full_name || '').trim();
    if (nm) knownSet.set(nm.toLowerCase(), nm);
  });
  REPAIR_TECHNICIAN_CONFIG.forEach(c => {
    if (c.name && !knownSet.has(c.name.toLowerCase())) knownSet.set(c.name.toLowerCase(), c.name);
  });
  (Array.isArray(employees) ? employees : []).forEach(e => {
    const nm = String(e.full_name || '').trim();
    if (nm && !knownSet.has(nm.toLowerCase())) knownSet.set(nm.toLowerCase(), nm);
  });

  const knownNames = Array.from(knownSet.values()).sort((a, b) => b.length - a.length);
  const escapeRegex = s => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const degreeRegex = /^(?:a\.?md(?:\.[a-z]+)?|s\.?(?:kom|e|t|pd|si|sos|h|p|pi|pt|hut|tp|gz|farm)|m\.?(?:kom|m|t|si|pd|sc)|ph\.?d|dr|ir)\.?$/i;

  const result = [];
  const seen = new Set();
  const addUnique = name => {
    const clean = String(name || '').trim();
    if (!clean || clean.toUpperCase() === 'TANPA_TEKNISI') return;
    const key = clean.toLowerCase();
    if (!seen.has(key)) {
      seen.add(key);
      result.push(clean);
    }
  };

  raw.split(/[;|]+/).forEach(chunkRaw => {
    const chunk = chunkRaw.trim();
    if (!chunk || chunk.toUpperCase() === 'TANPA_TEKNISI') return;

    const exactKnown = knownNames.find(kn => kn.toLowerCase() === chunk.toLowerCase());
    if (exactKnown) {
      addUnique(exactKnown);
      return;
    }

    let remaining = chunk;
    const matchedWithIndex = [];
    knownNames.forEach(kn => {
      const rx = new RegExp(`(^|[\\s,;]+)(${escapeRegex(kn)})(?=$|[\\s,;]+)`, 'gi');
      const m = rx.exec(remaining);
      if (m) {
        matchedWithIndex.push({ idx: m.index + (m[1] ? m[1].length : 0), name: kn });
        remaining = remaining.replace(new RegExp(`(^|[\\s,;]+)${escapeRegex(kn)}(?=$|[\\s,;]+)`, 'gi'), '$1,');
      }
    });
    matchedWithIndex.sort((a, b) => a.idx - b.idx).forEach(m => addUnique(m.name));

    remaining.split(',').forEach(partRaw => {
      const part = partRaw.trim();
      if (!part || part.toUpperCase() === 'TANPA_TEKNISI') return;
      if (degreeRegex.test(part)) return;
      addUnique(part);
    });
  });

  return result;
}

function isTechnicianSelected(reqTechName, empOrName, employees = allEmployees) {
  const raw = String(reqTechName || '').trim();
  if (!raw || raw.toUpperCase() === 'TANPA_TEKNISI') return false;
  const empName = (typeof empOrName === 'string' ? empOrName : (empOrName && empOrName.full_name) || '').trim().toLowerCase();
  if (!empName) return false;
  return parseRepairTechnicians(raw, employees).some(t => t.toLowerCase() === empName);
}

function hasSpecificRepairTechnician(reqTechName) {
  const raw = String(reqTechName || '').trim();
  return raw !== '' && raw.toUpperCase() !== 'TANPA_TEKNISI';
}

function isCurrentAdminAssignedTechnician(reqTechName, employees = allEmployees) {
  if (!hasSpecificRepairTechnician(reqTechName)) return false;
  if (isTechnicianSelected(reqTechName, ADMIN_NAME, employees)) return true;
  const myEmp = (Array.isArray(employees) ? employees : []).find(e => String(e.nip_nik || '').trim() === String(ADMIN_USERNAME || '').trim());
  if (myEmp && isTechnicianSelected(reqTechName, myEmp.full_name, employees)) return true;
  const myCfg = REPAIR_TECHNICIAN_CONFIG.find(c => c.nip === String(ADMIN_USERNAME || '').trim());
  if (myCfg && isTechnicianSelected(reqTechName, myCfg.name, employees)) return true;
  return false;
}

// Admin Calendar State
window._adminCalYear     = new Date().getFullYear();
window._adminCalMonth    = new Date().getMonth();
window._adminCalSelected = null;

// ===== LOAD ALL DATA =====
async function loadAllData(silent = false) {
  try {
    const [vehicles, rooms, dormitories, zooms, repairs, items, items2, users, employees, invItemsFresh] = await Promise.all([
      api(API_BASE + 'requests.php?action=get_vehicle').catch(e => []),
      api(API_BASE + 'requests.php?action=get_room').catch(e => []),
      api(API_BASE + 'requests.php?action=get_dormitory').catch(e => []),
      api(API_BASE + 'requests.php?action=get_zoom').catch(e => []),
      api(API_BASE + 'requests.php?action=get_repair').catch(e => []),
      api(API_BASE + 'requests.php?action=get_item').catch(e => []),
      api(API_BASE + 'requests.php?action=get_item2').catch(e => []),
      api(API_BASE + 'users.php?action=get_all').catch(e => []),
      api(API_BASE + 'users.php?action=get_employees').catch(e => []),
      api(API_BASE + 'requests.php?action=get_inv_items').catch(e => null),
    ]);

    if (Array.isArray(invItemsFresh)) {
      ALL_INV_ITEMS = invItemsFresh;
      INV_ITEM_MAP = Object.fromEntries(ALL_INV_ITEMS.map(r => [r.id, r.name]));
    }

    // Check if session has expired or returned error
    const rawResponses = [vehicles, rooms, dormitories, zooms, repairs, items, items2, users, employees];
    const sessionErr = rawResponses.find(r => r && r.success === false && typeof r.message === 'string' && (r.message.toLowerCase().includes('session') || r.message.toLowerCase().includes('unauthorized')));
    if (sessionErr) {
      if (!silent) Toast.error('Sesi Anda telah berakhir. Mengalihkan ke halaman login...');
      setTimeout(() => {
        window.location.href = (window.BASE_URL || '') + '/index.php?error=session_expired';
      }, 1200);
      return;
    }

    // Normalize safely (protect against non-array responses)
    const norm = (data, type) => {
      if (!Array.isArray(data)) return [];
      return data.map(item => ({
        id: item.id,
        type,
        applicant_name: item.applicant_name,
        applicant_unit: item.applicant_unit,
        status: item.status || 'pending',
        purpose: item.purpose || item.issue_description || '-',
        note: item.note || '',
        details: type === 'Vehicle' ? ((typeof VEHICLE_MAP !== 'undefined' && VEHICLE_MAP[item.vehicle_id]) || item.vehicle_id) :
                 type === 'Room'    ? `${(typeof ROOM_MAP !== 'undefined' && ROOM_MAP[item.room_id]) || item.room_id} (${item.participants||0} org)` :
                 type === 'Dormitory'? `${(typeof DORMITORY_MAP !== 'undefined' && DORMITORY_MAP[item.dormitory_id]) || item.dormitory_id} (${item.occupant_name||''} - ${item.participants||0} org)` :
                 type === 'Zoom'    ? item.zoom_account_id :
                 type === 'Repair'  ? `[${item.repair_type || 'TIK'}] ${item.location_detail}: ${item.issue_description}` :
                 type === 'Item'    ? `${item.item_name} (${item.item_quantity})` :
                 type === 'Item2'   ? `Permintaan Barang (${item.items_json ? (() => { try{ return JSON.parse(item.items_json).length; } catch(e){ return 0; } })() : 0} jenis)` : '-',
        date_start: type === 'Item' ? item.loan_date : type === 'Repair' ? item.incident_date : type === 'Item2' ? (item.created_at ? item.created_at.split(' ')[0] : '') : item.date_start,
        raw_time_start: type === 'Item2' ? (item.created_at ? item.created_at.split(' ')[1].substring(0,5) : '') : (item.time_start || item.incident_time || ''),
        raw_time_end:   item.time_end   || '',
        raw_date_end:   item.return_date || item.date_end || '',
        driver_name:    item.driver_name || '',
        technician_name: item.technician_name || '',
        created_at:     item.created_at,
        vehicle_id:     item.vehicle_id || '',
        zoom_account_id: item.zoom_account_id || '',
        request_type:    item.request_type   || '',
        special_needs:   item.special_needs  || '',
        participants:    item.participants   || '',
        room_id:         item.room_id        || '',
        dormitory_id:    item.dormitory_id   || '',
        occupant_name:   item.occupant_name  || '',
        location_detail: item.location_detail || '',
        repair_type:     item.repair_type    || '',
        item_name:       item.item_name      || '',
        passenger_name:  item.passenger_name || '',
        departure:       item.departure      || '',
        destination:     item.destination    || '',
        cost_bearer:     item.cost_bearer    || '',
        items_json:      item.items_json     || '',
      }));
    };

    const statusWeight = {
      'pending': 1,
      'verified': 2,
      'in-progress': 3,
      'waiting_manager_fmd': 4,
      'waiting_manager_fad': 5,
      'waiting_ppk': 6,
      'waiting_bod': 7,
      'approved_waiting_fund': 8,
      'approved': 9,
      'ready_for_user': 10,
      'completed': 11,
      'returned': 12,
      'rejected': 13
    };

    allRequests = [
      ...norm(vehicles || [], 'Vehicle'),
      ...norm(rooms    || [], 'Room'),
      ...norm(dormitories|| [], 'Dormitory'),
      ...norm(zooms    || [], 'Zoom'),
      ...norm(repairs  || [], 'Repair'),
      ...norm(items    || [], 'Item'),
      ...norm(items2   || [], 'Item2'),
    ].sort((a,b) => new Date(b.created_at) - new Date(a.created_at));

    allUsers = Array.isArray(users) ? users : [];
    allEmployees = Array.isArray(employees) ? employees : [];

    const isManagerFMD = (CURRENT_ROLE === 'managerFMD' || ADMIN_USERNAME === '197707072025211067');
    const isSuperAdmin = (CURRENT_ROLE === 'superadmin' || CURRENT_ROLE === 'super admin' || ADMIN_USERNAME === 'admin');
    
    const picPending = allRequests.filter(r => {
      if (r.type === 'Item2') {
        if (r.status === 'waiting_manager_unit' || r.status === 'pending') {
          const isFmdUnit = (r.applicant_unit || '').toLowerCase().includes('fmd');
          const allowed = PIC_MAP['Item2'] || [];
          if (isFmdUnit) return isSuperAdmin || allowed.includes(ADMIN_USERNAME) || isManagerForDept(r.applicant_unit);
          return isManagerForDept(r.applicant_unit) || isSuperAdmin;
        }
        if (r.status === 'verified') {
          const allowed = PIC_MAP['Item2'] || [];
          return isSuperAdmin || allowed.includes(ADMIN_USERNAME);
        }
        if (r.status === 'waiting_manager_fmd') {
          return isManagerFMD || isSuperAdmin;
        }
        if (r.status === 'approved') {
          const allowed = PIC_MAP['Item2'] || [];
          return isSuperAdmin || allowed.includes(ADMIN_USERNAME);
        }
        if (r.status === 'ready_for_user') {
          const allowed = PIC_MAP['Item2'] || [];
          return isSuperAdmin || allowed.includes(ADMIN_USERNAME);
        }
        return false;
      }
      if (['pending', 'approved', 'ready_for_user', 'in-progress'].includes(r.status)) {
        if (r.type === 'Repair' && r.status !== 'pending' && hasSpecificRepairTechnician(r.technician_name)) {
          return isCurrentAdminAssignedTechnician(r.technician_name, allEmployees) || isManagerFMD || isSuperAdmin;
        }
        const allowed = PIC_MAP[r.type] || [];
        return allowed.length === 0 || allowed.includes(ADMIN_USERNAME) || isSuperAdmin;
      }
      if (r.status === 'waiting_manager_fmd') return isManagerFMD || isSuperAdmin;
      if (r.status === 'verified' && r.type === 'Repair') return isManagerFMD || isSuperAdmin;
      if (r.status === 'waiting_manager_fad' && (CURRENT_ROLE === 'managerFAD' || isSuperAdmin)) return true;
      if (r.status === 'waiting_ppk' && (CURRENT_ROLE === 'ppk' || isSuperAdmin)) return true;
      if (r.status === 'waiting_bod' && (CURRENT_ROLE === 'bod' || isSuperAdmin)) return true;
      if (r.status === 'approved_waiting_fund' && (CURRENT_ROLE === 'bendahara' || isSuperAdmin)) return true;
      return false;
    });

    const picTrack = allRequests.filter(r => {
      if (r.status === 'approved' || r.status === 'ready_for_user') {
        if (r.type === 'Repair' && hasSpecificRepairTechnician(r.technician_name)) {
          return isCurrentAdminAssignedTechnician(r.technician_name, allEmployees) || isManagerFMD || isSuperAdmin;
        }
        const allowed = PIC_MAP[r.type] || [];
        return allowed.length === 0 || allowed.includes(ADMIN_USERNAME);
      }
      return false;
    });

    picPendingRequests = picPending;
    const pendingCount = picPending.length;
    const trackCount = picTrack.length;
    
    const pendingBadge = document.getElementById('pending_count');
    if (pendingBadge) {
        pendingBadge.textContent = pendingCount || '';
        pendingBadge.style.display = pendingCount > 0 ? 'flex' : 'none';
    }

    const trackBadge = document.getElementById('track_count');
    if (trackBadge) {
        trackBadge.textContent = trackCount || '';
        trackBadge.style.display = trackCount > 0 ? 'flex' : 'none';
    }

    const topNotif = document.getElementById('notif-badge');
    const headerCount = document.getElementById('notif-header-count');
    if (topNotif) {
      if (pendingCount > 0) {
        topNotif.textContent = pendingCount;
        topNotif.style.display = 'flex';
        if (headerCount) headerCount.textContent = `${pendingCount} Baru`;
      } else {
        topNotif.style.display = 'none';
        if (headerCount) headerCount.textContent = `0 Baru`;
      }
    }
    
    renderNotifDropdown();

    // IF SILENT: Don't refresh the whole view, but if in management/track, refresh table only
    if (silent) {
        if (currentView === 'request_management' && !document.getElementById('req-search')?.value) {
            const status = document.getElementById('req-status-filter')?.value || 'all';
            const type   = document.getElementById('req-type-filter')?.value   || 'all';
            if (status === 'all' && type === 'all') {
                filterRequests(true); // true to preserve current page
            }
        } else if (currentView === 'track_reports' && !document.getElementById('track-search')?.value) {
            const type = document.getElementById('track-type')?.value || 'all';
            const status = document.getElementById('track-status')?.value || 'all';
            if (type === 'all' && status === 'all') {
                filterTrack();
            }
        }
    } else {
        renderCurrentView();
    }
  } catch(err) {
    console.error(err);
    if (!silent) Toast.error('Gagal memuat data dari server.');
  }
}

// ===== SWITCH VIEW =====
let previousView = 'dashboard';
let currentReqTab = 'my_tasks';
function switchView(viewId, initialStatus = 'all') {
  window._initialReqStatus = initialStatus;
  if (currentView && currentView !== 'detail_pengajuan' && currentView !== 'profile') {
    previousView = currentView;
  }
  currentView = viewId;
  currentPage = 1;
  document.querySelectorAll('.nav-item').forEach(el => el.classList.toggle('active', el.dataset.view === viewId));
  const titles = {
    dashboard:'Dashboard',
    request_management:'Manajemen Pengajuan',
    track_reports:'Track Pengajuan',
    user_management:'Manajemen User',
    analytics:'Analitik',
    profile:'Profil'
  };
  const titleEl = document.getElementById('page-title');
  if (titleEl) titleEl.textContent = titles[viewId] || viewId;
  renderCurrentView();
}

function renderCurrentView() {
  const container = document.getElementById('view-container');
  switch(currentView) {
    case 'dashboard':
      container.innerHTML = renderDashboard();
      setTimeout(renderAdminCalendar, 50);
      break;
    case 'request_management': container.innerHTML = renderRequestManagement();  break;
    case 'track_reports':      container.innerHTML = renderTrackReports();       break;
    case 'user_management':    container.innerHTML = renderUserManagement();     break;
    case 'analytics':          container.innerHTML = renderAnalytics();          break;
    case 'profile':            container.innerHTML = renderProfile();            break;
    case 'detail_pengajuan':   container.innerHTML = renderDetailPengajuan();    break;
    default:                   container.innerHTML = `<div class="page-header"><h1>${currentView}</h1></div>`;
  }
}

// ===== RENDER VIEWS =====

// --- DASHBOARD ---
function renderDashboard() {
  const pending   = allRequests.filter(r => ['pending', 'waiting_manager_unit', 'verified', 'waiting_manager_fmd', 'waiting_manager_fad', 'waiting_ppk', 'waiting_bod', 'approved_waiting_fund'].includes(r.status)).length;
  const approved  = allRequests.filter(r => r.status === 'approved').length;
  const completed = allRequests.filter(r => ['completed','returned'].includes(r.status)).length;
  const rejected  = allRequests.filter(r => r.status === 'rejected').length;
  const total     = allRequests.length;

  const recentPending = allRequests.filter(r => ['pending', 'waiting_manager_unit', 'verified', 'waiting_manager_fmd', 'waiting_manager_fad', 'waiting_ppk', 'waiting_bod', 'approved_waiting_fund'].includes(r.status)).slice(0, 5);

  return `
  <div class="page-header">
    <h1>Dashboard Admin</h1>
    <p>Overview sistem pengajuan fasilitas SEAMEO BIOTROP</p>
  </div>

  <div class="stats-grid">
    <div class="stat-card border-left-amber" style="cursor:pointer;" onclick="switchView('request_management')">
      <div class="stat-label">Menunggu Tindakan</div>
      <div class="stat-value" style="color:var(--color-amber-600);">${pending}</div>
      <div class="stat-sub">Pengajuan pending</div>
    </div>
    <div class="stat-card border-left-emerald" style="cursor:pointer;" onclick="switchView('request_management')">
      <div class="stat-label">Disetujui</div>
      <div class="stat-value" style="color:var(--color-emerald-600);">${approved}</div>
      <div class="stat-sub">Sedang berjalan</div>
    </div>
    <div class="stat-card border-left-blue">
      <div class="stat-label">Selesai</div>
      <div class="stat-value" style="color:var(--color-blue-600);">${completed}</div>
      <div class="stat-sub">Completed/Returned</div>
    </div>
    <div class="stat-card border-left-red">
      <div class="stat-label">Ditolak</div>
      <div class="stat-value" style="color:var(--color-red-600);">${rejected}</div>
      <div class="stat-sub">Rejected</div>
    </div>
  </div>

  <div class="grid-2 mb-4" style="gap:1.5rem;">
    <div class="card">
      <div class="card-header"><div class="card-title">Navigasi Utama</div><div class="card-desc">Akses cepat menu administratif</div></div>
      <div class="card-body grid-2-sm" style="gap:1rem;">
        ${[
          {id:'request_management', icon:'<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>', label:'Manajemen Pengajuan', desc:'Proses & verifikasi berkas', status: 'all'},
          {id:'request_management', icon:'<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>', label:'Pengajuan Pending', desc:'Tindak lanjuti pengajuan', status: 'pending'},
          {id:'track_reports', icon:'<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4.98"/></svg>', label:'Track Pengajuan', desc:'Lihat riwayat & status'},
          {id:'user_management', icon:'<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>', label:'Manajemen User', desc:'Kelola akun & pegawai'},
          {id:'analytics', icon:'<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>', label:'Laporan & Statistik', desc:'Analisis data bulanan'},
        ].map(m => `
          <div class="stat-card" style="display:flex; align-items:center; gap:1rem; cursor:pointer; padding:1rem; border:1px solid var(--color-slate-200); transition:all 0.2s;" 
               onclick="switchView('${m.id}', '${m.status || 'all'}')" 
               onmouseover="this.style.borderColor='var(--color-blue-500)'; this.style.background='var(--color-blue-50)';" 
               onmouseout="this.style.borderColor='var(--color-slate-200)'; this.style.background='white';">
            <div style="background:${m.status === 'pending' ? 'var(--color-amber-50)' : 'var(--color-blue-50)'}; color:${m.status === 'pending' ? 'var(--color-amber-600)' : 'var(--color-blue-600)'}; width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
              ${m.icon}
            </div>
            <div>
              <div style="font-weight:700; font-size:0.875rem; color:var(--color-slate-800);">${m.label}</div>
              <div style="font-size:0.75rem; color:var(--color-slate-500);">${m.desc}</div>
            </div>
          </div>
        `).join('')}
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title">Kalender Pengajuan</div>
        <div class="card-desc">Ringkasan seluruh layanan BIOTROP</div>
      </div>
      <div class="card-body" style="padding:0.75rem;">
        <!-- Navigasi Bulan -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.6rem;">
          <button onclick="adminCalPrevMonth()" class="btn btn-ghost btn-sm" style="padding:0.25rem 0.6rem;font-size:1rem;">&#8249;</button>
          <div id="admin-cal-title" style="font-weight:700;font-size:0.9rem;color:var(--color-slate-800);"></div>
          <button onclick="adminCalNextMonth()" class="btn btn-ghost btn-sm" style="padding:0.25rem 0.6rem;font-size:1rem;">&#8250;</button>
        </div>

        <!-- Header hari -->
        <div style="display:grid;grid-template-columns:repeat(7,1fr);text-align:center;font-size:0.65rem;font-weight:700;color:var(--color-slate-400);margin-bottom:0.3rem;">
          <div>Min</div><div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div>
        </div>

        <!-- Grid kalender -->
        <div id="admin-cal-grid" style="display:grid;grid-template-columns:repeat(7,1fr);gap:2px;"></div>

        <!-- Legenda -->
        <div style="display:flex;gap:0.8rem;margin-top:0.75rem;font-size:0.7rem;color:var(--color-slate-500);flex-wrap:wrap;">
          <div style="display:flex;align-items:center;gap:0.3rem;"><div style="width:8px;height:8px;border-radius:50%;background:#16a34a;"></div>Disetujui</div>
          <div style="display:flex;align-items:center;gap:0.3rem;"><div style="width:8px;height:8px;border-radius:50%;background:#f59e0b;"></div>Pending</div>
          <div style="display:flex;align-items:center;gap:0.3rem;"><div style="width:8px;height:2px;background:#7c3aed;"></div>PIC Task</div>
        </div>

        <!-- Detail tanggal yang dipilih -->
        <div id="admin-cal-detail" style="margin-top:0.75rem;"></div>
      </div>
    </div>
  </div>
  </div>`;
}

// --- REQUEST MANAGEMENT ---
function renderRequestManagement() {
  const initStatus = window._initialReqStatus || 'all';
  window._initialReqStatus = 'all'; // Reset after use

  let baseData = currentReqTab === 'my_tasks' ? picPendingRequests : allRequests;
  let filtered = baseData;
  if (initStatus !== 'all') {
    filtered = filtered.filter(r => r.status === initStatus);
  } else {
    if (currentReqTab === 'all_active') {
      const activeStatuses = ['pending','waiting_manager_unit','verified','in-progress','waiting_manager_fmd','waiting_manager_fad','waiting_ppk','waiting_bod','approved_waiting_fund'];
      filtered = filtered.filter(r => activeStatuses.includes(r.status));
    }
  }

  const html = `
  <div class="page-header">
    <h1>Manajemen Pengajuan</h1>
    <p>Kelola dan proses semua pengajuan yang masuk</p>
  </div>
  
  <div style="display:flex; gap:0.5rem; margin-bottom:1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 1rem;">
    <button class="btn ${currentReqTab === 'my_tasks' ? 'btn-primary' : 'btn-outline'}" onclick="setReqTab('my_tasks')" style="border-radius: 9999px;">
      Tugas Saya (Membutuhkan Tindakan)
    </button>
    <button class="btn ${currentReqTab === 'all_active' ? 'btn-primary' : 'btn-outline'}" onclick="setReqTab('all_active')" style="border-radius: 9999px;">
      Semua Pengajuan Aktif
    </button>
  </div>

  <div class="card">
    <div class="card-header">
      <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;">
        <div class="search-wrap" style="flex:1;min-width:200px;">
          <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" class="form-input" id="req-search" placeholder="Cari nama, tipe, detail..." oninput="filterRequests()" style="padding-left:2.5rem;" />
        </div>
        <select class="form-select" id="req-type-filter" onchange="filterRequests()" style="width:175px;">
          <option value="all">Semua Tipe</option>
          <option value="Vehicle">Kendaraan</option>
          <option value="Room">Ruangan</option>
          <option value="Dormitory">Dormitory</option>
          <option value="Zoom">Zoom</option>
          <option value="Repair">Semua Perbaikan</option>
          <option value="Repair_TIK">&nbsp;&nbsp;↳ Perbaikan: TIK</option>
          <option value="Repair_Bangunan">&nbsp;&nbsp;↳ Perbaikan: Bangunan</option>
          <option value="Repair_Elektronik">&nbsp;&nbsp;↳ Perbaikan: Elektronik</option>
          <option value="Repair_Kelistrikan">&nbsp;&nbsp;↳ Perbaikan: Kelistrikan</option>
          <option value="Item">Peminjaman Barang</option>
          <option value="Item2">Permintaan Barang</option>
        </select>
        <select class="form-select" id="req-status-filter" onchange="filterRequests()" style="width:160px;">
          <option value="all" ${initStatus === 'all' ? 'selected' : ''}>Semua Status</option>
          <option value="pending" ${initStatus === 'pending' ? 'selected' : ''}>Pending PIC</option>
          <option value="waiting_manager_unit" ${initStatus === 'waiting_manager_unit' ? 'selected' : ''}>Waiting Manager Unit</option>
          <option value="waiting_manager_fmd" ${initStatus === 'waiting_manager_fmd' ? 'selected' : ''}>Waiting Manager FMD</option>
          <option value="verified" ${initStatus === 'verified' ? 'selected' : ''}>Verified (Review)</option>
          <option value="in-progress" ${initStatus === 'in-progress' ? 'selected' : ''}>In-Progress</option>
          <option value="approved" ${initStatus === 'approved' ? 'selected' : ''}>Approved</option>
          <option value="ready_for_user" ${initStatus === 'ready_for_user' ? 'selected' : ''}>Ready for User</option>
          <option value="completed" ${initStatus === 'completed' ? 'selected' : ''}>Completed</option>
          <option value="returned" ${initStatus === 'returned' ? 'selected' : ''}>Returned</option>
          <option value="rejected" ${initStatus === 'rejected' ? 'selected' : ''}>Rejected</option>
        </select>
      </div>
    </div>
    <div class="table-wrap table-stack-mobile">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tipe</th>
            <th>Pemohon</th>
            <th>Detail</th>
            <th>Tanggal</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody id="req-table-body">
          ${renderRequestRows(filtered, 1)}
        </tbody>
      </table>
    </div>
    <div style="padding:1rem;" id="req-pagination"></div>
  </div>`;

  setTimeout(() => updateReqPagination(filtered), 50);
  return html;
}

function setReqTab(tab) {
  currentReqTab = tab;
  currentPage = 1;
  const searchEl = document.getElementById('req-search');
  if (searchEl) searchEl.value = '';
  const typeEl = document.getElementById('req-type-filter');
  if (typeEl) typeEl.value = 'all';
  const statusEl = document.getElementById('req-status-filter');
  if (statusEl) statusEl.value = 'all';
  renderCurrentView();
}

function filterRequests(preservePage = false) {
  const search = (document.getElementById('req-search')?.value || '').toLowerCase();
  const type   = document.getElementById('req-type-filter')?.value || 'all';
  const status = document.getElementById('req-status-filter')?.value || 'all';
  
  let filtered = currentReqTab === 'my_tasks' ? picPendingRequests : allRequests;
  if (status !== 'all') {
    filtered = filtered.filter(r => r.status === status);
  } else {
    if (currentReqTab === 'all_active') {
      const activeStatuses = ['pending','verified','in-progress','waiting_manager_fmd','waiting_manager_fad','waiting_ppk','waiting_bod','approved_waiting_fund'];
      filtered = filtered.filter(r => activeStatuses.includes(r.status));
    }
  }
  if (type !== 'all') {
    if (type.startsWith('Repair_')) {
      const sub = type.replace('Repair_', '');
      filtered = filtered.filter(r => r.type === 'Repair' && (r.repair_type || 'TIK') === sub);
    } else {
      filtered = filtered.filter(r => r.type === type);
    }
  }
  if (search) filtered = filtered.filter(r =>
    r.applicant_name.toLowerCase().includes(search) ||
    r.type.toLowerCase().includes(search) ||
    r.details.toLowerCase().includes(search)
  );
  if (!preservePage) currentPage = 1;
  document.getElementById('req-table-body').innerHTML = renderRequestRows(filtered, currentPage);
  updateReqPagination(filtered);
}

function renderRequestRows(data, page) {
  const start = (page - 1) * itemsPerPage;
  const paged = data.slice(start, start + itemsPerPage);
  if (paged.length === 0) return `<tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--color-slate-400);">Tidak ada data</td></tr>`;

  return paged.map(r => `
    <tr>
      <td data-label="ID" style="font-size:.78rem;color:var(--color-slate-400);">#${r.id}</td>
      <td data-label="Tipe">
        <span style="font-size:.78rem;font-weight:600;padding:.15rem .5rem;background:var(--color-slate-100);border-radius:var(--radius-sm);">${r.type}</span>
      </td>
      <td data-label="Pemohon">
        <div style="font-weight:600;font-size:.875rem;">${r.applicant_name}</div>
        <div style="font-size:.75rem;color:var(--color-slate-400);">${r.applicant_unit}</div>
      </td>
      <td data-label="Detail" style="font-size:.82rem;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${r.details}">${r.details}</td>
      <td data-label="Tanggal" style="font-size:.82rem;">${formatDate(r.date_start)}</td>
      <td data-label="Status">${getStatusBadge(r.status)}</td>
      <td data-label="Aksi">
        <button class="btn btn-outline btn-sm" onclick="openDetailView(${r.id}, '${r.type}', 'tinjau')">Tinjau</button>
      </td>
    </tr>
  `).join('');
}

function updateReqPagination(data) {
  const container = document.getElementById('req-pagination');
  if (!container) return;
  const total = data.length;
  const totalPages = Math.ceil(total / itemsPerPage);

  let html = `<div style="display:flex;align-items:center;gap:.5rem;justify-content:space-between;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:1.5rem;">
      <span style="font-size:.78rem;color:var(--color-slate-400);">Menampilkan ${Math.min(itemsPerPage, total)} dari ${total} data</span>
      ${renderRowsSelector('changeReqRows')}
    </div>
    <div class="pagination">`;
  html += `<button class="pag-btn" onclick="goReqPage(${currentPage-1})" ${currentPage===1?'disabled':''}>‹</button>`;
  for(let i=1;i<=totalPages;i++) {
    if(i===1 || i===totalPages || Math.abs(i-currentPage) <= 1) {
      html += `<button class="pag-btn ${i===currentPage?'active':''}" onclick="goReqPage(${i})">${i}</button>`;
    } else if(Math.abs(i-currentPage) === 2) {
      html += `<span style="padding:0 4px;color:#94a3b8">…</span>`;
    }
  }
  html += `<button class="pag-btn" onclick="goReqPage(${currentPage+1})" ${currentPage===totalPages?'disabled':''}>›</button>`;
  html += `</div></div>`;
  container.innerHTML = html;
}

function changeReqRows(val) {
  itemsPerPage = parseInt(val);
  currentPage = 1;
  filterRequests();
}

function goReqPage(page) {
  currentPage = page;
  filterRequests(true);
}

// --- TRACK REPORTS ---
function renderTrackReports() {
  const all = allRequests;
  const html = `
  <div class="page-header">
    <h1>Track Pengajuan</h1>
    <p>Riwayat dan status semua pengajuan</p>
  </div>
  <div class="card">
    <div class="card-header">
      <div style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
        <div class="search-wrap" style="flex:1;min-width:200px;">
          <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" class="form-input" id="track-search" placeholder="Cari nama pemohon atau tipe..." oninput="filterTrack()" style="padding-left:2.5rem;" />
        </div>
        <select class="form-select" id="track-type" onchange="filterTrack()" style="width:175px;">
          <option value="all">Semua Tipe</option>
          <option value="Vehicle">Kendaraan</option>
          <option value="Room">Ruangan</option>
          <option value="Dormitory">Dormitory</option>
          <option value="Zoom">Zoom</option>
          <option value="Repair">Semua Perbaikan</option>
          <option value="Repair_TIK">&nbsp;&nbsp;↳ Perbaikan: TIK</option>
          <option value="Repair_Bangunan">&nbsp;&nbsp;↳ Perbaikan: Bangunan</option>
          <option value="Repair_Elektronik">&nbsp;&nbsp;↳ Perbaikan: Elektronik</option>
          <option value="Repair_Kelistrikan">&nbsp;&nbsp;↳ Perbaikan: Kelistrikan</option>
          <option value="Item">Barang</option>
        </select>
        <select class="form-select" id="track-status" onchange="filterTrack()" style="width:160px;">
          <option value="all">Semua Status</option>
          <option value="pending">Pending PIC</option>
          <option value="waiting_manager_fmd">Waiting Manager FMD</option>
          <option value="verified">Verified (Review Teknisi)</option>
          <option value="in-progress">In-Progress</option>
          <option value="waiting_ppk">Waiting PPK</option>
          <option value="waiting_bod">Waiting BOD</option>
          <option value="approved_waiting_fund">Approved Waiting Fund</option>
          <option value="approved">Approved</option>
          <option value="ready_for_user">Ready for User</option>
          <option value="completed">Completed</option>
          <option value="returned">Returned</option>
          <option value="rejected">Rejected</option>
          <option value="canceled">Declined / Canceled</option>
        </select>
      </div>
    </div>
    <div class="table-wrap table-stack-mobile">
      <table>
        <thead><tr><th>ID</th><th>Tipe</th><th>Pemohon</th><th>Tanggal Buat</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="track-table-body">
          ${renderTrackRows(all, 1)}
        </tbody>
      </table>
    </div>
    <div style="padding:1rem;" id="track-pagination"></div>
  </div>`;
  setTimeout(() => updateTrackPagination(all), 50);
  return html;
}

function renderRowsSelector(onChangeFunc) {
  return `
    <div style="display:flex;align-items:center;gap:.5rem;font-size:.78rem;color:var(--color-slate-500);">
      <span>Show</span>
      <select class="form-select" onchange="${onChangeFunc}(this.value)" style="width:70px;padding:.25rem .5rem;height:auto;font-size:.78rem;">
        ${[5, 10, 25, 50].map(v => `<option value="${v}" ${v == itemsPerPage ? 'selected' : ''}>${v}</option>`).join('')}
      </select>
      <span>entries</span>
    </div>
  `;
}

function renderTrackRows(data, page) {
  const start = (page - 1) * itemsPerPage;
  const paged = data.slice(start, start + itemsPerPage);
  if (paged.length === 0) return '<tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--color-slate-400);">Data tidak ditemukan</td></tr>';

  return paged.map(r => `
    <tr>
      <td data-label="ID" style="font-size:.78rem;color:var(--color-slate-400);">#${r.id}</td>
      <td data-label="Tipe">
        <span style="font-size:.78rem;font-weight:600;padding:.15rem .5rem;background:var(--color-slate-100);border-radius:var(--radius-sm);">${r.type}</span>
      </td>
      <td data-label="Pemohon">
        <div style="font-weight:600;font-size:.875rem;">${r.applicant_name}</div>
        <div style="font-size:.75rem;color:var(--color-slate-400);">${r.applicant_unit}</div>
      </td>
      <td data-label="Tanggal Buat" style="font-size:.82rem;">${formatDate(r.created_at, true)}</td>
      <td data-label="Status">${getStatusBadge(r.status)}</td>
      <td data-label="Aksi"><button class="btn btn-ghost btn-sm" onclick="openDetailView(${r.id}, '${r.type}', 'track')">Detail</button></td>
    </tr>`).join('');
}

function getFilteredTrackRequests() {
  const search = (document.getElementById('track-search')?.value || '').toLowerCase();
  const type   = document.getElementById('track-type')?.value || 'all';
  const status = document.getElementById('track-status')?.value || 'all';
  
  let data = allRequests;
  
  if (type !== 'all') {
    if (type.startsWith('Repair_')) {
      const sub = type.replace('Repair_', '');
      data = data.filter(r => r.type === 'Repair' && (r.repair_type || 'TIK') === sub);
    } else {
      data = data.filter(r => r.type === type);
    }
  }
  if (status !== 'all') data = data.filter(r => r.status === status);
  if (search)         data = data.filter(r => 
    r.applicant_name.toLowerCase().includes(search) || 
    r.type.toLowerCase().includes(search) ||
    (r.details && r.details.toLowerCase().includes(search))
  );
  return data;
}

function filterTrack() {
  const data = getFilteredTrackRequests();
  currentPage = 1;
  document.getElementById('track-table-body').innerHTML = renderTrackRows(data, 1);
  updateTrackPagination(data);
}

function updateTrackPagination(data) {
  const container = document.getElementById('track-pagination');
  if (!container) return;
  const total = data.length;
  const totalPages = Math.ceil(total / itemsPerPage);

  let html = `<div style="display:flex;align-items:center;gap:.5rem;justify-content:space-between;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:1.5rem;">
      <span style="font-size:.78rem;color:var(--color-slate-400);">Menampilkan ${Math.min(itemsPerPage, total)} dari ${total} data</span>
      ${renderRowsSelector('changeTrackRows')}
    </div>
    <div class="pagination">`;
  html += `<button class="pag-btn" onclick="goTrackPage(${currentPage-1})" ${currentPage===1?'disabled':''}>‹</button>`;
  for(let i=1;i<=totalPages;i++) {
    if(i===1 || i===totalPages || Math.abs(i-currentPage) <= 1) {
      html += `<button class="pag-btn ${i===currentPage?'active':''}" onclick="goTrackPage(${i})">${i}</button>`;
    } else if(Math.abs(i-currentPage) === 2) {
      html += `<span style="padding:0 4px;color:#94a3b8">…</span>`;
    }
  }
  html += `<button class="pag-btn" onclick="goTrackPage(${currentPage+1})" ${currentPage===totalPages?'disabled':''}>›</button>`;
  html += `</div></div>`;
  container.innerHTML = html;
}

function changeTrackRows(val) {
  itemsPerPage = parseInt(val);
  currentPage = 1;
  filterTrack();
}

function goTrackPage(page) {
  currentPage = page;
  const data = getFilteredTrackRequests();
  document.getElementById('track-table-body').innerHTML = renderTrackRows(data, page);
  updateTrackPagination(data);
}

// --- USER MANAGEMENT ---
function renderUserManagement() {
  const users = allUsers;
  const html = `
  <div class="page-header">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;">
      <div><h1>Manajemen User</h1><p>Kelola akun pengguna sistem</p></div>
      <button class="btn btn-primary" onclick="openAddUser()">+ Tambah User</button>
    </div>
  </div>
  <div class="card">
    <div class="card-header">
      <div class="search-wrap" style="max-width:300px;">
        <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" class="form-input" id="user-search" placeholder="Cari nama atau NIP..." oninput="filterUsers()" style="padding-left:2.5rem;" />
      </div>
    </div>
    <div class="table-wrap table-stack-mobile">
      <table>
        <thead><tr><th>Nama</th><th>NIP/NIK</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr></thead>
        <tbody id="user-table-body">
          ${renderUserRows(users, 1)}
        </tbody>
      </table>
    </div>
    <div style="padding:1rem;" id="user-pagination"></div>
  </div>`;
  setTimeout(() => updateUserPagination(users), 50);
  return html;
}

function renderUserRows(data, page) {
  const start = (page - 1) * itemsPerPage;
  const paged = data.slice(start, start + itemsPerPage);
  if (paged.length === 0) return '<tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--color-slate-400);">User tidak ditemukan</td></tr>';

  return paged.map(u => `
    <tr>
      <td data-label="Nama" style="font-weight:600;">${u.full_name}</td>
      <td data-label="NIP/NIK" style="font-family:monospace;font-size:.82rem;">${u.nip_nik || '-'}</td>
      <td data-label="Role"><span class="badge ${u.role === 'admin' ? 'badge-approved' : u.role === 'supervisor' ? 'badge-verified' : 'badge-pending'}">${u.role}</span></td>
      <td data-label="Dibuat" style="font-size:.78rem;color:var(--color-slate-400);">${formatDate(u.created_at)}</td>
      <td data-label="Aksi">
        <div style="display:flex;gap:.4rem;justify-content:flex-end;">
          <button class="btn btn-outline btn-sm" onclick="openEditUser(${u.id})">Edit</button>
          <button class="btn btn-danger btn-sm" onclick="deleteUser(${u.id})">Hapus</button>
        </div>
      </td>
    </tr>`).join('');
}

function filterUsers() {
  const search = (document.getElementById('user-search')?.value || '').toLowerCase();
  let data = allUsers;
  if (search) {
    data = data.filter(u => 
      u.full_name.toLowerCase().includes(search) || 
      u.username.toLowerCase().includes(search)
    );
  }
  currentPage = 1;
  document.getElementById('user-table-body').innerHTML = renderUserRows(data, 1);
  updateUserPagination(data);
}

function updateUserPagination(data) {
  const container = document.getElementById('user-pagination');
  if (!container) return;
  const total = data.length;
  const totalPages = Math.ceil(total / itemsPerPage);

  let html = `<div style="display:flex;align-items:center;gap:.5rem;justify-content:space-between;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:1.5rem;">
      <span style="font-size:.78rem;color:var(--color-slate-400);">Menampilkan ${Math.min(itemsPerPage, total)} dari ${total} user</span>
      ${renderRowsSelector('changeUserRows')}
    </div>
    <div class="pagination">`;
  html += `<button class="pag-btn" onclick="goUserPage(${currentPage-1})" ${currentPage===1?'disabled':''}>‹</button>`;
  for(let i=1;i<=totalPages;i++) {
    if(i===1 || i===totalPages || Math.abs(i-currentPage) <= 1) {
      html += `<button class="pag-btn ${i===currentPage?'active':''}" onclick="goUserPage(${i})">${i}</button>`;
    } else if(Math.abs(i-currentPage) === 2) {
      html += `<span style="padding:0 4px;color:#94a3b8">…</span>`;
    }
  }
  html += `<button class="pag-btn" onclick="goUserPage(${currentPage+1})" ${currentPage===totalPages?'disabled':''}>›</button>`;
  html += `</div></div>`;
  container.innerHTML = html;
}

function changeUserRows(val) {
  itemsPerPage = parseInt(val);
  currentPage = 1;
  filterUsers();
}

function goUserPage(page) {
  currentPage = page;
  const search = (document.getElementById('user-search')?.value || '').toLowerCase();
  let data = allUsers;
  if (search) {
    data = data.filter(u => 
      u.full_name.toLowerCase().includes(search) || 
      u.username.toLowerCase().includes(search)
    );
  }
  document.getElementById('user-table-body').innerHTML = renderUserRows(data, page);
  updateUserPagination(data);
}

// --- ANALYTICS ---
function renderAnalytics() {
  const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  const currentMonth = document.getElementById('stat-month')?.value || months[new Date().getMonth()];
  const currentYear = document.getElementById('stat-year')?.value || new Date().getFullYear();
  const currentDriver = document.getElementById('stat-driver')?.value || 'all';
  const currentTech = document.getElementById('stat-technician')?.value || 'all';

  // Distinct Drivers list
  const driverSet = new Set();
  (allRequests || []).forEach(r => {
    if (r.type === 'Vehicle' && r.driver_name && r.driver_name.trim() !== '') {
      driverSet.add(r.driver_name.trim());
    }
  });
  (allEmployees || []).forEach(e => {
    const pos = (e.position || '').toLowerCase();
    const dept = (e.department || '').toLowerCase();
    if (pos.includes('driver') || pos.includes('pengemudi') || pos.includes('sopir') || dept.includes('driver')) {
      if (e.full_name) driverSet.add(e.full_name.trim());
    }
  });
  const driverList = Array.from(driverSet).sort();

  // Distinct Technicians list
  const techSet = new Set();
  (allRequests || []).forEach(r => {
    if (r.type === 'Repair' && r.technician_name && r.technician_name.trim() !== '' && r.technician_name !== 'TANPA_TEKNISI') {
      parseRepairTechnicians(r.technician_name, allEmployees).forEach(t => techSet.add(t));
    }
  });
  (allEmployees || []).forEach(e => {
    if (['Alfi Dwi Nugroho, A.Md', 'Indra Septian, A.Md', 'Agus Sujadi', 'SARIPUDIN', 'Saripudin'].includes(e.full_name)) {
      techSet.add(e.full_name.trim());
    }
  });
  const techList = Array.from(techSet).sort();

  const html = `
  <div class="page-header mb-4" style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem;">
    <div>
      <h1 class="h3 mb-0 text-gray-800">Laporan & Statistik</h1>
      <p class="text-muted">Analisis data pengajuan dan unduh dokumen laporan (PDF & Excel)</p>
    </div>
    <div style="display:flex; gap:0.5rem; align-items:center;">
      <button class="btn btn-outline" onclick="exportPDF()" style="display:flex; align-items:center; background:#fff; border-color:#e2e8f0; color:#dc2626; font-weight:600;">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:0.5rem;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        Export PDF
      </button>
      <button class="btn btn-primary" onclick="exportExcel()" style="display:flex; align-items:center; font-weight:600;">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:0.5rem;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Export Excel
      </button>
    </div>
  </div>

  <div class="grid-dashboard-top mb-4" style="display: grid; grid-template-columns: 3fr 1fr; gap: 1.5rem;">
    <!-- Content Row -->
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem;">
      <!-- Total Volume Card -->
      <div class="stat-card border-left-blue shadow h-100" style="padding: 0.75rem 1rem; background: #fff; border-radius: 0.35rem; border-left: 4px solid #4e73df;">
          <div class="card-body" style="padding: 0;">
              <div class="row no-gutters align-items-center" style="display:flex; justify-content:space-between; align-items:center;">
                  <div class="col mr-2">
                      <div class="text-xs font-weight-bold-stats text-primary-stats text-uppercase mb-1" style="font-size: 0.65rem; color: #4e73df;">Total Volume</div>
                      <div id="kpi-volume" class="font-weight-bold-stats text-gray-800" style="font-size: 1.15rem;">0</div>
                  </div>
                  <div class="col-auto" style="opacity: 0.3;">
                      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4e73df" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                  </div>
              </div>
          </div>
      </div>

      <!-- Success Rate Card -->
      <div class="stat-card border-left-emerald shadow h-100" style="padding: 0.75rem 1rem; background: #fff; border-radius: 0.35rem; border-left: 4px solid #1cc88a;">
          <div class="card-body" style="padding: 0;">
              <div class="row no-gutters align-items-center" style="display:flex; justify-content:space-between; align-items:center;">
                  <div class="col mr-2">
                      <div class="text-xs font-weight-bold-stats text-uppercase mb-1" style="font-size: 0.65rem; color: #1cc88a;">Tingkat Selesai</div>
                      <div id="kpi-success" class="font-weight-bold-stats text-gray-800" style="font-size: 1.15rem;">0%</div>
                  </div>
                  <div class="col-auto" style="opacity: 0.3;">
                      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1cc88a" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                  </div>
              </div>
          </div>
      </div>

      <!-- Failed Rate Card -->
      <div class="stat-card shadow h-100" style="padding: 0.75rem 1rem; background: #fff; border-radius: 0.35rem; border-left: 4px solid #e74a3b;">
          <div class="card-body" style="padding: 0;">
              <div class="row no-gutters align-items-center" style="display:flex; justify-content:space-between; align-items:center;">
                  <div class="col mr-2">
                      <div class="text-xs font-weight-bold-stats text-uppercase mb-1" style="font-size: 0.65rem; color: #e74a3b;">Batal/Ditolak</div>
                      <div id="kpi-failed" class="font-weight-bold-stats text-gray-800" style="font-size: 1.15rem;">0%</div>
                  </div>
                  <div class="col-auto" style="opacity: 0.3;">
                      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#e74a3b" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                  </div>
              </div>
          </div>
      </div>

      <!-- Active Users Card -->
      <div class="stat-card shadow h-100" style="padding: 0.75rem 1rem; background: #fff; border-radius: 0.35rem; border-left: 4px solid #8b5cf6;">
          <div class="card-body" style="padding: 0;">
              <div class="row no-gutters align-items-center" style="display:flex; justify-content:space-between; align-items:center;">
                  <div class="col mr-2">
                      <div class="text-xs font-weight-bold-stats text-uppercase mb-1" style="font-size: 0.65rem; color: #8b5cf6;">Pemohon Unik</div>
                      <div id="kpi-users" class="font-weight-bold-stats text-gray-800" style="font-size: 1.15rem;">0</div>
                  </div>
                  <div class="col-auto" style="opacity: 0.3;">
                      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                  </div>
              </div>
          </div>
      </div>
    </div>

    <!-- Filter Row -->
    <div class="card card-shadow h-100">
      <div class="card-header-stats">
          <h6 class="m-0 font-weight-bold-stats text-primary-stats" style="font-size: 0.85rem;">Filter Statistik</h6>
      </div>
      <div class="card-body" style="padding: 0.75rem;">
        <div style="display:flex; flex-direction:column; gap:0.5rem;">
          <div>
            <label class="form-label" style="font-size:0.7rem; margin-bottom:0.2rem;">Tipe Fasilitas</label>
            <select class="form-select" id="stat-type" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; height: auto;">
              <option value="all">Semua Tipe</option>
              <option value="Vehicle">Kendaraan</option>
              <option value="Room">Ruangan</option>
              <option value="Dormitory">Dormitory</option>
              <option value="Zoom">Zoom</option>
              <option value="Repair">Semua Perbaikan</option>
              <option value="Repair_TIK">&nbsp;&nbsp;↳ Perbaikan: TIK</option>
              <option value="Repair_Bangunan">&nbsp;&nbsp;↳ Perbaikan: Bangunan</option>
              <option value="Repair_Elektronik">&nbsp;&nbsp;↳ Perbaikan: Elektronik</option>
              <option value="Repair_Kelistrikan">&nbsp;&nbsp;↳ Perbaikan: Kelistrikan</option>
              <option value="Item">Barang</option>
            </select>
          </div>
          <div>
            <label class="form-label" style="font-size:0.7rem; margin-bottom:0.2rem;">Status</label>
            <select class="form-select" id="stat-status" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; height: auto;">
              <option value="all">Semua Status</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="completed">Completed</option>
              <option value="rejected">Rejected</option>
            </select>
          </div>
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
            <div>
              <label class="form-label" style="font-size:0.7rem; margin-bottom:0.2rem;">Bulan</label>
              <select class="form-select" id="stat-month" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; height: auto;">
                <option value="all">Semua</option>
                ${['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'].map(m => `<option value="${m}" ${m === currentMonth ? 'selected' : ''}>${m.substring(0,3)}</option>`).join('')}
              </select>
            </div>
            <div>
              <label class="form-label" style="font-size:0.7rem; margin-bottom:0.2rem;">Tahun</label>
              <select class="form-select" id="stat-year" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; height: auto;">
                <option value="all" ${currentYear === 'all' ? 'selected' : ''}>Semua</option>
                ${[2024, 2025, 2026].map(y => `<option value="${y}" ${y == currentYear ? 'selected' : ''}>${y}</option>`).join('')}
              </select>
            </div>
          </div>
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
            <div>
              <label class="form-label" style="font-size:0.7rem; margin-bottom:0.2rem;">Driver (Pengemudi)</label>
              <select class="form-select" id="stat-driver" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; height: auto;">
                <option value="all">Semua Driver</option>
                ${driverList.map(d => `<option value="${d}" ${d === currentDriver ? 'selected' : ''}>${d}</option>`).join('')}
              </select>
            </div>
            <div>
              <label class="form-label" style="font-size:0.7rem; margin-bottom:0.2rem;">Teknisi</label>
              <select class="form-select" id="stat-technician" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; height: auto;">
                <option value="all">Semua Teknisi</option>
                ${techList.map(t => `<option value="${t}" ${t === currentTech ? 'selected' : ''}>${t}</option>`).join('')}
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <style>
    @media (max-width: 992px) {
      .grid-dashboard-top { grid-template-columns: 1fr !important; }
      .stats-grid { grid-template-columns: 1fr 1fr !important; }
    }
  </style>

  <style>
    .grid-charts-row1 {
      display: grid;
      grid-template-columns: 2fr 1fr 1fr;
      gap: 1.5rem;
      margin-bottom: 1.5rem;
    }
    .grid-charts-row2 {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 1.5rem;
      margin-bottom: 1.5rem;
    }
    @media (max-width: 1200px) {
      .grid-charts-row1, .grid-charts-row2 { grid-template-columns: 1fr; }
    }
    .heatmap-table {
      width: 100%; border-collapse: collapse; font-size: 0.75rem; text-align: center;
    }
    .heatmap-table th, .heatmap-table td {
      border: 1px solid #e2e8f0; padding: 4px;
    }
    .heatmap-table th { background: #f8fafc; color: #475569; font-weight: 600; }
  </style>

  <!-- Charts Row 1 -->
  <div class="grid-charts-row1">
    <div class="card card-shadow h-100">
        <div class="card-header-stats py-3">
            <h6 class="m-0 font-weight-bold-stats text-primary-stats">Tren Volume Pengajuan Harian</h6>
        </div>
        <div class="card-body">
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="dailyVolumeChart"></canvas>
            </div>
        </div>
    </div>
    <div class="card card-shadow h-100">
        <div class="card-header-stats py-3">
            <h6 class="m-0 font-weight-bold-stats text-primary-stats">Proporsi Tipe Fasilitas</h6>
        </div>
        <div class="card-body" style="display:flex; justify-content:center; align-items:center;">
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="channelChart"></canvas>
            </div>
        </div>
    </div>
    <div class="card card-shadow h-100">
        <div class="card-header-stats py-3">
            <h6 class="m-0 font-weight-bold-stats text-primary-stats">Top 10 Pemohon Teraktif</h6>
        </div>
        <div class="card-body">
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="topUsersChart"></canvas>
            </div>
        </div>
    </div>
  </div>

  <!-- Charts Row 2 -->
  <div class="grid-charts-row2">
    <div class="card card-shadow h-100">
        <div class="card-header-stats py-3">
            <h6 class="m-0 font-weight-bold-stats text-primary-stats">Waktu Sibuk Pengajuan (Heatmap)</h6>
        </div>
        <div class="card-body">
            <div id="peakTrafficHeatmap" style="overflow-x:auto;"></div>
        </div>
    </div>
    <div class="card card-shadow h-100">
        <div class="card-header-stats py-3">
            <h6 class="m-0 font-weight-bold-stats text-primary-stats">Top 10 Item/Fasilitas Terpopuler</h6>
        </div>
        <div class="card-body">
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="topItemsChart"></canvas>
            </div>
        </div>
    </div>
  </div>

  `;
  setTimeout(initAnalyticsListeners, 50);
  return html;
}

window.openRepairExportModal = function() {
  Modal.open('modal-export-repair');
};

window.exportPDF = function(subTypeParam = null, specificCategoryParam = null) {
  const monthName = document.getElementById('stat-month')?.value || 'all';
  const yearStr = document.getElementById('stat-year')?.value || 'all';
  const selectedStatus = document.getElementById('stat-status')?.value || 'all';
  const filterType = subTypeParam || document.getElementById('stat-type')?.value || 'all';
  const selectedDriver = document.getElementById('stat-driver')?.value || 'all';
  const selectedTechnician = document.getElementById('stat-technician')?.value || 'all';
  
  const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  const monthIdx = months.indexOf(monthName);
  const year = yearStr === 'all' ? null : parseInt(yearStr);

  // Filter Data
  const filtered = allRequests.filter(r => {
    // Filter Driver
    if (selectedDriver !== 'all') {
      if (r.type !== 'Vehicle') return false;
      const rDriver = (r.driver_name || '').toLowerCase();
      const dVal = selectedDriver.toLowerCase();
      if (!rDriver.includes(dVal) && !dVal.includes(rDriver)) return false;
    }

    // Filter Technician
    if (selectedTechnician !== 'all') {
      if (r.type !== 'Repair') return false;
      if (!isTechnicianSelected(r.technician_name, selectedTechnician, allEmployees)) return false;
    }

    // Filter Type
    if (filterType !== 'all') {
      if (filterType.startsWith('Repair_')) {
        const subCat = filterType.replace('Repair_', '');
        if (r.type !== 'Repair' || (r.repair_type || 'TIK') !== subCat) return false;
      } else if (filterType === 'Repair') {
        if (r.type !== 'Repair') return false;
        if (specificCategoryParam && specificCategoryParam !== 'ALL_SEPARATED') {
          if ((r.repair_type || 'TIK') !== specificCategoryParam) return false;
        }
      } else {
        if (r.type !== filterType) return false;
      }
    }

    // Filter Month, Year, Status
    const dStr = r.created_at || r.date_start;
    if (!dStr) return false;
    const d = new Date(dStr.includes(' ') ? dStr.replace(' ', 'T') : dStr);
    const mMatch = monthName === 'all' || d.getMonth() === monthIdx;
    const yMatch = year === null || d.getFullYear() === year;
    const sMatch = selectedStatus === 'all' || r.status === selectedStatus;
    return mMatch && yMatch && sMatch;
  });

  if (filtered.length === 0) {
    Toast.error(`Tidak ada data untuk filter yang dipilih (Periode: ${monthName === 'all' ? 'Sepanjang Tahun' : monthName} ${yearStr === 'all' ? 'Semua Tahun' : yearStr}).`);
    return;
  }

  // Generate PDF
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF();
  
  // Header Instansi
  doc.setFontSize(22);
  doc.setTextColor(22, 163, 74); // emerald-600
  doc.setFont('inter', 'bold');
  doc.text('SEAMEO BIOTROP', 105, 18, null, 'center');
  
  doc.setFontSize(9.5);
  doc.setTextColor(100, 116, 139); // slate-500
  doc.setFont('inter', 'normal');
  doc.text('Jl. Raya Tajur Km. 6, Bogor, Jawa Barat, Indonesia | Sistem Informasi Layanan Fasilitas (SILATAS)', 105, 24, null, 'center');
  
  doc.setDrawColor(226, 232, 240); // slate-200
  doc.line(15, 30, 195, 30);

  // Judul Laporan
  doc.setFontSize(14);
  doc.setTextColor(15, 23, 42); // slate-900
  doc.setFont('inter', 'bold');
  
  const typeTitles = {
    'all': 'LAPORAN REKAPITULASI SEMUA LAYANAN FASILITAS',
    'Vehicle': 'LAPORAN PENGGUNAAN KENDARAAN DINAS',
    'Room': 'LAPORAN PENGGUNAAN RUANGAN',
    'Dormitory': 'LAPORAN PENGGUNAAN DORMITORY / WISMA',
    'Zoom': 'LAPORAN PENGGUNAAN VIRTUAL (ZOOM)',
    'Repair': 'LAPORAN PERBAIKAN FASILITAS (SEMUA KATEGORI)',
    'Repair_TIK': 'LAPORAN PERBAIKAN FASILITAS: TIK',
    'Repair_Bangunan': 'LAPORAN PERBAIKAN FASILITAS: BANGUNAN',
    'Repair_Elektronik': 'LAPORAN PERBAIKAN FASILITAS: ELEKTRONIK',
    'Repair_Kelistrikan': 'LAPORAN PERBAIKAN FASILITAS: KELISTRIKAN',
    'Item': 'LAPORAN PEMINJAMAN BARANG'
  };

  let reportTitle = typeTitles[filterType] || `LAPORAN PENGGUNAAN: ${filterType.toUpperCase()}`;
  if (selectedDriver !== 'all') {
    reportTitle = `LAPORAN PENUGASAN DRIVER: ${selectedDriver.toUpperCase()}`;
  } else if (selectedTechnician !== 'all') {
    reportTitle = `LAPORAN PENUGASAN TEKNISI: ${selectedTechnician.toUpperCase()}`;
  }
  doc.text(reportTitle, 105, 40, null, 'center');
  
  doc.setFontSize(9);
  doc.setFont('inter', 'normal');
  doc.setTextColor(100, 116, 139);
  const statusLabel = selectedStatus === 'all' ? 'Semua Status' : selectedStatus.toUpperCase();
  const periodLabel = `${monthName === 'all' ? 'Semua Bulan' : monthName} ${yearStr === 'all' ? '(Semua Tahun)' : yearStr}`;
  let subText = `Periode: ${periodLabel}   |   Status: ${statusLabel}   |   Total: ${filtered.length} Data`;
  if (selectedDriver !== 'all') subText += `   |   Driver: ${selectedDriver}`;
  if (selectedTechnician !== 'all') subText += `   |   Teknisi: ${selectedTechnician}`;
  doc.text(subText, 105, 46, null, 'center');

  let currentY = 54;

  const renderSectionTable = (title, items, isRepair = false) => {
    if (!items || items.length === 0) return;

    if (currentY > 230) {
      doc.addPage();
      currentY = 20;
    }

    if (title) {
      doc.setFontSize(11);
      doc.setTextColor(22, 163, 74);
      doc.setFont('inter', 'bold');
      doc.text(`${title} (${items.length} Data)`, 15, currentY);
      currentY += 4;
    }

    let head = [];
    let body = [];
    let colStyles = {};

    if (isRepair) {
      head = [['No', 'Tanggal', 'Pengusul', 'Unit', 'Kategori', 'Teknisi', 'Status', 'Lokasi & Detail Kerusakan']];
      body = items.map((r, i) => [
        i + 1,
        (r.created_at || r.date_start) ? new Date((r.created_at || r.date_start).includes(' ') ? (r.created_at || r.date_start).replace(' ', 'T') : (r.created_at || r.date_start)).toLocaleDateString('id-ID') : '-',
        r.applicant_name,
        r.applicant_unit,
        r.repair_type || 'TIK',
        r.technician_name ? (r.technician_name === 'TANPA_TEKNISI' ? 'Tanpa Teknisi' : r.technician_name) : '-',
        (r.status || '').toUpperCase(),
        r.details || '-'
      ]);
      colStyles = {
        0: { cellWidth: 8 },
        1: { cellWidth: 20 },
        2: { cellWidth: 28 },
        3: { cellWidth: 22 },
        4: { cellWidth: 20 },
        5: { cellWidth: 25 },
        6: { cellWidth: 20 },
        7: { cellWidth: 'auto' }
      };
    } else if (items[0]?.type === 'Vehicle') {
      head = [['No', 'Tanggal', 'Pengusul', 'Unit', 'Driver', 'Status', 'Tujuan / Detail']];
      body = items.map((r, i) => [
        i + 1,
        (r.created_at || r.date_start) ? new Date((r.created_at || r.date_start).includes(' ') ? (r.created_at || r.date_start).replace(' ', 'T') : (r.created_at || r.date_start)).toLocaleDateString('id-ID') : '-',
        r.applicant_name,
        r.applicant_unit,
        r.driver_name ? (r.driver_name === 'TANPA_SUPIR' ? 'Tanpa Supir' : r.driver_name) : '-',
        (r.status || '').toUpperCase(),
        r.details || '-'
      ]);
      colStyles = {
        0: { cellWidth: 8 },
        1: { cellWidth: 22 },
        2: { cellWidth: 32 },
        3: { cellWidth: 25 },
        4: { cellWidth: 25 },
        5: { cellWidth: 22 },
        6: { cellWidth: 'auto' }
      };
    } else if (items[0]?.type === 'Zoom') {
      const zoomLabelMap = { 'zoom_01': 'Zoom 1 (Kap. 300)', 'zoom_02': 'Zoom 2 (Kap. 300)' };
      head = [['No', 'Tanggal', 'Pengusul', 'Unit', 'Peserta', 'Status', 'Akun Zoom / Kegiatan']];
      body = items.map((r, i) => {
        const acctLabel = zoomLabelMap[r.zoom_account_id] || r.details || r.zoom_account_id || '-';
        const activityName = r.request_type || (r.purpose && r.purpose !== '-' ? r.purpose : '');
        const detailStr = activityName ? `${acctLabel} - ${activityName}` : acctLabel;
        const pesertaStr = r.participants !== '' && r.participants !== null && r.participants !== undefined ? `${r.participants} org` : '-';
        return [
          i + 1,
          (r.created_at || r.date_start) ? new Date((r.created_at || r.date_start).includes(' ') ? (r.created_at || r.date_start).replace(' ', 'T') : (r.created_at || r.date_start)).toLocaleDateString('id-ID') : '-',
          r.applicant_name,
          r.applicant_unit,
          pesertaStr,
          (r.status || '').toUpperCase(),
          detailStr
        ];
      });
      colStyles = {
        0: { cellWidth: 10 },
        1: { cellWidth: 22 },
        2: { cellWidth: 32 },
        3: { cellWidth: 26 },
        4: { cellWidth: 20 },
        5: { cellWidth: 24 },
        6: { cellWidth: 'auto' }
      };
    } else {
      head = [['No', 'Tanggal', 'Pengusul', 'Unit', 'Status', 'Keterangan / Detail']];
      body = items.map((r, i) => [
        i + 1,
        (r.created_at || r.date_start) ? new Date((r.created_at || r.date_start).includes(' ') ? (r.created_at || r.date_start).replace(' ', 'T') : (r.created_at || r.date_start)).toLocaleDateString('id-ID') : '-',
        r.applicant_name,
        r.applicant_unit,
        (r.status || '').toUpperCase(),
        r.details || '-'
      ]);
      colStyles = {
        0: { cellWidth: 10 },
        1: { cellWidth: 25 },
        2: { cellWidth: 35 },
        3: { cellWidth: 30 },
        4: { cellWidth: 25 },
        5: { cellWidth: 'auto' }
      };
    }

    doc.autoTable({
      startY: currentY,
      head: head,
      body: body,
      theme: 'grid',
      headStyles: { fillColor: [22, 163, 74], textColor: 255, fontStyle: 'bold' },
      styles: { fontSize: 8.5, cellPadding: 2.5 },
      columnStyles: colStyles
    });

    currentY = doc.lastAutoTable.finalY + 10;
  };

  // Rendering berdasarkan filter
  if (selectedDriver !== 'all') {
    renderSectionTable(`REKAPITULASI PENUGASAN DRIVER: ${selectedDriver.toUpperCase()}`, filtered, false);
  } else if (selectedTechnician !== 'all') {
    renderSectionTable(`REKAPITULASI PENUGASAN TEKNISI: ${selectedTechnician.toUpperCase()}`, filtered, true);
  } else if (filterType === 'all') {
    const typeGroups = [
      { type: 'Vehicle', label: '1. KENDARAAN DINAS' },
      { type: 'Room', label: '2. RUANGAN' },
      { type: 'Dormitory', label: '3. DORMITORY / WISMA' },
      { type: 'Zoom', label: '4. VIRTUAL ZOOM' },
      { type: 'Repair', label: '5. PERBAIKAN FASILITAS', isRepair: true },
      { type: 'Item', label: '6. PEMINJAMAN BARANG' }
    ];

    typeGroups.forEach(grp => {
      const groupItems = filtered.filter(r => r.type === grp.type);
      if (groupItems.length > 0) {
        renderSectionTable(grp.label, groupItems, grp.isRepair || false);
      }
    });
  } else if (filterType === 'Repair') {
    const repairCats = ['TIK', 'Bangunan', 'Elektronik', 'Kelistrikan'];
    repairCats.forEach(cat => {
      const catItems = filtered.filter(r => (r.repair_type || 'TIK') === cat);
      if (catItems.length > 0) {
        renderSectionTable(`KATEGORI PERBAIKAN: ${cat.toUpperCase()}`, catItems, true);
      }
    });
  } else if (filterType.startsWith('Repair_')) {
    renderSectionTable(null, filtered, true);
  } else {
    renderSectionTable(null, filtered, false);
  }

  // Footer & Page Numbers
  const pageCount = doc.internal.getNumberOfPages();
  for (let i = 1; i <= pageCount; i++) {
    doc.setPage(i);
    doc.setFontSize(8);
    doc.setTextColor(148, 163, 184); // slate-400
    doc.text('Dicetak oleh sistem SILATAS pada: ' + new Date().toLocaleString('id-ID'), 15, doc.internal.pageSize.height - 8);
    doc.text(`Halaman ${i} dari ${pageCount}`, doc.internal.pageSize.width - 15, doc.internal.pageSize.height - 8, { align: 'right' });
  }

  let fileSlug = filterType.replace(/[^a-zA-Z0-9]/g, '_');
  if (selectedDriver !== 'all') fileSlug = 'Driver_' + selectedDriver.replace(/[^a-zA-Z0-9]/g, '_');
  if (selectedTechnician !== 'all') fileSlug = 'Teknisi_' + selectedTechnician.replace(/[^a-zA-Z0-9]/g, '_');
  const monthSlug = monthName === 'all' ? 'SemuaBulan' : monthName;
  const yearSlug = yearStr === 'all' ? 'SemuaTahun' : yearStr;
  doc.save(`Laporan_SILATAS_${fileSlug}_${monthSlug}_${yearSlug}.pdf`);
  Toast.success('Laporan PDF berhasil diunduh sesuai filter.');
}

let chartInstances = {};

function initAnalyticsListeners() {
  const t = document.getElementById('stat-type');
  const s = document.getElementById('stat-status');
  const m = document.getElementById('stat-month');
  const y = document.getElementById('stat-year');
  const drv = document.getElementById('stat-driver');
  const tch = document.getElementById('stat-technician');
  if(!m || !y) return;
  
  drv?.addEventListener('change', () => {
    if (drv.value !== 'all' && tch) tch.value = 'all';
    updateAnalyticsDashboard();
  });

  tch?.addEventListener('change', () => {
    if (tch.value !== 'all' && drv) drv.value = 'all';
    updateAnalyticsDashboard();
  });

  [t, s, m, y].forEach(el => el?.addEventListener('change', updateAnalyticsDashboard));
  
  // Register Chart.js defaults
  if (typeof Chart !== 'undefined') {
      Chart.defaults.font.family = 'Inter, sans-serif';
      Chart.defaults.color = '#858796';
  }

  updateAnalyticsDashboard(); 
}

function updateAnalyticsDashboard() {
  const type = document.getElementById('stat-type')?.value || 'all';
  const status = document.getElementById('stat-status')?.value || 'all';
  const monthName = document.getElementById('stat-month')?.value || 'all';
  const yearVal = document.getElementById('stat-year')?.value || 'all';
  const driver = document.getElementById('stat-driver')?.value || 'all';
  const technician = document.getElementById('stat-technician')?.value || 'all';

  const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  const monthIdx = months.indexOf(monthName);
  const year = yearVal === 'all' ? null : parseInt(yearVal);
  
  let filtered = allRequests.filter(r => {
    // Driver filter
    if (driver !== 'all') {
      if (r.type !== 'Vehicle') return false;
      const rDriver = (r.driver_name || '').toLowerCase();
      const dVal = driver.toLowerCase();
      if (!rDriver.includes(dVal) && !dVal.includes(rDriver)) return false;
    }

    // Technician filter
    if (technician !== 'all') {
      if (r.type !== 'Repair') return false;
      if (!isTechnicianSelected(r.technician_name, technician, allEmployees)) return false;
    }

    const dStr = r.created_at || r.date_start;
    if (!dStr) return false;
    const d = new Date(dStr.includes(' ') ? dStr.replace(' ', 'T') : dStr);
    const mMatch = monthName === 'all' || d.getMonth() === monthIdx;
    const yMatch = year === null || d.getFullYear() === year;
    const typeMatch = (type === 'all') || 
      (type.startsWith('Repair_') ? (r.type === 'Repair' && (r.repair_type || 'TIK') === type.replace('Repair_', '')) : (r.type === type));
    return mMatch && yMatch && typeMatch && (status === 'all' || r.status === status);
  });

  // 1. Calculate KPIs
  const totalVolume = filtered.length;
  
  let successCount = 0;
  let failedCount = 0;
  let usersSet = new Set();

  filtered.forEach(r => {
      if (['approved', 'ready_for_user', 'completed'].includes(r.status)) successCount++;
      if (['rejected', 'canceled'].includes(r.status)) failedCount++;
      if (r.applicant_name) usersSet.add(r.applicant_name.toLowerCase().trim());
  });

  const successRate = totalVolume > 0 ? ((successCount / totalVolume) * 100).toFixed(1) : 0;
  const failedRate = totalVolume > 0 ? ((failedCount / totalVolume) * 100).toFixed(1) : 0;
  const activeUsers = usersSet.size;

  document.getElementById('kpi-volume').textContent = totalVolume.toLocaleString('id-ID');
  document.getElementById('kpi-success').textContent = successRate + '%';
  document.getElementById('kpi-failed').textContent = failedRate + '%';
  document.getElementById('kpi-users').textContent = activeUsers.toLocaleString('id-ID');

  if (typeof Chart === 'undefined') return;

  // 2. Prepare Data for Daily Volume Chart
  const dailyCountsByType = { 'Vehicle': {}, 'Room': {}, 'Dormitory': {}, 'Zoom': {}, 'Repair': {}, 'Item': {} };
  const allDaysSet = new Set();
  
  filtered.forEach(r => {
      const dtStr = r.created_at || r.date_start;
      const safeDtStr = (dtStr && dtStr.includes(' ')) ? dtStr.replace(' ', 'T') : dtStr;
      const d = new Date(safeDtStr);
      const key = `${d.getFullYear()}/${(d.getMonth()+1).toString().padStart(2, '0')}/${d.getDate().toString().padStart(2, '0')}`;
      if (dailyCountsByType[r.type]) {
          dailyCountsByType[r.type][key] = (dailyCountsByType[r.type][key] || 0) + 1;
          allDaysSet.add(key);
      }
  });

  const sortedDays = Array.from(allDaysSet).sort((a,b) => new Date(a) - new Date(b));
  const dailyLabels = sortedDays.map(k => {
      const [y, m, d] = k.split('/');
      return `${d}/${m}`;
  });

  const typeConfig = {
      'Vehicle': { label: 'Kendaraan', color: '#2563eb' },
      'Room': { label: 'Ruangan', color: '#059669' },
      'Zoom': { label: 'Zoom', color: '#8b5cf6' },
      'Repair': { label: 'Perbaikan', color: '#dc2626' },
      'Item': { label: 'Barang', color: '#d97706' }
  };

  const datasets = [];
  if (type === 'all') {
      Object.keys(typeConfig).forEach(t => {
          const data = sortedDays.map(k => dailyCountsByType[t][k] || 0);
          if (data.some(v => v > 0)) {
              datasets.push({
                  label: typeConfig[t].label,
                  data: data,
                  borderColor: typeConfig[t].color,
                  backgroundColor: 'transparent',
                  borderWidth: 2,
                  fill: false,
                  tension: 0.3,
                  pointRadius: 3,
                  pointBackgroundColor: typeConfig[t].color
              });
          }
      });
  } else {
      const data = sortedDays.map(k => dailyCountsByType[type][k] || 0);
      datasets.push({
          label: typeConfig[type]?.label || 'Volume',
          data: data,
          borderColor: '#4e73df',
          backgroundColor: 'rgba(78, 115, 223, 0.1)',
          borderWidth: 2,
          fill: true,
          tension: 0.3,
          pointRadius: 3,
          pointBackgroundColor: '#4e73df'
      });
  }

  // Render Daily Volume Chart
  if (chartInstances.dailyVolume) chartInstances.dailyVolume.destroy();
  const ctxDaily = document.getElementById('dailyVolumeChart')?.getContext('2d');
  if (ctxDaily && dailyLabels.length > 0) {
      chartInstances.dailyVolume = new Chart(ctxDaily, {
          type: 'line',
          data: {
              labels: dailyLabels,
              datasets: datasets
          },
          options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: { 
                  legend: { 
                      display: type === 'all', 
                      position: 'top',
                      labels: { boxWidth: 12, usePointStyle: true, pointStyle: 'circle' }
                  } 
              },
              scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
          }
      });
  } else if (ctxDaily) {
      ctxDaily.clearRect(0, 0, ctxDaily.canvas.width, ctxDaily.canvas.height);
  }

  // 3. Prepare Data for Channel Chart (Proportion by Type)
  const typeCounts = {};
  filtered.forEach(r => { typeCounts[r.type] = (typeCounts[r.type] || 0) + 1; });
  const typeLabels = Object.keys(typeCounts);
  const typeData = Object.values(typeCounts);
  const typeColors = {
      'Vehicle': '#2563eb',
      'Room': '#059669',
      'Zoom': '#8b5cf6',
      'Repair': '#dc2626',
      'Item': '#d97706'
  };

  // Render Channel Chart
  if (chartInstances.channel) chartInstances.channel.destroy();
  const ctxChannel = document.getElementById('channelChart')?.getContext('2d');
  if (ctxChannel && typeLabels.length > 0) {
      chartInstances.channel = new Chart(ctxChannel, {
          type: 'doughnut',
          data: {
              labels: typeLabels.map(l => ({'Vehicle':'Kendaraan','Room':'Ruangan','Zoom':'Zoom','Repair':'Perbaikan','Item':'Barang'}[l] || l)),
              datasets: [{
                  data: typeData,
                  backgroundColor: typeLabels.map(l => typeColors[l] || '#858796'),
                  borderWidth: 1
              }]
          },
          options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: { legend: { position: 'right' } }
          }
      });
  }

  // 4. Prepare Data for Top Users Chart
  const userCounts = {};
  filtered.forEach(r => {
      if (r.applicant_name) {
          const name = r.applicant_name.trim();
          userCounts[name] = (userCounts[name] || 0) + 1;
      }
  });
  const topUsers = Object.entries(userCounts).sort((a,b) => b[1] - a[1]).slice(0, 10);

  // Render Top Users Chart
  if (chartInstances.topUsers) chartInstances.topUsers.destroy();
  const ctxTopUsers = document.getElementById('topUsersChart')?.getContext('2d');
  if (ctxTopUsers && topUsers.length > 0) {
      chartInstances.topUsers = new Chart(ctxTopUsers, {
          type: 'bar',
          data: {
              labels: topUsers.map(u => u[0].substring(0, 15) + (u[0].length>15?'...':'')),
              datasets: [{
                  label: 'Total Pengajuan',
                  data: topUsers.map(u => u[1]),
                  backgroundColor: '#36b9cc',
                  borderRadius: 4
              }]
          },
          options: {
              responsive: true,
              maintainAspectRatio: false,
              indexAxis: 'y',
              plugins: { legend: { display: false } },
              scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
          }
      });
  }

  // 5. Prepare & Render Peak Traffic Heatmap
  const heatmapContainer = document.getElementById('peakTrafficHeatmap');
  if (heatmapContainer) {
      const days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
      const hours = Array.from({length: 12}, (_, i) => i + 7); // 07:00 to 18:00
      
      const heatData = {};
      days.forEach(d => heatData[d] = {});
      
      let maxHeat = 0;
      filtered.forEach(r => {
          const dtStr = r.created_at || r.date_start;
          if (!dtStr) return;
          // Format "YYYY-MM-DD HH:mm:ss" -> "YYYY-MM-DDTHH:mm:ss" untuk memaksa browser membacanya sebagai Waktu Lokal, bukan UTC
          const safeDtStr = dtStr.includes(' ') ? dtStr.replace(' ', 'T') : dtStr;
          const d = new Date(safeDtStr);
          if (isNaN(d)) return;
          const day = days[d.getDay()];
          const hr = d.getHours();
          if (hr >= 7 && hr <= 18) {
              heatData[day][hr] = (heatData[day][hr] || 0) + 1;
              if (heatData[day][hr] > maxHeat) maxHeat = heatData[day][hr];
          }
      });

      if (maxHeat === 0) {
          heatmapContainer.innerHTML = '<div style="text-align:center; padding: 2rem; color: #858796;">Tidak ada data pada jam kerja</div>';
      } else {
          let heatHtml = `<table class="heatmap-table">
            <thead>
              <tr>
                <th>Hari / Jam</th>
                ${hours.map(h => `<th>${h.toString().padStart(2,'0')}:00</th>`).join('')}
              </tr>
            </thead>
            <tbody>`;
          
          const displayDays = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
          displayDays.forEach(day => {
              heatHtml += `<tr><td style="font-weight:bold; background:#f8fafc; color:#475569;">${day}</td>`;
              hours.forEach(hr => {
                  const val = heatData[day][hr] || 0;
                  const intensity = maxHeat > 0 ? val / maxHeat : 0;
                  const color = `rgba(78, 115, 223, ${Math.max(0.05, intensity)})`;
                  const fontColor = intensity > 0.5 ? '#fff' : '#858796';
                  heatHtml += `<td style="background-color:${color}; color:${fontColor}; font-weight: 600;" title="${day} ${hr}:00 - ${val} Pengajuan">${val > 0 ? val : ''}</td>`;
              });
              heatHtml += `</tr>`;
          });
          heatHtml += `</tbody></table>`;
          heatmapContainer.innerHTML = heatHtml;
      }
  }

  // 6. Prepare Data for Top Items Chart
  const itemCounts = {};
  filtered.forEach(r => {
      let itemName = '';
      if (r.type === 'Vehicle' && r.vehicle_id) {
          if (typeof VEHICLE_MAP !== 'undefined' && VEHICLE_MAP[r.vehicle_id]) {
              itemName = VEHICLE_MAP[r.vehicle_id];
          } else {
              return; // Abaikan kendaraan yang belum di-assign atau data lama
          }
      } else if (r.type === 'Room' && r.room_id) {
          itemName = (typeof ROOM_MAP !== 'undefined' && ROOM_MAP[r.room_id]) ? ROOM_MAP[r.room_id] : `Ruang ${r.room_id}`;
      } else if (r.type === 'Zoom' && r.zoom_account_id) {
          itemName = `Akun Zoom ${r.zoom_account_id}`;
      } else if (r.type === 'Item' && r.item_name) {
          itemName = r.item_name.trim();
      }
      
      if (itemName) {
          itemCounts[itemName] = (itemCounts[itemName] || 0) + 1;
      }
  });

  const topItems = Object.entries(itemCounts).sort((a,b) => b[1] - a[1]).slice(0, 10);

  // Render Top Items Chart
  if (chartInstances.topItems) chartInstances.topItems.destroy();
  const ctxTopItems = document.getElementById('topItemsChart')?.getContext('2d');
  if (ctxTopItems) {
      if (topItems.length > 0) {
          chartInstances.topItems = new Chart(ctxTopItems, {
              type: 'bar',
              data: {
                  labels: topItems.map(u => u[0].substring(0, 25) + (u[0].length>25?'...':'')),
                  datasets: [{
                      label: 'Total Penggunaan',
                      data: topItems.map(u => u[1]),
                      backgroundColor: '#1cc88a',
                      borderRadius: 4
                  }]
              },
              options: {
                  responsive: true,
                  maintainAspectRatio: false,
                  plugins: { legend: { display: false } },
                  scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
              }
          });
      } else {
          // Clear canvas if no data
          ctxTopItems.clearRect(0, 0, ctxTopItems.canvas.width, ctxTopItems.canvas.height);
          ctxTopItems.font = "14px Inter";
          ctxTopItems.fillStyle = "#858796";
          ctxTopItems.textAlign = "center";
          ctxTopItems.fillText("Tidak ada data", ctxTopItems.canvas.width/2, ctxTopItems.canvas.height/2);
      }
  }
}

// --- PROFILE ---
function renderProfile() {
  return `
  <div class="page-header d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Profil Saya</h1>
  </div>

  <div class="grid-2" style="gap: 1.5rem;">
    <!-- Profile Card -->
    <div class="card card-shadow mb-4">
      <div class="card-body text-center" style="padding: 2.5rem 1.5rem;">
        <div style="width: 100px; height: 100px; border-radius: 50%; background: #4e73df; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; font-weight: 800; margin: 0 auto 1.5rem; border: 4px solid #f8f9fc; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
          ${ADMIN_NAME.charAt(0).toUpperCase()}
        </div>
        <h5 class="font-weight-bold-stats text-gray-800 mb-1" style="font-size: 1.25rem;">${ADMIN_NAME}</h5>
        <div class="text-xs font-weight-bold-stats text-primary-stats text-uppercase mb-3" style="font-size: 0.75rem;">Administrator System</div>
        <div style="display:flex; justify-content:center; gap:0.5rem; margin-top: 1rem;">
          <button class="btn btn-sm btn-primary shadow-sm" style="font-size: 0.75rem; padding: 0.5rem 1rem;">Edit Profil</button>
        </div>
      </div>
    </div>

    <!-- Details Card -->
    <div class="card card-shadow mb-4">
      <div class="card-header-stats">
        <h6 class="m-0 font-weight-bold-stats text-primary-stats">Informasi Akun</h6>
      </div>
      <div class="card-body">
        <div style="display:grid; gap: 1.25rem;">
          <div>
            <label style="display:block; font-size: 0.7rem; font-weight: 800; color: #b7b9cc; text-transform: uppercase; margin-bottom: 0.25rem;">NIP/NIK (Login Identity)</label>
            <div style="font-weight: 700; color: #5a5c69; font-size: 0.9rem;">${ADMIN_USERNAME}</div>
          </div>
          <div style="height: 1px; background: #eaecf4;"></div>
          <div>
            <label style="display:block; font-size: 0.7rem; font-weight: 800; color: #b7b9cc; text-transform: uppercase; margin-bottom: 0.25rem;">Nama Lengkap</label>
            <div style="font-weight: 700; color: #5a5c69; font-size: 0.9rem;">${ADMIN_NAME}</div>
          </div>
          <div style="height: 1px; background: #eaecf4;"></div>
          <div>
            <label style="display:block; font-size: 0.7rem; font-weight: 800; color: #b7b9cc; text-transform: uppercase; margin-bottom: 0.25rem;">Jabatan</label>
            <div style="font-weight: 700; color: #5a5c69; font-size: 0.9rem;">Administrator Utama</div>
          </div>
        </div>
        <div style="margin-top: 2rem; background: #f8f9fc; padding: 1rem; border-radius: 0.5rem; border: 1px solid #e3e6f0;">
          <p style="font-size: 0.75rem; color: #858796; margin-bottom: 0; display: flex; align-items: center; gap: 0.5rem;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            Untuk mengubah password atau data diri, silakan hubungi tim IT SEAMEO BIOTROP.
          </p>
        </div>
      </div>
    </div>
  </div>
  `;
}

// ===== TIMELINE LOGIC =====
function parseLogDate(dateStr) {
  try {
    let clean = dateStr.replace(/[\[\]]/g, '').trim();
    // Fix time separator 14.02 -> 14:02
    clean = clean.replace('.', ':');
    const stdTimestamp = Date.parse(clean);
    if (!isNaN(stdTimestamp)) return new Date(stdTimestamp).toISOString();
    return new Date().toISOString();
  } catch (e) {
    return new Date().toISOString();
  }
}

function getTimelineEvents(req) {
  const events = [];
  // 1. Created Event
  events.push({
    id: 'created',
    title: 'Request Created',
    date: req.created_at || req.date_start,
    desc: (req.type === 'Item2')
      ? ((req.applicant_unit || '').toLowerCase().includes('fmd')
          ? 'Permohonan berhasil dikirim dan diteruskan ke PIC Gudang untuk pemeriksaan barang.'
          : 'Permohonan berhasil dikirim dan menunggu persetujuan Manajer Departemen.')
      : 'Permohonan berhasil dikirim dan menunggu verifikasi.',
    user: req.applicant_name,
    role: 'Applicant',
    icon: 'file-text',
    color: '#94a3b8'
  });

  // 2. Parsed from Notes
  if (req.note) {
    const lines = req.note.split('\n');
    lines.forEach((line, idx) => {
      // Format: [timestamp] [role] - [status]: [message]
      const match = line.match(/^\[(.*?)\]\s*\[(.*?)\]\s*-\s*(.*?):\s*(.*)$/);
      if (match) {
        const [_, ts, role, statusRaw, msg] = match;
        const status = statusRaw.toLowerCase();
        let title = 'Status Update';
        let color = '#3b82f6';
        let icon  = 'history';

        if (status === 'approved') { title = (req.type === 'Item2') ? 'Approved by Manager FMD (Gudang Menyiapkan Barang)' : 'Approved by FMD Manager'; color = '#16a34a'; icon = 'check-circle'; }
        else if (status === 'ready_for_user') { title = (req.type === 'Vehicle') ? 'Ready for User (Mobil Siap Digunakan)' : (req.type === 'Item2' ? 'Ready for User (Siap Diambil di Gudang)' : 'Ready for User (Siap Digunakan)'); color = '#0891b2'; icon = 'check-circle'; }
        else if (status === 'completed') { title = 'Completed'; color = '#2563eb'; icon = 'check-circle'; }
        else if (status === 'returned') { title = 'Returned'; color = '#2563eb'; icon = 'check-circle'; }
        else if (status === 'rejected') { title = 'Rejected'; color = '#dc2626'; icon = 'x-circle'; }
        else if (status === 'canceled') { title = 'Declined / Canceled'; color = '#6b7280'; icon = 'x-circle'; }
        else if (status === 'waiting_manager_unit') { title = 'Menunggu Approval Manager Unit'; color = '#8b5cf6'; icon = 'clock'; }
        else if (status === 'verified') { title = (req.type === 'Item2') ? 'Disetujui Manager Unit (Proses PIC Gudang)' : 'Verified by Admin'; color = '#6366f1'; icon = 'check-circle'; }
        else if (status === 'in-progress') { title = 'Processed by PIC'; color = '#f97316'; icon = 'wrench'; }
        else if (status === 'waiting_manager_fmd') { title = 'Waiting for FMD Manager'; color = '#6366f1'; icon = 'clock'; }
        else if (status === 'waiting_manager_fad') { title = 'Waiting for FAD Manager'; color = '#6366f1'; icon = 'clock'; }
        else if (status === 'waiting_ppk') { title = 'Waiting for PPK'; color = '#a855f7'; icon = 'clock'; }
        else if (status === 'waiting_bod') { title = 'Waiting for BOD'; color = '#db2777'; icon = 'clock'; }
        else if (status === 'approved_waiting_fund') { title = 'Approved - Waiting Fund'; color = '#d97706'; icon = 'clock'; }

        events.push({
          id: 'note-' + idx,
          title: title,
          date: parseLogDate(ts),
          desc: msg,
          user: role.replace(/[\[\]]/g, ''),
          role: role,
          icon: icon,
          color: color
        });
      } else {
        // Format: [timestamp] [user]: [message]
        const match2 = line.match(/^\[(.*?)\]\s*\[(.*?)\]:\s*(.*)$/);
        if (match2) {
          const [_, ts, user, msg] = match2;
          events.push({
            id: 'note-' + idx,
            title: 'Catatan / Komentar',
            date: parseLogDate(ts),
            desc: msg,
            user: user.replace(/[\[\]]/g, ''),
            role: 'System/Admin',
            icon: 'file-text',
            color: '#64748b'
          });
        }
      }
    });
  }

  return events.sort((a, b) => new Date(a.date) - new Date(b.date));
}

function getIconSvg(name) {
  const icons = {
    'file-text': '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>',
    'history': '<polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4.98"/>',
    'check-circle': '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
    'x-circle': '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
    'wrench': '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
    'clock': '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'
  };
  return `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${icons[name] || icons['file-text']}</svg>`;
}

// ===== NOTIFICATION DROPDOWN =====
function toggleNotifDropdown(e) {
  e.stopPropagation();
  const dropdown = document.getElementById('notif-dropdown');
  dropdown.classList.toggle('open');
}

function renderNotifDropdown() {
  const container = document.getElementById('notif-list');
  if (!container) return;

  if (picPendingRequests.length === 0) {
    container.innerHTML = `<div class="notif-empty">Tidak ada pengajuan baru yang perlu diproses.</div>`;
    return;
  }

  container.innerHTML = picPendingRequests.map(r => {
    // Extract date info (e.g., "29 Jan")
    const safeCreated = (r.created_at && r.created_at.includes(' ')) ? r.created_at.replace(' ', 'T') : r.created_at;
    const d = new Date(safeCreated);
    const dateStr = d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
    
    return `
      <div class="notif-item" onclick="openDetailView(${r.id}, '${r.type}', 'tinjau')">
        <div class="notif-item-top">
          <span class="notif-type-badge">${r.type}</span>
          <span class="notif-date">${dateStr}</span>
        </div>
        <div class="notif-title">${r.details}</div>
        <div class="notif-subtitle">Oleh: ${r.applicant_name}</div>
      </div>
    `;
  }).join('');
}

// Close dropdown on click outside
document.addEventListener('click', (e) => {
  const dropdown = document.getElementById('notif-dropdown');
  if (dropdown && dropdown.classList.contains('open')) {
    if (!dropdown.contains(e.target) && !document.getElementById('notification-area').contains(e.target)) {
      dropdown.classList.remove('open');
    }
  }
});

// ===== OPEN DETAIL VIEW =====
let currentDetailReq = null;
let currentDetailMode = 'tinjau';
function openDetailView(id, type, mode = 'tinjau') {
  // Konversi id ke Number untuk menghindari mismatch String vs Number dari JSON
  const numId = Number(id);
  const req = allRequests.find(r => Number(r.id) === numId && r.type === type);
  if (!req) {
    Toast.error(`Request #${id} (${type}) tidak ditemukan. Coba refresh halaman.`);
    console.warn('openDetailView: not found', id, type, allRequests.slice(0,3));
    return;
  }
  currentRequestId   = numId;
  currentRequestNote = req.note || '';
  currentDetailReq   = req;
  currentDetailMode  = mode;

  // Switch ke detail view menggantikan modal
  switchView('detail_pengajuan');

  // Load RAB jika tipe Repair
  if (type === 'Repair') {
    setTimeout(() => loadRABView(numId), 50);
  }
}

function checkResourceConflict(currentReq, resourceType, resourceId) {
  if (!resourceId) return false;
  if (resourceType === 'driver' && resourceId === 'TANPA_SUPIR') return false;
  if (resourceType === 'technician' && resourceId === 'TANPA_TEKNISI') return false;

  const activeStatuses = ['approved', 'ready_for_user', 'in-progress', 'verified', 'waiting_manager_fad', 'waiting_ppk', 'waiting_bod', 'approved_waiting_fund'];
  
  const curStartStr = currentReq.date_start + 'T' + ((currentReq.raw_time_start || '').substring(0, 5) || '00:00') + ':00';
  const curEndStr = (currentReq.raw_date_end || currentReq.date_start) + 'T' + ((currentReq.raw_time_end || '').substring(0, 5) || '23:59') + ':00';
  
  const curStart = new Date(curStartStr).getTime();
  const curEnd = new Date(curEndStr).getTime();

  for (const r of allRequests) {
    if (r.id === currentReq.id && r.type === currentReq.type) continue;
    if (!activeStatuses.includes(r.status)) continue;
    
    let match = false;
    if (resourceType === 'Vehicle' && r.type === 'Vehicle' && String(r.vehicle_id) === String(resourceId)) match = true;
    if (resourceType === 'driver' && r.type === 'Vehicle' && String(r.driver_name) === String(resourceId)) match = true;
    if (resourceType === 'technician' && r.type === 'Repair' && r.technician_name) {
      if (isTechnicianSelected(r.technician_name, String(resourceId), allEmployees)) match = true;
    }
    if (resourceType === 'Room' && r.type === 'Room' && String(r.room_id) === String(resourceId)) match = true;
    if (resourceType === 'Dormitory' && r.type === 'Dormitory' && String(r.dormitory_id) === String(resourceId)) match = true;
    
    if (match) {
      const rStartStr = r.date_start + 'T' + ((r.raw_time_start || '').substring(0, 5) || '00:00') + ':00';
      const rEndStr = (r.raw_date_end || r.date_start) + 'T' + ((r.raw_time_end || '').substring(0, 5) || '23:59') + ':00';
      
      const rStart = new Date(rStartStr).getTime();
      const rEnd = new Date(rEndStr).getTime();
      
      if (rStart < curEnd && rEnd > curStart) {
        return true;
      }
    }
  }
  return false;
}

function renderDetailPengajuan() {
  // Mode 'tinjau' = dari Manajemen Pengajuan → tampilkan form pemrosesan
  // Mode lainnya (misal 'track') = dari Track Pengajuan → tampilkan reporting detail
  if (currentDetailMode === 'tinjau') {
    return renderDetailPengajuanTinjau();
  }
  return renderDetailPengajuanTrack();
}

function renderDetailPengajuanTinjau() {
  const req = currentDetailReq;
  if (!req) return `<div class="page-header"><h1>Tidak ada data</h1></div>`;

  const isFinal = ['completed','returned','rejected','canceled'].includes(req.status);
  const isActiveWorkflow = ['pending','waiting_manager_fmd','approved','ready_for_user','in-progress'].includes(req.status);

  // ── Jadwal baris ──
  const ds = formatDate(req.date_start);
  const de = req.raw_date_end ? ` s/d ${formatDate(req.raw_date_end)}` : '';
  const ts = req.raw_time_start || '';
  const te = req.raw_time_end   || '';
  const timeStr = (ts || te) ? `${ts}${te ? ' - ' + te : ''}` : '(Seharian)';
  const jadwalVal = `${ds}${de}<br><span style="font-size:.75rem;color:#6b7280;">Jam: ${timeStr}</span>`;

  // ── Category label ──
  const catLabel = { Vehicle:'Kendaraan Dinas', Room:'Ruangan', Zoom:'Zoom Meeting', Repair:'Perbaikan Fasilitas', Item:'Peminjaman Barang', Item2:'Permintaan Barang' }[req.type] || req.type;

  // ── Strict Role-Based Workflow Logic (deklarasi di awal agar bisa digunakan di seluruh fungsi) ──
  const PIC_MAP_LOCAL = {
    'Vehicle':   ['198605082025211053'],
    'Item':      ['198902222025211044', '198605082025211053'],
    'Item2':     ['198902222025211044', '198605082025211053'],
    'Zoom':      ['198902222025211044'],
    'Room':      ['199008092025212052', '16268300055'],
    'Dormitory': ['199008092025212052', '16268300055'],
    'Repair':    ['198605082025211053', '197212162014091003', '198902222025211044', '16268000027']
  };
  const SUPER_ADMIN_NIKS_LOCAL = ['000000000000000000'];
  const allowedPICs  = PIC_MAP_LOCAL[req.type] || [];
  const isPIC        = allowedPICs.includes(ADMIN_USERNAME);
  const MANAGER_FMD_NIK = '197707072025211067';
  const isManagerFMD = (CURRENT_ROLE === 'managerFMD' || ADMIN_USERNAME === MANAGER_FMD_NIK);
  const isSuperAdmin = SUPER_ADMIN_NIKS_LOCAL.includes(ADMIN_USERNAME);

  // ── Bagian assign kendaraan ──
  const vehicleSection = (req.type === 'Vehicle' && (isPIC || isSuperAdmin || isManagerFMD) && !['canceled', 'rejected', 'completed', 'returned'].includes(req.status)) ? `
    <div style="background:#fff7ed; border:1px solid #ffedd5; padding:1.25rem; border-radius:0.5rem; margin-bottom:1rem;">
      <div style="font-weight:700; color:#9a3412; margin-bottom:0.75rem; display:flex; align-items:center; gap:0.5rem;">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 11l1.5-4.5h11L19 11M3 11h18v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5M7 16v-2M17 16v-2"/></svg>
        Pilih Kendaraan (Wajib)
      </div>
      <div class="form-group" style="margin-bottom:1.5rem">
        <select id="assign-vehicle" class="form-select" style="background:#fff;">
          <option value="">Pilih Kendaraan Dinas...</option>
          <option value="TANPA_KENDARAAN" style="color:#ea580c; font-weight:bold;">[0] Tanpa Kendaraan (Hanya Jasa Driver / Mobil Pribadi)</option>
          ${ALL_VEHICLES.map(v => {
            const conflict = checkResourceConflict(req, 'Vehicle', v.id);
            return `<option value="${v.id}"${req.vehicle_id === v.id ? ' selected' : ''}${conflict ? ' disabled' : ''}>${v.name}${conflict ? ' (Digunakan)' : ''}</option>`;
          }).join('')}
        </select>
      </div>

      <div style="font-weight:700; color:#9a3412; margin-bottom:0.75rem; display:flex; align-items:center; gap:0.5rem;">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 7a4 4 0 1 0 0-8 4 4 0 0 0 0 8M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Set Driver (Wajib)
      </div>
      <div class="form-group" style="margin-bottom:0">
        <select id="assign-driver" class="form-select" style="background:#fff;">
          <option value="">Pilih Driver dari Data Pegawai...</option>
          <option value="TANPA_SUPIR" style="color:#ea580c; font-weight:bold;">[0] Tanpa Supir (Tidak Ada Driver Tersedia)</option>
          ${(Array.isArray(allEmployees) ? allEmployees : []).filter(emp => emp.position && (String(emp.position).toLowerCase().includes('driver') || String(emp.position).toLowerCase().includes('pengemudi'))).map(emp => {
            const conflict = checkResourceConflict(req, 'driver', emp.full_name);
            return `<option value="${emp.full_name}"${req.driver_name?.includes(emp.full_name) ? ' selected' : ''}${conflict ? ' disabled' : ''}>${emp.full_name} - ${emp.position}${conflict ? ' (Bertugas)' : ''}</option>`;
          }).join('')}
        </select>
      </div>
      <div style="font-size:0.75rem; color:#ea580c; font-style:italic; margin-top:1rem;">* Kendaraan dan Driver wajib dipilih sebelum melakukan verifikasi ke Manager.</div>
      ${req.status !== 'pending' ? `
        <button class="btn btn-warning btn-full" style="margin-top:1rem; background-color:#f59e0b; color:#fff;" onclick="doVehicleAssign(${req.id}, '${req.status}')">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:0.25rem;vertical-align:-3px;"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
          Update Penempatan Kendaraan / Driver
        </button>
      ` : ''}
    </div>` : '';

  // ── Bagian assign Zoom ──
  const zoomSection = (req.type === 'Zoom' && (req.status === 'pending' || (req.status === 'waiting_manager_fmd' && (isManagerFMD || isSuperAdmin)))) ? `
    <div style="background:#ecfeff; border:1px solid #cffafe; padding:1.25rem; border-radius:0.5rem; margin-bottom:1rem;">
      <div style="font-weight:700; color:#155e75; margin-bottom:0.75rem;">Link / Host Key (Optional)</div>
      <div class="form-group" style="margin-bottom:0">
        <input type="text" id="assign-zoom" class="form-input" style="background:#fff; border-color:#a5f3fc;" placeholder="Contoh: https://zoom.us/j/..., Host Key: 123456" />
      </div>
    </div>` : '';

  // ── Bagian assign Item ──
  const itemSection = (req.type === 'Item' && (req.status === 'pending' || (req.status === 'waiting_manager_fmd' && (isManagerFMD || isSuperAdmin)))) ? `
    <div style="background:#faf5ff; border:1px solid #f3e8ff; padding:1.25rem; border-radius:0.5rem; margin-bottom:1rem;">
      <div style="font-weight:700; color:#6b21a8; margin-bottom:0.75rem;">Asset ID / Note (Optional)</div>
      <div class="form-group" style="margin-bottom:0">
        <input type="text" id="assign-item" class="form-input" style="background:#fff; border-color:#d8b4fe;" placeholder="Contoh: PROJ-001, Kondisi Baik" />
      </div>
    </div>` : '';

  // ── Bagian assign Room ──
  const roomSection = (req.type === 'Room' && (isPIC || isSuperAdmin || isManagerFMD) && !['canceled', 'rejected', 'completed', 'returned'].includes(req.status)) ? `
    <div style="background:#f0fdf4; border:1px solid #dcfce7; padding:1.25rem; border-radius:0.5rem; margin-bottom:1rem;">
      <div style="font-weight:700; color:#166534; margin-bottom:0.75rem; display:flex; align-items:center; gap:0.5rem;">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>
        Plotting / Ubah Ruangan
      </div>
      <div class="form-group" style="margin-bottom:0">
        <select id="assign-room" class="form-select" style="background:#fff;">
          <option value="">Pilih Ruangan...</option>
          ${ALL_ROOMS.map(r => {
            const conflict = checkResourceConflict(req, 'Room', r.id);
            return `<option value="${r.id}"${req.room_id === r.id ? ' selected' : ''}${conflict ? ' disabled' : ''}>${r.name}${conflict ? ' (Digunakan)' : ''}</option>`;
          }).join('')}
        </select>
        <div style="font-size:0.75rem; color:#15803d; font-style:italic; margin-top:0.5rem;">* Anda dapat mengubah ruangan yang dipilih user jika diperlukan.</div>
      </div>
      ${req.status !== 'pending' ? `
        <button class="btn btn-warning btn-full" style="margin-top:1rem; background-color:#f59e0b; color:#fff;" onclick="doRoomApprove(${req.id}, '${req.status}')">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:0.25rem;vertical-align:-3px;"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
          Update Penempatan Ruangan
        </button>
      ` : ''}
    </div>` : '';

  // ── Bagian assign Dormitory ──
  const dormitorySection = (req.type === 'Dormitory' && (isPIC || isSuperAdmin || isManagerFMD) && !['canceled', 'rejected', 'completed', 'returned'].includes(req.status)) ? `
    <div style="background:#fdf4ff; border:1px solid #fbcfe8; padding:1.25rem; border-radius:0.5rem; margin-bottom:1rem;">
      <div style="font-weight:700; color:#831843; margin-bottom:0.75rem; display:flex; align-items:center; gap:0.5rem;">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        Plotting / Ubah Dormitory
      </div>
      <div class="form-group" style="margin-bottom:0">
        <select id="assign-dormitory" class="form-select" style="background:#fff;">
          <option value="">Pilih Dormitory...</option>
          ${ALL_DORMITORIES.map(r => {
            const conflict = checkResourceConflict(req, 'Dormitory', r.id);
            return `<option value="${r.id}"${req.dormitory_id === r.id ? ' selected' : ''}${conflict ? ' disabled' : ''}>${r.name}${conflict ? ' (Digunakan)' : ''}</option>`;
          }).join('')}
        </select>
        <div style="font-size:0.75rem; color:#be185d; font-style:italic; margin-top:0.5rem;">* Anda wajib memploting dormitory untuk user.</div>
      </div>
      ${req.status !== 'pending' ? `
        <button class="btn btn-warning btn-full" style="margin-top:1rem; background-color:#f59e0b; color:#fff;" onclick="doDormitoryApprove(${req.id}, '${req.status}')">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:0.25rem;vertical-align:-3px;"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
          Update Penempatan Dormitory
        </button>
      ` : ''}
    </div>` : '';

  // ── Bagian assign Teknisi Repair (Multi-Select) ──
  const repairSection = (req.type === 'Repair' && (isPIC || isSuperAdmin || isManagerFMD || CURRENT_ROLE === 'bendahara') && !['canceled', 'rejected', 'completed'].includes(req.status)) ? `
    <div style="background:#f0fdfa; border:1px solid #ccfbf1; padding:1.25rem; border-radius:0.5rem; margin-bottom:1rem;">
      <div style="font-weight:700; color:#0f766e; margin-bottom:0.75rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
        <span style="display:flex; align-items:center; gap:0.5rem;">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
          Pilih Teknisi / Pelaksana (Bisa Pilih > 1)
        </span>
        <span id="assign-tech-count-badge" style="font-size:0.72rem; font-weight:700; color:#0f766e; background:#ccfbf1; padding:2px 8px; border-radius:12px;">
          ${(function(){
            const curTechs = parseRepairTechnicians(req.technician_name, allEmployees);
            return curTechs.length ? `${curTechs.length} Teknisi Terpilih` : (req.technician_name === 'TANPA_TEKNISI' ? 'Tanpa Teknisi' : 'Belum Dipilih');
          })()}
        </span>
      </div>
      <div style="display:flex; flex-direction:column; gap:0.45rem;">
        ${getRepairTechnicians(allEmployees).map((emp) => {
          const conflict = checkResourceConflict(req, 'technician', emp.full_name);
          const isSelected = isTechnicianSelected(req.technician_name, emp, allEmployees);
          return `
          <label style="display:flex; align-items:center; gap:0.65rem; padding:0.6rem 0.75rem; background:${isSelected ? '#f0fdf4' : '#fff'}; border:1px solid ${isSelected ? '#0d9488' : '#e2e8f0'}; border-radius:6px; cursor:pointer; transition:all 0.15s; margin:0;" class="tech-checkbox-row">
            <input type="checkbox" name="assign_technician_checkbox" value="${emp.full_name}" 
                   ${isSelected ? 'checked' : ''} 
                   onchange="onTechnicianCheckboxChange(this)" 
                   style="width:17px; height:17px; accent-color:#0d9488; cursor:pointer; flex-shrink:0;" />
            <div style="flex:1; min-width:0; line-height:1.3;">
              <div style="font-size:0.875rem; font-weight:600; color:#1e293b;">${emp.full_name}</div>
              <div style="font-size:0.72rem; color:#64748b;">NIP/NIK: ${emp.nip_nik}${conflict ? ' <span style="color:#dc2626; font-weight:700;">(Sedang Bertugas)</span>' : ''}</div>
            </div>
            ${isSelected ? '<span style="font-size:0.7rem; font-weight:700; color:#0d9488; background:#ccfbf1; padding:2px 6px; border-radius:4px;">Terpilih</span>' : ''}
          </label>`;
        }).join('')}
        
        <label style="display:flex; align-items:center; gap:0.65rem; padding:0.6rem 0.75rem; background:${req.technician_name === 'TANPA_TEKNISI' ? '#fff7ed' : '#fff'}; border:1px solid ${req.technician_name === 'TANPA_TEKNISI' ? '#ea580c' : '#e2e8f0'}; border-radius:6px; cursor:pointer; transition:all 0.15s; margin-top:0.25rem;" class="tech-checkbox-row">
          <input type="checkbox" name="assign_technician_checkbox" value="TANPA_TEKNISI" 
                 ${req.technician_name === 'TANPA_TEKNISI' ? 'checked' : ''} 
                 onchange="onTechnicianCheckboxChange(this)" 
                 style="width:17px; height:17px; accent-color:#ea580c; cursor:pointer; flex-shrink:0;" />
          <div style="flex:1; min-width:0; line-height:1.3;">
            <div style="font-size:0.85rem; font-weight:700; color:#ea580c;">[0] Tanpa Teknisi (Mandiri / Vendor Luar)</div>
            <div style="font-size:0.7rem; color:#9a3412;">Pilih opsi ini jika perbaikan dilakukan pihak ketiga atau mandiri</div>
          </div>
        </label>
      </div>
      <div style="font-size:0.75rem; color:#0d9488; font-style:italic; margin-top:0.6rem;">* Centang satu atau beberapa teknisi sekaligus untuk penugasan tim perbaikan.</div>
      <button class="btn btn-warning btn-full" style="margin-top:0.85rem; background-color:#0d9488; border-color:#0f766e; color:#fff;" onclick="doRepairAssign(${req.id})">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:0.25rem;vertical-align:-3px;"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
        Update Penugasan Teknisi
      </button>
    </div>` : '';

  // NOTE: All users on admin/index.php have CURRENT_ROLE='admin' (from login redirect).
  // Access control MUST be based on ADMIN_USERNAME (which = NIK) or CURRENT_ROLE for specific non-admin roles.
  // (isPIC, isManagerFMD, isSuperAdmin sudah dideklarasikan di atas fungsi ini)

  // Helper: reminder box
  function reminderBox(icon, title, msg) {
    return `<div style="background:#f8fafc;border:1px solid #e2e8f0;padding:1.1rem 1.25rem;border-radius:0.6rem;display:flex;gap:0.75rem;align-items:flex-start;">
      <span style="font-size:1.4rem;line-height:1;">${icon}</span>
      <div><div style="font-weight:700;font-size:.875rem;color:#1e293b;margin-bottom:.25rem;">${title}</div><div style="font-size:.82rem;color:#64748b;line-height:1.5;">${msg}</div></div>
    </div>`;
  }

  let actionBtns  = '';
  let picMessage  = '';

  if (isFinal) {
    // No action needed for final states
  } else if (req.type === 'Repair') {
    // ── REPAIR WORKFLOW ──
    if (req.status === 'pending' && (isPIC || isSuperAdmin)) {
      actionBtns = `
      <div style="background:#f8fafc; border:1px solid #e2e8f0; padding:1.25rem; border-radius:0.5rem; margin-bottom:1rem;">
        <div style="font-weight:700; color:#334155; margin-bottom:0.75rem;">Opsi Penanganan Perbaikan</div>
        
        <div style="margin-bottom:1rem;">
          <div style="font-size:0.875rem; font-weight:600; margin-bottom:0.5rem; color:#475569;">1. Sanggup Dikerjakan Sendiri</div>
          <button class="btn btn-primary btn-full" onclick="openGudangModal(${req.id})" style="background:#059669;">&#x1F6E0; Proses Pengerjaan Sendiri</button>
        </div>

        <div>
          <div style="font-size:0.875rem; font-weight:600; margin-bottom:0.5rem; color:#475569;">2. Tidak Memungkinkan (Pihak Ketiga / Vendor)</div>
          <button class="btn btn-primary btn-full" onclick="openRABModal('Tidak memungkinkan dikerjakan sendiri (pihak ketiga/vendor)')" style="background:#4f46e5;">&#x1F3ED; Teruskan ke Vendor / Pihak Ketiga</button>
        </div>
      </div>`;
    } else if ((req.status === 'waiting_manager_fmd' || req.status === 'verified') && (isManagerFMD || isSuperAdmin)) {
      actionBtns = `<div style="display:flex;gap:.5rem;flex-direction:column;">
        <button class="btn btn-success btn-full" onclick="handleApproveRAB(${req.id})">✓ Approve RAB / Internal</button>
        <button class="btn btn-danger btn-full" onclick="updateStatus(${req.id},'Repair','rejected')">✕ Tolak</button>
      </div>`;
    } else if (req.status === 'waiting_bod' && (CURRENT_ROLE === 'bod' || isSuperAdmin)) {
      actionBtns = `<button class="btn btn-success btn-full" onclick="updateStatus(${req.id},'Repair','waiting_ppk')">✓ Approve (ke PPK)</button>`;
    } else if (req.status === 'waiting_ppk' && (CURRENT_ROLE === 'ppk' || isSuperAdmin)) {
      actionBtns = `<button class="btn btn-success btn-full" onclick="updateStatus(${req.id},'Repair','waiting_manager_fad')">✓ Approve (ke Manager FAD)</button>`;
    } else if (req.status === 'waiting_manager_fad' && (CURRENT_ROLE === 'managerFAD' || isSuperAdmin)) {
      actionBtns = `<button class="btn btn-success btn-full" onclick="updateStatus(${req.id},'Repair','approved_waiting_fund')">✓ Approve (Cairkan Dana)</button>`;
    } else if (req.status === 'approved_waiting_fund' && (CURRENT_ROLE === 'bendahara' || isSuperAdmin)) {
      actionBtns = `<div style="background:#fffbeb;border:1px solid #fef3c7;padding:1rem;border-radius:.5rem;">
        <div style="font-weight:700;color:#92400e;margin-bottom:0.5rem;">Pilih Pekerja / Staff (Bisa Pilih > 1):</div>
        <div style="display:flex; flex-direction:column; gap:0.4rem; margin-bottom:1rem;">
          ${getRepairTechnicians(allEmployees).map(e => {
            const isSelected = isTechnicianSelected(req.technician_name, e, allEmployees);
            return `
            <label style="display:flex; align-items:center; gap:0.5rem; background:#fff; padding:0.45rem 0.65rem; border:1px solid #fde68a; border-radius:6px; font-size:0.85rem; cursor:pointer; margin:0;">
              <input type="checkbox" name="assign_worker_checkbox" value="${e.full_name}" ${isSelected ? 'checked' : ''} style="accent-color:#d97706;" />
              <span><strong>${e.full_name}</strong> <span style="font-size:0.75rem; color:#78350f;">(${e.nip_nik})</span></span>
            </label>`;
          }).join('')}
        </div>
        <button class="btn btn-warning btn-full" onclick="doDisburseRepair(${req.id})" style="margin-bottom:1rem;">&#x1F4B0; Cairkan Dana & Mulai Kerja</button>
        <a href="${BASE_URL}/api/print_pum.php?id=${req.id}" target="_blank" class="btn btn-outline btn-full" style="display:block;text-align:center;">&#x1F5A8;&#xFE0F; Cetak PUM (PDF)</a>
      </div>`;
    } else if (req.status === 'approved' && (isPIC || isSuperAdmin || isManagerFMD)) {
      const hasChosenTech = hasSpecificRepairTechnician(req.technician_name);
      const canActTech    = !hasChosenTech || isCurrentAdminAssignedTechnician(req.technician_name, allEmployees) || isManagerFMD || isSuperAdmin;
      if (canActTech) {
        actionBtns = `<div style="display:flex;flex-direction:column;gap:.75rem;">
          <div style="background:#ecfdf5;border:1px solid #a7f3d0;padding:.9rem 1rem;border-radius:.5rem;font-size:.82rem;color:#065f46;">
            <strong>✅ Pengajuan Perbaikan Telah Disetujui.</strong><br>Silakan Teknisi Pelaksana memulai proses pengerjaan perbaikan (<b>In-Progress</b>) atau tandai selesai jika pekerjaan sudah tuntas.
          </div>
          <a href="${BASE_URL}/api/print_pum.php?id=${req.id}" target="_blank" class="btn btn-outline btn-full" style="display:block;text-align:center;">&#x1F5A8;&#xFE0F; Cetak PUM (PDF)</a>
          <button class="btn btn-primary btn-full" onclick="updateStatus(${req.id},'Repair','in-progress')">&#x1F6E0;&#xFE0F; Mulai Pengerjaan Perbaikan</button>
          <button class="btn btn-success btn-full" onclick="updateStatus(${req.id},'Repair','completed')">&#x2705; Tandai Selesai</button>
        </div>`;
      } else {
        picMessage = reminderBox('🛠️', 'Ditugaskan kepada Teknisi Terpilih',
          `Pengajuan perbaikan ini ditugaskan kepada teknisi: <b>${req.technician_name}</b>. Update status pengerjaan selanjutnya dilakukan oleh teknisi yang dipilih.`);
      }
    } else if ((req.status === 'in-progress' || req.status === 'ready_for_user') && (isPIC || isSuperAdmin || isManagerFMD)) {
      const hasChosenTech = hasSpecificRepairTechnician(req.technician_name);
      const canActTech    = !hasChosenTech || isCurrentAdminAssignedTechnician(req.technician_name, allEmployees) || isManagerFMD || isSuperAdmin;
      if (canActTech) {
        actionBtns = `
          <a href="${BASE_URL}/api/print_pum.php?id=${req.id}" target="_blank" class="btn btn-outline btn-full" style="display:block;text-align:center;margin-bottom:1rem;">&#x1F5A8;&#xFE0F; Cetak PUM (PDF)</a>
          <button class="btn btn-primary btn-full" onclick="updateStatus(${req.id},'Repair','completed')">&#x2705; Tandai Selesai</button>
        `;
      } else {
        picMessage = reminderBox('🛠️', 'Sedang Dikerjakan oleh Teknisi Terpilih',
          `Perbaikan ini sedang dikerjakan oleh teknisi: <b>${req.technician_name}</b>. Konfirmasi selesai dilakukan oleh teknisi yang dipilih.`);
      }
    } else {
      picMessage = reminderBox('⏳', 'Menunggu Proses',
        `Pengajuan sedang dalam tahap: <b>${getStatusLabel(req.status)}</b>. Tidak ada tindakan yang tersedia untuk peran Anda saat ini.`);
    }

  } else if (req.type === 'Item2') {
    // ══════════════════════════════════════════════════════════════
    // WORKFLOW ITEM2: PERMINTAAN BARANG
    // - Non-FMD: (waiting_manager_unit) -> Manager Dept -> (verified) PIC Gudang -> (waiting_manager_fmd) Manager FMD
    // - Unit FMD: Langsung (verified) PIC Gudang -> (waiting_manager_fmd) Manager FMD
    // - Selanjutnya: (approved) PIC Gudang siapkan barang -> (ready_for_user) -> (completed)
    // ══════════════════════════════════════════════════════════════
    const isDeptManager = isManagerForDept(req.applicant_unit) || isSuperAdmin;
    const isFmdUnitReq  = (req.applicant_unit || '').toLowerCase().includes('fmd');

    if (req.status === 'waiting_manager_unit' || req.status === 'pending') {
      // ── TAHAP 1: Approval Manajer Departemen (atau PIC Gudang jika unit FMD lama) ──
      if (isFmdUnitReq && (isPIC || isSuperAdmin)) {
        actionBtns = `<div style="display:flex;flex-direction:column;gap:.75rem;">
          <div style="background:#eff6ff;border:1px solid #bfdbfe;padding:.85rem;border-radius:.5rem;font-size:.82rem;color:#1e40af;">
            <strong>🔍 Pemeriksaan & Verifikasi PIC Gudang (Unit ${req.applicant_unit || 'FMD'}).</strong><br>
            Silakan PIC Gudang memeriksa ketersediaan barang. Anda dapat mengedit, menambah, atau mengubah jumlah barang di tabel di atas sebelum meneruskan ke Manager FMD.
          </div>
          <div style="display:flex;gap:.5rem;">
            <button class="btn btn-primary" style="flex:1;" onclick="updateStatus(${req.id},'Item2','waiting_manager_fmd')">✓ Teruskan ke Manager FMD</button>
            <button class="btn btn-danger" style="flex:1;" onclick="updateStatus(${req.id},'Item2','rejected')">✕ Tolak</button>
          </div>
        </div>`;
      } else if (isDeptManager) {
        actionBtns = `<div style="display:flex;gap:.5rem;flex-direction:column;">
          <div style="background:#f5f3ff;border:1px solid #ddd6fe;padding:.85rem;border-radius:.5rem;font-size:.82rem;color:#5b21b6;margin-bottom:.5rem;">
            <strong>👔 Persetujuan Manajer Departemen (${req.applicant_unit || 'Unit'})</strong><br>
            Sebagai Manajer Departemen, periksa kebutuhan barang ini. Jika disetujui, pengajuan akan diteruskan ke PIC Gudang untuk verifikasi ketersediaan stok barang.
          </div>
          <div style="display:flex;gap:.5rem;">
            <button class="btn btn-success" style="flex:1;" onclick="updateStatus(${req.id},'Item2','verified')">✓ Setujui (ke PIC Gudang)</button>
            <button class="btn btn-danger" style="flex:1;" onclick="updateStatus(${req.id},'Item2','rejected')">✕ Tolak</button>
          </div>
        </div>`;
      } else {
        picMessage = reminderBox('⌛', 'Menunggu Approval Manajer Departemen',
          `Pengajuan permintaan barang ini sedang menunggu persetujuan dari <b>Manajer Departemen ${req.applicant_unit || '-'}</b>. Setelah disetujui, pengajuan akan masuk ke tahap verifikasi PIC Gudang.`);
      }

    } else if (req.status === 'verified') {
      // ── TAHAP 2: PIC Permintaan Barang Review & Forward ke Manager FMD ──
      if (isPIC || isSuperAdmin) {
        actionBtns = `<div style="display:flex;flex-direction:column;gap:.75rem;">
          <div style="background:#eff6ff;border:1px solid #bfdbfe;padding:.85rem;border-radius:.5rem;font-size:.82rem;color:#1e40af;">
            <strong>🔍 ${isFmdUnitReq ? `Pemeriksaan & Verifikasi PIC Gudang (Unit ${req.applicant_unit || 'FMD'})` : `Disetujui Manajer Departemen (${req.applicant_unit || 'Unit'})`}.</strong><br>
            Silakan PIC Gudang memeriksa ketersediaan barang. Anda dapat mengedit, menambah, atau mengubah jumlah barang di tabel di atas sebelum meneruskan ke Manager FMD.
          </div>
          <div style="display:flex;gap:.5rem;">
            <button class="btn btn-primary" style="flex:1;" onclick="updateStatus(${req.id},'Item2','waiting_manager_fmd')">✓ Teruskan ke Manager FMD</button>
            <button class="btn btn-danger" style="flex:1;" onclick="updateStatus(${req.id},'Item2','rejected')">✕ Tolak</button>
          </div>
        </div>`;
      } else {
        picMessage = reminderBox('🔍', 'Proses Verifikasi PIC Gudang',
          isFmdUnitReq
            ? 'Pengajuan dari unit FMD saat ini sedang dalam proses pemeriksaan ketersediaan barang oleh PIC Gudang sebelum diteruskan ke Manager FMD.'
            : 'Pengajuan telah disetujui oleh Manajer Departemen dan saat ini sedang dalam proses pemeriksaan ketersediaan barang oleh PIC Gudang sebelum diteruskan ke Manager FMD.');
      }

    } else if (req.status === 'waiting_manager_fmd') {
      // ── TAHAP 3: Approval Manager FMD ──
      if (isManagerFMD || isSuperAdmin) {
        actionBtns = `<div style="display:flex;gap:.5rem;flex-direction:column;">
          <div style="background:#eef2ff;border:1px solid #c7d2fe;padding:.85rem;border-radius:.5rem;font-size:.82rem;color:#3730a3;margin-bottom:.5rem;">
            <strong>👔 Persetujuan Manager FMD</strong><br>
            Daftar barang telah diverifikasi oleh PIC Gudang. Berikan persetujuan akhir. Setelah disetujui, pengajuan akan dikembalikan ke PIC Gudang untuk penyiapan barang.
          </div>
          <div style="display:flex;gap:.5rem;">
            <button class="btn btn-success" style="flex:1;" onclick="updateStatus(${req.id},'Item2','approved')">✓ Setujui (Approved)</button>
            <button class="btn btn-danger" style="flex:1;" onclick="updateStatus(${req.id},'Item2','rejected')">✕ Tolak</button>
          </div>
        </div>`;
      } else if (isPIC) {
        picMessage = reminderBox('⏳', 'Menunggu Keputusan Manager FMD',
          'Pengajuan telah diverifikasi dan diteruskan ke Manager FMD. Menunggu persetujuan Manager FMD.');
      } else {
        picMessage = reminderBox('🔒', 'Akses Terbatas',
          'Tahap ini hanya dapat diproses oleh Manager FMD.');
      }

    } else if (req.status === 'approved') {
      // ── TAHAP 4: Approved → PIC Gudang siapkan barang & ubah status ke Ready for User ──
      if (isPIC || isSuperAdmin) {
        actionBtns = `<div style="display:flex;flex-direction:column;gap:.75rem;">
          <div style="background:#ecfdf5;border:1px solid #a7f3d0;padding:.85rem;border-radius:.5rem;font-size:.82rem;color:#065f46;">
            <strong>✅ Disetujui Manager FMD.</strong><br>
            Pengajuan telah disetujui Manager FMD dan dikembalikan ke PIC Gudang. Silakan siapkan barang di gudang. Jika barang sudah siap diserahkan kepada pemohon, klik tombol di bawah untuk mengubah status menjadi <b>Ready for User</b>. Pemohon akan otomatis menerima notifikasi untuk mengambil barang.
          </div>
          <button class="btn btn-primary btn-full" onclick="updateStatus(${req.id},'Item2','ready_for_user')">📦 Tandai Barang Siap Diambil (Ready for User)</button>
          <button class="btn btn-danger btn-full" onclick="updateStatus(${req.id},'Item2','canceled')">✕ Batalkan Pengajuan</button>
        </div>`;
      } else if (isManagerFMD) {
        picMessage = reminderBox('✅', 'Pengajuan Telah Disetujui',
          'Anda telah menyetujui pengajuan ini. Pengajuan dikembalikan ke PIC Gudang untuk penyiapan barang.');
      } else {
        picMessage = reminderBox('📦', 'Sedang Disiapkan di Gudang',
          'Pengajuan telah disetujui oleh Manager FMD. PIC Gudang sedang menyiapkan barang.');
      }

    } else if (req.status === 'ready_for_user') {
      // ── TAHAP 5: Ready for User → Selesai (Completed) ──
      if (isPIC || isSuperAdmin) {
        actionBtns = `<div style="display:flex;flex-direction:column;gap:.75rem;">
          <div style="background:#eff6ff;border:1px solid #bfdbfe;padding:.85rem;border-radius:.5rem;font-size:.82rem;color:#1e40af;">
            <strong>📦 Status: Ready for User.</strong><br>
            Notifikasi telah dikirim ke pemohon. Klik tombol di bawah jika barang telah diambil/diserahkan untuk menyelesaikan permintaan (Completed) dan memotong stok otomatis.
          </div>
          <button class="btn btn-success btn-full" onclick="updateStatus(${req.id},'Item2','completed')">✓ Konfirmasi Barang Telah Diambil (Selesai)</button>
          <button class="btn btn-danger btn-full" onclick="updateStatus(${req.id},'Item2','canceled')">✕ Batalkan Pengajuan</button>
        </div>`;
      } else {
        picMessage = reminderBox('📦', 'Siap Diambil di Gudang',
          'Barang telah siap di gudang dan pemohon telah menerima notifikasi untuk mengambil barang.');
      }
    }

  } else if (req.status === 'pending') {
    // ── STAGE 1: Pending → PIC Forward to Manager FMD ──
    if (isPIC || isSuperAdmin) {
      if (req.type === 'Vehicle') {
        actionBtns = `<div style="display:flex;flex-direction:column;gap:.5rem;">
          <button class="btn btn-primary btn-full" onclick="doVehicleAssign(${req.id},'waiting_manager_fmd')">✓ Teruskan ke Manager FMD</button>
        </div>`;
      } else if (req.type === 'Room') {
        actionBtns = `<div style="display:flex;flex-direction:column;gap:.5rem;">
          <button class="btn btn-primary btn-full" onclick="doRoomApprove(${req.id},'waiting_manager_fmd')">✓ Plotting & Teruskan ke Manager FMD</button>
        </div>`;
      } else if (req.type === 'Dormitory') {
        actionBtns = `<div style="display:flex;flex-direction:column;gap:.5rem;">
          <button class="btn btn-primary btn-full" onclick="doDormitoryApprove(${req.id},'waiting_manager_fmd')">✓ Plotting & Teruskan ke Manager FMD</button>
        </div>`;
      } else {
        actionBtns = `<div style="display:flex;gap:.5rem;">
          <button class="btn btn-primary" style="flex:1;" onclick="doApproveRequest(${req.id},'${req.type}','waiting_manager_fmd')">✓ Teruskan ke Manager FMD</button>
        </div>`;
      }
    } else {
      picMessage = reminderBox('🔔', 'Menunggu Tindakan PIC',
        `Pengajuan ini perlu diverifikasi ketersediaannya oleh PIC ${req.type}. Jika tersedia, PIC akan meneruskan ke Manager FMD untuk persetujuan.`);
    }

  } else if (req.status === 'waiting_manager_fmd') {
    // ── STAGE 2: Manager FMD Approve / Reject ──
    if (isManagerFMD || isSuperAdmin) {
      if (req.type === 'Vehicle') {
        actionBtns = `<div style="display:flex;gap:.5rem;">
          <button class="btn btn-success btn-full" onclick="doVehicleAssign(${req.id},'approved')">✓ Setujui (Approved)</button>
          <button class="btn btn-danger btn-full" onclick="updateStatus(${req.id},'${req.type}','rejected')">✕ Tolak</button>
        </div>`;
      } else if (req.type === 'Room') {
        actionBtns = `<div style="display:flex;gap:.5rem;">
          <button class="btn btn-success btn-full" onclick="doRoomApprove(${req.id},'approved')">✓ Setujui (Approved)</button>
          <button class="btn btn-danger btn-full" onclick="updateStatus(${req.id},'${req.type}','rejected')">✕ Tolak</button>
        </div>`;
      } else if (req.type === 'Dormitory') {
        actionBtns = `<div style="display:flex;gap:.5rem;">
          <button class="btn btn-success btn-full" onclick="doDormitoryApprove(${req.id},'approved')">✓ Setujui (Approved)</button>
          <button class="btn btn-danger btn-full" onclick="updateStatus(${req.id},'${req.type}','rejected')">✕ Tolak</button>
        </div>`;
      } else {
        actionBtns = `<div style="display:flex;gap:.5rem;">
          <button class="btn btn-success btn-full" onclick="doApproveRequest(${req.id},'${req.type}','approved')">✓ Setujui (Approved)</button>
          <button class="btn btn-danger btn-full" onclick="updateStatus(${req.id},'${req.type}','rejected')">✕ Tolak</button>
        </div>`;
      }
    } else if (isPIC) {
      picMessage = reminderBox('⏳', 'Menunggu Keputusan Manager FMD',
        'Pengajuan telah diteruskan dan sedang dalam antrian persetujuan Manager FMD. Anda akan mendapat notifikasi setelah keputusan diberikan.');
    } else {
      picMessage = reminderBox('🔒', 'Akses Terbatas',
        'Tahap ini hanya dapat diproses oleh Manager FMD. Silakan tunggu hasilnya.');
    }

  } else if (req.status === 'approved') {
    // ── STAGE 3: Approved → PIC Check & Recheck ──
    if (isPIC || isSuperAdmin) {
      const checkLabel = req.type === 'Item' ? 'Laporan Check: Barang Siap Diserahkan' : 'Buat Laporan Pengecekan';
      let btnAction = `onclick="updateStatus(${req.id},'${req.type}','ready_for_user')"`;
      if (req.type === 'Room') {
          btnAction = `onclick="openRoomChecklistModal(${req.id})"`;
      } else if (req.type === 'Zoom') {
          btnAction = `onclick="doApproveRequest(${req.id},'${req.type}','ready_for_user')"`;
      }

      actionBtns = `<div style="display:flex;flex-direction:column;gap:.75rem;">
        <div style="background:#ecfdf5;border:1px solid #a7f3d0;padding:.9rem 1rem;border-radius:.5rem;font-size:.82rem;color:#065f46;">
          <strong>✅ Disetujui Manager FMD.</strong><br>Lakukan persiapan & pemeriksaan kebutuhan pengajuan ini. Klik tombol di bawah jika semua sudah siap dan sedang dalam pelaksanaan.
        </div>
        <button class="btn btn-primary btn-full" ${btnAction}>📋 ${checkLabel}</button>
        <button class="btn btn-danger btn-full" onclick="updateStatus(${req.id},'${req.type}','canceled')">✕ Tolak / Batalkan (Decline)</button>
      </div>`;
    } else if (isManagerFMD) {
      picMessage = reminderBox('✅', 'Pengajuan Telah Disetujui',
        'Anda telah menyetujui pengajuan ini. Menunggu PIC melakukan check & recheck persiapan sebelum penyerahan/pelaksanaan.');
    } else {
      picMessage = reminderBox('⏳', 'Menunggu PIC: Check & Recheck',
        'Pengajuan disetujui. PIC sedang menyiapkan dan melakukan pemeriksaan akhir sebelum penyerahan/pelaksanaan.');
    }

  } else if (req.status === 'ready_for_user') {
    // ── STAGE 4: Ready for User → Completed ──
    if (isPIC || isSuperAdmin) {
      const doneLabel = req.type === 'Item' ? 'Konfirmasi Barang Telah Dikembalikan' : 'Konfirmasi Selesai — Permintaan Terpenuhi';
      actionBtns = `<div style="display:flex;flex-direction:column;gap:.75rem;">
        <div style="background:#eff6ff;border:1px solid #bfdbfe;padding:.9rem 1rem;border-radius:.5rem;font-size:.82rem;color:#1e40af;">
          <strong>📋 Status: Ready for User.</strong><br>Pastikan pengajuan telah siap dan selesai digunakan. Klik tombol di bawah untuk menandai bahwa pengajuan telah tuntas (Completed).
        </div>
        <button class="btn btn-success btn-full" onclick="updateStatus(${req.id},'${req.type}','${req.type === 'Item' ? 'returned' : 'completed'}')">
          ✓ ${doneLabel}
        </button>
        <button class="btn btn-danger btn-full" onclick="updateStatus(${req.id},'${req.type}','canceled')">✕ Tolak / Batalkan (Decline)</button>
      </div>`;
    } else {
      picMessage = reminderBox('📋', 'Siap Digunakan (Ready for User)',
        'Pengajuan telah disiapkan oleh PIC dan berstatus Ready for User. PIC akan menyelesaikan permintaan ini setelah penggunaan selesai.');
    }

  }

  // ── ALLOW PIC TO CANCEL AT ANY NON-FINAL STATUS ──
  if ((isPIC || isSuperAdmin) && !isFinal) {
      if (!actionBtns.includes("'canceled'")) {
          actionBtns += `<button class="btn btn-danger btn-full" onclick="updateStatus(${req.id},'${req.type}','canceled')" style="margin-top:0.5rem;">✕ Tolak / Batalkan Pengajuan (Cancel)</button>`;
      }
  }

  return `
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 1.5rem; flex-wrap:wrap; gap:0.75rem;">
      <div style="display:flex; align-items:center;">
        <button class="btn btn-outline btn-sm" onclick="switchView(previousView || 'dashboard')" style="margin-right:1rem;">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 0.2rem; vertical-align: middle;"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
          Kembali
        </button>
        <h1 style="margin:0; font-size: 1.5rem; font-weight: 700; color: #111827;">Detail Pengajuan</h1>
      </div>
      <div style="background:#eff6ff; color:#1e40af; padding:0.25rem 0.75rem; border-radius:0.25rem; font-size:0.875rem; font-weight:500; border: 1px solid #bfdbfe;">
        Anda login sebagai: ${ADMIN_NAME}
      </div>
    </div>

    <div class="grid-2" style="gap:1.5rem; align-items:start;">
      <!-- KARTU KIRI: INFO PENGAJUAN -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">Info Pengajuan #${req.id}</div>
          <div class="card-desc">Informasi lengkap dari database</div>
        </div>
        <div class="card-body">
          <div class="grid-2" style="gap:1rem; font-size:0.875rem;">
            <div>
              <span style="font-weight:600; display:block; margin-bottom:0.25rem;">Pemohon:</span>
              ${req.applicant_name} <br>
              <span style="color:var(--color-slate-500); font-size:0.8rem;">(${req.applicant_unit})</span>
            </div>
            <div>
              <span style="font-weight:600; display:block; margin-bottom:0.25rem;">Tipe & Status:</span>
              <span style="display:inline-block; padding:0.15rem 0.5rem; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:0.25rem; font-size:0.75rem; font-weight:600; margin-right:0.5rem;">${req.type}</span>
              ${req.type === 'Repair' && req.repair_type ? `<span style="display:inline-block; padding:0.15rem 0.5rem; background:#e0e7ff; color:#3730a3; border-radius:0.25rem; font-size:0.75rem; font-weight:700; margin-right:0.5rem;">${req.repair_type}</span>` : ''}
              ${getStatusBadge(req.status)}
            </div>
            <div style="grid-column:1/3;">
              <span style="font-weight:600; display:block; margin-bottom:0.25rem;">Item / Lokasi:</span>
              <div style="font-weight:500; font-size:1.1rem; color:var(--color-blue-700);">
                ${req.type === 'Vehicle' ? (req.vehicle_id === 'TANPA_KENDARAAN' ? 'Tanpa Kendaraan (Hanya Jasa Driver)' : (ALL_VEHICLES.find(v => v.id === req.vehicle_id)?.name || req.details)) : (ROOM_MAP[req.room_id] || req.details)}
                ${req.type === 'Vehicle' && req.driver_name ? ` <span style="font-size:0.85rem;color:#4b5563;">(Driver: ${req.driver_name === 'TANPA_SUPIR' ? 'Tidak Ada' : req.driver_name})</span>` : ''}
                ${req.type === 'Repair' && req.technician_name ? ` <span style="font-size:0.85rem;color:#4b5563;">(Teknisi: ${req.technician_name === 'TANPA_TEKNISI' ? 'Tanpa Teknisi' : req.technician_name})</span>` : ''}
              </div>
            </div>
            <div style="grid-column:1/3;">
              <span style="font-weight:600; display:block; margin-bottom:0.25rem;">Waktu / Tanggal:</span>
              ${jadwalVal}
            </div>
            ${req.type === 'Dormitory' ? `
            <div style="grid-column:1/3;">
              <span style="font-weight:600; display:block; margin-bottom:0.25rem;">Penghuni:</span>
              ${req.occupant_name || '-'} <span style="font-size:0.85rem;color:#6b7280;">(${req.participants || '0'} orang)</span>
            </div>` : ''}
            ${req.type === 'Vehicle' ? `
            <div style="grid-column:1/3;">
              <span style="font-weight:600; display:block; margin-bottom:0.25rem;">Penumpang:</span>
              ${req.passenger_name || '-'} <span style="font-size:0.85rem;color:#6b7280;">(${req.passenger_name ? req.passenger_name.split(',').length : 0} orang)</span>
            </div>
            <div style="grid-column:1/3;">
              <span style="font-weight:600; display:block; margin-bottom:0.25rem;">Rute Perjalanan:</span>
              ${req.departure || '-'} &rarr; ${req.destination || '-'}
            </div>
            <div style="grid-column:1/3;">
              <span style="font-weight:600; display:block; margin-bottom:0.25rem;">Pembebanan Biaya:</span>
              ${req.cost_bearer || '-'}
            </div>` : ''}
            ${req.type === 'Item2' ? renderItem2ItemsEditor(req, isFinal) : ''}
            <div style="grid-column:1/3; background:#f8fafc; padding:0.75rem 1rem; border-radius:0.5rem; border:1px solid #f1f5f9;">
              ${req.type === 'Zoom' ? `
                <div style="display:flex;flex-direction:column;gap:0.5rem;">
                  <div><span style="font-weight:600;color:#475569;font-size:0.8rem;display:block;margin-bottom:0.15rem;">Nama Kegiatan:</span><span style="color:#1e293b;line-height:1.5;">${req.request_type || '-'}</span></div>
                  <div><span style="font-weight:600;color:#475569;font-size:0.8rem;display:block;margin-bottom:0.15rem;">Jumlah Peserta:</span><span style="color:#1e293b;">${req.participants || '-'} orang</span></div>
                  <div><span style="font-weight:600;color:#475569;font-size:0.8rem;display:block;margin-bottom:0.15rem;">Permintaan Tambahan:</span><span style="color:#1e293b;">${req.special_needs || '-'}</span></div>
                </div>
              ` : `
                <span style="font-weight:600; display:block; margin-bottom:0.25rem; color:#475569;">Keperluan / Masalah:</span>
                <span style="color:#1e293b; line-height:1.5;">${req.purpose || '-'}</span>
              `}
            </div>
            ${req.note ? `
            <div style="grid-column:1/3; background:#fefce8; padding:0.75rem 1rem; border-radius:0.5rem; border:1px solid #fef08a;">
              <span style="font-weight:600; color:#854d0e; display:block; margin-bottom:0.25rem;">Catatan / Riwayat:</span>
              <div style="white-space:pre-wrap; font-family:monospace; font-size:0.75rem; color:#374151; margin-top:0.25rem;">${req.note}</div>
            </div>` : ''}

          </div>
        </div>
      </div>

      <!-- KARTU KANAN: TINDAKAN PENGELOLA -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">Tindakan Pengelola</div>
          <div class="card-desc">Tindakan yang tersedia untuk peran Anda</div>
        </div>
        <div class="card-body">
          ${req.type === 'Repair' && req.status !== 'pending' ? `
          <div id="rab-view-container" style="margin-bottom:1.5rem; background:#fff; border:1px solid #e2e8f0; border-radius:.5rem; padding:1rem;">
            <span style="font-weight:600; color:#475569; display:block; margin-bottom:0.5rem;">RAB / Rincian Biaya:</span>
            <div style="color:#94a3b8; font-size:0.8rem;">&#x23F3; Memuat data RAB...</div>
          </div>` : ''}
          ${isFinal ? `
            <div style="background:#f3f4f6; padding:1.5rem 1rem; text-align:center; border-radius:0.5rem; color:#6b7280; border:1px solid #e5e7eb;">
              Pengajuan ini telah selesai/ditutup.
              <br>
              <span style="font-style:italic; font-size:0.75rem; margin-top:0.5rem; display:inline-block;">Status final: ${getStatusLabel(req.status)}</span>
            </div>
          ` : `
            <div style="display:flex; flex-direction:column; gap:1.25rem;">
              ${actionBtns ? `
              <div>
                <label class="form-label" style="font-weight:600; margin-bottom:0.5rem;">Catatan Proses <span style="font-size:.78rem;font-weight:400;color:#94a3b8;">(opsional)</span></label>
                <textarea id="admin-note" class="form-textarea" placeholder="Tulis catatan atau keterangan tambahan..." style="min-height:80px;"></textarea>
              </div>` : ''}
              
              ${picMessage}
              
              ${vehicleSection}
              ${roomSection}
              ${dormitorySection}
              ${zoomSection}
              ${itemSection}
              ${repairSection}

              ${actionBtns ? `<div style="display:flex; flex-direction:column; gap:0.5rem;">${actionBtns}</div>` : ''}
            </div>
          `}
        </div>
      </div>
    </div>
  `;
}

function renderDetailPengajuanTrack() {
  const req = currentDetailReq;
  if (!req) return `<div class="page-header"><h1>Tidak ada data</h1></div>`;

  const content = buildDetailBody(req);
  const footer = buildDetailFooter(req);

  return `
    <div style="display:flex; align-items:center; gap:1rem; margin-bottom: 1.5rem;">
      <button class="btn btn-outline btn-sm" onclick="switchView(previousView || 'dashboard')">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 0.2rem; vertical-align: middle;"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Kembali ke Daftar
      </button>
      <h1 style="margin:0; font-size: 1.25rem; font-weight: 700; color: #111827;">Detail Permohonan (Track View)</h1>
    </div>
    <div style="background:#fff; border-radius:0.75rem; box-shadow:0 1px 3px rgba(0,0,0,0.05); overflow:hidden; border: 1px solid #e5e7eb;">
      ${content}
      <div style="padding:1rem 1.5rem; border-top:1px solid #e5e7eb; display:flex; gap:0.5rem; justify-content:flex-end; background:#f9fafb;">
        ${footer}
      </div>
    </div>
  `;
}

function buildDetailBody(req) {
  // ── Jadwal baris ──
  const ds = formatDate(req.date_start);
  const de = req.raw_date_end ? ` s/d ${formatDate(req.raw_date_end)}` : '';
  const ts = req.raw_time_start || '';
  const te = req.raw_time_end   || '';
  const timeStr = (ts || te) ? `${ts}${te ? ' - ' + te : ''}` : '(Seharian)';
  const jadwalVal = `${ds}${de}<div style="font-size:.75rem;color:#6b7280;margin-top:.2rem;">${timeStr}</div>`;

  // ── Category label ──
  const catLabel = { Vehicle:'Kendaraan Dinas', Room:'Ruangan', Zoom:'Zoom Meeting', Repair:'Perbaikan Fasilitas', Item:'Peminjaman Barang', Item2:'Permintaan Barang' }[req.type] || req.type;

  const type_lower = (req.type || '').toLowerCase();
  const detail = type_lower === 'vehicle' ? (ALL_VEHICLES.find(v => String(v.id) === String(req.vehicle_id))?.name || req.details || 'Menunggu Plotting') :
                 type_lower === 'room'    ? (ROOM_MAP[req.room_id] || req.room_id || req.details) :
                 type_lower === 'zoom'    ? (req.zoom_account_id || req.details) :
                 type_lower === 'repair'  ? (req.location_detail || req.details) :
                 type_lower === 'item'    ? (req.item_name || req.details) : (req.details || '-');

  // ── Timeline Section ──
  const timelineEvents = getTimelineEvents(req);
  const timelineHtml = `
    <div class="timeline-container">
      ${timelineEvents.map((ev, idx) => {
        const dateObj = new Date(ev.date);
        const dateStr = dateObj.toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' }).replace(/ /g,'-');
        const timeStr = dateObj.toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' });
        
        return `
        <div class="timeline-item">
          <div class="timeline-date-badge" style="background:${ev.color}">${dateStr}</div>
          <div class="timeline-icon" style="background:${ev.color}">
            ${getIconSvg(ev.icon)}
          </div>
          <div class="timeline-card">
            <div class="timeline-card-header">
              <span class="timeline-card-title">${ev.title}</span>
              <span class="timeline-card-time">
                ${getIconSvg('clock')} ${timeStr}
              </span>
            </div>
            <div class="timeline-card-body">
              <div class="timeline-card-desc">${ev.desc}</div>
              <div class="timeline-card-footer">
                <div class="timeline-user-avatar">${(ev.user || '?').charAt(0).toUpperCase()}</div>
                <div class="timeline-user-info">
                  <span class="timeline-user-name">${ev.user || 'System'}</span>
                  <span style="color:#9ca3af"> • ${ev.role || 'System'}</span>
                </div>
              </div>
            </div>
          </div>
        </div>`;
      }).reverse().join('')}
    </div>`;

  // ── RAB section ──
  const rabSection = req.type === 'Repair'
    ? `<div class="tv-row" id="rab-view-container"><div class="tv-label">RAB</div><div class="tv-value" style="color:#9ca3af;font-size:.82rem;">⏳ Memuat data RAB...</div></div>`
    : '';

  return `
  <div class="tv-card" style="border:none; box-shadow:none; border-radius:0; margin:0;">
    <div class="tv-header" style="background:var(--primary)">
      <span>Reporting Detail</span>
      <button onclick="switchView(previousView || 'dashboard')" style="color:#fff; border:none; background:none; cursor:pointer;" title="Tutup Detail">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
      </button>
    </div>
    <div class="tv-body">
      <div class="tv-row">
        <div class="tv-label">ID REQUEST</div>
        <div class="tv-value tv-id" style="font-weight:800; color:#111827;">#${req.id}</div>
      </div>
      <div class="tv-row">
        <div class="tv-label">Pemohon</div>
        <div class="tv-value tv-applicant" style="font-weight:600;">${(req.applicant_name || '-').toUpperCase()} / ${req.applicant_unit || '-'}</div>
      </div>
      ${req.type === 'Dormitory' ? `
      <div class="tv-row">
        <div class="tv-label">Penghuni</div>
        <div class="tv-value" style="font-weight:600;">${req.occupant_name || '-'} <span style="font-size:0.85rem;color:#6b7280;font-weight:400;">(${req.participants || '0'} orang)</span></div>
      </div>` : ''}
      ${req.type === 'Vehicle' ? `
      <div class="tv-row">
        <div class="tv-label">Penumpang</div>
        <div class="tv-value" style="font-weight:600;">${req.passenger_name || '-'} <span style="font-size:0.85rem;color:#6b7280;font-weight:400;">(${req.passenger_name ? req.passenger_name.split(',').length : 0} orang)</span></div>
      </div>
      <div class="tv-row">
        <div class="tv-label">Lokasi Awal</div>
        <div class="tv-value" style="font-weight:600;">${req.departure || '-'}</div>
      </div>
      <div class="tv-row">
        <div class="tv-label">Lokasi Tujuan</div>
        <div class="tv-value" style="font-weight:600;">${req.destination || '-'}</div>
      </div>
      <div class="tv-row">
        <div class="tv-label">Pembebanan Biaya</div>
        <div class="tv-value" style="font-weight:600;">${req.cost_bearer || '-'}</div>
      </div>` : ''}
      <div class="tv-row">
        <div class="tv-label">Kategori</div>
        <div class="tv-value">${catLabel}</div>
      </div>
      ${req.type === 'Repair' ? `
      <div class="tv-row">
        <div class="tv-label">Jenis Perbaikan</div>
        <div class="tv-value"><span style="display:inline-block;padding:0.2rem 0.6rem;background:#e0e7ff;color:#3730a3;border-radius:0.35rem;font-weight:700;font-size:0.85rem;">${req.repair_type || 'TIK'}</span></div>
      </div>
      <div class="tv-row">
        <div class="tv-label">Teknisi / Pelaksana</div>
        <div class="tv-value" style="font-weight:600;color:#0f766e;">🛠️ ${req.technician_name ? (req.technician_name === 'TANPA_TEKNISI' ? 'Tanpa Teknisi (Mandiri / Vendor Luar)' : req.technician_name) : 'Belum Ditugaskan'}</div>
      </div>` : ''}
      <div class="tv-row">
        <div class="tv-label">Item / Lokasi</div>
        <div class="tv-value tv-item" style="color:#1d4ed8; font-weight:600;">${detail || '-'}</div>
      </div>
      ${req.type === 'Item2' ? `
        <div class="tv-row tv-row-item2" style="grid-column:1/-1; margin-top:0.5rem; width:100%; box-sizing:border-box;">
          <div class="tv-label" style="margin-bottom:0.5rem;">Daftar Permintaan:</div>
          <div class="tv-value" style="width:100%; max-width:100%; box-sizing:border-box; overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:0.85rem;">
              <thead style="background:#f1f5f9; border-bottom:1px solid #e2e8f0;">
                <tr><th style="padding:0.5rem;text-align:left;">Nama Barang</th><th style="padding:0.5rem;text-align:center;width:75px;">Jumlah</th></tr>
              </thead>
              <tbody>
                ${(function(){
                  try {
                    let items = JSON.parse(req.items_json);
                    return items.map(i => `<tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:0.5rem;word-break:break-word;">${String(i.name || '').replace(/</g, '&lt;')}</td><td style="padding:0.5rem;text-align:center;font-weight:700;color:#2563eb;">${i.quantity}</td></tr>`).join('');
                  } catch(e) { return '<tr><td colspan="2" style="padding:0.5rem;color:red;">Format data invalid</td></tr>'; }
                })()}
              </tbody>
            </table>
          </div>
        </div>` : ''}
      ${req.type === 'Zoom' ? `
      <div class="tv-row">
        <div class="tv-label">Nama Kegiatan</div>
        <div class="tv-value" style="font-weight:600;color:#374151;">${req.request_type || '-'}</div>
      </div>
      <div class="tv-row">
        <div class="tv-label">Jumlah Peserta</div>
        <div class="tv-value">${req.participants || '-'} orang</div>
      </div>
      <div class="tv-row">
        <div class="tv-label">Permintaan Tambahan</div>
        <div class="tv-value" style="color:#374151;">${req.special_needs || '-'}</div>
      </div>` : `
      <div class="tv-row">
        <div class="tv-label">Keterangan</div>
        <div class="tv-value" style="color:#374151;line-height:1.6;">${req.purpose || '-'}</div>
      </div>`}
      <div class="tv-row">
        <div class="tv-label">Jadwal</div>
        <div class="tv-value">${jadwalVal}</div>
      </div>
      <div class="tv-row">
        <div class="tv-label">Status</div>
        <div class="tv-value">${getStatusBadge(req.status)}</div>
      </div>
      <div class="tv-row">
        <div class="tv-label">Tanggal Ajuan</div>
        <div class="tv-value" style="color:#6b7280;">${formatDate(req.created_at, true) || '-'}</div>
      </div>
    </div>
    
    <div style="padding: 1rem 1.25rem; background: #f8fafc; border-top: 1px solid #e5e7eb; font-weight: 700; color: #4b5563; font-size: 0.9rem;">
      Riwayat Permohonan
    </div>
    
    ${timelineHtml}
  </div>`;
}

function buildDetailFooter(req) {
  const isFinal = ['completed','returned','rejected','canceled'].includes(req.status);
  if (isFinal) {
    return `<span style="color:var(--color-slate-400);font-size:.875rem;">Pengajuan ini telah selesai/ditutup.</span>
            <button class="btn btn-outline" onclick="switchView(previousView || 'dashboard')">Tutup</button>`;
  }

  let btns = `<button class="btn btn-outline" onclick="switchView(previousView || 'dashboard')">Tutup</button>`;

  if (req.status === 'pending') {
    // Buttons removed as requested to keep Track View clean
  } else if (['approved','in-progress'].includes(req.status)) {
    // Actions only in Tinjau mode
  }

  return btns;
}

async function loadRABView(requestId) {
  const container = document.getElementById('rab-view-container');
  if (!container) return;
  const data  = await api(API_BASE + `requests.php?action=get_repair_budget&request_id=${requestId}`);
  const items = Array.isArray(data) ? data : (data.data || []);

  if (!items.length) {
    container.innerHTML = `
      <div class="tv-label">RAB</div>
      <div class="tv-value" style="font-size:.82rem; color:#94a3b8;">
        Belum ada rincian RAB yang diajukan.
      </div>`;
    return;
  }

  const total = items.reduce((s, i) => s + parseFloat(i.total_price || 0), 0);
  container.innerHTML = `
    <div class="tv-label">Rincian RAB</div>
    <div class="tv-value" style="padding:.5rem .85rem;">
      <div class="rab-table-wrap">
        <table>
          <thead><tr><th>Item</th><th style="text-align:right">Qty</th><th style="text-align:right">Harga</th><th style="text-align:right">Total</th></tr></thead>
          <tbody>
            ${items.map(i => `<tr>
              <td style="font-size:.82rem;">${i.item_name}</td>
              <td style="text-align:right;font-size:.82rem;">${i.quantity}</td>
              <td style="text-align:right;font-size:.82rem;">${formatRupiah(i.unit_price)}</td>
              <td style="text-align:right;font-size:.82rem;font-weight:600;">${formatRupiah(i.total_price)}</td>
            </tr>`).join('')}
            <tr class="rab-total-row">
              <td colspan="3" style="text-align:right;padding-right:1rem;">Total:</td>
              <td style="text-align:right;color:var(--color-blue-600);">${formatRupiah(total)}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div style="margin-top:1rem; text-align:right;">
        <a href="${BASE_URL}/api/print_pum.php?id=${requestId}" target="_blank" class="btn btn-primary" style="display:inline-block; font-size:0.875rem; background:#4f46e5; color:#fff; padding:0.5rem 1rem; border-radius:0.375rem; text-decoration:none;">&#x1F5A8;&#xFE0F; Cetak PUM (PDF)</a>
      </div>
    </div>`;
}

// ===== UPDATE STATUS =====
async function updateStatus(id, type, newStatus, extraPayload = {}) {
  const note     = document.getElementById('admin-note')?.value || '';
  
  if ((newStatus === 'canceled' || newStatus === 'rejected') && note.trim() === '') {
    Toast.error('Catatan proses (alasan pembatalan/penolakan) harus diisi!');
    return;
  }

  const prevNote = currentRequestNote;
  const res = await apiPost(API_BASE + 'requests.php', {
    action: 'update_status', id, type, status: newStatus, note, prev_note: prevNote, ...extraPayload
  });
  if (res.success) {
    Toast.success(`Status berhasil diubah menjadi: ${newStatus}`);
    // Reload semua data dari server agar database & UI selalu sinkron
    await loadAllData();
    switchView(previousView || 'dashboard');
  } else {
    Toast.error(res.message || 'Gagal update status.');
  }
}

async function handleApproveRAB(id) {
  // We need to know the total amount to decide the next status
  const data = await api(API_BASE + `requests.php?action=get_repair_budget&request_id=${id}`);
  const items = Array.isArray(data) ? data : (data.data || []);
  const total = items.reduce((s, i) => s + parseFloat(i.total_price || 0), 0);

  let nextStatus = 'waiting_manager_fad'; 
  if (total > 50000000) nextStatus = 'waiting_bod';
  else if (total > 20000000) nextStatus = 'waiting_ppk';
  else if (total > 0) nextStatus = 'waiting_manager_fad';
  else nextStatus = 'approved'; // Jika 0, form gudang / tanpa biaya -> approved agar diproses PIC (in-progress)

  const noteEl = document.getElementById('admin-note');
  if (noteEl) {
    if (total > 0) {
      noteEl.value = `RAB Approved. Total: ${formatRupiah(total)}. ` + (noteEl.value || '');
    } else {
      noteEl.value = `Permintaan Internal / Gudang disetujui. ` + (noteEl.value || '');
    }
  }
  
  await updateStatus(id, 'Repair', nextStatus);
}

async function doDisburseRepair(id) {
  const checked = Array.from(document.querySelectorAll('input[name="assign_worker_checkbox"]:checked')).map(cb => cb.value.trim()).filter(Boolean);
  let worker = checked.length > 0 ? checked.join('; ') : (document.getElementById('assign-worker')?.value || '');
  if (!worker) {
    Toast.error('Pilih minimal satu pekerja/staff perbaikan!');
    return;
  }
  // Simpan penugasan teknisi ke database
  const res = await apiPost(API_BASE + 'requests.php', {
    action: 'update_repair_assignment', id, technician_name: worker
  });
  if (!res.success) {
    Toast.error(res.message);
    return;
  }
  if (currentDetailReq) currentDetailReq.technician_name = worker;

  const noteEl = document.getElementById('admin-note');
  if (noteEl) {
    noteEl.value = `Dana dicairkan. Pekerja: ${worker}. ` + (noteEl.value || '');
  }
  await updateStatus(id, 'Repair', 'in-progress', { skip_tech_notif: 1 });
}

function onTechnicianCheckboxChange(el) {
  const allCbs = document.querySelectorAll('input[name="assign_technician_checkbox"]');
  if (el.value === 'TANPA_TEKNISI' && el.checked) {
    allCbs.forEach(cb => {
      if (cb.value !== 'TANPA_TEKNISI') cb.checked = false;
    });
  } else if (el.value !== 'TANPA_TEKNISI' && el.checked) {
    allCbs.forEach(cb => {
      if (cb.value === 'TANPA_TEKNISI') cb.checked = false;
    });
  }

  const checked = Array.from(allCbs).filter(cb => cb.checked);
  allCbs.forEach(cb => {
    const row = cb.closest('.tech-checkbox-row');
    if (row) {
      if (cb.checked) {
        row.style.borderColor = cb.value === 'TANPA_TEKNISI' ? '#ea580c' : '#0d9488';
        row.style.background = cb.value === 'TANPA_TEKNISI' ? '#fff7ed' : '#f0fdf4';
      } else {
        row.style.borderColor = '#e2e8f0';
        row.style.background = '#fff';
      }
    }
  });

  const badge = document.getElementById('assign-tech-count-badge');
  if (badge) {
    if (checked.some(cb => cb.value === 'TANPA_TEKNISI')) {
      badge.textContent = 'Tanpa Teknisi';
      badge.style.background = '#ffedd5';
      badge.style.color = '#c2410c';
    } else if (checked.length > 0) {
      badge.textContent = `${checked.length} Teknisi Terpilih`;
      badge.style.background = '#ccfbf1';
      badge.style.color = '#0f766e';
    } else {
      badge.textContent = 'Belum Dipilih';
      badge.style.background = '#f1f5f9';
      badge.style.color = '#64748b';
    }
  }
}

async function doRepairAssign(id) {
  const checked = Array.from(document.querySelectorAll('input[name="assign_technician_checkbox"]:checked')).map(cb => cb.value.trim()).filter(Boolean);
  let techName = '';
  if (checked.length > 0) {
    techName = checked.includes('TANPA_TEKNISI') ? 'TANPA_TEKNISI' : checked.join('; ');
  } else {
    techName = document.getElementById('assign-technician')?.value || '';
  }

  if (!techName) {
    Toast.error('Pilih minimal satu teknisi/pelaksana perbaikan!');
    return;
  }

  const res = await apiPost(API_BASE + 'requests.php', {
    action: 'update_repair_assignment', id, technician_name: techName
  });
  if (!res.success) { Toast.error(res.message); return; }

  const tDisplay = techName === 'TANPA_TEKNISI' ? 'Tanpa Teknisi (Mandiri / Vendor Luar)' : techName;
  Toast.success(`Penugasan teknisi berhasil diperbarui: ${tDisplay}`);
  if (currentDetailReq) currentDetailReq.technician_name = techName;
  await loadAllData();
  openDetailView(id, 'Repair', 'tinjau');
}

// ============================================================
// ITEM2 (PERMINTAAN BARANG) EDITOR LOGIC FOR ADMIN / PIC (MOBILE FRIENDLY)
// ============================================================
function renderItem2ItemsEditor(req, isFinal) {
  let items = [];
  try {
    items = typeof req.items_json === 'string' ? JSON.parse(req.items_json) : (Array.isArray(req.items_json) ? req.items_json : []);
  } catch(e) {
    items = [];
  }
  window._item2EditItems = JSON.parse(JSON.stringify(items));
  window._item2OriginalItems = JSON.parse(JSON.stringify(items));
  window._item2CurrentReqId = req.id;
  window._item2IsReadOnly = isFinal;

  const invList = (typeof ALL_INV_ITEMS !== 'undefined' && Array.isArray(ALL_INV_ITEMS)) ? ALL_INV_ITEMS : [];

  return `
  <style>
    .item2-editor-box {
      box-sizing: border-box !important;
      width: 100% !important;
      max-width: 100% !important;
      overflow-x: hidden !important;
    }
    .item2-desktop-view {
      display: block;
      width: 100%;
      max-width: 100%;
      box-sizing: border-box;
      overflow-x: auto;
    }
    .item2-mobile-view {
      display: none;
      width: 100%;
      max-width: 100%;
      box-sizing: border-box;
    }
    .item2-mobile-card {
      box-sizing: border-box !important;
      width: 100% !important;
      max-width: 100% !important;
      overflow: hidden !important;
      word-break: break-word !important;
    }
    .item2-stepper-btn {
      width: 32px;
      height: 32px;
      background: #f1f5f9;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      font-size: 1.1rem;
      font-weight: 700;
      line-height: 1;
      color: #334155;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      user-select: none;
      padding: 0;
      flex-shrink: 0;
      transition: background 0.15s, border-color 0.15s;
    }
    .item2-stepper-btn:hover { background: #e2e8f0; border-color: #94a3b8; }
    .item2-stepper-btn:active { background: #cbd5e1; }
    @media (max-width: 860px) {
      .item2-desktop-view { display: none !important; }
      .item2-mobile-view { display: flex !important; flex-direction: column !important; gap: 0.75rem !important; }
      .item2-editor-box { padding: 0.75rem 0.5rem !important; }
      .item2-add-box { padding: 0.75rem 0.6rem !important; box-sizing: border-box !important; width: 100% !important; max-width: 100% !important; }
      .item2-add-row { flex-direction: column !important; align-items: stretch !important; gap: 0.5rem !important; width: 100% !important; }
      .item2-add-row select { width: 100% !important; max-width: 100% !important; min-width: 0 !important; box-sizing: border-box !important; }
      .item2-add-row-bottom { display: flex !important; flex-direction: column !important; gap: 0.5rem !important; align-items: stretch !important; width: 100% !important; }
      .item2-add-row-bottom > div { width: 100% !important; justify-content: flex-start !important; }
      .item2-add-row-bottom button { width: 100% !important; min-height: 42px !important; justify-content: center !important; }
      .item2-footer-row { flex-direction: column !important; align-items: stretch !important; gap: 0.75rem !important; width: 100% !important; }
      .item2-footer-row button { width: 100% !important; min-height: 44px !important; justify-content: center !important; font-size: 0.95rem !important; }
    }
  </style>

  <div class="item2-editor-box" style="grid-column:1/-1; margin-top:0.5rem; background:#f8fafc; border:1px solid #cbd5e1; border-radius:0.5rem; padding:0.9rem; box-sizing:border-box; width:100%; max-width:100%; overflow-x:hidden;">
    <!-- HEADER DAFTAR BARANG -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem; flex-wrap:wrap; gap:0.5rem; width:100%; box-sizing:border-box;">
      <div style="max-width:calc(100% - 90px);">
        <span style="font-weight:700; color:#0f172a; font-size:0.95rem; display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;">
          <span>📦 Daftar Barang Permintaan</span>
          ${!isFinal ? `<span style="font-size:0.72rem; font-weight:600; background:#dbeafe; color:#1e40af; padding:2px 6px; border-radius:4px;">Dapat Diedit Admin/PIC</span>` : ''}
        </span>
        <span style="font-size:0.75rem; color:#64748b; margin-top:0.15rem; display:block; line-height:1.3;">
          ${isFinal ? 'Pengajuan ini telah selesai/final (read-only).' : 'Admin/PIC dapat mengubah barang, mengatur jumlah, menghapus, atau menambah item.'}
        </span>
      </div>
      <span id="item2-badge-count" style="background:#e0e7ff; color:#3730a3; font-weight:700; font-size:0.75rem; padding:4px 10px; border-radius:999px; white-space:nowrap; flex-shrink:0;">
        ${items.length} Barang
      </span>
    </div>

    <!-- TAMPILAN DESKTOP: TABEL -->
    <div class="item2-desktop-view" style="overflow-x:auto; background:#fff; border:1px solid #e2e8f0; border-radius:8px; width:100%; max-width:100%; box-sizing:border-box;">
      <table style="width:100%; border-collapse:collapse; font-size:0.85rem;">
        <thead style="background:#f1f5f9; color:#334155; font-weight:700; border-bottom:1px solid #cbd5e1;">
          <tr>
            <th style="padding:0.6rem 0.5rem; text-align:center; width:45px;">No</th>
            <th style="padding:0.6rem 0.75rem; text-align:left;">Nama Barang (Inventaris)</th>
            <th style="padding:0.6rem 0.5rem; text-align:center; width:130px;">Jumlah</th>
            ${!isFinal ? `<th style="padding:0.6rem 0.5rem; text-align:center; width:75px;">Aksi</th>` : ''}
          </tr>
        </thead>
        <tbody id="item2-editor-tbody">
          ${renderItem2RowsHtml(isFinal)}
        </tbody>
      </table>
    </div>

    <!-- TAMPILAN MOBILE: KARTU -->
    <div class="item2-mobile-view" id="item2-mobile-cards-container" style="width:100%; max-width:100%; box-sizing:border-box;">
      ${renderItem2MobileCardsHtml(isFinal)}
    </div>

    ${!isFinal ? `
      <!-- FORM TAMBAH BARANG -->
      <div class="item2-add-box" style="margin-top:0.85rem; padding:0.85rem; background:#fff; border:1px dashed #94a3b8; border-radius:8px; width:100%; max-width:100%; box-sizing:border-box;">
        <div style="font-weight:700; font-size:0.82rem; color:#1e293b; margin-bottom:0.5rem; display:flex; align-items:center; gap:0.3rem;">
          ➕ Tambah Barang ke Daftar Permintaan:
        </div>
        <div class="item2-add-row" style="display:flex; flex-direction:column; gap:0.5rem; width:100%; box-sizing:border-box;">
          <div onclick="openItem2PickerModal('add')" 
               id="item2-add-picker-btn"
               style="display:flex; justify-content:space-between; align-items:center; background:#fff; cursor:pointer; width:100%; max-width:100%; box-sizing:border-box; padding:0.55rem 0.75rem; border:1px solid #cbd5e1; border-radius:6px; min-height:42px;">
            <span id="item2-add-picker-label" style="font-size:0.85rem; color:#64748b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:calc(100% - 35px);">
              🔍 Klik di sini untuk Cari & Pilih Barang...
            </span>
            <span style="font-size:0.75rem; font-weight:700; color:#2563eb; background:#eff6ff; padding:3px 8px; border-radius:4px; flex-shrink:0;">Pilih ▾</span>
          </div>
          <input type="hidden" id="item2-add-select" value="" />
          <div class="item2-add-row-bottom" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.5rem; width:100%; box-sizing:border-box;">
            <div style="display:inline-flex; align-items:center; gap:0.3rem;">
              <button type="button" class="item2-stepper-btn" onclick="stepItem2AddQty(-1)" title="Kurangi 1">−</button>
              <input type="number" id="item2-add-qty" min="1" value="1" class="form-input" style="width:55px; text-align:center; padding:0.4rem 0.25rem; font-weight:700; font-size:0.85rem; border:1px solid #cbd5e1; border-radius:6px;" placeholder="Qty" title="Jumlah">
              <button type="button" class="item2-stepper-btn" onclick="stepItem2AddQty(1)" title="Tambah 1">+</button>
              <span style="font-size:0.8rem; color:#64748b; margin-left:2px;">unit</span>
            </div>
            <button type="button" class="btn btn-primary" onclick="onItem2Add()" style="padding:0.45rem 1rem; font-size:0.85rem; font-weight:700; display:inline-flex; align-items:center; justify-content:center; gap:0.3rem; border-radius:6px; cursor:pointer;">
              <span>➕ Tambah ke Daftar</span>
            </button>
          </div>
        </div>
      </div>

      <!-- FOOTER SIMPAN & STATUS -->
      <div class="item2-footer-row" style="display:flex; justify-content:space-between; align-items:center; margin-top:0.85rem; padding-top:0.85rem; border-top:1px solid #e2e8f0; flex-wrap:wrap; gap:0.6rem; width:100%; box-sizing:border-box;">
        <div id="item2-change-status" style="font-size:0.78rem; color:#64748b; line-height:1.4; width:100%; box-sizing:border-box;">
          <span>ℹ️ Anda dapat mengganti pilihan barang, mengatur jumlah, menghapus, atau menambah barang baru.</span>
        </div>
        <button type="button" id="btn-save-item2" class="btn btn-success" onclick="saveItem2Changes(${req.id})" style="padding:0.5rem 1.2rem; font-size:0.875rem; font-weight:700; background:#059669; border-color:#047857; color:#fff; display:inline-flex; align-items:center; gap:0.4rem; border-radius:6px; cursor:pointer; transition:all 0.2s;">
          💾 Simpan Perubahan Barang
        </button>
      </div>
    ` : ''}
  </div>`;
}

function renderItem2RowsHtml(isFinal) {
  const items = window._item2EditItems || [];
  if (items.length === 0) {
    return `<tr><td colspan="${isFinal ? 3 : 4}" style="padding:1.5rem; text-align:center; color:#94a3b8; font-style:italic;">Belum ada barang dalam daftar permintaan.</td></tr>`;
  }

  const invList = (typeof ALL_INV_ITEMS !== 'undefined' && Array.isArray(ALL_INV_ITEMS)) ? ALL_INV_ITEMS : [];

  return items.map((item, idx) => {
    const inv = invList.find(x => String(x.id) === String(item.id)) || invList.find(x => (x.name || '').toLowerCase() === (item.name || '').toLowerCase());
    const stk = inv ? parseInt(inv.stock) || 0 : null;
    const stkUnit = inv ? (inv.unit || 'unit') : '';
    const stkCol = stk === null ? '#64748b' : (stk <= 0 ? '#dc2626' : (stk <= 5 ? '#d97706' : '#16a34a'));
    const stkText = stk === null ? '(Item kustom)' : `Stok gudang: <strong>${stk} ${stkUnit}</strong>`;

    if (isFinal) {
      return `
      <tr style="border-bottom:1px solid #f1f5f9;">
        <td style="padding:0.6rem 0.5rem; text-align:center; color:#64748b;">${idx + 1}</td>
        <td style="padding:0.6rem 0.75rem; font-weight:600; color:#1e293b;">
          ${String(item.name || '').replace(/</g, '&lt;')}
          ${inv ? `<span style="font-size:0.75rem; color:#64748b; font-weight:400; margin-left:0.5rem;">(${inv.stock} ${inv.unit || 'unit'} tersedia)</span>` : ''}
        </td>
        <td style="padding:0.6rem 0.5rem; text-align:center; font-weight:700; color:#2563eb;">${item.quantity || 1}</td>
      </tr>`;
    }

    return `
    <tr style="border-bottom:1px solid #f1f5f9; background:#fff;">
      <td style="padding:0.6rem 0.5rem; text-align:center; color:#64748b; font-weight:600;">${idx + 1}</td>
      <td style="padding:0.6rem 0.75rem;">
        <div onclick="openItem2PickerModal(${idx})" 
             style="display:flex; justify-content:space-between; align-items:center; background:#fff; cursor:pointer; width:100%; box-sizing:border-box; padding:0.4rem 0.6rem; border:1px solid #cbd5e1; border-radius:6px; font-size:0.85rem;">
          <span style="font-weight:600; color:#1e293b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:calc(100% - 30px);">
            ${String(item.name || 'Pilih Barang...').replace(/</g, '&lt;')}
          </span>
          <span style="font-size:0.72rem; color:#2563eb; font-weight:700; flex-shrink:0;">Ganti ▾</span>
        </div>
        <div style="font-size:0.72rem; margin-top:3px; color:${stkCol};">
          📦 ${stkText}
        </div>
      </td>
      <td style="padding:0.6rem 0.5rem; text-align:center;">
        <div style="display:inline-flex; align-items:center; justify-content:center; gap:0.25rem;">
          <button type="button" class="item2-stepper-btn" style="width:28px; height:28px; font-size:0.95rem;" onclick="stepItem2Qty(${idx}, -1)" title="Kurangi 1">−</button>
          <input type="number" min="1" value="${item.quantity || 1}" 
            onchange="onItem2QtyChange(${idx}, this.value)" 
            oninput="onItem2QtyChange(${idx}, this.value)" 
            class="form-input" 
            style="width:52px; text-align:center; padding:0.25rem 0.15rem; font-weight:700; font-size:0.85rem; border:1px solid #cbd5e1; border-radius:6px;" />
          <button type="button" class="item2-stepper-btn" style="width:28px; height:28px; font-size:0.95rem;" onclick="stepItem2Qty(${idx}, 1)" title="Tambah 1">+</button>
        </div>
      </td>
      <td style="padding:0.6rem 0.5rem; text-align:center;">
        <button type="button" class="btn btn-sm" onclick="onItem2Delete(${idx})" 
          style="padding:0.35rem 0.6rem; font-size:0.78rem; background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; border-radius:6px; cursor:pointer;" 
          title="Hapus barang ini dari daftar">
          🗑️ Hapus
        </button>
      </td>
    </tr>`;
  }).join('');
}

function renderItem2MobileCardsHtml(isFinal) {
  const items = window._item2EditItems || [];
  if (items.length === 0) {
    return `<div style="padding:1.25rem; text-align:center; color:#94a3b8; font-style:italic; background:#fff; border-radius:8px; border:1px dashed #cbd5e1; width:100%; box-sizing:border-box;">Belum ada barang dalam daftar permintaan.</div>`;
  }

  const invList = (typeof ALL_INV_ITEMS !== 'undefined' && Array.isArray(ALL_INV_ITEMS)) ? ALL_INV_ITEMS : [];

  return items.map((item, idx) => {
    const inv = invList.find(x => String(x.id) === String(item.id)) || invList.find(x => (x.name || '').toLowerCase() === (item.name || '').toLowerCase());
    const stk = inv ? parseInt(inv.stock) || 0 : null;
    const stkUnit = inv ? (inv.unit || 'unit') : '';
    const stkCol = stk === null ? '#64748b' : (stk <= 0 ? '#dc2626' : (stk <= 5 ? '#d97706' : '#16a34a'));
    const stkBg  = stk === null ? '#f1f5f9' : (stk <= 0 ? '#fee2e2' : (stk <= 5 ? '#fef3c7' : '#dcfce7'));
    const stkText = stk === null ? 'Item Kustom' : `Stok: ${stk} ${stkUnit}`;

    if (isFinal) {
      return `
      <div class="item2-mobile-card" style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:0.85rem; box-shadow:0 1px 2px rgba(0,0,0,0.04); width:100%; max-width:100%; box-sizing:border-box;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0.4rem; flex-wrap:wrap; gap:0.3rem;">
          <span style="font-size:0.75rem; font-weight:700; color:#475569; background:#f1f5f9; padding:2px 8px; border-radius:4px;">#${idx + 1}</span>
          <span style="font-size:0.75rem; font-weight:700; color:#2563eb; background:#eff6ff; padding:2px 8px; border-radius:4px;">
            Jumlah: ${item.quantity || 1} ${stkUnit || 'unit'}
          </span>
        </div>
        <div style="font-weight:600; font-size:0.9rem; color:#1e293b; line-height:1.4; word-break:break-word;">
          ${String(item.name || '').replace(/</g, '&lt;')}
        </div>
        ${inv ? `
        <div style="font-size:0.75rem; color:${stkCol}; margin-top:0.25rem;">
          📦 ${stkText}
        </div>` : ''}
      </div>`;
    }

    return `
    <div class="item2-mobile-card" style="background:#fff; border:1px solid #cbd5e1; border-radius:8px; padding:0.85rem; box-shadow:0 1px 3px rgba(0,0,0,0.05); width:100%; max-width:100%; box-sizing:border-box;">
      <!-- CARD HEADER: NO, BADGE, & DELETE -->
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.6rem; padding-bottom:0.5rem; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:0.4rem; width:100%;">
        <div style="display:flex; align-items:center; gap:0.35rem; flex-wrap:wrap; max-width:calc(100% - 85px);">
          <span style="font-size:0.78rem; font-weight:700; color:#1e293b; background:#f1f5f9; padding:2px 8px; border-radius:4px; border:1px solid #e2e8f0; white-space:nowrap;">
            Barang #${idx + 1}
          </span>
          <span style="font-size:0.72rem; font-weight:600; color:${stkCol}; background:${stkBg}; padding:2px 6px; border-radius:4px; white-space:nowrap;">
            📦 ${stkText}
          </span>
        </div>
        <button type="button" onclick="onItem2Delete(${idx})" 
          style="padding:0.3rem 0.65rem; font-size:0.78rem; font-weight:600; background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; gap:0.25rem; flex-shrink:0;" 
          title="Hapus barang ini">
          🗑️ Hapus
        </button>
      </div>

      <!-- SELECT ITEM TRIGGER (SEARCHABLE MODAL PICKER - NO NATIVE OVERFLOW) -->
      <div style="margin-bottom:0.65rem; width:100%;">
        <label style="display:block; font-size:0.75rem; font-weight:600; color:#475569; margin-bottom:0.25rem;">Pilih / Ganti Barang:</label>
        <div onclick="openItem2PickerModal(${idx})" 
             style="display:flex; justify-content:space-between; align-items:center; background:#fff; cursor:pointer; width:100%; max-width:100%; box-sizing:border-box; padding:0.5rem 0.75rem; border:1px solid #cbd5e1; border-radius:6px; min-height:40px; box-shadow:0 1px 2px rgba(0,0,0,0.02);">
          <div style="min-width:0; flex:1; overflow:hidden; margin-right:0.4rem;">
            <div style="font-weight:600; color:#1e293b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:0.875rem;">
              ${String(item.name || 'Pilih Barang...').replace(/</g, '&lt;')}
            </div>
            <div style="font-size:0.72rem; color:${stkCol}; font-weight:600; margin-top:1px;">
              📦 ${stkText}
            </div>
          </div>
          <span style="font-size:0.75rem; font-weight:700; color:#2563eb; background:#eff6ff; padding:3px 8px; border-radius:4px; flex-shrink:0;">Ganti ▾</span>
        </div>
      </div>

      <!-- QUANTITY CONTROLS -->
      <div style="width:100%;">
        <label style="display:block; font-size:0.75rem; font-weight:600; color:#475569; margin-bottom:0.25rem;">Jumlah Kebutuhan:</label>
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.4rem; width:100%;">
          <div style="display:inline-flex; align-items:center; gap:0.35rem;">
            <button type="button" class="item2-stepper-btn" onclick="stepItem2Qty(${idx}, -1)" title="Kurangi 1">−</button>
            <input type="number" min="1" value="${item.quantity || 1}" 
              onchange="onItem2QtyChange(${idx}, this.value)" 
              oninput="onItem2QtyChange(${idx}, this.value)" 
              class="form-input" 
              style="width:55px; text-align:center; padding:0.4rem 0.25rem; font-weight:700; font-size:0.95rem; border:1px solid #cbd5e1; border-radius:6px;" />
            <button type="button" class="item2-stepper-btn" onclick="stepItem2Qty(${idx}, 1)" title="Tambah 1">+</button>
            <span style="font-size:0.82rem; font-weight:600; color:#64748b; margin-left:0.25rem;">${stkUnit || 'unit'}</span>
          </div>
        </div>
      </div>
    </div>`;
  }).join('');
}

function refreshItem2Editor() {
  const isReadOnly = window._item2IsReadOnly || false;
  const tbody = document.getElementById('item2-editor-tbody');
  if (tbody) {
    tbody.innerHTML = renderItem2RowsHtml(isReadOnly);
  }
  const mobileContainer = document.getElementById('item2-mobile-cards-container');
  if (mobileContainer) {
    mobileContainer.innerHTML = renderItem2MobileCardsHtml(isReadOnly);
  }
  const countBadge = document.getElementById('item2-badge-count');
  if (countBadge && window._item2EditItems) {
    countBadge.textContent = `${window._item2EditItems.length} Barang`;
  }
}

function stepItem2Qty(idx, delta) {
  if (!window._item2EditItems || !window._item2EditItems[idx]) return;
  const current = parseInt(window._item2EditItems[idx].quantity) || 1;
  const nextVal = Math.max(1, current + delta);
  window._item2EditItems[idx].quantity = nextVal;
  markItem2Changed();
  refreshItem2Editor();
}

function stepItem2AddQty(delta) {
  const qtyEl = document.getElementById('item2-add-qty');
  if (!qtyEl) return;
  const current = parseInt(qtyEl.value) || 1;
  qtyEl.value = Math.max(1, current + delta);
}

function onItem2ItemChange(idx, selectEl) {
  if (!window._item2EditItems || !window._item2EditItems[idx]) return;
  const opt = selectEl.options[selectEl.selectedIndex];
  const newId = parseInt(opt.value) || 0;
  const newName = opt.getAttribute('data-name') || opt.text;
  window._item2EditItems[idx].id = newId;
  window._item2EditItems[idx].name = newName;
  markItem2Changed();
  refreshItem2Editor();
}

function onItem2QtyChange(idx, val) {
  if (!window._item2EditItems || !window._item2EditItems[idx]) return;
  const q = Math.max(1, parseInt(val) || 1);
  window._item2EditItems[idx].quantity = q;
  markItem2Changed();
}

function onItem2Delete(idx) {
  if (!window._item2EditItems || window._item2EditItems.length <= 1) {
    Toast.error('Permintaan barang harus memiliki minimal 1 barang!');
    return;
  }
  const removed = window._item2EditItems.splice(idx, 1);
  refreshItem2Editor();
  markItem2Changed();
  Toast.info(`Barang "${removed[0]?.name || ''}" dihapus dari daftar sementara. Klik "Simpan Perubahan Barang" untuk menerapkan.`);
}

function onItem2Add() {
  const sel = document.getElementById('item2-add-select');
  const qtyEl = document.getElementById('item2-add-qty');
  if (!sel || !sel.value) {
    Toast.error('Pilih barang dari daftar inventaris terlebih dahulu! (Klik kolom pilihan barang)');
    return;
  }
  const opt = (sel.options && sel.selectedIndex >= 0) ? sel.options[sel.selectedIndex] : null;
  const itemId = parseInt(sel.value) || 0;
  const itemName = sel.getAttribute('data-name') || (opt ? (opt.getAttribute('data-name') || opt.text) : '');
  const qty = Math.max(1, parseInt(qtyEl ? qtyEl.value : 1) || 1);

  if (!itemName) {
    Toast.error('Pilih barang dari daftar terlebih dahulu!');
    return;
  }

  window._item2EditItems = window._item2EditItems || [];
  const existing = window._item2EditItems.find(x => (itemId > 0 && String(x.id) === String(itemId)) || (x.name || '').toLowerCase() === itemName.toLowerCase());
  if (existing) {
    existing.quantity += qty;
    Toast.info(`Jumlah "${itemName}" ditambahkan menjadi ${existing.quantity}.`);
  } else {
    window._item2EditItems.push({ id: itemId, name: itemName, quantity: qty });
    Toast.success(`Barang "${itemName}" berhasil ditambahkan. Klik "Simpan Perubahan Barang" untuk menyimpan.`);
  }

  sel.value = '';
  sel.removeAttribute('data-name');
  sel.removeAttribute('data-stock');
  sel.removeAttribute('data-unit');
  const label = document.getElementById('item2-add-picker-label');
  if (label) {
    label.innerHTML = '🔍 Klik di sini untuk Cari & Pilih Barang...';
    label.style.color = '#64748b';
  }
  if (qtyEl) qtyEl.value = '1';
  refreshItem2Editor();
  markItem2Changed();
}

// ============================================================
// SEARCHABLE MODAL ITEM PICKER LOGIC (PREVENTS BROWSER POPUP OVERFLOW)
// ============================================================
window._item2PickerTargetIdx = null;

function openItem2PickerModal(targetIdx) {
  window._item2PickerTargetIdx = targetIdx;
  renderItem2PickerResults('');
  Modal.open('modal-item2-picker');
  setTimeout(() => {
    const sInput = document.getElementById('item2-picker-search');
    if (sInput) {
      sInput.value = '';
      sInput.focus();
    }
  }, 100);
}

function filterItem2PickerList() {
  const sInput = document.getElementById('item2-picker-search');
  renderItem2PickerResults(sInput ? sInput.value : '');
}

function renderItem2PickerResults(query = '') {
  const container = document.getElementById('item2-picker-list');
  const countEl = document.getElementById('item2-picker-count');
  if (!container) return;

  const invList = (typeof ALL_INV_ITEMS !== 'undefined' && Array.isArray(ALL_INV_ITEMS)) ? ALL_INV_ITEMS : [];
  const q = (query || '').trim().toLowerCase();

  const filtered = q
    ? invList.filter(x => (x.name || '').toLowerCase().includes(q))
    : invList.slice(0, 80);

  if (countEl) {
    countEl.innerHTML = q
      ? `<span>Ditemukan <strong>${filtered.length}</strong> barang cocok</span>`
      : `<span>Menampilkan <strong>${filtered.length}</strong> dari ${invList.length} barang inventaris</span>`;
  }

  const targetIdx = window._item2PickerTargetIdx;
  const currentId = (typeof targetIdx === 'number' && window._item2EditItems && window._item2EditItems[targetIdx])
    ? String(window._item2EditItems[targetIdx].id)
    : (document.getElementById('item2-add-select')?.value || '');

  let html = '';

  if (q) {
    html += `
      <div onclick="selectCustomItem2PickerItem('${String(query).replace(/'/g, "\\'")}')" 
           style="padding:0.5rem 0.75rem; margin-bottom:0.5rem; background:#f0fdf4; border:1px dashed #86efac; border-radius:6px; cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:0.5rem;">
        <div style="font-size:0.8rem; color:#166534; word-break:break-word;">
          ➕ Gunakan nama kustom: "<strong>${String(query).replace(/</g, '&lt;')}</strong>"
        </div>
        <span style="font-size:0.7rem; font-weight:700; color:#15803d; background:#dcfce7; padding:2px 6px; border-radius:4px; flex-shrink:0;">Kustom</span>
      </div>
    `;
  }

  if (filtered.length === 0) {
    html += `
      <div style="text-align:center; padding:1.5rem 0.5rem; color:#94a3b8; font-size:0.85rem;">
        Tidak ada barang inventaris yang cocok dengan "${String(query).replace(/</g, '&lt;')}".
      </div>
    `;
  } else {
    html += filtered.map(item => {
      const isSel = String(item.id) === currentId;
      const stk = parseInt(item.stock) || 0;
      const unit = item.unit || 'unit';
      const stkCol = stk <= 0 ? '#dc2626' : (stk <= 5 ? '#d97706' : '#16a34a');
      const stkBg  = stk <= 0 ? '#fee2e2' : (stk <= 5 ? '#fef3c7' : '#dcfce7');

      return `
      <div onclick="selectItem2PickerItem(${item.id})" 
           style="padding:0.6rem 0.75rem; margin-bottom:0.35rem; border-radius:6px; border:1px solid ${isSel ? '#93c5fd' : '#e2e8f0'}; background:${isSel ? '#eff6ff' : '#fff'}; cursor:pointer; display:flex; justify-content:space-between; align-items:center; gap:0.5rem; transition:background 0.15s;"
           onmouseover="this.style.background='${isSel ? '#eff6ff' : '#f8fafc'}'"
           onmouseout="this.style.background='${isSel ? '#eff6ff' : '#fff'}'">
        <div style="min-width:0; flex:1;">
          <div style="font-weight:600; font-size:0.875rem; color:#1e293b; word-break:break-word; line-height:1.35;">
            ${String(item.name || '').replace(/</g, '&lt;')}
          </div>
          <div style="font-size:0.72rem; color:${stkCol}; font-weight:600; margin-top:2px; display:flex; gap:0.4rem; align-items:center; flex-wrap:wrap;">
            <span style="background:${stkBg}; padding:1px 6px; border-radius:4px; display:inline-block;">
              📦 Stok: ${stk} ${unit}
            </span>
            ${item.location_name ? `<span style="background:#f1f5f9; color:#475569; padding:1px 6px; border-radius:4px; font-weight:500;">🏛️ ${String(item.location_name).replace(/</g, '&lt;')}</span>` : ''}
          </div>
        </div>
        ${isSel ? `<span style="color:#2563eb; font-weight:700; font-size:1.1rem; flex-shrink:0;">✓</span>` : ''}
      </div>`;
    }).join('');
  }

  container.innerHTML = html;
}

function selectItem2PickerItem(itemId) {
  const invList = (typeof ALL_INV_ITEMS !== 'undefined' && Array.isArray(ALL_INV_ITEMS)) ? ALL_INV_ITEMS : [];
  const item = invList.find(x => String(x.id) === String(itemId));
  if (!item) return;

  const targetIdx = window._item2PickerTargetIdx;
  if (targetIdx === 'add') {
    const sel = document.getElementById('item2-add-select');
    const label = document.getElementById('item2-add-picker-label');
    if (sel) {
      sel.value = item.id;
      sel.setAttribute('data-name', item.name);
      sel.setAttribute('data-stock', item.stock);
      sel.setAttribute('data-unit', item.unit || 'unit');
    }
    if (label) {
      label.innerHTML = `<strong>${String(item.name).replace(/</g, '&lt;')}</strong> <span style="color:#059669; font-size:0.75rem;">(Stok: ${item.stock} ${item.unit || 'unit'})</span>`;
      label.style.color = '#1e293b';
    }
    Toast.info(`Barang "${item.name}" dipilih.`);
  } else if (typeof targetIdx === 'number' && window._item2EditItems && window._item2EditItems[targetIdx]) {
    window._item2EditItems[targetIdx].id = item.id;
    window._item2EditItems[targetIdx].name = item.name;
    markItem2Changed();
    refreshItem2Editor();
    Toast.info(`Barang #${targetIdx + 1} diubah menjadi "${item.name}".`);
  }

  Modal.close('modal-item2-picker');
}

function selectCustomItem2PickerItem(customName) {
  const name = (customName || '').trim();
  if (!name) return;

  const targetIdx = window._item2PickerTargetIdx;
  if (targetIdx === 'add') {
    const sel = document.getElementById('item2-add-select');
    const label = document.getElementById('item2-add-picker-label');
    if (sel) {
      sel.value = '0';
      sel.setAttribute('data-name', name);
      sel.setAttribute('data-stock', '0');
      sel.setAttribute('data-unit', 'unit');
    }
    if (label) {
      label.innerHTML = `<strong>${String(name).replace(/</g, '&lt;')}</strong> <span style="color:#64748b; font-size:0.75rem;">(Item Kustom)</span>`;
      label.style.color = '#1e293b';
    }
    Toast.info(`Barang kustom "${name}" dipilih.`);
  } else if (typeof targetIdx === 'number' && window._item2EditItems && window._item2EditItems[targetIdx]) {
    window._item2EditItems[targetIdx].id = 0;
    window._item2EditItems[targetIdx].name = name;
    markItem2Changed();
    refreshItem2Editor();
    Toast.info(`Barang #${targetIdx + 1} diubah menjadi "${name}" (Kustom).`);
  }

  Modal.close('modal-item2-picker');
}

function markItem2Changed() {
  const statusEl = document.getElementById('item2-change-status');
  if (statusEl) {
    statusEl.innerHTML = '<span style="color:#b45309; font-weight:700; background:#fef3c7; border:1px solid #fde68a; padding:0.35rem 0.65rem; border-radius:6px; display:inline-block;">⚠️ Terdapat perubahan barang yang belum disimpan. Pastikan klik tombol hijau untuk menyimpan!</span>';
  }
  const btn = document.getElementById('btn-save-item2');
  if (btn) {
    btn.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.4)';
  }
}

function unmarkItem2Changed() {
  const statusEl = document.getElementById('item2-change-status');
  if (statusEl) {
    statusEl.innerHTML = '<span style="color:#059669; font-weight:600;">✅ Perubahan daftar barang telah tersimpan ke database.</span>';
  }
  const btn = document.getElementById('btn-save-item2');
  if (btn) {
    btn.style.boxShadow = 'none';
  }
}

async function saveItem2Changes(id) {
  if (!window._item2EditItems || window._item2EditItems.length === 0) {
    Toast.error('Daftar barang tidak boleh kosong!');
    return;
  }
  const btn = document.getElementById('btn-save-item2');
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '⏳ Menyimpan...';
  }

  try {
    const res = await apiPost(API_BASE + 'requests.php', {
      action: 'update_item2_items',
      id: id,
      items_json: JSON.stringify(window._item2EditItems)
    });

    if (btn) {
      btn.disabled = false;
      btn.innerHTML = '💾 Simpan Perubahan Barang';
    }

    if (!res || !res.success) {
      Toast.error(res?.message || 'Gagal menyimpan perubahan barang.');
      return;
    }

    const newJson = res.items_json || JSON.stringify(window._item2EditItems);
    if (currentDetailReq) {
      currentDetailReq.items_json = newJson;
    }
    const rObj = (allRequests || []).find(r => r.type === 'Item2' && String(r.id) === String(id));
    if (rObj) {
      rObj.items_json = newJson;
      rObj.details = `Permintaan Barang (${window._item2EditItems.length} jenis)`;
    }
    const itmObj = (typeof items2 !== 'undefined' && Array.isArray(items2)) ? items2.find(r => String(r.id) === String(id)) : null;
    if (itmObj) {
      itmObj.items_json = newJson;
    }

    window._item2OriginalItems = JSON.parse(JSON.stringify(window._item2EditItems));
    unmarkItem2Changed();
    Toast.success('Daftar barang permintaan berhasil diperbarui!');
    refreshItem2Editor();
  } catch(err) {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = '💾 Simpan Perubahan Barang';
    }
    Toast.error('Terjadi kesalahan sistem: ' + err.message);
  }
}

async function doApproveRequest(id, type, targetStatus = 'approved') {
  let noteAppend = '';
  if (type === 'Zoom') {
    const info = document.getElementById('assign-zoom')?.value;
    if (info) noteAppend = `Zoom Info: ${info}. `;
  } else if (type === 'Item') {
    const info = document.getElementById('assign-item')?.value;
    if (info) noteAppend = `Asset Info: ${info}. `;
  }
  
  const noteEl    = document.getElementById('admin-note');
  const rawNote   = noteEl?.value || '';
  
  let finalNote = noteAppend ? (noteAppend + rawNote) : rawNote;
  
  if (targetStatus === 'waiting_manager_fmd' && !rawNote.trim()) {
    let detailVal = type;
    if (type === 'Zoom') {
      detailVal = currentDetailReq.zoom_account_id || 'Akun Zoom';
    } else if (type === 'Item') {
      detailVal = currentDetailReq.item_name || 'Barang';
    }
    const defaultMsg = `${detailVal} tersedia, diteruskan kepada Manager FMD untuk approval permohonan`;
    finalNote = noteAppend ? (noteAppend + defaultMsg) : defaultMsg;
  } else if (targetStatus === 'ready_for_user' && type === 'Zoom' && !rawNote.trim()) {
    finalNote = noteAppend + "Link Zoom telah disiapkan PIC dan siap digunakan.";
  }

  if (noteEl) noteEl.value = finalNote;
  await updateStatus(id, type, targetStatus);
}

async function doVehicleAssign(id, targetStatus = 'approved') {
  const vehicleId  = document.getElementById('assign-vehicle')?.value || '';
  const driverName = document.getElementById('assign-driver')?.value  || '';
  const noteEl     = document.getElementById('admin-note');
  const rawNote    = noteEl?.value || '';

  if (!vehicleId || !driverName) {
    Toast.error('Pilih kendaraan dinas dan driver!');
    return;
  }

  const res = await apiPost(API_BASE + 'requests.php', {
    action: 'update_vehicle_assignment', id, vehicle_id: vehicleId, driver_name: driverName, target_status: targetStatus
  });
  if (!res.success) { Toast.error(res.message); return; }

  const vName = vehicleId === 'TANPA_KENDARAAN' ? 'Tanpa Kendaraan (Hanya Jasa Driver)' : (ALL_VEHICLES.find(v => v.id === vehicleId)?.name || vehicleId);
  const isChanged = (String(vehicleId) !== String(currentDetailReq.vehicle_id)) || (String(driverName) !== String(currentDetailReq.driver_name));

  if (noteEl) {
    if (targetStatus === 'waiting_manager_fmd' && !rawNote.trim()) {
      noteEl.value = `${vName} tersedia, diteruskan kepada Manager FMD untuk approval permohonan. Driver: ${driverName}`;
    } else if (targetStatus === 'approved' && currentDetailReq.status === 'waiting_manager_fmd') {
      if (isChanged) noteEl.value = `Disetujui dengan perubahan: Kendaraan ${vName}, Driver ${driverName}. ${rawNote}`;
      else noteEl.value = `Vehicle: ${vName}. Driver: ${driverName}. ${rawNote}`;
    } else {
      noteEl.value = `Vehicle: ${vName}. Driver: ${driverName}. ${rawNote}`;
    }
  }
  await updateStatus(id, 'Vehicle', targetStatus);
}

async function doRoomApprove(id, targetStatus = 'approved') {
  const roomId = document.getElementById('assign-room')?.value || '';
  const noteEl = document.getElementById('admin-note');
  const rawNote = noteEl?.value || '';

  if (!roomId) {
    Toast.error('Pilih ruangan yang akan ditetapkan!');
    return;
  }

  // Update room assignment first
  const res = await apiPost(API_BASE + 'requests.php', {
    action: 'update_room_assignment', id, room_id: roomId
  });
  if (!res.success) { Toast.error(res.message); return; }

  const rName = ROOM_MAP[roomId] || roomId;
  const isChanged = String(roomId) !== String(currentDetailReq.room_id);

  if (noteEl) {
    if (targetStatus === 'waiting_manager_fmd' && !rawNote.trim()) {
      noteEl.value = `${rName} tersedia, diteruskan kepada Manager FMD untuk approval permohonan`;
    } else if (targetStatus === 'approved' && currentDetailReq.status === 'waiting_manager_fmd') {
      if (isChanged) noteEl.value = `Disetujui dengan perubahan: Ruangan ${rName}. ${rawNote}`;
      else noteEl.value = `Ruangan: ${rName}. ${rawNote}`;
    } else {
      noteEl.value = `Ruangan: ${rName}. ${rawNote}`;
    }
  }
  await updateStatus(id, 'Room', targetStatus);
}

async function doDormitoryApprove(id, targetStatus = 'approved') {
  const dormitoryId = document.getElementById('assign-dormitory')?.value || '';
  const noteEl = document.getElementById('admin-note');
  const rawNote = noteEl?.value || '';

  if (!dormitoryId) {
    Toast.error('Pilih dormitory yang akan ditetapkan!');
    return;
  }

  const res = await apiPost(API_BASE + 'requests.php', {
    action: 'update_dormitory_assignment', id, dormitory_id: dormitoryId
  });
  if (!res.success) { Toast.error(res.message); return; }

  const dName = DORMITORY_MAP[dormitoryId] || dormitoryId;
  if (noteEl) {
    if (targetStatus === 'waiting_manager_fmd' && !rawNote.trim()) {
      noteEl.value = `${dName} tersedia, diteruskan kepada Manager FMD untuk approval permohonan`;
    } else {
      noteEl.value = `Dormitory: ${dName}. ${rawNote}`;
    }
  }
  await updateStatus(id, 'Dormitory', targetStatus);
}

async function approveRABtoSupervisor(id) {
  const res = await apiPost(API_BASE + 'requests.php', { action: 'approve_repair_budget', request_id: id });
  if (res.success) {
    Toast.success(res.message);
    switchView(previousView || 'dashboard');
    await loadAllData();
  } else {
    Toast.error(res.message);
  }
}

// ===== RAB MODAL =====
async function syncPendingRepairTechnicianBeforeOption(requireAny = true, defaultTanpaIfEmpty = false) {
  const checked = Array.from(document.querySelectorAll('input[name="assign_technician_checkbox"]:checked')).map(cb => cb.value.trim()).filter(Boolean);
  let techName = '';
  if (checked.length > 0) {
    techName = checked.includes('TANPA_TEKNISI') ? 'TANPA_TEKNISI' : checked.join('; ');
  } else if (currentDetailReq && currentDetailReq.technician_name) {
    techName = String(currentDetailReq.technician_name).trim();
  } else if (defaultTanpaIfEmpty) {
    techName = 'TANPA_TEKNISI';
  }

  if (requireAny && !techName) {
    Toast.error('Silakan pilih Teknisi / Pelaksana terlebih dahulu pada kotak di atas sebelum memilih opsi perbaikan!');
    return false;
  }

  if (techName && currentDetailReq && String(currentDetailReq.technician_name || '').trim() !== techName) {
    const res = await apiPost(API_BASE + 'requests.php', {
      action: 'update_repair_assignment',
      id: currentDetailReq.id,
      technician_name: techName
    });
    if (!res.success) {
      Toast.error(res.message || 'Gagal menyimpan penugasan teknisi.');
      return false;
    }
    currentDetailReq.technician_name = techName;
  }
  return true;
}

async function openRABModal(jenis = 'Tidak memungkinkan dikerjakan sendiri (pihak ketiga/vendor)') {
  const ok = await syncPendingRepairTechnicianBeforeOption(false, true);
  if (!ok) return;
  rabItems = [];
  const el = document.getElementById('rab-jenis');
  if (el) el.value = jenis;
  renderRABTable();
  Modal.open('modal-rab');
}

function addRabItem() {
  const name  = document.getElementById('rab-item-name')?.value?.trim();
  const qty   = parseInt(document.getElementById('rab-item-qty')?.value || '1');
  const price = parseFloat(document.getElementById('rab-item-price')?.value || '0');
  if (!name || price <= 0 || qty <= 0) { Toast.error('Mohon lengkapi data item RAB'); return; }
  rabItems.push({ id: Date.now(), itemName: name, quantity: qty, unitPrice: price });
  document.getElementById('rab-item-name').value = '';
  document.getElementById('rab-item-qty').value  = '1';
  document.getElementById('rab-item-price').value = '0';
  renderRABTable();
}

function removeRabItem(id) {
  rabItems = rabItems.filter(i => i.id !== id);
  renderRABTable();
}

function renderRABTable() {
  const tbody = document.getElementById('rab-table-body');
  if (!tbody) return;
  if (!rabItems.length) {
    tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;color:var(--color-slate-400);padding:1.5rem;">Belum ada item</td></tr>`;
    document.getElementById('rab-total').textContent = 'Rp 0';
    return;
  }
  let total = 0;
  tbody.innerHTML = rabItems.map(i => {
    const t = i.quantity * i.unitPrice;
    total += t;
    return `<tr>
      <td>${i.itemName}</td>
      <td style="text-align:right;">${i.quantity}</td>
      <td style="text-align:right;">${formatRupiah(i.unitPrice)}</td>
      <td style="text-align:right;font-weight:600;">${formatRupiah(t)}</td>
      <td><button class="btn btn-danger btn-sm" onclick="removeRabItem(${i.id})">✕</button></td>
    </tr>`;
  }).join('');
  document.getElementById('rab-total').textContent = formatRupiah(total);
}

async function submitRAB() {
  if (!rabItems.length) { Toast.error('Minimal isi 1 item RAB.'); return; }
  if (!currentRequestId) { Toast.error('Tidak ada request terpilih.'); return; }

  const jenis = document.getElementById('rab-jenis')?.value || '';

  const res = await apiPost(API_BASE + 'requests.php', {
    action: 'submit_repair_budget',
    request_id: currentRequestId,
    jenis: jenis,
    items: JSON.stringify(rabItems)
  });
  if (res.success) {
    Toast.success('RAB berhasil diajukan!');
    Modal.close('modal-rab');
    switchView(previousView || 'dashboard');
    await loadAllData();
  } else {
    Toast.error(res.message);
  }
}

// ===== GUDANG MODAL =====
let gudangItems = [];

function toggleGudangItems(val) {
  const inputs = document.getElementById('gudang-item-inputs');
  const rabInputs = document.getElementById('gudang-rab-inputs');
  
  if (val === 'Perlu mengajukan pembelian sparepart (dikerjakan sendiri)') {
    inputs.style.display = 'none';
    rabInputs.style.display = 'block';
  } else if (val === 'Tidak perlu sparepart (jasa)') {
    inputs.style.display = 'none';
    rabInputs.style.display = 'none';
  } else {
    inputs.style.display = 'block';
    rabInputs.style.display = 'none';
  }
}

async function openGudangModal(id) {
  const ok = await syncPendingRepairTechnicianBeforeOption(true, false);
  if (!ok) return;
  gudangItems = [];
  grItems = [];
  document.getElementById('gudang-note').value = '';
  document.getElementById('gudang-jenis').value = 'Sparepart tersedia di gudang';
  toggleGudangItems('Sparepart tersedia di gudang');
  renderGudangTable();
  renderGrTable();
  Modal.open('modal-gudang');
}

function setupGudangSearchDropdown() {
  const input = document.getElementById('gudang-item-name');
  const dropdown = document.getElementById('gudang-item-dropdown');
  const stockInput = document.getElementById('gudang-item-stock');
  const idInput = document.getElementById('gudang-item-id');
  if (!input || !dropdown) return;
  let timeout = null;

  input.addEventListener('input', function() {
    clearTimeout(timeout);
    if (idInput) idInput.value = '';
    const q = this.value.trim();
    if(q.length < 2) {
      dropdown.style.display = 'none';
      return;
    }
    
    timeout = setTimeout(async () => {
      try {
        const res = await fetch(API_BASE + `requests.php?action=search_inventory_items&q=${encodeURIComponent(q)}`);
        const items = await res.json();
        
        dropdown.innerHTML = '';
        if(items.length === 0) {
          dropdown.innerHTML = '<div style="padding: 0.5rem 1rem; color: #64748b;">Barang tidak ditemukan</div>';
        } else {
          items.forEach(item => {
            const div = document.createElement('div');
            div.style.cssText = 'padding: 0.5rem 1rem; cursor: pointer; border-bottom: 1px solid #eee; transition: background 0.2s;';
            div.onmouseover = () => div.style.background = '#f1f5f9';
            div.onmouseout = () => div.style.background = 'white';
            div.textContent = `${item.item_code} - ${item.name} (Stok: ${item.stock})`;
            div.onclick = () => {
              input.value = item.name;
              if (idInput) idInput.value = item.id;
              if (stockInput) stockInput.value = item.stock;
              const qtyInput = document.getElementById('gudang-item-qty');
              if (qtyInput) qtyInput.max = item.stock;
              dropdown.style.display = 'none';
            };
            dropdown.appendChild(div);
          });
        }
        dropdown.style.display = 'block';
      } catch (err) {
        console.error(err);
      }
    }, 300);
  });
  
  document.addEventListener('click', (e) => {
    if (!input.contains(e.target) && !dropdown.contains(e.target)) {
      dropdown.style.display = 'none';
    }
  });
}
setupGudangSearchDropdown();

function addGudangItem() {
  const name = document.getElementById('gudang-item-name')?.value?.trim();
  const idInput = document.getElementById('gudang-item-id'); const itemId = idInput ? idInput.value : '';
  const qty  = parseInt(document.getElementById('gudang-item-qty')?.value || '1');
  if (!name || qty <= 0) { Toast.error('Mohon lengkapi data barang gudang'); return; }
  gudangItems.push({ id: Date.now(), itemId: itemId, itemName: name, quantity: qty });
  document.getElementById('gudang-item-name').value = '';
  if (idInput) idInput.value = '';
  document.getElementById('gudang-item-qty').value  = '1';
  renderGudangTable();
}

function removeGudangItem(id) {
  gudangItems = gudangItems.filter(i => i.id !== id);
  renderGudangTable();
}

function renderGudangTable() {
  const tbody = document.getElementById('gudang-table-body');
  if (!tbody) return;
  if (!gudangItems.length) {
    tbody.innerHTML = `<tr><td colspan="3" style="text-align:center;color:var(--color-slate-400);padding:1.5rem;">Belum ada barang</td></tr>`;
    return;
  }
  tbody.innerHTML = gudangItems.map(i => {
    return `<tr>
      <td>${i.itemName}</td>
      <td style="text-align:right;">${i.quantity}</td>
      <td><button class="btn btn-danger btn-sm" onclick="removeGudangItem(${i.id})">✕</button></td>
    </tr>`;
  }).join('');
}

// ===== INTERNAL RAB LOGIC =====
let grItems = [];

function renderGrTable() {
  const tbody = document.getElementById('gr-table-body');
  const totalEl = document.getElementById('gr-total');
  if (!tbody || !totalEl) return;
  
  if (!grItems.length) {
    tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;color:var(--color-slate-400);padding:1.5rem;">Belum ada item</td></tr>`;
    totalEl.innerText = 'Rp 0';
    return;
  }
  
  let totalAll = 0;
  tbody.innerHTML = grItems.map(i => {
    const sum = i.quantity * i.unitPrice;
    totalAll += sum;
    return `<tr>
      <td>${i.itemName}</td>
      <td style="text-align:right;">${i.quantity}</td>
      <td style="text-align:right;">Rp ${i.unitPrice.toLocaleString('id-ID')}</td>
      <td style="text-align:right;font-weight:600;">Rp ${sum.toLocaleString('id-ID')}</td>
      <td style="text-align:right;">
        <button class="btn btn-danger btn-sm" onclick="removeGrItem(${i.id})">✕</button>
      </td>
    </tr>`;
  }).join('');
  
  totalEl.innerText = `Rp ${totalAll.toLocaleString('id-ID')}`;
}

function addGrItem() {
  const name  = document.getElementById('gr-item-name')?.value?.trim();
  const qty   = parseInt(document.getElementById('gr-item-qty')?.value || '1');
  const price = parseFloat(document.getElementById('gr-item-price')?.value || '0');
  if (!name || price <= 0 || qty <= 0) { Toast.error('Mohon lengkapi data item RAB'); return; }
  grItems.push({ id: Date.now(), itemName: name, quantity: qty, unitPrice: price });
  document.getElementById('gr-item-name').value = '';
  document.getElementById('gr-item-qty').value  = '1';
  document.getElementById('gr-item-price').value = '0';
  renderGrTable();
}

function removeGrItem(id) {
  grItems = grItems.filter(i => i.id !== id);
  renderGrTable();
}

async function submitGudang() {
  if (!currentRequestId) { Toast.error('Tidak ada request terpilih.'); return; }

  const jenis = document.getElementById('gudang-jenis')?.value || '';
  let note = document.getElementById('gudang-note')?.value?.trim() || '';
  
  // If Beli Sparepart, submit as RAB
  if (jenis === 'Perlu mengajukan pembelian sparepart (dikerjakan sendiri)') {
    if (!grItems.length) { Toast.error('Minimal isi 1 item RAB.'); return; }
    
    const res = await apiPost(API_BASE + 'requests.php', {
      action: 'submit_repair_budget',
      request_id: currentRequestId,
      jenis: jenis,
      items: JSON.stringify(grItems),
      note: note
    });
    
    if (res.success) {
      Toast.success('RAB Internal berhasil diajukan!');
      Modal.close('modal-gudang');
      switchView(previousView || 'dashboard');
      await loadAllData();
    } else {
      Toast.error(res.message);
    }
    return;
  }

  if (jenis === 'Sparepart tersedia di gudang' && gudangItems.length > 0) {
    const itemsStr = gudangItems.map(i => `${i.quantity}x ${i.itemName}`).join(', ');
    note = `[Internal: ${jenis}] Permintaan Barang: ${itemsStr}. ${note}`;
  } else {
    note = `[Internal: ${jenis}] ${note}`;
  }

  // Update status to waiting_manager_fmd with the note
  const res = await apiPost(API_BASE + 'requests.php', {
    action: 'update_status', 
    id: currentRequestId, 
    type: 'Repair', 
    status: 'waiting_manager_fmd', 
    note: note, 
    prev_note: currentRequestNote,
    gudang_items: JSON.stringify(jenis === 'Sparepart tersedia di gudang' ? gudangItems : [])
  });

  if (res.success) {
    Toast.success('Permintaan Gudang berhasil diajukan!');
    Modal.close('modal-gudang');
    switchView(previousView || 'dashboard');
    await loadAllData();
  } else {
    Toast.error(res.message || 'Gagal update status.');
  }
}


// ===== USER MANAGEMENT =====
window.openAddUser = function() {
  const title = document.getElementById('modal-user-title');
  const id    = document.getElementById('edit-user-id');
  const form  = document.getElementById('user-form');
  const hint  = document.getElementById('pw-hint');
  const empSelect = document.getElementById('user-employee-id');
  
  if(title) title.textContent = 'Tambah User';
  if(id) id.value = '';
  if(form) form.reset();
  if(hint) hint.textContent = '(wajib isi)';

  // Populate Employees
  if (empSelect) {
    empSelect.innerHTML = '<option value="">-- Pilih Karyawan --</option>';
    // Only show employees that don't have an account (except in Edit mode)
    const existingEmpIds = allUsers.map(u => String(u.employee_id));
    allEmployees.forEach(e => {
        if (!existingEmpIds.includes(String(e.id))) {
            empSelect.innerHTML += `<option value="${e.id}">${e.full_name} (${e.nip_nik})</option>`;
        }
    });
    empSelect.disabled = false;
  }

  Modal.open('modal-user');
};

window.onEmployeeSelect = function(el) {
    const empId = el.value;
    const emp = allEmployees.find(e => String(e.id) === String(empId));
    if (emp) {
        document.getElementById('user-fullname').value = emp.full_name;
    }
};

window.openEditUser = function(id) {
  const user = allUsers.find(u => Number(u.id) === Number(id));
  if (!user) {
    Toast.error('Data user tidak ditemukan');
    return;
  }
  
  const title = document.getElementById('modal-user-title');
  const idEl  = document.getElementById('edit-user-id');
  const name  = document.getElementById('user-fullname');
  const empSelect = document.getElementById('user-employee-id');
  const role  = document.getElementById('user-role');
  const pw    = document.getElementById('user-password');
  const hint  = document.getElementById('pw-hint');

  if(title) title.textContent = 'Edit User';
  if(idEl)  idEl.value = user.id;
  if(name)  name.value = user.full_name;
  if(role)  role.value = user.role;
  if(pw)    pw.value = '';
  if(hint)  hint.textContent = '(kosongkan jika tidak diubah)';

  if (empSelect) {
      empSelect.innerHTML = `<option value="${user.employee_id}">${user.full_name} (${user.nip_nik || '???'})</option>`;
      empSelect.value = user.employee_id;
      empSelect.disabled = true; // Cannot change employee for existing account
  }
  
  Modal.open('modal-user');
};

window.submitUserForm = async function() {
  const id       = document.getElementById('edit-user-id')?.value;
  const full_name= document.getElementById('user-fullname')?.value;
  const emp_id   = document.getElementById('user-employee-id')?.value;
  const role     = document.getElementById('user-role')?.value;
  const password = document.getElementById('user-password')?.value;

  if(!full_name || !emp_id || !role) {
    Toast.error('Mohon lengkapi data wajib.');
    return;
  }

  const action = id ? 'update' : 'add';
  const res = await apiPost(API_BASE + 'users.php', { action, id, full_name, employee_id: emp_id, role, password });
  if (res.success) {
    Toast.success(res.message);
    Modal.close('modal-user');
    await loadAllData();
  } else {
    Toast.error(res.message);
  }
};

window.deleteUser = async function(id) {
  if (!await confirmAction('Yakin ingin menghapus user ini secara permanen?')) return;
  const res = await apiPost(API_BASE + 'users.php', { action: 'delete', id });
  if (res.success) {
    Toast.success(res.message);
    await loadAllData();
  } else {
    Toast.error(res.message);
  }
};

// ===== ADMIN CALENDAR FUNCTIONS =====
window.renderAdminCalendar = function() {
  renderAdminCalendarGrid();
};

window.adminCalPrevMonth = function() {
  window._adminCalMonth--;
  if (window._adminCalMonth < 0) { window._adminCalMonth = 11; window._adminCalYear--; }
  renderAdminCalendarGrid();
  window._adminCalSelected = null;
  const det = document.getElementById('admin-cal-detail');
  if (det) det.innerHTML = '';
};

window.adminCalNextMonth = function() {
  window._adminCalMonth++;
  if (window._adminCalMonth > 11) { window._adminCalMonth = 0; window._adminCalYear++; }
  renderAdminCalendarGrid();
  window._adminCalSelected = null;
  const det = document.getElementById('admin-cal-detail');
  if (det) det.innerHTML = '';
};

window.renderAdminCalendarGrid = function() {
  const yr   = window._adminCalYear;
  const mo   = window._adminCalMonth;
  const grid  = document.getElementById('admin-cal-grid');
  const title = document.getElementById('admin-cal-title');
  if (!grid || !title) return;

  const BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  title.textContent = `${BULAN[mo]} ${yr}`;

  const occupiedStatuses = ['approved','in-progress','verified','waiting_manager_fmd','waiting_manager_fad','waiting_ppk','waiting_bod','approved_waiting_fund','completed','returned'];
  const pendingStatuses  = ['pending'];
  const activeStatuses   = [...occupiedStatuses, ...pendingStatuses];

  const dayMap = {};
  allRequests.filter(r => activeStatuses.includes(r.status)).forEach(r => {
    if (!r.date_start) return;
    const start = new Date(r.date_start);
    const end   = r.raw_date_end ? new Date(r.raw_date_end) : new Date(r.date_start);
    
    // Check if current user is PIC
    const isPIC = (PIC_MAP[r.type] || []).includes(ADMIN_USERNAME);

    for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
      if (d.getMonth() !== mo || d.getFullYear() !== yr) continue;
      const key = `${yr}-${String(mo+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
      if (!dayMap[key]) dayMap[key] = { approved:[], pending:[], picCount: 0 };
      if (occupiedStatuses.includes(r.status)) dayMap[key].approved.push(r);
      else if (pendingStatuses.includes(r.status)) dayMap[key].pending.push(r);
      
      if (isPIC) dayMap[key].picCount++;
    }
  });

  const firstDay    = new Date(yr, mo, 1).getDay();
  const daysInMonth = new Date(yr, mo + 1, 0).getDate();
  const today       = new Date();
  const todayStr    = `${today.getFullYear()}-${String(today.getMonth()+1).padStart(2,'0')}-${String(today.getDate()).padStart(2,'0')}`;

  let html = '';
  for (let i = 0; i < firstDay; i++) html += `<div></div>`;

  for (let d = 1; d <= daysInMonth; d++) {
    const dateStr    = `${yr}-${String(mo+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    const ev         = dayMap[dateStr];
    const isToday    = dateStr === todayStr;
    const isSelected = dateStr === window._adminCalSelected;

    let dots = '';
    let picHighlight = '';
    if (ev) {
      if (ev.approved.length) dots += `<div style="width:4px;height:4px;border-radius:50%;background:#16a34a;display:inline-block;margin:0 1px;"></div>`;
      if (ev.pending.length)  dots += `<div style="width:4px;height:4px;border-radius:50%;background:#f59e0b;display:inline-block;margin:0 1px;"></div>`;
      if (ev.picCount > 0)    picHighlight = `<div style="position:absolute; bottom:2px; left:20%; right:20%; height:2px; background:#7c3aed; border-radius:1px;"></div>`;
    }

    const bgColor   = isSelected ? 'var(--color-emerald-600)' : isToday ? '#ecfdf5' : ev ? 'var(--color-slate-50)' : 'transparent';
    const textColor = isSelected ? '#fff'    : isToday ? 'var(--color-emerald-700)' : 'var(--color-slate-700)';
    const border    = isToday && !isSelected ? '1.5px solid var(--color-emerald-500)' : isSelected ? 'none' : '1px solid transparent';

    html += `
      <div onclick="showAdminDayDetail('${dateStr}')" style="
        padding:0.25rem 0; text-align:center; cursor:pointer; position:relative;
        border-radius:0.4rem; background:${bgColor}; border:${border}; transition:all .12s;
        min-height: 38px;
      " onmouseover="if('${dateStr}'!==window._adminCalSelected)this.style.background='var(--color-slate-100)'"
         onmouseout="if('${dateStr}'!==window._adminCalSelected)this.style.background='${ev ? 'var(--color-slate-50)' : 'transparent'}'">
        <div style="font-size:0.75rem;font-weight:${isToday||isSelected?'700':'500'};color:${textColor};line-height:1.2;">${d}</div>
        <div style="display:flex;justify-content:center;align-items:center;min-height:6px;gap:1px;margin-top:2px;">${dots}</div>
        ${picHighlight}
      </div>`;
  }

  grid.innerHTML = html;
  if (window._adminCalSelected) showAdminDayDetail(window._adminCalSelected, false);
};

window.showAdminDayDetail = function(dateStr, updateGrid = true) {
  window._adminCalSelected = dateStr;
  if (updateGrid) renderAdminCalendarGrid();

  const det = document.getElementById('admin-cal-detail');
  if (!det) return;

  const occupiedStatuses = ['approved','in-progress','verified','waiting_manager_fmd','waiting_manager_fad','waiting_ppk','waiting_bod','approved_waiting_fund','completed','returned'];
  const activeStatuses   = [...occupiedStatuses, 'pending'];

  // Requests on this date
  const reqs = allRequests.filter(r => {
    if (!activeStatuses.includes(r.status) || !r.date_start) return false;
    const start = r.date_start;
    const end   = r.raw_date_end || r.date_start;
    return dateStr >= start && dateStr <= end;
  });

  const [yr, mo, dy] = dateStr.split('-');
  const BULAN    = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  const dayNames = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
  const dayObj   = new Date(dateStr);
  const dayLabel = `${dayNames[dayObj.getDay()]}, ${parseInt(dy)} ${BULAN[parseInt(mo)-1]} ${yr}`;

  let bookedHtml = '';
  reqs.sort((a,b) => (a.raw_time_start||'').localeCompare(b.raw_time_start||'')).forEach(r => {
    const isPIC = (PIC_MAP[r.type] || []).includes(ADMIN_USERNAME);
    const sColor = r.status === 'pending' ? '#f59e0b' : '#16a34a';
    const tStr   = (r.raw_time_start||'00:00').substring(0,5);
    const label  = r.type.substring(0,3).toUpperCase();
    
    bookedHtml += `
      <div style="display:flex;align-items:center;gap:0.45rem;padding:0.4rem 0;border-bottom:1px solid var(--color-slate-100);cursor:pointer;" onclick="openDetailView(${r.id}, '${r.type}', 'tinjau')">
        <div style="width:32px; height:18px; font-size:0.6rem; font-weight:800; display:flex; align-items:center; justify-content:center; background:${sColor}20; color:${sColor}; border-radius:3px; flex-shrink:0;">${label}</div>
        <div style="flex:1; min-width:0;">
          <div style="font-size:0.75rem; font-weight:${isPIC?'700':'500'}; color:${isPIC?'#7c3aed':'var(--color-slate-700)'}; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
            ${r.applicant_name}
          </div>
          <div style="font-size:0.65rem; color:var(--color-slate-500);">${tStr} &bull; ${r.details}</div>
        </div>
        ${isPIC ? `<div style="width:6px; height:6px; border-radius:50%; background:#7c3aed;" title="PIC Task"></div>` : ''}
      </div>`;
  });
  
  if (!bookedHtml) bookedHtml = `<div style="font-size:0.75rem;color:var(--color-slate-400);padding:0.5rem 0;">Tidak ada aktivitas.</div>`;

  det.innerHTML = `
    <div style="background:#fff; border:1px solid var(--color-slate-200); border-radius:0.5rem; overflow:hidden; box-shadow: var(--shadow-sm);">
      <div style="padding:0.5rem 0.75rem; background:var(--color-slate-50); border-bottom:1px solid var(--color-slate-200); display:flex; justify-content:space-between; align-items:center;">
        <div style="font-size:0.75rem; font-weight:700; color:var(--color-slate-700);">${dayLabel}</div>
        <div style="font-size:0.65rem; font-weight:600; color:var(--color-slate-500);">${reqs.length} Req</div>
      </div>
      <div style="padding:0.25rem 0.75rem 0.5rem;">
        ${bookedHtml}
      </div>
    </div>`;
};

function exportExcel() {
  const month = document.getElementById('stat-month')?.value || '';
  const year = document.getElementById('stat-year')?.value || 'all';
  const type = document.getElementById('stat-type')?.value || 'all';
  const status = document.getElementById('stat-status')?.value || 'all';
  const driver = document.getElementById('stat-driver')?.value || 'all';
  const technician = document.getElementById('stat-technician')?.value || 'all';
  window.open(API_BASE + `export_excel.php?month=${encodeURIComponent(month)}&year=${encodeURIComponent(year)}&type=${encodeURIComponent(type)}&status=${encodeURIComponent(status)}&driver=${encodeURIComponent(driver)}&technician=${encodeURIComponent(technician)}`, '_blank');
}

// ===== UTILITIES =====
document.addEventListener('DOMContentLoaded', () => {
  Modal.init();
  loadAllData().then(() => switchView('dashboard'));
  
  // Auto Update: Refresh data every 20 seconds
  setInterval(async () => {
    // Only reload if we are not in a detail view to avoid disrupting user input
    if (currentView !== 'detail_pengajuan') {
      await loadAllData(true);
    }
  }, 20000);
});
// ===== CHECKLIST RUANGAN =====
window.openRoomChecklistModal = function(id) {
    currentRequestId = id;
    const form = document.getElementById('form-checklist-ruangan');
    if (form) form.reset();
    Modal.open('modal-checklist-ruangan');
};

window.submitRoomChecklist = async function() {
    const statusVal = document.getElementById('cr-status').value;
    if (!statusVal) {
        Toast.error("Pilih Status Kesiapan terlebih dahulu.");
        return;
    }
    const now = new Date();
    const waktu = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
    
    const getChecked = (name) => Array.from(document.querySelectorAll(`input[name="${name}"]:checked`)).map(e => e.value);
    
    let noteText = `[LAPORAN PENGECHECKAN RUANGAN]\n`;
    noteText += `Waktu Pengecekan: ${waktu || '-'}\n`;
    noteText += `Status: ${statusVal}\n`;
    
    noteText += `\nKebersihan: ${getChecked('cr-kebersihan').join(', ') || '-'}`;
    noteText += `\nFasilitas: ${getChecked('cr-fasilitas').join(', ') || '-'}`;
    noteText += `\nListrik: ${getChecked('cr-listrik').join(', ') || '-'}`;
    noteText += `\nPerlengkapan: ${getChecked('cr-perlengkapan').join(', ') || '-'}`;
    noteText += `\nPengaturan: ${getChecked('cr-pengaturan').join(', ') || '-'}`;
    noteText += `\nVideo: ${getChecked('cr-video').join(', ') || '-'}`;
    
    const catatan = document.getElementById('cr-catatan').value;
    if (catatan) noteText += `\n\nCatatan Tambahan: ${catatan}`;
    
    const fileInput = document.getElementById('cr-foto');
    if (fileInput && fileInput.files.length > 5) {
        Toast.error("Maksimal 5 foto.");
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'update_status');
    formData.append('id', currentRequestId);
    formData.append('type', 'Room');
    formData.append('status', 'ready_for_user');
    formData.append('note', noteText);
    formData.append('prev_note', currentRequestNote || '');
    
    if (fileInput && fileInput.files.length > 0) {
        for (let i = 0; i < fileInput.files.length; i++) {
            formData.append('foto_ruangan[]', fileInput.files[i]);
        }
    }

    try {
        const res = await fetch(API_BASE + 'requests.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            Toast.success('Checklist berhasil disimpan. Menunggu penyelesaian.');
            Modal.close('modal-checklist-ruangan');
            switchView(previousView || 'dashboard');
            await loadAllData();
        } else {
            Toast.error(data.message || 'Gagal menyimpan checklist');
        }
    } catch (e) {
        Toast.error("Gagal terhubung ke server");
    }
};
</script>

<!-- Modal Checklist Ruangan -->
<div class="modal-overlay" id="modal-checklist-ruangan">
  <div class="modal" style="max-width: 650px;">
    <div class="modal-header">
      <h3 class="modal-title">Laporan Pengecheckan Ruangan</h3>
      <button class="modal-close-btn">&times;</button>
    </div>
    <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
      <form id="form-checklist-ruangan" onsubmit="event.preventDefault(); submitRoomChecklist();">
        <div style="font-weight:700; color:#1e293b; margin-top:1rem; margin-bottom:0.5rem; border-bottom:1px solid #e2e8f0; padding-bottom:0.25rem;">Kebersihan dan Kerapihan</div>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-kebersihan" value="Lantai bersih"> Lantai bersih</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-kebersihan" value="Meja bersih dan rapi"> Meja bersih dan rapi</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-kebersihan" value="Kursi tertata rapi"> Kursi tertata rapi</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-kebersihan" value="Tempat sampah kosong"> Tempat sampah kosong</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-kebersihan" value="Tidak ada bau tidak sedap"> Tidak ada bau tidak sedap</label>
        
        <div style="font-weight:700; color:#1e293b; margin-top:1rem; margin-bottom:0.5rem; border-bottom:1px solid #e2e8f0; padding-bottom:0.25rem;">Fasilitas Utama</div>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-fasilitas" value="Proyektor berfungsi"> Proyektor berfungsi</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-fasilitas" value="Layar proyektor siap"> Layar proyektor siap</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-fasilitas" value="TV/Monitor menyala dengan baik"> TV/Monitor menyala dengan baik</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-fasilitas" value="Sound system berfungsi"> Sound system berfungsi</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-fasilitas" value="Microphone tersedia dan berfungsi"> Microphone tersedia dan berfungsi</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-fasilitas" value="Kabel dan konektor lengkap"> Kabel dan konektor lengkap</label>
        
        <div style="font-weight:700; color:#1e293b; margin-top:1rem; margin-bottom:0.5rem; border-bottom:1px solid #e2e8f0; padding-bottom:0.25rem;">Kelistrikan dan Koneksi</div>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-listrik" value="Stop kontak berfungsi"> Stop kontak berfungsi</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-listrik" value="Lampu menyala dengan baik"> Lampu menyala dengan baik</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-listrik" value="AC berfungsi"> AC berfungsi</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-listrik" value="WiFi tersedia dan stabil"> WiFi tersedia dan stabil</label>

        <div style="font-weight:700; color:#1e293b; margin-top:1rem; margin-bottom:0.5rem; border-bottom:1px solid #e2e8f0; padding-bottom:0.25rem;">Perlengkapan Meeting</div>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-perlengkapan" value="Whiteboard tersedia"> Whiteboard tersedia</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-perlengkapan" value="Spidol dan penghapus tersedia"> Spidol dan penghapus tersedia</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-perlengkapan" value="Air minum tersedia (jika diperlukan)"> Air minum tersedia (jika diperlukan)</label>
        
        <div style="font-weight:700; color:#1e293b; margin-top:1rem; margin-bottom:0.5rem; border-bottom:1px solid #e2e8f0; padding-bottom:0.25rem;">Pengaturan Ruangan</div>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-pengaturan" value="Layout sesuai permintaan"> Layout sesuai permintaan (teater/u-shape/classroom)</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-pengaturan" value="Jumlah kursi sesuai kebutuhan"> Jumlah kursi sesuai kebutuhan</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-pengaturan" value="Pencahayaan sesuai"> Pencahayaan sesuai</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-pengaturan" value="Suhu ruang nyaman"> Suhu ruang nyaman</label>

        <div style="font-weight:700; color:#1e293b; margin-top:1rem; margin-bottom:0.5rem; border-bottom:1px solid #e2e8f0; padding-bottom:0.25rem;">Video Pembukaan Kegiatan</div>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-video" value="File Lagu Indonesia Raya tersedia"> File Lagu Indonesia Raya tersedia</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-video" value="File Lagu SEAMEO Colours tersedia"> File Lagu SEAMEO Colours tersedia</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-video" value="Format file audio sesuai standar"> Format file audio sesuai standar</label>
        <label style="display:flex; gap:.5rem; margin-bottom:.5rem;"><input type="checkbox" name="cr-video" value="Lokasi penyimpanan file sudah benar"> Lokasi penyimpanan file sudah benar</label>

        <div class="form-group" style="margin-top:1rem;">
          <label class="form-label" style="font-weight:700;">Catatan Tambahan (kendala atau hal yang perlu diperbaiki)</label>
          <textarea id="cr-catatan" class="form-textarea" rows="3"></textarea>
        </div>

        <div class="form-group">
          <label class="form-label" style="font-weight:700;">Status Kesiapan</label>
          <select id="cr-status" class="form-select" required>
            <option value="">Pilih Status...</option>
            <option value="Siap digunakan">Siap digunakan</option>
            <option value="Perlu perbaikan">Perlu perbaikan</option>
            <option value="Belum siap">Belum siap</option>
          </select>
        </div>

        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label" style="font-weight:700;">Foto Ruangan (Maks 5 file, maks 100MB)</label>
          <input type="file" id="cr-foto" class="form-input" accept="image/*" multiple>
        </div>
      </form>
    </div>
    <div class="modal-footer" style="margin-top:0;">
      <button class="btn btn-outline" onclick="Modal.close('modal-checklist-ruangan')">Batal</button>
      <button class="btn btn-primary" onclick="submitRoomChecklist()">Siap - Lanjutkan</button>
    </div>
  </div>
</div>

<!-- Modal Export Repair Report (Separated Categories) -->
<div class="modal-overlay" id="modal-export-repair" style="z-index: 99999;">
  <div class="modal" style="max-width: 500px; width: 90%;">
    <div class="modal-header">
      <h3 class="modal-title" style="font-size: 1.15rem; font-weight: 700; color: #1e293b;">Unduh Laporan Perbaikan (PDF)</h3>
      <button class="modal-close" onclick="Modal.close('modal-export-repair')">&times;</button>
    </div>
    <div class="modal-body" style="padding: 1.25rem;">
      <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1rem; line-height: 1.5;">
        Pilih format laporan perbaikan yang ingin diunduh. Sistem dapat memisahkan laporan secara otomatis per kategori kerusakan:
      </p>
      <div style="display: flex; flex-direction: column; gap: 0.65rem;">
        <button class="btn btn-primary" onclick="exportPDF('Repair', 'ALL_SEPARATED'); Modal.close('modal-export-repair');" style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 1rem; width: 100%;">
          <span>📑 <strong>Semua Kategori (Otomatis Terpisah)</strong></span>
          <span style="font-size: 0.75rem; background: rgba(255,255,255,0.25); padding: 0.15rem 0.5rem; border-radius: 4px;">Lengkap</span>
        </button>
        <button class="btn btn-outline" onclick="exportPDF('Repair', 'TIK'); Modal.close('modal-export-repair');" style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 1rem; width: 100%;">
          <span>💻 <strong>Khusus Perbaikan TIK</strong></span>
          <span style="font-size: 0.75rem; color: #64748b;">Komputer, Jaringan, IT</span>
        </button>
        <button class="btn btn-outline" onclick="exportPDF('Repair', 'Bangunan'); Modal.close('modal-export-repair');" style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 1rem; width: 100%;">
          <span>🏢 <strong>Khusus Perbaikan Bangunan</strong></span>
          <span style="font-size: 0.75rem; color: #64748b;">Pintu, Atap, Dinding, Fisik</span>
        </button>
        <button class="btn btn-outline" onclick="exportPDF('Repair', 'Elektronik'); Modal.close('modal-export-repair');" style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 1rem; width: 100%;">
          <span>⚡ <strong>Khusus Perbaikan Elektronik</strong></span>
          <span style="font-size: 0.75rem; color: #64748b;">AC, Proyektor, Elektronik</span>
        </button>
        <button class="btn btn-outline" onclick="exportPDF('Repair', 'Kelistrikan'); Modal.close('modal-export-repair');" style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 1rem; width: 100%;">
          <span>💡 <strong>Khusus Perbaikan Kelistrikan</strong></span>
          <span style="font-size: 0.75rem; color: #64748b;">Lampu, MCB, Saklar, Kabel</span>
        </button>
      </div>
    </div>
    <div class="modal-footer" style="padding: 0.75rem 1.25rem;">
      <button class="btn btn-ghost" onclick="Modal.close('modal-export-repair')">Tutup</button>
    </div>
  </div>
</div>

<!-- Modal Item2 Searchable Picker (Prevents native mobile browser popup overflow) -->
<div class="modal-overlay" id="modal-item2-picker" style="z-index: 99999;">
  <div class="modal" style="max-width: 480px; width: 92%; max-height: 85vh; border-radius: 12px; display: flex; flex-direction: column; overflow: hidden; margin: auto; box-sizing: border-box;">
    <div class="modal-header" style="padding: 0.85rem 1rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; flex-shrink: 0;">
      <h3 class="modal-title" style="font-size: 1rem; font-weight: 700; color: #1e293b; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
        <span>📦 Cari & Pilih Barang</span>
      </h3>
      <button type="button" class="modal-close-btn" onclick="Modal.close('modal-item2-picker')" style="border: none; background: none; font-size: 1.25rem; cursor: pointer; color: #64748b; line-height: 1; padding: 0.25rem;">&times;</button>
    </div>
    <div style="padding: 0.75rem 1rem; border-bottom: 1px solid #f1f5f9; background: #fff; flex-shrink: 0;">
      <div style="position: relative; width: 100%;">
        <input type="text" id="item2-picker-search" class="form-input" placeholder="Ketik nama barang untuk mencari..." oninput="filterItem2PickerList()" style="width: 100%; box-sizing: border-box; padding: 0.55rem 0.75rem 0.55rem 2.2rem; font-size: 0.875rem; border: 1px solid #cbd5e1; border-radius: 6px;" autocomplete="off" />
        <span style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); font-size: 0.95rem; color: #94a3b8; pointer-events: none;">🔍</span>
      </div>
      <div id="item2-picker-count" style="font-size: 0.72rem; color: #64748b; margin-top: 0.35rem; display: flex; justify-content: space-between;">
        <span>Menampilkan barang inventaris</span>
      </div>
    </div>
    <div id="item2-picker-list" style="flex: 1; overflow-y: auto; padding: 0.6rem 0.75rem; max-height: 52vh; -webkit-overflow-scrolling: touch; box-sizing: border-box;">
      <!-- Konten dinamis via renderItem2PickerResults() -->
    </div>
    <div class="modal-footer" style="padding: 0.65rem 1rem; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; flex-shrink: 0;">
      <span style="font-size: 0.72rem; color: #64748b;">Klik pada barang untuk memilih</span>
      <button type="button" class="btn btn-outline btn-sm" onclick="Modal.close('modal-item2-picker')" style="padding: 0.35rem 0.85rem; font-size: 0.8rem;">Batal</button>
    </div>
  </div>
</div>

<?php if (empty($session['whatsapp_number'])): ?>
<script>
document.addEventListener("DOMContentLoaded", function() {
    Swal.fire({
        title: 'Nomor WhatsApp Belum Diisi!',
        text: 'Untuk menerima notifikasi status pengajuan, harap melengkapi nomor WhatsApp Anda di menu Profil.',
        icon: 'info',
        confirmButtonText: 'Lengkapi Sekarang',
        showCancelButton: true,
        cancelButtonText: 'Nanti Saja'
    }).then((result) => {
        if (result.isConfirmed && typeof renderView === 'function') {
            renderView('profile');
            document.querySelectorAll('.sidebar-item').forEach(el => el.classList.remove('active'));
            const pMenu = document.getElementById('menu-profile');
            if (pMenu) pMenu.classList.add('active');
        }
    });
});
</script>
<?php endif; ?>

</body>
</html>
