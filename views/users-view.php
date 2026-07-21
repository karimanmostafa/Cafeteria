<?php $base = $config['base_url'] ?? '/'; ?>
<style>
  .users-page-wrap { max-width: 1200px; margin: 0 auto; }

  .users-page-header {
    display: flex; align-items: flex-end; justify-content: space-between;
    flex-wrap: wrap; gap: 16px; margin-bottom: 26px; padding-bottom: 18px;
    border-bottom: 2px solid rgba(13,83,14,0.1);
  }
  .users-page-header h1 { font-size: 28px; font-weight: 800; margin: 0 0 4px; color: #0D530E; }
  .users-page-header p { margin: 0; opacity: 0.65; font-size: 14px; color: #333; }

  .add-user-btn {
    background: #0D530E; color: #FBF5DD !important; font-weight: 700;
    padding: 12px 24px; border-radius: 12px; display: inline-flex; align-items: center;
    gap: 8px; border: none; cursor: pointer; transition: all 0.2s ease;
  }
  .add-user-btn:hover { background: #0a4010; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(13,83,14,0.25); }

  .users-toolbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
  .users-search { position: relative; max-width: 320px; width: 100%; }
  .users-search input { width: 100%; padding: 11px 16px 11px 42px; border-radius: 30px; border: 1px solid rgba(0,0,0,0.08); background: #fff; font-size: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.03); }
  .users-search input:focus { outline: none; border-color: #0D530E; box-shadow: 0 0 0 0.2rem rgba(13,83,14,0.12); }
  .users-search i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #999; }
  .users-count-badge { background: rgba(13,83,14,0.1); color: #0D530E; font-weight: 700; font-size: 13px; padding: 8px 16px; border-radius: 20px; }

 .users-card { background: #FBF5DD; border: 2px solid #0D530E; border-radius: 18px; overflow: hidden; padding: 0 !important; }
.users-card thead th { background: #E7E1B1; color: #0D530E; font-size: 12.5px; text-transform: uppercase; letter-spacing: 0.4px; font-weight: 800; padding: 14px 16px; border-bottom: 2px solid #0D530E; }
.users-card tbody td { padding: 14px 16px; font-size: 14.5px; color: #0D530E; border-bottom: 1px solid rgba(13,83,14,0.15); vertical-align: middle; background: #FBF5DD; }
.users-card tbody tr:hover { background: #f0e9c8; }
 
  .users-card tbody tr:hover { background: #f3ecd0; }

  .user-table-img { width: 46px; height: 46px; border-radius: 12px; object-fit: cover; border: 2px solid #eef0e6; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }

  .action-btn { border: none; padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 700; text-decoration: none !important; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s ease; cursor: pointer; }
  .action-btn.btn-edit { background: #0D530E; color: #fff !important; }
  .action-btn.btn-edit:hover { background: #093509; transform: translateY(-1px); }
  .action-btn.btn-delete { background: rgba(220,53,69,0.1); color: #DC3545 !important; }
  .action-btn.btn-delete:hover { background: #DC3545; color: #fff !important; transform: translateY(-1px); }

  .cafe-modal .modal-content { border: none; border-radius: 18px; overflow: hidden; }
  .cafe-modal .modal-header { background: #0D530E; color: #fff; border: none; }
  .cafe-modal .modal-header .btn-close { filter: invert(1); }
  .cafe-modal .modal-body { background: #FBF5DD; padding: 26px; }
  .cafe-modal .form-label { font-weight: 700; color: #0D530E; }
  .cafe-modal .modal-footer { border: none; background: #FBF5DD; }
  .cafe-modal .btn-save { background: #0D530E; color: #fff; font-weight: 700; border: none; padding: 10px 28px; border-radius: 10px; }
  .cafe-modal .btn-save:hover { background: #0a4010; }

  .pagination .page-link { color: #0D530E; border-radius: 10px !important; margin: 0 2px; border: none; }
  .pagination .active-page { background: #0D530E !important; color: #fff !important; font-weight: 700; }

  /* ---- Responsive: نفس الأسلوب المستخدم في Products/Checks -----
     بدل ما الجدول يفضل عريض ويخلي الصفحة كلها (النافبار كمان) تتزوم
     عشان تتلم في الشاشة، بنحول كل صف لكارت عمودي على الموبايل. */
  @media (max-width: 767px) {
    .users-card table thead { display: none; }
    .users-card table,
    .users-card table tbody,
    .users-card table tr,
    .users-card table td { display: block; width: 100%; }
    .users-card table tr {
      padding: 14px 12px;
      border-bottom: 1px solid rgba(13,83,14,0.15);
    }
    .users-card table td {
      border: none;
      padding: 6px 4px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }
    .users-card table td::before {
      content: attr(data-label);
      font-weight: 800;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      color: #0D530E;
      opacity: 0.6;
    }
    .users-card table td.user-name-cell,
    .users-card table td:has(.action-btn) { justify-content: flex-start; }
    .users-card table td:has(.action-btn) {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }
    .users-card table td:has(.action-btn)::before { display: none; }
    .users-page-header { align-items: flex-start; }
  }
</style>

<div class="container mt-4 users-page-wrap">

  <div class="users-page-header">
    <div>
      <h1>All Users</h1>
      <p>Manage cafeteria users here.</p>
    </div>
    <button type="button" class="add-user-btn" data-bs-toggle="modal" data-bs-target="#addUserModal">
      <i class="bi bi-person-plus-fill"></i>
      <span>Add User</span>
    </button>
  </div>

  <div class="users-toolbar justify-content-end">
    <span class="users-count-badge" id="usersCountBadge"><?= count($users ?? []) ?> user<?= count($users ?? []) === 1 ? '' : 's' ?></span>
  </div>

  <div class="card users-card p-0 shadow-sm border-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr class="text-secondary fw-bold">
            <th scope="col" class="py-3">Name</th>
            <th scope="col" class="py-3">Room</th>
            <th scope="col" class="py-3">Image</th>
            <th scope="col" class="py-3">Ext.</th>
            <th scope="col" class="py-3">Action</th>
          </tr>
        </thead>
        <tbody id="users-table-body">
          <?php if (!empty($users)): ?>
            <?php foreach ($users as $user): ?>
              <tr data-name="<?= strtolower(htmlspecialchars($user['Name'] ?? '')) ?>">
                <td data-label="Name" class="user-name-cell fw-bold"><?= htmlspecialchars($user['Name'] ?? '') ?></td>
                <td data-label="Room" class="user-room-cell"><?= htmlspecialchars($user['room_number'] ?? 'N/A') ?></td>
                <td data-label="Image">
                  <img src="<?= $base . htmlspecialchars($user['Profile_picture'] ?? 'images/default_avatar.png') ?>"
                       class="user-table-img" alt="User Image"
                       onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 46 46%22><rect width=%2246%22 height=%2246%22 rx=%2212%22 fill=%22%23EFE6C8%22/><circle cx=%2223%22 cy=%2217%22 r=%227%22 fill=%22%230D530E%22/><path d=%22M8 40c2-9 9-14 15-14s13 5 15 14%22 fill=%22%230D530E%22/></svg>'">
                </td>
                <td data-label="Ext." class="user-ext-cell"><?= htmlspecialchars($user['Ext'] ?? '') ?></td>
                <td data-label="Action">
                  <button class="action-btn btn-edit me-2" data-id="<?= htmlspecialchars($user['ID'] ?? '') ?>"><i class="bi bi-pencil-fill"></i> Edit</button>
                  <button class="action-btn btn-delete" data-id="<?= htmlspecialchars($user['ID'] ?? '') ?>"><i class="bi bi-trash-fill"></i> Delete</button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" class="text-center py-4">No users found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <nav aria-label="Page navigation" class="mt-4">
    <ul class="pagination justify-content-center gap-1" id="pagination-container"></ul>
  </nav>
</div>

<!-- Add User Modal -->
<div class="modal fade cafe-modal" id="addUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Add User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="addUserForm" enctype="multipart/form-data">
        <div class="modal-body">
          <div id="addUserAlert" class="alert alert-danger d-none"></div>
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="Name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required minlength="6">
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="6">
          </div>
          <div class="mb-3">
            <label class="form-label">Ext</label>
            <input type="text" name="extension" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Room No</label>
            <select name="Room_ID" class="form-select" required>
              <option value="" selected disabled>Select Room</option>
              <?php foreach (($rooms ?? []) as $room): ?>
                <option value="<?= htmlspecialchars($room['ID']) ?>"><?= htmlspecialchars($room['Room_number']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label">Profile Picture</label>
            <input type="file" name="profile_picture" class="form-control" accept="image/*">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-save"><i class="bi bi-check-lg"></i> Save User</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade cafe-modal" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="editUserModalLabel"><i class="bi bi-pencil-fill me-2"></i>Edit User Info</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="edit-user-form">
          <div class="mb-3">
            <label for="edit-name" class="form-label">Name</label>
            <input type="text" name="name" class="form-control bg-white" id="edit-name" required>
          </div>
          <div class="mb-3">
            <label for="edit-room" class="form-label">Room</label>
            <input type="text" name="room_id" class="form-control bg-white" id="edit-room" required>
          </div>
          <div class="mb-3">
            <label for="edit-ext" class="form-label">Ext.</label>
            <input type="text" name="ext" class="form-control bg-white" id="edit-ext" required>
          </div>
          <div class="d-flex gap-2 mt-4">
            <button type="button" class="btn w-50 py-2 fw-bold text-secondary border bg-white" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn-save w-50">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Delete User Modal -->
<div class="modal fade cafe-modal" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header" style="background:#DC3545;">
        <h5 class="modal-title fw-bold mx-auto" id="deleteUserModalLabel"><i class="bi bi-exclamation-triangle-fill"></i> Delete User</h5>
      </div>
      <div class="modal-body text-center py-3">
        <p class="mb-0 fw-semibold">Are you sure you want to delete <br><span id="delete-user-name" class="fw-bold"></span>?</p>
      </div>
      <div class="modal-footer d-flex gap-2">
        <button type="button" class="btn flex-grow-1 py-2 fw-bold text-secondary border bg-white" data-bs-dismiss="modal">Cancel</button>
        <button type="button" id="confirm-delete-btn" class="btn flex-grow-1 py-2 fw-bold text-white btn-danger">Delete</button>
      </div>
    </div>
  </div>
</div>

<script src="<?= $base ?>public/js/users.js"></script>
<script>
// لوجيك خاص بـ Modal "Add User" بس - منفصل عن users.js عشان نسيب باقي
// اللوجيك (pagination/edit/delete) زي ما هو من غير أي لمس.
const addUserForm = document.getElementById('addUserForm');
const addUserAlert = document.getElementById('addUserAlert');

addUserForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    addUserAlert.classList.add('d-none');
    const saveBtn = addUserForm.querySelector('[type="submit"]');
    saveBtn.disabled = true;

    try {
        const res = await fetch(<?= json_encode($base) ?> + 'add-user', {
            method: 'POST',
            body: new FormData(addUserForm)
        });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            addUserAlert.textContent = data.message || 'Could not add user.';
            addUserAlert.classList.remove('d-none');
        }
    } catch (err) {
        addUserAlert.textContent = 'Network error. Please try again.';
        addUserAlert.classList.remove('d-none');
    } finally {
        saveBtn.disabled = false;
    }
});
</script>
