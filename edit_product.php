<?php
if (!isset($_SESSION['user']['id']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ' . $config['base_url'] . 'login');
    exit();
}

$id = $_GET['id'] ?? null;
if (!$id || !is_numeric($id)) {
    header('Location: ' . $config['base_url'] . 'products');
    exit();
}

$product = $db->query("SELECT * FROM products WHERE ID = :id", ['id' => $id])->find();
if (!$product) {
    abort(404);
}

$categories = $db->query("SELECT * FROM categories")->get();
$base = $config['base_url'] ?? '/';
require BASE_PATH . 'partions/header.php';
require BASE_PATH . 'partions/admin-navbar.php';
?>
<div class="container">
    <div class="card p-5 rounded-4 shadow-lg mx-auto border-0" style="max-width: 900px; background-color: #E7E1B1;">
        <h1 class="fw-bold mb-5 text-success">Edit Product</h1>

        <form action="<?= $base ?>update-product-action" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= (int) $product['ID'] ?>">

            <div class="row mb-4">
                <label for="productName" class="col-md-3 col-form-label fs-5 fw-semibold">Product</label>
                <div class="col-md-7">
                    <input type="text" id="productName" name="name" value="<?= htmlspecialchars($product['Name']) ?>" class="form-control form-control-lg border-2 border-success" required>
                </div>
            </div>

            <div class="row mb-4">
                <label for="productPrice" class="col-md-3 col-form-label fs-5 fw-semibold">Price</label>
                <div class="col-md-7">
                    <div class="input-group input-group-lg">
                        <input type="number" id="productPrice" name="price" value="<?= htmlspecialchars($product['Price']) ?>" class="form-control border-2 border-success" min="0.01" step="0.01" required>
                        <span class="input-group-text border-2 border-success fw-bold text-success">EGP</span>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <label for="productCategory" class="col-md-3 col-form-label fs-5 fw-semibold">Category</label>
                <div class="col-md-7">
                    <select id="productCategory" name="category_id" class="form-select form-select-lg border-2 border-success" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['ID'] ?>" <?= $cat['ID'] == $product['Category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['Name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="row mb-5">
                <label for="productImage" class="col-md-3 col-form-label fs-5 fw-semibold">Product Picture</label>
                <div class="col-md-7">
                    <input type="file" id="productImage" name="image" class="form-control form-control-lg border-2 border-success" accept="image/*">
                    <div class="mt-3">
                        <p class="small text-muted mb-1">Current Image:</p>
                        <img src="<?= $base . htmlspecialchars($product['Image']) ?>" alt="Current" class="img-thumbnail" style="max-height: 150px;">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-7 offset-md-3 d-flex gap-3">
                    <button type="submit" class="btn btn-success btn-lg px-5 text-white fw-bold shadow-sm">Update Product</button>
                    <a href="<?= $base ?>products" class="btn btn-secondary btn-lg px-5 text-white fw-bold shadow-sm">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</div>
<?php require BASE_PATH . 'partions/footer.php'; ?>
