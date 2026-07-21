<?php
if (!isset($_SESSION['user']['id']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ' . $config['base_url'] . 'login');
    exit();
}
$categories = $db->query("SELECT * FROM categories")->get();
$base = $config['base_url'] ?? '/';
require BASE_PATH . 'partions/header.php';
require BASE_PATH . 'partions/admin-navbar.php';
?>
<div class="container">
    <div class="card p-5 rounded-4 shadow-lg mx-auto border-0" style="max-width: 900px; background-color: #E7E1B1;">
        <h1 class="fw-bold mb-5 text-success">Add Product</h1>

        <?php if (!empty($_GET['error'])): ?>
            <div class="alert alert-danger">Something went wrong while saving the product. Please try again.</div>
        <?php endif; ?>

        <!-- كان فيه هنا مشكلة كبيرة: الفورم كان بيعمل submit حقيقي للسيرفر
             (add-product-controller.php) لكن الـ JS كان بيعمل preventDefault
             ويخزن المنتج في localStorage بس ويعمل redirect لصفحة مش موجودة.
             يعني المنتج مكانش بيتحفظ في الداتابيز خالص. -->
        <form action="<?= $base ?>add-product-action" method="POST" id="addProductForm" class="needs-validation" enctype="multipart/form-data" novalidate>
            <!-- Product name -->
            <div class="row mb-4">
                <label for="productName" class="col-md-3 col-form-label fs-5 fw-semibold">Product</label>
                <div class="col-md-7">
                    <input type="text" id="productName" name="name" class="form-control form-control-lg border-2 border-success" placeholder="Enter product name" required>
                    <div class="invalid-feedback">Please provide a product name.</div>
                </div>
            </div>

            <!-- Price -->
            <div class="row mb-4">
                <label for="productPrice" class="col-md-3 col-form-label fs-5 fw-semibold">Price</label>
                <div class="col-md-7">
                    <div class="input-group input-group-lg">
                        <input type="number" id="productPrice" name="price" class="form-control border-2 border-success" placeholder="0.00" min="0.01" step="0.01" required>
                        <span class="input-group-text border-2 border-success fw-bold text-success">EGP</span>
                        <div class="invalid-feedback">Please enter a valid price.</div>
                    </div>
                </div>
            </div>

            <!-- Category -->
            <div class="row mb-4">
                <label for="productCategory" class="col-md-3 col-form-label fs-5 fw-semibold">Category</label>
                <div class="col-md-7">
                    <select id="productCategory" name="category_id" class="form-select form-select-lg border-2 border-success" required>
                        <option value="" selected disabled>Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['ID'] ?>"><?= htmlspecialchars($category['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Please select a category.</div>
                </div>
            </div>

            <!-- Product Picture -->
            <div class="row mb-5">
                <label for="productImage" class="col-md-3 col-form-label fs-5 fw-semibold">Product Picture</label>
                <div class="col-md-7">
                    <input type="file" id="productImage" name="image" class="form-control form-control-lg border-2 border-success" accept="image/*" required>
                    <div class="invalid-feedback">Please upload a product image.</div>
                    <div id="imagePreview" class="mt-3 d-none">
                        <img src="" alt="Preview" class="img-thumbnail" style="max-height: 150px;">
                    </div>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="row">
                <div class="col-md-7 offset-md-3 d-flex gap-3">
                    <button type="submit" class="btn btn-success btn-lg px-5 text-white fw-bold shadow-sm">Save</button>
                    <button type="reset" class="btn btn-secondary btn-lg px-5 text-white fw-bold shadow-sm">Reset</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('productImage').addEventListener('change', function (e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function (event) {
            const preview = document.getElementById('imagePreview');
            preview.querySelector('img').src = event.target.result;
            preview.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }
});

// الفورم دلوقتي بيعمل submit حقيقي للسيرفر - مفيش أي preventDefault
// أو localStorage. الـ HTML5 validation (novalidate + checkValidity) بس
// هو اللي بيمنع الـ submit لو الفورم ناقص.
document.getElementById('addProductForm').addEventListener('submit', function (event) {
    if (!this.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
        this.classList.add('was-validated');
    }
});
</script>
<?php require BASE_PATH . 'partions/footer.php'; ?>
