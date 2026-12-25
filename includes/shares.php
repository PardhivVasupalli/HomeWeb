<?php

function sharesFilePath() {
    return appDataPath('shares.json');
}

function loadShares() {
    $path = sharesFilePath();
    if (!is_file($path)) {
        return [];
    }
    $shares = json_decode((string)file_get_contents($path), true);
    return is_array($shares) ? $shares : [];
}

function saveShares($shares) {
    return file_put_contents(sharesFilePath(), json_encode(array_values($shares), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
}

function activeShare($token) {
    $token = preg_replace('/[^a-f0-9]/', '', strtolower((string)$token));
    foreach (loadShares() as $share) {
        if (($share['token'] ?? '') !== $token) {
            continue;
        }
        if (strtotime($share['expiresAt'] ?? '') <= time()) {
            continue;
        }
        return $share;
    }
    return null;
}

function createShare($storageId, $relativePath, $password, $expiresInDays) {
    $days = max(1, min(30, (int)$expiresInDays));
    $share = [
        'token' => bin2hex(random_bytes(24)),
        'storage' => $storageId,
        'path' => trim(str_replace('\\', '/', $relativePath), '/'),
        'passwordHash' => $password === '' ? '' : password_hash($password, PASSWORD_DEFAULT),
        'createdAt' => date(DATE_ATOM),
        'expiresAt' => date(DATE_ATOM, time() + ($days * 86400))
    ];
    $shares = loadShares();
    $shares[] = $share;
    if (!saveShares($shares)) {
        return [false, 'The share link could not be saved.'];
    }
    return [true, $share];
}

function revokeShare($token) {
    $shares = loadShares();
    $remaining = array_values(array_filter($shares, function ($share) use ($token) {
        return !hash_equals($share['token'] ?? '', (string)$token);
    }));
    return count($remaining) !== count($shares) && saveShares($remaining);
}

function shareAllowsAccess($share) {
    if (($share['passwordHash'] ?? '') === '') {
        return true;
    }
    return !empty($_SESSION['share_access_' . $share['token']]);
}
