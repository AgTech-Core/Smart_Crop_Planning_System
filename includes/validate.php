<?php
/**
 * validate.php
 * Centralized input sanitization and validation helpers.
 * Include this file in login.php and register.php.
 */

/**
 * Sanitize a raw input string.
 * Trims whitespace and strips magic quotes.
 * NOTE: Do NOT apply htmlspecialchars here — that must only be used when
 * outputting data to HTML, not before storing it in the database.
 */
function sanitize_input(string $data): string {
    return stripslashes(trim($data));
}

/**
 * Validate username.
 * Rules: 3–30 characters, letters/numbers/underscores only.
 *
 * @return string|null  Error message, or null if valid.
 */
function validate_username(string $username): ?string {
    if (strlen($username) < 3 || strlen($username) > 30) {
        return "Username must be between 3 and 30 characters.";
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        return "Username may only contain letters, numbers, and underscores.";
    }
    return null;
}

/**
 * Validate email address format.
 *
 * @return string|null  Error message, or null if valid.
 */
function validate_email(string $email): ?string {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Please enter a valid email address.";
    }
    return null;
}

/**
 * Validate password strength.
 * Rules: at least 8 characters, one letter, one number.
 *
 * @return string|null  Error message, or null if valid.
 */
function validate_password(string $password): ?string {
    if (strlen($password) < 8) {
        return "Password must be at least 8 characters long.";
    }
    if (!preg_match('/[A-Za-z]/', $password)) {
        return "Password must contain at least one letter.";
    }
    if (!preg_match('/[0-9]/', $password)) {
        return "Password must contain at least one number.";
    }
    return null;
}

/**
 * Check that two password strings match.
 *
 * @return string|null  Error message, or null if they match.
 */
function validate_passwords_match(string $password, string $confirm): ?string {
    if ($password !== $confirm) {
        return "Passwords do not match.";
    }
    return null;
}

/**
 * Validate login input (username/email field).
 * Just ensures the field is not empty.
 *
 * @return string|null  Error message, or null if valid.
 */
function validate_login_input(string $input): ?string {
    if (empty($input)) {
        return "Username or email is required.";
    }
    return null;
}
