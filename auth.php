<?php
// Authentication helper functions
// Prevent direct access
if (!defined('APP_ACCESS')) {
    http_response_code(403);
    die('Direct access not allowed');
}

// Global authentication helper functions
function requireEditAuth($redirectUrl = null) {
    global $auth;
    if (!isset($auth)) {
        $auth = new RecipeAuth();
    }
    $auth->requireEditPermission($redirectUrl);
}

function hasEditPermission() {
    global $auth;
    if (!isset($auth)) {
        $auth = new RecipeAuth();
    }
    return $auth->checkEditPermission();
}

function getEditorId() {
    global $auth;
    if (!isset($auth)) {
        $auth = new RecipeAuth();
    }
    return $auth->getEditorId();
}
?>