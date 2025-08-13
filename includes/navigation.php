<?php
// Navigation component
// Usage: include 'includes/navigation.php'; renderNavigation('current-page');

function renderNavigation($currentPage = '') {
    $navItems = [
        'index.php' => 'Baking Calculator',
        'add_recipe.php' => 'Add Recipe'
    ];
    
    // Check if user is authenticated for editing
    $hasEditPermission = false;
    if (function_exists('hasEditPermission')) {
        $hasEditPermission = hasEditPermission();
    } elseif (isset($_SESSION['can_edit']) && $_SESSION['can_edit']) {
        $hasEditPermission = $_SESSION['can_edit'];
    }
    
    // Add edit recipe link for authenticated users
    if ($hasEditPermission) {
        $navItems['admin/edit_recipe.php'] = 'Edit Recipe';
    }
    
    echo '<div class="nav">';
    foreach ($navItems as $page => $title) {
        $activeClass = ($currentPage === $page) ? ' class="active"' : '';
        
        // Adjust href based on current directory
        $href = $page;
        if (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) {
            // We're in admin directory, adjust paths
            if (str_starts_with($page, 'admin/')) {
                // Remove admin/ prefix since we're already in admin directory
                $href = substr($page, 6); // Remove "admin/"
            } else {
                // Main pages need ../ prefix
                $href = '../' . $page;
            }
        } else {
            // We're in main directory, admin pages need admin/ prefix
            if (str_starts_with($page, 'admin/')) {
                $href = $page; // Already has admin/ prefix
            }
        }
        
        echo '<a href="' . htmlspecialchars($href) . '"' . $activeClass . '>' . htmlspecialchars($title) . '</a>';
    }
    
    // Add login/logout link
    if ($hasEditPermission) {
        $logoutHref = (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) ? 'logout.php' : 'admin/logout.php';
        echo '<a href="' . $logoutHref . '" onclick="return confirm(\'Logout?\')">🔓 Logout</a>';
    } else {
        $adminHref = (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) ? 'edit_recipe.php' : 'admin/edit_recipe.php';
        echo '<a href="' . $adminHref . '">🔒 Admin</a>';
    }
    
    echo '</div>';
}

function renderNavigationCSS() {
    echo '.nav {
            text-align: center;
            margin-bottom: 30px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }
        .nav a {
            color: #8B4513;
            text-decoration: none;
            padding: 8px 16px;
            border: 2px solid #8B4513;
            border-radius: 5px;
            transition: background-color 0.3s;
            white-space: nowrap;
        }
        .nav a:hover {
            background-color: #8B4513;
            color: white;
        }
        .nav a.active {
            background-color: #8B4513;
            color: white;
        }
        @media (max-width: 768px) {
            .nav {
                flex-direction: column;
                align-items: center;
            }
            .nav a {
                width: 80%;
                text-align: center;
                margin-bottom: 10px;
            }
        }';
}
?>