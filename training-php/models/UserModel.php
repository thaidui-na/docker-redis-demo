<?php

require_once 'BaseModel.php';

class UserModel extends BaseModel {

    /**
     * Find user by id (prepared)
     */
    public function findUserById($id) {
        $sql = 'SELECT * FROM users WHERE id = ? LIMIT 1';
        $stmt = self::$_connection->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $user;
    }

    /**
     * Find user by keyword (search username or email) - prepared
     */
    public function findUser($keyword) {
        $like = '%' . $keyword . '%';
        $sql = 'SELECT * FROM users WHERE user_name LIKE ? OR user_email LIKE ?';
        $stmt = self::$_connection->prepare($sql);
        $stmt->bind_param('ss', $like, $like);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $user;
    }

    /**
     * Authentication user
     * Supports existing MD5 hashes and new password_hash() values.
     * Returns array of users (same shape as before).
     */
    public function auth($userName, $password) {
        // select user by name (or email?) - adjust column if needed
        $sql = 'SELECT * FROM users WHERE name = ? LIMIT 1';
        $stmt = self::$_connection->prepare($sql);
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();
        $stmt->close();

        if (!$user) {
            return [];
        }

        $stored = $user['password'] ?? '';

        // If stored password is bcrypt/argon (starts with $2y$ or $2a$ or $argon), verify with password_verify
        if (strlen($stored) >= 60 && (strpos($stored, '$2y$') === 0 || strpos($stored, '$2a$') === 0 || strpos($stored, '$argon') === 0)) {
            if (password_verify($password, $stored)) {
                return [$user];
            }
        } else {
            // fallback to md5 comparison for legacy accounts
            if ($stored === md5($password)) {
                return [$user];
            }
        }

        return [];
    }

    /**
     * Delete user by id (prepared)
     */
    public function deleteUserById($id) {
        $sql = 'DELETE FROM users WHERE id = ?';
        $stmt = self::$_connection->prepare($sql);
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /**
     * Update user (prepared)
     * $input should contain id, name, password (optional), fullname, email, type etc.
     */
    public function updateUser($input) {
        // Build dynamic set parts but use prepared statements
        $fields = [];
        $types = '';
        $values = [];

        if (isset($input['name'])) {
            $fields[] = 'name = ?';
            $types .= 's';
            $values[] = $input['name'];
        }

        if (isset($input['fullname'])) {
            $fields[] = 'fullname = ?';
            $types .= 's';
            $values[] = $input['fullname'];
        }

        if (isset($input['email'])) {
            $fields[] = 'email = ?';
            $types .= 's';
            $values[] = $input['email'];
        }

        if (isset($input['type'])) {
            $fields[] = 'type = ?';
            $types .= 's';
            $values[] = $input['type'];
        }

        if (!empty($input['password'])) {
            // use password_hash for new password storage
            $hash = password_hash($input['password'], PASSWORD_DEFAULT);
            $fields[] = 'password = ?';
            $types .= 's';
            $values[] = $hash;
        }

        if (empty($fields) || empty($input['id'])) {
            return false;
        }

        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $types .= 'i';
        $values[] = intval($input['id']);

        $stmt = self::$_connection->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /**
     * Insert user (prepared)
     * Use password_hash for new users
     */
    public function insertUser($input) {
        $sql = "INSERT INTO users (name, fullname, email, type, password) VALUES (?, ?, ?, ?, ?)";
        $stmt = self::$_connection->prepare($sql);

        $name = $input['name'] ?? '';
        $fullname = $input['fullname'] ?? '';
        $email = $input['email'] ?? '';
        $type = $input['type'] ?? 'user';
        $password = !empty($input['password']) ? password_hash($input['password'], PASSWORD_DEFAULT) : '';

        $stmt->bind_param('sssss', $name, $fullname, $email, $type, $password);
        $ok = $stmt->execute();
        $lastId = $stmt->insert_id;
        $stmt->close();

        return $ok ? $lastId : false;
    }

    /**
     * Search users (prepared) - safe against SQL injection
     * If no keyword, return all users.
     */
    public function getUsers($params = []) {
        if (!empty($params['keyword'])) {
            $kw = '%' . $params['keyword'] . '%';
            $sql = 'SELECT * FROM users WHERE name LIKE ? OR fullname LIKE ? OR email LIKE ?';
            $stmt = self::$_connection->prepare($sql);
            $stmt->bind_param('sss', $kw, $kw, $kw);
            $stmt->execute();
            $res = $stmt->get_result();
            $users = $res->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        } else {
            $sql = 'SELECT * FROM users';
            $stmt = self::$_connection->prepare($sql);
            $stmt->execute();
            $res = $stmt->get_result();
            $users = $res->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }

        return $users;
    }
}
