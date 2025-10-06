<?php
// Start the session
session_start();

// Helpers / models
require_once __DIR__ . '/models/Csrf.php';
require_once __DIR__ . '/models/UserModel.php';

$userModel = new UserModel();

// Lấy param tìm kiếm an toàn (chỉ trim, actual query phải dùng prepared statement trong UserModel)
$params = [];
if (!empty($_GET['keyword'])) {
    $params['keyword'] = trim($_GET['keyword']);
}

// Lấy danh sách (UserModel phải dùng prepared statement để tránh SQL injection)
$users = $userModel->getUsers($params);
?>
<!DOCTYPE html>
<html>
<head>
    <title>List users</title>
    <?php include 'views/meta.php' ?>
</head>
<body>
    <?php include 'views/header.php'?>
    <div class="container">
        <?php if (!empty($users)) { ?>
            <div class="alert alert-warning" role="alert">
                List of users!
            </div>

            <table class="table table-striped">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Username</th>
                        <th scope="col">Fullname</th>
                        <th scope="col">Type</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user) { ?>
                        <tr>
                            <th scope="row"><?php echo htmlspecialchars($user['id'], ENT_QUOTES, 'UTF-8'); ?></th>
                            <td><?php echo htmlspecialchars($user['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($user['fullname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($user['type'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <!-- Update / View as links (id in URL should be safe-encoded) -->
                                <a href="form_user.php?id=<?php echo urlencode($user['id']); ?>">
                                    <i class="fa fa-pencil-square-o" aria-hidden="true" title="Update"></i>
                                </a>
                                &nbsp;
                                <a href="view_user.php?id=<?php echo urlencode($user['id']); ?>">
                                    <i class="fa fa-eye" aria-hidden="true" title="View"></i>
                                </a>
                                &nbsp;

                                <!-- Delete: use POST form with CSRF token -->
                                <form method="post" action="delete_user.php" style="display:inline" onsubmit="return confirm('Xác nhận xóa người dùng này?');">
                                    <?php echo Csrf::inputField(); ?>
                                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($user['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <button type="submit" style="border:none; background:none; padding:0; cursor:pointer;" title="Delete">
                                        <i class="fa fa-eraser" aria-hidden="true"></i>
                                    </button>
                                </form>

                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } else { ?>
            <div class="alert alert-dark" role="alert">
                No users found.
            </div>
        <?php } ?>
    </div>
</body>
</html>
