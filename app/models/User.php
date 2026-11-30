<?php

require_once __DIR__ . '/../database.php';

class User
{
    private PDO $pdo;

    public function __construct(?PDO $db = null)
    {
        if ($db !== null) {
            $this->pdo = $db;
        } else {
            global $pdo;
            $this->pdo = $pdo;
        }
    }

    // Find a user by ID
    public function findById($userId)
    {
        $sql = "
            SELECT *
            FROM users
            WHERE user_id = :user_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetch();
    }

    // Find a user by email
    public function findByEmail($email)
    {
        $sql = "
            SELECT *
            FROM users
            WHERE LOWER(email) = LOWER(:email)
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['email' => $email]);

        return $stmt->fetch();
    }

    // Get user profile information
    public function getProfile($userId)
    {
        $sql = "
            SELECT
                user_id,
                email,
                backup_email,
                backup_email_verified,
                age,
                sex,
                height,
                weight,
                activity_level,
                goal,
                created_at
            FROM users
            WHERE user_id = :user_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetch();
    }

    // Update user profile information
    public function updateProfile($userId, $data)
    {
        $sql = "
            UPDATE users
            SET
                age = :age,
                sex = :sex,
                height = :height,
                weight = :weight,
                activity_level = :activity_level,
                goal = :goal
            WHERE user_id = :user_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'age' => $data['age'],
            'sex' => $data['sex'],
            'height' => $data['height'],
            'weight' => $data['weight'],
            'activity_level' => $data['activity_level'],
            'goal' => $data['goal'],
            'user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    // Update backup email and reset its verification status
    public function updateBackupEmail($userId, $backupEmail)
    {
        $sql = "
            UPDATE users
            SET
                backup_email = :backup_email,
                backup_email_verified = FALSE
            WHERE user_id = :user_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'backup_email' => $backupEmail ?: null,
            'user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    // Check whether a primary email already exists
    public function emailExists($email)
    {
        $sql = "
            SELECT user_id
            FROM users
            WHERE LOWER(email) = LOWER(:email)
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['email' => $email]);

        return $stmt->fetch() !== false;
    }

    // Check whether a backup email is already in use
    public function backupEmailExists($backupEmail)
    {
        $sql = "
            SELECT user_id
            FROM users
            WHERE LOWER(backup_email) = LOWER(:backup_email)
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['backup_email' => $backupEmail]);

        return $stmt->fetch() !== false;
    }

    // Create a new user
    public function create($email, $backupEmail, $passwordHash)
    {
        $sql = "
            INSERT INTO users (
                email,
                backup_email,
                backup_email_verified,
                password_hash
            )
            VALUES (
                :email,
                :backup_email,
                FALSE,
                :password_hash
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'email' => $email,
            'backup_email' => $backupEmail,
            'password_hash' => $passwordHash
        ]);
    }

    // Update a user's password
    public function updatePassword($userId, $passwordHash)
    {
        $sql = "
            UPDATE users
            SET password_hash = :password_hash
            WHERE user_id = :user_id
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'password_hash' => $passwordHash,
            'user_id' => $userId
        ]);
    }
}
