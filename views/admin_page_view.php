<?php
if (!isset($config)) {
    $config = require BASE_PATH . 'config.php';
}
$base = $config['base_url'] ?? '/';

// نفس منطق بناء مسار الصورة المستخدم في admin-navbar.php - موحّد
// بدل الهاردكود '/images/' اللي كان يبوظ الصورة على إعدادات سيرفر مختلفة.
function dash_avatar_url($raw, $base)
{
    if (empty($raw)) return '';
    $clean = ltrim(str_replace('\\', '/', $raw), '/');
    return $base . $clean;
}

$adminAvatarSrc = dash_avatar_url($admin_profile_data['Profile_picture'] ?? '', $base);

$statusMeta = [
    'processing'       => ['label' => 'Processing',       'icon' => 'bi-hourglass-split', 'color' => '#B8860B', 'bg' => 'rgba(184,134,11,0.1)'],
    'out_for_delivery' => ['label' => 'Out for Delivery',  'icon' => 'bi-truck',            'color' => '#2563EB', 'bg' => 'rgba(37,99,235,0.1)'],
    'done'             => ['label' => 'Done',              'icon' => 'bi-check-circle-fill','color' => '#0D530E', 'bg' => 'rgba(13,83,14,0.1)'],
    'cancelled'        => ['label' => 'Cancelled',         'icon' => 'bi-x-circle-fill',    'color' => '#DC3545', 'bg' => 'rgba(220,53,69,0.1)'],
];
?>
<style>
  .dash-hero {
    background: linear-gradient(135deg, #0D530E 0%, #14711a 100%);
    border-radius: 20px;
    padding: 36px;
    color: #FBF5DD;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
    box-shadow: 0 10px 30px rgba(13,83,14,0.18);
  }

  .dash-hero h1 {
    font-size: 30px;
    font-weight: 800;
    margin: 0 0 6px;
  }

  .dash-hero p {
    margin: 0;
    opacity: 0.85;
    font-size: 15px;
  }

  .dash-hero-avatar {
    display: flex;
    align-items: center;
    gap: 14px;
    background: rgba(251,245,221,0.12);
    border: 1px solid rgba(251,245,221,0.25);
    padding: 10px 18px 10px 10px;
    border-radius: 40px;
  }

  .dash-hero-avatar img {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #FBF5DD;
  }

  .dash-hero-avatar .name {
    font-weight: 700;
    font-size: 16px;
  }

  .dash-hero-avatar .role {
    font-size: 12px;
    opacity: 0.8;
  }

  .profile-card {
    background: #fff;
    border-radius: 18px;
    padding: 28px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.05);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    flex-wrap: wrap;
  }

  .profile-card-left {
    display: flex;
    align-items: center;
    gap: 24px;
    flex-wrap: wrap;
  }

  .profile-card img {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #0D530E;
  }

  .profile-info-row {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #444;
    font-size: 14.5px;
    margin-top: 6px;
  }

  .profile-info-row i {
    color: #0D530E;
  }

  .admin-badge {
    background: #FFC107;
    color: #664d03;
    font-weight: 700;
    font-size: 12px;
    padding: 4px 12px;
    border-radius: 20px;
  }

  .edit-profile-btn {
    background: #0D530E;
    color: #FBF5DD !important;
    font-weight: 700;
    font-size: 14px;
    border: none;
    border-radius: 12px;
    padding: 10px 22px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
    text-decoration: none !important;
  }

  .edit-profile-btn:hover {
    background: #14711a;
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(13,83,14,0.2);
  }

  .stat-card {
    background: #fff;
    border-radius: 16px;
    padding: 20px 22px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.04);
    height: 100%;
  }

  .stat-icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
  }

  .stat-value {
    font-size: 24px;
    font-weight: 800;
    color: #222;
    line-height: 1.1;
  }

  .stat-label {
    font-size: 13px;
    color: #888;
    font-weight: 600;
  }

  .section-title {
    font-weight: 800;
    color: #0D530E;
    font-size: 20px;
    margin-bottom: 18px;
  }

  .status-pill-card {
    background: #fff;
    border-radius: 14px;
    padding: 16px 18px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.04);
  }

  .status-pill-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
  }

  .recent-orders-card {
    background: #fff;
    border-radius: 18px;
    padding: 24px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.05);
  }

  .recent-orders-card table {
    width: 100%;
    border-collapse: collapse;
  }

  .recent-orders-card thead th {
    text-align: left;
    font-size: 12.5px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #999;
    font-weight: 700;
    padding: 10px 12px;
    border-bottom: 2px solid #f1f1f1;
  }

  .recent-orders-card tbody td {
    padding: 14px 12px;
    font-size: 14px;
    color: #333;
    border-bottom: 1px solid #f4f4f4;
    vertical-align: middle;
  }

  .recent-orders-card tbody tr:hover {
    background: #FBF5DD;
  }

  .order-status-badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    display: inline-block;
  }

  .quick-action-card {
    background: #fff;
    border-radius: 16px;
    padding: 26px 16px;
    text-align: center;
    box-shadow: 0 4px 14px rgba(0,0,0,0.04);
    transition: all 0.2s ease;
    display: block;
    color: #333 !important;
  }

  .quick-action-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 24px rgba(13,83,14,0.15);
    color: #0D530E !important;
  }

  .quick-action-card i {
    font-size: 26px;
    color: #0D530E;
    margin-bottom: 10px;
    display: inline-block;
  }

  .quick-action-card span {
    display: block;
    font-weight: 700;
    font-size: 14px;
  }

  @media (max-width: 767px) {
    .dash-hero { padding: 24px; }
    .dash-hero h1 { font-size: 24px; }
    .profile-card { justify-content: center; text-align: center; }
    .profile-card-left { justify-content: center; }
  }
</style>

<div class="container my-4">

  

  <!-- ===== Admin Profile Detail ===== -->
  <div class="profile-card mb-4">
    <div class="profile-card-left">
      <img src="<?= htmlspecialchars($adminAvatarSrc) ?>" alt="Admin"
           onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 90 90%22><circle cx=%2245%22 cy=%2245%22 r=%2245%22 fill=%22%23EFE6C8%22/><circle cx=%2245%22 cy=%2236%22 r=%2215%22 fill=%22%230D530E%22/><path d=%22M10 80c0-19 15-30 35-30s35 11 35 30%22 fill=%22%230D530E%22/></svg>'">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <h4 class="fw-bold mb-0" style="color:#0D530E;"><?= htmlspecialchars($admin_profile_data['Name'] ?? '') ?></h4>
          <span class="admin-badge">Admin</span>
        </div>
        <div class="profile-info-row"><i class="bi bi-envelope-fill"></i> <?= htmlspecialchars($admin_profile_data['E-mail'] ?? '') ?></div>
        <?php if (!empty($admin_profile_data['Ext'])): ?>
          <div class="profile-info-row"><i class="bi bi-telephone-fill"></i> Ext. <?= htmlspecialchars($admin_profile_data['Ext']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <a href="<?= htmlspecialchars($base) ?>admin-edit-profile" class="edit-profile-btn">
      <i class="bi bi-pencil-square"></i> Edit
    </a>
  </div>

  <!-- ===== Overview Stats ===== -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(255,193,7,0.15); color:#B8860B;"><i class="bi bi-cup-hot-fill"></i></div>
        <div>
          <div class="stat-value"><?= (int) $products_count ?></div>
          <div class="stat-label">Products</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(37,99,235,0.12); color:#2563EB;"><i class="bi bi-people-fill"></i></div>
        <div>
          <div class="stat-value"><?= (int) $users_count ?></div>
          <div class="stat-label">Users</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(220,53,69,0.12); color:#DC3545;"><i class="bi bi-cart-check-fill"></i></div>
        <div>
          <div class="stat-value"><?= (int) $orders_today_count ?></div>
          <div class="stat-label">Orders Today</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(13,83,14,0.12); color:#0D530E;"><i class="bi bi-cash-coin"></i></div>
        <div>
          <div class="stat-value"><?= number_format((float) $total_revenue, 2) ?></div>
          <div class="stat-label">Revenue (EGP)</div>
        </div>
      </div>
    </div>
  </div>

  <!-- ===== Orders Breakdown ===== -->
  <div class="section-title">Orders Breakdown</div>
  <div class="row g-3 mb-4">
    <?php foreach ($statusMeta as $key => $meta): ?>
      <div class="col-6 col-lg-3">
        <div class="status-pill-card">
          <div class="status-pill-icon" style="background:<?= $meta['bg'] ?>; color:<?= $meta['color'] ?>;">
            <i class="bi <?= $meta['icon'] ?>"></i>
          </div>
          <div>
            <div class="stat-value" style="font-size:20px;"><?= (int) ($status_counts[$key] ?? 0) ?></div>
            <div class="stat-label"><?= $meta['label'] ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- ===== Recent Orders ===== -->
  <div class="recent-orders-card mb-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <div class="section-title mb-0">Recent Orders</div>
      <a href="<?= htmlspecialchars($base) ?>admin/checks" class="fw-bold text-decoration-none" style="color:#0D530E;">View all <i class="bi bi-arrow-right"></i></a>
    </div>

    <?php if (empty($recent_orders)): ?>
      <p class="text-muted mb-0">No orders yet.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>User</th>
              <th>Room</th>
              <th>Items</th>
              <th>Total</th>
              <th>Status</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent_orders as $order): ?>
              <?php $meta = $statusMeta[$order['Status']] ?? ['label' => $order['Status'], 'color' => '#666', 'bg' => '#eee']; ?>
              <tr>
                <td>#<?= (int) $order['ID'] ?></td>
                <td><?= htmlspecialchars($order['user_name']) ?></td>
                <td><?= htmlspecialchars($order['Room_number'] ?? 'N/A') ?></td>
                <td><?= (int) $order['items_count'] ?> item<?= ((int) $order['items_count'] === 1) ? '' : 's' ?></td>
                <td class="fw-bold"><?= number_format((float) $order['Total_price'], 2) ?> EGP</td>
                <td>
                  <span class="order-status-badge" style="background:<?= $meta['bg'] ?>; color:<?= $meta['color'] ?>;">
                    <?= htmlspecialchars($meta['label']) ?>
                  </span>
                </td>
                <td class="text-muted"><?= date('M d, Y - h:i A', strtotime($order['created_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- ===== Quick Actions ===== -->
  <div class="section-title">Quick Actions</div>
  <div class="row g-3">
    <div class="col-6 col-lg-3">
      <a href="<?= htmlspecialchars($base) ?>products" class="quick-action-card">
        <i class="bi bi-plus-circle-fill"></i>
        <span>Products</span>
      </a>
    </div>
    <div class="col-6 col-lg-3">
      <a href="<?= htmlspecialchars($base) ?>admin-users" class="quick-action-card">
        <i class="bi bi-people-fill"></i>
        <span>Users</span>
      </a>
    </div>
    <div class="col-6 col-lg-3">
      <a href="<?= htmlspecialchars($base) ?>admin/manual_order" class="quick-action-card">
        <i class="bi bi-cart-plus-fill"></i>
        <span>Manual Order</span>
      </a>
    </div>
    <div class="col-6 col-lg-3">
      <a href="<?= htmlspecialchars($base) ?>admin/checks" class="quick-action-card">
        <i class="bi bi-receipt-cutoff"></i>
        <span>Checks</span>
      </a>
    </div>
  </div>

</div>