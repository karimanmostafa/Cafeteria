
<style>
  /* ---- Sticky footer (يخلي الفوتر ثابت تحت الصفحة حتى لو المحتوى قليل) ---- */
  html, body {
    height: 100%;
  }
  body {
    display: flex;
    flex-direction: column;
    min-height: 100vh;
  }
  /* أي حاوية رئيسية للمحتوى بين الـ header والفوتر تاخد المساحة المتبقية */
  body > .container,
  body > main {
    flex: 1 0 auto;
  }
  .custom-footer {
    flex-shrink: 0;
    margin-top: auto;
  }
</style>

<footer class="custom-footer mt-5 py-4">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">

    <div class="d-flex align-items-center gap-2">
      <i class="bi bi-cup-hot-fill" style="font-size: 22px; color:#FBF5DD;"></i>
      <span class="fw-bold" style="color:#FBF5DD;">CAFETERIA</span>
    </div>

    <div class="footer-links d-flex gap-3">
      <a href="#" class="footer-link">Privacy</a>
      <a href="#" class="footer-link">Terms</a>
      <a href="#" class="footer-link">Support</a>
    </div>

    <div class="small" style="color:#FBF5DD; opacity: 0.8;">
      © 2026 Cafeteria. All rights reserved.
    </div>

  </div>
</footer>

<style>
.custom-footer {
  background: #0D530E;
  border-top: 1px solid rgba(48, 109, 41, 0.2);
  border-radius: 20px 20px 0 0;
}

.footer-link {
  color: #FBF5DD;
  font-weight: 600;
  text-decoration: none;
  transition: 0.2s;
}

.footer-link:hover {
  color: #306D29;
}
</style>