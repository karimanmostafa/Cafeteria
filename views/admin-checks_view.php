<?php
/** @var string $dateFrom */
/** @var string $dateTo */
/** @var string $userId */
/** @var int $page */
/** @var int $totalPages */
/** @var array $usersSummary */
/** @var array $userOrders */
/** @var array $allUsersList */
$base = $config['base_url'] ?? '/';
?>
<link rel="stylesheet" href="<?= $base ?>public/css/checks.css">
<style>
  .checks-page-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 26px;
    padding-bottom: 18px;
    border-bottom: 2px solid rgba(13,83,14,0.1);
  }
  .checks-page-header h1 { font-size: 28px; font-weight: 800; margin: 0 0 4px; color: #0D530E; }
  .checks-page-header p { margin: 0; opacity: 0.65; font-size: 14px; color: #333; }

  /* ---- Filter bar ---- */
  .checks-filter-card {
    background: #FBF5DD;
    border-radius: 18px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.05);
    padding: 20px 22px;
    margin-bottom: 22px;
    display: flex;
    align-items: flex-end;
    gap: 16px;
    flex-wrap: wrap;
  }
  .checks-filter-field { display: flex; flex-direction: column; gap: 6px; }
  .checks-filter-field label {
    font-weight: 700;
    font-size: 12.5px;
    color: #0D530E;
    text-transform: uppercase;
    letter-spacing: 0.3px;
  }
  .checks-filter-field input[type="date"],
  .checks-filter-field select {
    border: 1px solid rgba(0,0,0,0.08);
    border-radius: 12px;
    padding: 10px 14px;
    font-size: 14px;
    background: #fff;
    min-width: 180px;
    color: #333;
  }
  .checks-filter-field input[type="date"]:focus,
  .checks-filter-field select:focus {
    outline: none;
    border-color: #0D530E;
    box-shadow: 0 0 0 0.2rem rgba(13,83,14,0.12);
  }
  .checks-filter-btn {
    background: #0D530E;
    color: #FBF5DD;
    font-weight: 700;
    padding: 11px 26px;
    border-radius: 12px;
    border: none;
    cursor: pointer;
    transition: all 0.2s ease;
  }
  .checks-filter-btn:hover {
    background: #0a4010;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(13,83,14,0.25);
  }
.checks-card {
  width: 100%;
  background: #FBF5DD;
  border: 2px solid #0D530E;
  border-radius: 18px;
  overflow: hidden;
  margin-bottom: 24px;
  box-sizing: border-box;
}
.checks-summary-table {
  width: 100%;
  table-layout: fixed;
  border-collapse: collapse;
}
.checks-summary-table thead th:first-child,
.checks-summary-table tbody td:first-child {
  width: 70%;
}
.checks-summary-table thead th:last-child,
.checks-summary-table tbody td:last-child {
  width: 30%;
}
.checks-summary-table thead th {
  background: #E7E1B1;
  color: #0D530E;
  font-size: 12.5px;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  font-weight: 800;
  padding: 14px 20px;
  text-align: left;
  border-bottom: 2px solid #0D530E;
}
.checks-user-row:hover { background: #f0e9c8; }
.checks-user-row td {
  padding: 16px 20px;
  font-size: 15px;
  border-bottom: 1px solid rgba(13,83,14,0.15);
  vertical-align: middle;
  background: #FBF5DD;
}
  .checks-user-name {
    font-weight: 700;
    color: #0D530E;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
  }
  .checks-toggle-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: rgba(13,83,14,0.1);
    color: #0D530E;
    font-size: 13px;
    font-weight: 900;
    transition: transform 0.2s ease;
  }
  a[aria-expanded="true"] .checks-toggle-icon { transform: rotate(45deg); }
  .checks-total-badge {
    font-weight: 800;
    color: #0D530E;
    font-size: 15px;
    background: rgba(13,83,14,0.08);
    padding: 6px 16px;
    border-radius: 20px;
    display: inline-block;
  }

  .checks-empty {
    text-align: center;
    padding: 60px 20px;
    color: #999;
  }

  /* ---- Orders sub-table ---- */
  .checks-orders-wrap {
    background: #FBF5DD;
    padding: 4px 20px 16px;
  }
  .checks-orders-caption {
    font-size: 12.5px;
    font-weight: 700;
    color: #B8860B;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    padding: 12px 0 10px;
  }
  .checks-orders-table {
    width: 100%;
    background: #fff;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
    border-collapse: collapse;
  }
  .checks-orders-table thead th {
    background: #f4f0dc;
    color: #0D530E;
    font-size: 11.5px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    font-weight: 800;
    padding: 10px 16px;
    text-align: left;
  }
  .checks-order-row {
    cursor: pointer;
    transition: background 0.15s ease;
  }
  .checks-order-row:hover { background: #f7f5e9; }
  .checks-order-row td {
    padding: 12px 16px;
    font-size: 13.5px;
    border-bottom: 1px solid #f2f2f2;
  }
  .checks-order-date {
    font-weight: 700;
    color: #0D530E;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .checks-order-arrow {
    font-size: 11px;
    color: #0D530E;
    transition: transform 0.2s ease;
    display: inline-block;
  }
  .checks-order-row[aria-expanded="true"] .checks-order-arrow { transform: rotate(180deg); }
  .checks-order-amount { font-weight: 800; color: #0D530E; }

  /* ---- Order notes ---- */
  .checks-order-notes {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    background: #FFF8E1;
    border-top: 1px dashed #e3ede2;
    padding: 12px 16px;
    font-size: 13px;
    font-weight: 600;
    color: #7A5B00;
    line-height: 1.5;
  }
  .checks-order-notes i { color: #B8860B; margin-top: 2px; flex-shrink: 0; }

  /* ---- Order items ---- */
  .checks-items-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    padding: 18px 16px;
    justify-content: flex-start;
    background: #fff;
    border-top: 1px dashed #e3ede2;
  }
  .checks-item {
    width: 78px;
    text-align: center;
    position: relative;
  }
  .checks-item-price {
    position: absolute;
    top: -8px;
    right: -6px;
    background: #0D530E;
    color: #FBF5DD;
    font-size: 10px;
    font-weight: 800;
    padding: 2px 7px;
    border-radius: 10px;
    z-index: 1;
  }
  .checks-item img {
    width: 100%;
    height: 60px;
    object-fit: cover;
    border-radius: 12px;
    border: 2px solid #eef0e6;
    background: #fff;
  }
  .checks-item-name {
    font-size: 11.5px;
    font-weight: 700;
    color: #0D530E;
    margin-top: 6px;
  }
  .checks-item-qty {
    font-size: 11px;
    font-weight: 700;
    color: #B8860B;
  }
  .checks-no-items { color: #999; font-size: 13px; padding: 10px; }

  /* ---- Pagination ---- */
  .checks-pagination .page-link {
    color: #0D530E;
    background-color: #ffffff;
    border-color: #e3ede2;
    margin: 0 4px;
    border-radius: 10px !important;
    font-weight: 700;
    padding: 8px 14px;
  }
  .checks-pagination .page-link:hover {
    background-color: #FBF5DD;
    color: #0D530E;
    border-color: #0D530E;
  }
  .checks-pagination .page-item.active .page-link {
    background-color: #0D530E;
    border-color: #0D530E;
    color: #FBF5DD;
  }
  .checks-pagination .page-item.disabled .page-link {
    color: #ccc;
    background-color: #f9f9f9;
  }

  @media (max-width: 767px) {
    .checks-filter-card { flex-direction: column; align-items: stretch; }
    .checks-filter-field select,
    .checks-filter-field input[type="date"] { min-width: 0; width: 100%; }
    .checks-filter-btn { width: 100%; }
  }
</style>

<div class="container mt-4">

  <div class="checks-page-header">
   
    <div>
        <h1>Checks Summary</h1>
        <p>View and filter user checks and orders.</p>
     </div>
  </div>

  <form class="checks-filter-card" method="GET" action="<?= $base ?>admin/checks">
    <div class="checks-filter-field">
      <label for="dateFrom">Date from</label>
      <input type="date" name="dateFrom" id="dateFrom" value="<?= htmlspecialchars($dateFrom ?? '') ?>">
    </div>
    <div class="checks-filter-field">
      <label for="DateTo">Date to</label>
      <input type="date" name="dateTo" id="DateTo" value="<?= htmlspecialchars($dateTo ?? '') ?>">
    </div>
    <div class="checks-filter-field">
      <label for="userId">User</label>
      <select name="userId" id="userId">
        <option value="all" <?= ($userId == 'all') ? 'selected' : '' ?>>All Users</option>
        <?php foreach ($allUsersList as $userOpt): ?>
          <option value="<?= $userOpt['ID'] ?>" <?= ($userId == $userOpt['ID']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($userOpt['Name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="checks-filter-btn">
      <i class="bi bi-funnel-fill me-1"></i> Filter
    </button>
  </form>

  <div class="checks-card" id="myAccordion">
    <table class="checks-summary-table">
      <thead>
        <tr>
          <th>User Name</th>
          <th class="text-center">Total Amount</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($usersSummary)): ?>
          <tr>
            <td colspan="2">
              <div class="checks-empty">
                <i class="bi bi-inbox" style="font-size:40px;color:#ddd;display:block;margin-bottom:10px;"></i>
                No checks found
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($usersSummary as $user): ?>
            <tr class="checks-user-row">
              <td>
                <a href="#user-<?= $user['ID'] ?>" data-bs-toggle="collapse" class="checks-user-name">
                  <span class="checks-toggle-icon">+</span>
                  <?= htmlspecialchars($user['Name']) ?>
                </a>
              </td>
              <td class="text-center">
                <span class="checks-total-badge"><?= htmlspecialchars($user['TotalAmount']) ?> EGP</span>
              </td>
            </tr>

            <tr>
              <td colspan="2" class="p-0 border-0">
                <div class="collapse" id="user-<?= $user['ID'] ?>" data-bs-parent="#myAccordion">
                  <div class="checks-orders-wrap">
                    <div class="checks-orders-caption"><?= htmlspecialchars($user['Name']) ?>'s orders</div>
                    <table class="checks-orders-table">
                      <thead>
                        <tr>
                          <th>Order Date</th>
                          <th>Amount</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($userOrders[$user['ID']] as $index => $order): ?>
                          <?php $uniqueTarget = "order-collapse-" . $order['ID'] . "-" . $index; ?>

                          <tr class="checks-order-row" data-bs-toggle="collapse" data-bs-target="#<?= $uniqueTarget ?>">
                            <td>
                              <span class="checks-order-date">
                                <span class="checks-order-arrow">&#9660;</span>
                                <?= htmlspecialchars($order['created_at']) ?>
                              </span>
                            </td>
                            <td class="checks-order-amount"><?= htmlspecialchars($order['Amount']) ?> EGP</td>
                          </tr>

                          <tr>
                            <td colspan="2" class="p-0 border-0">
                              <div class="collapse" id="<?= $uniqueTarget ?>">
                                <?php if (!empty($order['Notes'])): ?>
                                  <div class="checks-order-notes">
                                    <i class="bi bi-sticky-fill"></i>
                                    <span><?= nl2br(htmlspecialchars($order['Notes'])) ?></span>
                                  </div>
                                <?php endif; ?>
                                <div class="checks-items-wrap">
                                  <?php if (empty($order['items'])): ?>
                                    <div class="checks-no-items">No items found</div>
                                  <?php else: ?>
                                    <?php foreach ($order['items'] as $item): ?>
                                      <div class="checks-item">
                                        <span class="checks-item-price"><?= htmlspecialchars($item['Price']) ?> LE</span>
                                        <img src="<?= $base ?><?= htmlspecialchars($item['Image']) ?>" alt="<?= htmlspecialchars($item['Name']) ?>">
                                        <div class="checks-item-name"><?= htmlspecialchars($item['Name']) ?></div>
                                        <div class="checks-item-qty">Qty: <?= htmlspecialchars($item['quantity']) ?></div>
                                      </div>
                                    <?php endforeach; ?>
                                  <?php endif; ?>
                                </div>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 0): ?>
    <nav class="mb-5">
      <ul class="pagination justify-content-center checks-pagination">
        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= $page - 1 ?>&dateFrom=<?= htmlspecialchars($dateFrom ?? '') ?>&dateTo=<?= htmlspecialchars($dateTo ?? '') ?>&userId=<?= htmlspecialchars($userId) ?>" aria-label="Previous">
            <span aria-hidden="true">&laquo;</span>
          </a>
        </li>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?>&dateFrom=<?= htmlspecialchars($dateFrom ?? '') ?>&dateTo=<?= htmlspecialchars($dateTo ?? '') ?>&userId=<?= htmlspecialchars($userId) ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>

        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= $page + 1 ?>&dateFrom=<?= htmlspecialchars($dateFrom ?? '') ?>&dateTo=<?= htmlspecialchars($dateTo ?? '') ?>&userId=<?= htmlspecialchars($userId) ?>" aria-label="Next">
            <span aria-hidden="true">&raquo;</span>
          </a>
        </li>
      </ul>
    </nav>
  <?php endif; ?>

</div>

<script src="<?= $base ?>public/js/bootstrap.js"></script>