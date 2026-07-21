<?php $base = $config['base_url'] ?? '/'; ?>
<link rel="stylesheet" href="<?= $base ?>public/css/manualOrder.css">
<style>
  .orders-page-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 26px;
    padding-bottom: 18px;
    border-bottom: 2px solid rgba(13,83,14,0.1);
  }
  .orders-page-header h1 { font-size: 28px; font-weight: 800; margin: 0 0 4px; color: #0D530E; }
  .orders-page-header p { margin: 0; opacity: 0.65; font-size: 14px; color: #333; }

  .orders-empty {
    background: #FBF5DD;
    border: 2px solid #0D530E;
    border-radius: 18px;
    padding: 60px 20px;
    text-align: center;
    color: #0D530E;
    font-weight: 700;
    font-size: 15px;
  }
  .orders-empty i { font-size: 40px; color: #0D530E; margin-bottom: 10px; display: block; opacity: 0.5; }

  .order-card {
    background: #FBF5DD;
    border: 2px solid #0D530E;
    border-radius: 18px;
    overflow: hidden;
    margin-bottom: 24px;
  }

  .order-card-header {
    display: grid;
    grid-template-columns: repeat(4, 1fr) auto;
    align-items: center;
    background: #E7E1B1;
    border-bottom: 2px solid #0D530E;
  }
  .order-card-header .oc-field {
    padding: 16px 18px;
    text-align: center;
    border-right: 2px solid #0D530E;
  }
  .order-card-header .oc-field:last-of-type { border-right: none; }
  .oc-label {
    display: block;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #0D530E;
    margin-bottom: 4px;
  }
  .oc-value { font-weight: 700; color: #0D530E; font-size: 15px; }

  .oc-deliver-wrap { padding: 12px 18px; display: flex; gap: 10px; }
  .oc-deliver-wrap form { flex: 1; }
  .deliver-btn,
  .cancel-btn {
    font-weight: 700;
    border: none;
    padding: 11px 18px;
    border-radius: 12px;
    width: 100%;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    white-space: nowrap;
  }
  .deliver-btn {
    background: #0D530E;
    color: #FBF5DD;
  }
  .deliver-btn:hover {
    background: #0a4010;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(13,83,14,0.25);
  }
  .cancel-btn {
    background: rgba(220,53,69,0.1);
    color: #DC3545;
  }
  .cancel-btn:hover {
    background: #DC3545;
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(220,53,69,0.25);
  }

  /* ===== شريط الملاحظات (Notes) بتاع الأوردر ===== */
  .order-notes-bar {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    background: #FFF8E1;
    border-bottom: 2px solid #0D530E;
    padding: 12px 20px;
    font-size: 13.5px;
    font-weight: 600;
    color: #7A5B00;
    line-height: 1.5;
  }
  .order-notes-bar i { color: #B8860B; margin-top: 2px; flex-shrink: 0; }

  .order-card-body { padding: 24px 20px; background: #FBF5DD; }
  .order-items-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 22px;
    justify-content: center;
  }
  .order-item { width: 78px; text-align: center; position: relative; }
  .order-item-price {
    position: absolute;
    top: -8px;
    right: -6px;
    background: #fff;
    color: #0D530E;
    font-size: 10px;
    font-weight: 800;
    padding: 2px 7px;
    border-radius: 10px;
    border: 1px solid #0D530E;
    z-index: 1;
  }
  .order-item img {
    width: 100%;
    height: 60px;
    object-fit: cover;
    border-radius: 12px;
    border: 2px solid #0D530E;
    background: #fff;
  }
  .order-item-name {
    font-size: 11.5px;
    font-weight: 700;
    color: #0D530E;
    margin-top: 6px;
  }
  .order-item-qty {
    font-size: 11px;
    font-weight: 700;
    color: #0D530E;
  }
  .order-no-items { color: #999; text-align: center; font-size: 13px; padding: 10px; }

  .order-total {
    text-align: right;
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px dashed #0D530E;
    font-weight: 800;
    color: #0D530E;
    font-size: 16px;
  }

  @media (max-width: 767px) {
    .order-card-header { grid-template-columns: 1fr 1fr; }
    .order-card-header .oc-field:nth-child(2n) { border-right: none; }
    .oc-deliver-wrap { grid-column: 1 / -1; }
  }
</style>
<div class="container mt-4">

  <div class="orders-page-header">
    <div>
      <h1>Orders</h1>
      <p>Pending orders waiting to be delivered.</p>
    </div>
  </div>

  <?php if (empty($pendingOrders)): ?>
    <div class="orders-empty">
      <i class="bi bi-check2-circle"></i>
      No pending orders right now.
    </div>
  <?php else: ?>
    <?php foreach ($pendingOrders as $order): ?>

      <div class="order-card">
        <div class="order-card-header">
          <div class="oc-field">
            <span class="oc-label">Order Date</span>
            <span class="oc-value"><?= htmlspecialchars($order['created_at']) ?></span>
          </div>
          <div class="oc-field">
            <span class="oc-label">Name</span>
            <span class="oc-value"><?= htmlspecialchars($order['Name']) ?></span>
          </div>
          <div class="oc-field">
            <span class="oc-label">Room</span>
            <span class="oc-value"><?= htmlspecialchars($order['Room_number']) ?></span>
          </div>
          <div class="oc-field">
            <span class="oc-label">Ext.</span>
            <span class="oc-value"><?= htmlspecialchars($order['Ext']) ?></span>
          </div>
          <div class="oc-deliver-wrap">
            <form method="POST" action="<?= $base ?>admin/manual_order">
              <input type="hidden" name="action" value="deliver">
              <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['ID']) ?>">
              <button type="submit" class="deliver-btn">
                <i class="bi bi-truck"></i> Deliver
              </button>
            </form>
            <form method="POST" action="<?= $base ?>admin/manual_order" class="js-cancel-order-form">
              <input type="hidden" name="action" value="cancel">
              <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['ID']) ?>">
              <button type="button" class="cancel-btn js-cancel-order-btn">
                <i class="bi bi-x-circle-fill"></i> Cancel
              </button>
            </form>
          </div>
        </div>

        <?php if (!empty($order['Notes'])): ?>
          <div class="order-notes-bar">
            <i class="bi bi-sticky-fill"></i>
            <span><?= nl2br(htmlspecialchars($order['Notes'])) ?></span>
          </div>
        <?php endif; ?>

        <div class="order-card-body">
          <?php if (!empty($order['items'])): ?>
            <div class="order-items-wrap">
              <?php foreach ($order['items'] as $item): ?>
                <div class="order-item">
                  <span class="order-item-price"><?= htmlspecialchars($item['Price']) ?> LE</span>
                  <img src="<?= $base ?><?= htmlspecialchars($item['Image']) ?>" alt="<?= htmlspecialchars($item['Name']) ?>">
                  <div class="order-item-name"><?= htmlspecialchars($item['Name']) ?></div>
                  <div class="order-item-qty">Qty: <?= htmlspecialchars($item['quantity']) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="order-no-items">No items found for this order.</div>
          <?php endif; ?>

          <div class="order-total">
            Total: <?= htmlspecialchars($order['TotalAmount']) ?> EGP
          </div>
        </div>
      </div>

    <?php endforeach; ?>
  <?php endif; ?>

</div>

<!-- Cancel Order Confirmation Modal -->
<div class="modal fade cafe-modal" id="cancelOrderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header" style="background:#DC3545;">
        <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Cancel Order</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <p class="mb-0">Are you sure you want to cancel this order?</p>
      </div>
      <div class="modal-footer d-flex">
        <button type="button" class="btn btn-light flex-grow-1" data-bs-dismiss="modal">Keep Order</button>
        <button type="button" id="confirmCancelOrderBtn" class="btn btn-danger flex-grow-1 fw-bold">Cancel Order</button>
      </div>
    </div>
  </div>
</div>

<style>
  .cafe-modal .modal-content { border: none; border-radius: 18px; overflow: hidden; }
  .cafe-modal .modal-header .btn-close { filter: invert(1); }
  .cafe-modal .modal-body { background: #FBF5DD; padding: 26px; }
  .cafe-modal .modal-footer { border: none; background: #FBF5DD; }
</style>

<script src="<?= $base ?>public/js/bootstrap.js"></script>
<script>
  (function () {
    const cancelModalEl = document.getElementById('cancelOrderModal');
    const cancelModal = new bootstrap.Modal(cancelModalEl);
    const confirmBtn = document.getElementById('confirmCancelOrderBtn');
    let formToSubmit = null;

    document.querySelectorAll('.js-cancel-order-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        formToSubmit = btn.closest('.js-cancel-order-form');
        cancelModal.show();
      });
    });

    confirmBtn.addEventListener('click', () => {
      if (formToSubmit) {
        formToSubmit.submit();
      }
    });
  })();
</script>