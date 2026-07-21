<?php
if (!isset($_SESSION['user']['id']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ' . $config['base_url'] . 'login');
    exit();
}

// LEFT JOIN مع categories عشان نعرض اسم الفئة كـ badge.
$products = $db->query(
    "SELECT p.*, c.Name AS category_name
     FROM products p
     LEFT JOIN categories c ON p.Category_id = c.ID
     ORDER BY p.ID DESC"
)->get();

$categories = $db->query("SELECT * FROM categories ORDER BY Name ASC")->get();
$base = $config['base_url'] ?? '/';

require BASE_PATH . 'partions/header.php';
require BASE_PATH . 'partions/admin-navbar.php';
?>
<style>
  .products-page-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 26px;
    padding-bottom: 18px;
    border-bottom: 2px solid rgba(13,83,14,0.1);
  }
  .products-page-header h1 { font-size: 28px; font-weight: 800; margin: 0 0 4px; color: #0D530E; }
  .products-page-header p { margin: 0; opacity: 0.65; font-size: 14px; color: #333; }
  .add-product-btn {
    background: #0D530E; color: #FBF5DD !important; font-weight: 700;
    padding: 12px 24px; border-radius: 12px; display: inline-flex; align-items: center;
    gap: 8px; border: none; cursor: pointer; transition: all 0.2s ease;
  }
  .add-product-btn:hover { background: #0a4010; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(13,83,14,0.25); }
  .products-toolbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
  .products-search { position: relative; max-width: 320px; width: 100%; }
  .products-search input { width: 100%; padding: 11px 16px 11px 42px; border-radius: 30px; border: 1px solid rgba(0,0,0,0.08); background: #fff; font-size: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.03); }
  .products-search input:focus { outline: none; border-color: #0D530E; box-shadow: 0 0 0 0.2rem rgba(13,83,14,0.12); }
  .products-search i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #999; }
  .products-count-badge { background: rgba(13,83,14,0.1); color: #0D530E; font-weight: 700; font-size: 13px; padding: 8px 16px; border-radius: 20px; }
  .products-card { width: 100%; background: #FBF5DD; border: 2px solid #0D530E; border-radius: 18px; overflow: hidden; box-sizing: border-box; }
  .products-table thead th { width: 100%; background: #E7E1B1; color: #0D530E; font-size: 12.5px; text-transform: uppercase; letter-spacing: 0.4px; font-weight: 800; padding: 14px 16px; text-align: left; border-bottom: 2px solid #0D530E; }
  .products-table tbody td { width: 100%; padding: 14px 16px; font-size: 14.5px; color: #0D530E; border-bottom: 1px solid rgba(13,83,14,0.15); vertical-align: middle; background: #FBF5DD; }
  .products-table tbody tr:hover {  width: 100%;background: #f3ecd0; }
  .products-table tbody tr.row-hidden {  width: 100%;display: none; }
  
  /* تحديث عرض خلية الأزرار */
  .products-table td.actions-cell { min-width: 200px; padding-right: 20px !important; }
  .action-container { display: flex; justify-content: flex-end; gap: 12px; }
  
  /* تحديث شكل الأزرار */
  .action-btn { 
    border: none; padding: 10px 20px; border-radius: 10px; font-size: 14px; font-weight: 700; 
    text-decoration: none !important; display: inline-flex; align-items: center; gap: 8px; 
    transition: all 0.15s ease; cursor: pointer; 
  }
  .action-btn.edit-btn { background: #0D530E; color: #fff !important; }
  .action-btn.edit-btn:hover { background: #0a4010; transform: translateY(-1px); }
  .action-btn.delete-btn { background: rgba(220,53,69,0.1); color: #DC3545 !important; }
  .action-btn.delete-btn:hover { background: #DC3545; color: #fff !important; transform: translateY(-1px); }

  .product-thumb { width: 54px; height: 54px; border-radius: 14px; object-fit: cover; border: 2px solid #eef0e6; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
  .product-name-cell { display: flex; align-items: center; gap: 14px; }
  .product-name-text { font-weight: 700; color: #222; }
  .category-badge { display: inline-block; margin-top: 3px; font-size: 11.5px; font-weight: 700; color: #B8860B; background: rgba(184,134,11,0.1); padding: 2px 10px; border-radius: 12px; }
  .price-badge { font-weight: 800; color: #0D530E; font-size: 15px; }
  .empty-products { text-align: center; padding: 60px 20px; color: #999; }
  .empty-products i { font-size: 40px; color: #ddd; margin-bottom: 10px; display: block; }
  .product-modal .modal-content { border: none; border-radius: 18px; overflow: hidden; }
  .product-modal .modal-header { background: #0D530E; color: #fff; border: none; }
  .product-modal .modal-header .btn-close { filter: invert(1); }
  .product-modal .modal-body { background: #FBF5DD; padding: 26px; }
  .product-modal .form-label { font-weight: 700; color: #0D530E; }
  .product-modal .modal-footer { border: none; background: #FBF5DD; }
  .product-modal .btn-save { background: #0D530E; color: #fff; font-weight: 700; border: none; padding: 10px 28px; border-radius: 10px; }
  .product-modal .btn-save:hover { background: #0a4010; }
  .product-modal .current-image-preview { width: 90px; height: 90px; object-fit: cover; border-radius: 12px; border: 2px solid #e3ede2; margin-top: 8px; }

  @media (max-width: 767px) {
    .products-table thead { display: none; }
    .products-table, .products-table tbody, .products-table tr, .products-table td { display: block; width: 100%; }
    .products-table tr { padding: 14px 4px; border-bottom: 1px solid #eee; }
    .products-table td { border: none; padding: 6px 12px; }
    .products-table td.actions-cell { text-align: left; }
    .action-container { justify-content: flex-start; }
  }
</style>

<div class="container mt-4">

  <div class="products-page-header">
    <div>
      <h1>All Products</h1>
      <p>Manage your cafeteria's products here.</p>
    </div>
    <button type="button" class="add-product-btn" data-bs-toggle="modal" data-bs-target="#addProductModal">
      <i class="bi bi-plus-circle-fill"></i> Add Product
    </button>
  </div>

  <div class="products-toolbar">
    <div class="products-search">
      <i class="bi bi-search"></i>
      <input type="text" id="productSearchInput" placeholder="Search products...">
    </div>
    <span class="products-count-badge" id="productsCountBadge"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?></span>
  </div>

  <div class="products-card">
    <div class="table-responsive">
      <table class="products-table" id="productsTable">
        <thead>
          <tr>
            <th>Product</th>
            <th>Price</th>
            <th>Category</th>
            <th class="text-end pe-4">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($products)): ?>
            <tr id="emptyProductsRow"><td colspan="4">
              <div class="empty-products">
                <i class="bi bi-inbox"></i>
                No products yet — start by adding your first item.
              </div>
            </td></tr>
          <?php endif; ?>
          <?php foreach ($products as $product): ?>
            <?php
              $safeName = htmlspecialchars($product['Name']);
              $imgSrc   = $base . ltrim(htmlspecialchars($product['Image']), '/');
            ?>
            <tr id="product-row-<?= $product['ID'] ?>"
                data-name="<?= strtolower($safeName) ?>"
                data-id="<?= $product['ID'] ?>"
                data-price="<?= htmlspecialchars($product['Price']) ?>"
                data-category-id="<?= htmlspecialchars($product['Category_id']) ?>"
                data-image="<?= $imgSrc ?>">
              <td>
                <div class="product-name-cell">
                  <img src="<?= $imgSrc ?>" class="product-thumb" alt="<?= $safeName ?>"
                       onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 54 54%22><rect width=%2254%22 height=%2254%22 rx=%2214%22 fill=%22%23EFE6C8%22/><g transform=%22translate(12,13)%22 fill=%22none%22 stroke=%22%230D530E%22 stroke-width=%222.4%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22><path d=%22M2 10h20v8a10 10 0 0 1-10 10 10 10 0 0 1-10-10Z%22/><path d=%2224 12h4a4 4 0 0 1 0 8h-4%22/></g></svg>'">
                  <div>
                    <div class="product-name-text js-product-name"><?= $safeName ?></div>
                  </div>
                </div>
              </td>
              <td><span class="price-badge">EGP<?= number_format((float) $product['Price'], 2) ?></span></td>
              <td>
                <?php if (!empty($product['category_name'])): ?>
                  <span class="category-badge"><?= htmlspecialchars($product['category_name']) ?></span>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              <td class="actions-cell">
  <div class="action-container">
    <button type="button" class="action-btn edit-btn btn-edit-product">
      <i class="bi bi-pencil-fill"></i> Edit
    </button>
    <button type="button" class="action-btn delete-btn btn-delete-product">
      <i class="bi bi-trash-fill"></i> Delete
    </button>
  </div>
</td>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade product-modal" id="addProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle-fill me-2"></i>Add Product</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="addProductForm" enctype="multipart/form-data">
        <div class="modal-body">
          <div id="addProductAlert" class="alert alert-danger d-none"></div>
          <div class="mb-3">
            <label class="form-label">Product Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Price (EGP)</label>
            <input type="number" name="price" class="form-control" min="0.01" step="0.01" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select" required>
              <option value="" selected disabled>Select category</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['ID'] ?>"><?= htmlspecialchars($cat['Name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label">Product Picture</label>
            <input type="file" name="image" class="form-control" accept="image/*">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-save"><i class="bi bi-check-lg"></i> Save Product</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade product-modal" id="editProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="bi bi-pencil-fill me-2"></i>Edit Product</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="editProductForm" enctype="multipart/form-data">
        <input type="hidden" name="id" id="editProductId">
        <div class="modal-body">
          <div id="editProductAlert" class="alert alert-danger d-none"></div>
          <div class="mb-3">
            <label class="form-label">Product Name</label>
            <input type="text" name="name" id="editProductName" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Price (EGP)</label>
            <input type="number" name="price" id="editProductPrice" class="form-control" min="0.01" step="0.01" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Category</label>
            <select name="category_id" id="editProductCategory" class="form-select" required>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['ID'] ?>"><?= htmlspecialchars($cat['Name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label">Replace Picture (optional)</label>
            <input type="file" name="image" class="form-control" accept="image/*">
            <p class="small text-muted mb-1 mt-2">Current image:</p>
            <img id="editProductCurrentImage" src="" alt="Current" class="current-image-preview">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-save"><i class="bi bi-check-lg"></i> Update Product</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade product-modal" id="deleteProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header" style="background:#DC3545;">
        <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Delete Product</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <p class="mb-0">Are you sure you want to delete<br><strong id="deleteProductName"></strong>?</p>
        <div id="deleteProductAlert" class="alert alert-danger d-none mt-3"></div>
      </div>
      <div class="modal-footer d-flex">
        <button type="button" class="btn btn-light flex-grow-1" data-bs-dismiss="modal">Cancel</button>
        <button type="button" id="confirmDeleteProductBtn" class="btn btn-danger flex-grow-1 fw-bold">Delete</button>
      </div>
    </div>
  </div>
</div>

<script>
const base = <?= json_encode($base) ?>;

function showAlert(el, message) {
    el.textContent = message;
    el.classList.remove('d-none');
}
function hideAlert(el) {
    el.classList.add('d-none');
}
function updateEmptyState() {
    const rows = document.querySelectorAll('#productsTable tbody tr[data-id]');
    const countBadge = document.getElementById('productsCountBadge');
    countBadge.textContent = rows.length + ' product' + (rows.length === 1 ? '' : 's');
    let emptyRow = document.getElementById('emptyProductsRow');
    if (rows.length === 0 && !emptyRow) {
        const tbody = document.querySelector('#productsTable tbody');
        tbody.insertAdjacentHTML('beforeend', `<tr id="emptyProductsRow"><td colspan="4"><div class="empty-products"><i class="bi bi-inbox"></i>No products yet — start by adding your first item.</div></td></tr>`);
    } else if (rows.length > 0 && emptyRow) {
        emptyRow.remove();
    }
}

// ---------- Add Product ----------
const addForm = document.getElementById('addProductForm');
const addAlert = document.getElementById('addProductAlert');
addForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    hideAlert(addAlert);
    try {
        const res = await fetch(base + 'add-product-action', { method: 'POST', body: new FormData(addForm) });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            showAlert(addAlert, data.message || 'Could not add product.');
        }
    } catch (err) {
        showAlert(addAlert, 'Network error. Please try again.');
    }
});

// ---------- Edit Product ----------
const editForm = document.getElementById('editProductForm');
const editAlert = document.getElementById('editProductAlert');
const editModalEl = document.getElementById('editProductModal');
const editModal = new bootstrap.Modal(editModalEl);

document.querySelectorAll('.btn-edit-product').forEach(btn => {
    btn.addEventListener('click', () => {
        const row = btn.closest('tr');
        hideAlert(editAlert);
        document.getElementById('editProductId').value = row.dataset.id;
        document.getElementById('editProductName').value = row.querySelector('.js-product-name').textContent.trim();
        document.getElementById('editProductPrice').value = row.dataset.price;
        document.getElementById('editProductCategory').value = row.dataset.categoryId || '';
        document.getElementById('editProductCurrentImage').src = row.dataset.image;
        editModal.show();
    });
});

editForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    hideAlert(editAlert);
    try {
        const res = await fetch(base + 'update-product-action', { method: 'POST', body: new FormData(editForm) });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            showAlert(editAlert, data.message || 'Could not update product.');
        }
    } catch (err) {
        showAlert(editAlert, 'Network error. Please try again.');
    }
});

// ---------- Delete Product ----------
const deleteModalEl = document.getElementById('deleteProductModal');
const deleteModal = new bootstrap.Modal(deleteModalEl);
const deleteAlert = document.getElementById('deleteProductAlert');
let productIdToDelete = null;

document.querySelectorAll('.btn-delete-product').forEach(btn => {
    btn.addEventListener('click', () => {
        const row = btn.closest('tr');
        productIdToDelete = row.dataset.id;
        hideAlert(deleteAlert);
        document.getElementById('deleteProductName').textContent = row.querySelector('.js-product-name').textContent.trim();
        deleteModal.show();
    });
});

document.getElementById('confirmDeleteProductBtn').addEventListener('click', async () => {
    if (!productIdToDelete) return;
    hideAlert(deleteAlert);
    try {
        const res = await fetch(base + 'delete-product', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: productIdToDelete })
        });
        const data = await res.json();
        if (data.success) {
            document.getElementById('product-row-' + productIdToDelete)?.remove();
            updateEmptyState();
            deleteModal.hide();
        } else {
            showAlert(deleteAlert, data.message || 'Could not delete product.');
        }
    } catch (err) {
        showAlert(deleteAlert, 'Network error. Please try again.');
    }
});

// ---------- Search ----------
const productSearchInput = document.getElementById('productSearchInput');
if (productSearchInput) {
    productSearchInput.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('#productsTable tbody tr[data-name]').forEach(row => {
            row.classList.toggle('row-hidden', q && !row.dataset.name.includes(q));
        });
    });
}
</script>
<?php require BASE_PATH . 'partions/footer.php'; ?>