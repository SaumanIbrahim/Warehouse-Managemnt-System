<?php
$no_auth = false;
require_once 'includes/header.php';

if (!is_admin()) {
    die('Access denied. Only administrators can access user management.');
}

$error = '';

// Change user role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $new_role = $_POST['role'] ?? 'staff';

    if (!in_array($new_role, ['admin', 'staff'])) {
        die('Invalid role');
    }

    if ($user_id == $_SESSION['user_id']) {
        die('You cannot change your own role.');
    }

    $stmt = $mysqli->prepare("UPDATE users SET role=? WHERE id=?");
    $stmt->bind_param('si', $new_role, $user_id);
    $stmt->execute();
    $stmt->close();

    log_action($_SESSION['user_id'], 'Changed user id '.$user_id.' role to '.$new_role);

    header('Location: users.php');
    exit;
}

// Update username/password/image
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($user_id <= 0) {
        $error = 'Invalid user selected.';
    } elseif ($username === '') {
        $error = 'Username cannot be empty.';
    } else {
        $stmt = $mysqli->prepare("SELECT id, image FROM users WHERE id=? LIMIT 1");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $current = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$current) {
            $error = 'User not found.';
        } else {
            $stmt = $mysqli->prepare("SELECT id FROM users WHERE username=? AND id<>? LIMIT 1");
            $stmt->bind_param('si', $username, $user_id);
            $stmt->execute();
            $exists = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($exists) {
                $error = 'This username is already taken.';
            } else {
                $image = upload_image('image', 'users', $current['image'] ?? '');

                if ($password !== '') {
                    if (strlen($password) < 6) {
                        $error = 'Password must be at least 6 characters.';
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $mysqli->prepare("UPDATE users SET username=?, password=?, image=? WHERE id=?");
                        $stmt->bind_param('sssi', $username, $hash, $image, $user_id);
                        $stmt->execute();
                        $stmt->close();

                        log_action($_SESSION['user_id'], 'Updated username/password/image for user id '.$user_id);

                        if ($user_id == $_SESSION['user_id']) {
                            $_SESSION['username'] = $username;
                        }

                        header('Location: users.php');
                        exit;
                    }
                } else {
                    $stmt = $mysqli->prepare("UPDATE users SET username=?, image=? WHERE id=?");
                    $stmt->bind_param('ssi', $username, $image, $user_id);
                    $stmt->execute();
                    $stmt->close();

                    log_action($_SESSION['user_id'], 'Updated username/image for user id '.$user_id);

                    if ($user_id == $_SESSION['user_id']) {
                        $_SESSION['username'] = $username;
                    }

                    header('Location: users.php');
                    exit;
                }
            }
        }
    }
}

// Delete user account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($user_id == $_SESSION['user_id']) {
        die('You cannot delete your own account.');
    }

    $stmt = $mysqli->prepare("SELECT image FROM users WHERE id=?");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $img = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $mysqli->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $stmt->close();

    if(!empty($img['image']) && file_exists(__DIR__.'/uploads/users/'.$img['image'])){
        @unlink(__DIR__.'/uploads/users/'.$img['image']);
    }

    log_action($_SESSION['user_id'], 'Deleted user account id '.$user_id);

    header('Location: users.php');
    exit;
}

$res = $mysqli->query("
    SELECT id, username, role, image, created_at
    FROM users
    ORDER BY id DESC
");
$users = $res->fetch_all(MYSQLI_ASSOC);
?>

<h2>Users Management</h2>

<?php if ($error): ?>
  <div class="card" style="margin-top:12px;background:#fee2e2;color:#991b1b"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="card" style="margin-top:12px">
    <table class="table">
        <thead>
            <tr>
                <th>Avatar</th>
                <th>ID</th>
                <th>Username</th>
                <th>Role</th>
                <th>Created Date</th>
                <th>Login Details</th>
                <th>Change Role</th>
                <th>Delete Account</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($users): ?>
                <?php foreach($users as $u): ?>
                <tr>
                    <td><img class="image-thumb avatar-thumb" src="<?php echo e(image_or_placeholder('users', $u['image'] ?? '', 'user')); ?>" alt="User"></td>
                    <td><?php echo e($u['id']); ?></td>
                    <td><strong><?php echo e($u['username']); ?></strong></td>
                    <td><strong><?php echo e(ucfirst($u['role'])); ?></strong></td>
                    <td><?php echo e($u['created_at']); ?></td>

                    <td>
                        <button 
                            type="button" 
                            class="edit-login-btn"
                            data-user-id="<?php echo e($u['id']); ?>"
                            data-username="<?php echo e($u['username']); ?>"
                            data-image="<?php echo e(image_or_placeholder('users', $u['image'] ?? '', 'user')); ?>"
                        >
                            Edit Login
                        </button>
                    </td>

                    <td>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                            <form method="post" class="form-row" style="gap:8px">
                                <input type="hidden" name="user_id" value="<?php echo e($u['id']); ?>">
                                <select name="role">
                                    <option value="staff" <?php if($u['role'] === 'staff') echo 'selected'; ?>>Staff</option>
                                    <option value="admin" <?php if($u['role'] === 'admin') echo 'selected'; ?>>Admin</option>
                                </select>
                                <button 
                                    type="submit" 
                                    name="change_role"
                                    data-confirm="This user will receive the selected access level. Admins can manage users, products, suppliers, and system records."
                                    data-confirm-title="Change User Role?"
                                    data-confirm-ok="Update Role"
                                    data-confirm-type="warning"
                                >
                                    Update
                                </button>
                            </form>
                        <?php else: ?>
                            <span style="color:var(--muted)">Current user</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                            <form method="post">
                                <input type="hidden" name="user_id" value="<?php echo e($u['id']); ?>">
                                <button 
                                    type="submit" 
                                    name="delete_user" 
                                    class="danger"
                                    data-confirm="This account will be permanently deleted. This action cannot be undone."
                                    data-confirm-title="Delete User Account?"
                                    data-confirm-ok="Delete Account"
                                    data-confirm-type="danger"
                                >
                                    Delete
                                </button>
                            </form>
                        <?php else: ?>
                            <span style="color:var(--muted)">Not allowed</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="8" style="text-align:center">No users found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="user-edit-modal-overlay" id="userEditModal">
    <div class="user-edit-modal">
        <div class="user-edit-modal-header">
            <div>
                <h3>Edit Login Details</h3>
                <p>Update username, password, or avatar for this user.</p>
            </div>
</div>

        <form method="post" enctype="multipart/form-data" class="user-edit-modal-form">
            <input type="hidden" name="user_id" id="modalUserId">

            <div style="text-align:center">
              <img id="modalUserImage" class="image-preview-large avatar-preview" src="" alt="User">
            </div>

            <label>Username</label>
            <input type="text" name="username" id="modalUsername" required>

            <label>New Password</label>
            <input type="password" name="password" placeholder="Leave blank to keep current password">

            <label>Avatar</label>
            <input type="file" name="image" accept="image/*">

            <div class="modal-help">
                Password will only change if you type a new one. Minimum 6 characters.
            </div>

            <div class="user-edit-modal-actions">
                <button type="button" class="secondary-btn" id="cancelUserModal">Cancel</button>
                <button 
                    type="submit" 
                    name="update_user"
                    data-confirm="This will update the selected user's login details. Password will only change if you entered a new one."
                    data-confirm-title="Update User Login?"
                    data-confirm-ok="Update User"
                    data-confirm-type="warning"
                >
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    const modal = document.getElementById('userEditModal');
    const cancelBtn = document.getElementById('cancelUserModal');
    const userIdInput = document.getElementById('modalUserId');
    const usernameInput = document.getElementById('modalUsername');
    const imagePreview = document.getElementById('modalUserImage');

    function openModal(userId, username, image){
        userIdInput.value = userId;
        usernameInput.value = username;
        imagePreview.src = image;
        modal.classList.add('open');
        setTimeout(() => usernameInput.focus(), 100);
    }

    function closeModal(){
        modal.classList.remove('open');
        userIdInput.value = '';
        usernameInput.value = '';
        imagePreview.src = '';
    }

    document.querySelectorAll('.edit-login-btn').forEach(btn => {
        btn.addEventListener('click', function(){
            openModal(this.dataset.userId, this.dataset.username, this.dataset.image);
        });
    });

    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function(e){
        if(e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function(e){
        if(e.key === 'Escape' && modal.classList.contains('open')) closeModal();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
