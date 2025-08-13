<?php
require_once '../includes/bootstrap.php';

// Initialize authentication
$auth = new RecipeAuth();

// Handle login form
$auth->handleLoginForm();

// Require authentication for this page
if (!$auth->checkEditPermission()) {
    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login - Version History</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 500px; margin: 50px auto; padding: 20px; background-color: #f5f5f5; }
            .auth-modal-content { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .form-group { margin-bottom: 20px; }
            label { display: block; margin-bottom: 5px; font-weight: bold; }
            input { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 5px; font-size: 16px; box-sizing: border-box; }
            button { background-color: #8B4513; color: white; padding: 12px 30px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; margin-right: 10px; }
            button:hover { background-color: #A0522D; }
            .error { background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .info { background-color: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        </style>
    </head>
    <body>';
    
    echo $auth->renderLoginForm($_SERVER['REQUEST_URI']);
    
    echo '</body></html>';
    exit;
}

$calculator = new BakingCalculator();
$recipeId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
$error = '';

if (!$recipeId) {
    $error = 'Invalid recipe ID.';
    $recipe = null;
    $versions = [];
} else {
    $recipe = $calculator->getRecipe($recipeId);
    if (!$recipe) {
        $error = 'Recipe not found.';
        $versions = [];
    } else {
        $versions = $calculator->getRecipeVersions($recipeId); // Get all versions with details
    }
}

// Handle revert action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'revert_version') {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $targetVersion = filter_var($_POST['target_version'], FILTER_VALIDATE_INT);
        if ($targetVersion && $recipe) {
            try {
                $editorId = $auth->getEditorId();
                $newVersion = $calculator->revertToVersion($recipeId, $targetVersion, $editorId);
                $message = "Recipe reverted to version $targetVersion. New version: $newVersion";
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                
                // Refresh versions after revert
                $versions = $calculator->getRecipeVersions($recipeId);
            } catch (Exception $e) {
                $error = 'Revert failed: ' . $e->getMessage();
            }
        } else {
            $error = 'Invalid version number.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Version History - <?= $recipe ? htmlspecialchars($recipe['name']) : 'Recipe' ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #8B4513;
            text-align: center;
            margin-bottom: 30px;
        }
        <?php renderNavigationCSS(); ?>
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            .container {
                padding: 20px;
            }
            h1 {
                font-size: 1.5em;
            }
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        .auth-info {
            background-color: #e2e3e5;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .version-card {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 20px;
            overflow: hidden;
        }
        .version-header {
            background-color: #8B4513;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .current-version {
            background-color: #28a745;
        }
        .version-info {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .version-number {
            font-size: 1.2em;
            font-weight: bold;
        }
        .version-meta {
            font-size: 0.9em;
            opacity: 0.9;
        }
        .version-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .version-content {
            padding: 20px;
        }
        .ingredients-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .ingredients-table th,
        .ingredients-table td {
            border: 1px solid #ddd;
            padding: 8px 12px;
            text-align: left;
        }
        .ingredients-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .ingredients-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        button {
            background-color: #8B4513;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        button:hover {
            background-color: #A0522D;
        }
        .danger-btn {
            background-color: #dc3545;
        }
        .danger-btn:hover {
            background-color: #c82333;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #8B4513;
            text-decoration: none;
            padding: 8px 16px;
            border: 2px solid #8B4513;
            border-radius: 5px;
        }
        .back-link:hover {
            background-color: #8B4513;
            color: white;
        }
        .change-notes {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            padding: 10px;
            margin-top: 10px;
            font-style: italic;
        }
        @media (max-width: 768px) {
            .version-header {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            .version-actions {
                justify-content: center;
            }
            .ingredients-table {
                font-size: 0.9em;
            }
            .ingredients-table th,
            .ingredients-table td {
                padding: 6px 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📋 Version History</h1>
        
        <?php renderNavigation('version_history.php'); ?>
        
        <div class="auth-info">
            ✅ Authenticated as Editor | Session expires in <?= $auth->getSessionTimeRemaining() ?> minutes | 
            <a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
        </div>
        
        <?php if (isset($message)): ?>
            <div class="success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($recipe): ?>
            <a href="edit_recipe.php?id=<?= $recipeId ?>" class="back-link">← Back to Edit Recipe</a>
            
            <h2><?= htmlspecialchars($recipe['name']) ?></h2>
            <?php if ($recipe['description']): ?>
                <p><em><?= htmlspecialchars($recipe['description']) ?></em></p>
            <?php endif; ?>
            
            <?php if (empty($versions)): ?>
                <div class="error">No version history found for this recipe.</div>
            <?php else: ?>
                <p><strong>Total Versions:</strong> <?= count($versions) ?></p>
                
                <?php foreach ($versions as $version): ?>
                    <div class="version-card">
                        <div class="version-header <?= $version['is_active'] ? 'current-version' : '' ?>">
                            <div class="version-info">
                                <div class="version-number">
                                    Version <?= $version['version'] ?>
                                    <?= $version['is_active'] ? '(Current)' : '' ?>
                                </div>
                                <div class="version-meta">
                                    Updated by <?= htmlspecialchars($version['updated_by']) ?> on 
                                    <?= date('M j, Y g:i A', strtotime($version['created_at'])) ?>
                                </div>
                            </div>
                            
                            <?php if (!$version['is_active']): ?>
                                <div class="version-actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="revert_version">
                                        <input type="hidden" name="target_version" value="<?= $version['version'] ?>">
                                        <button type="submit" class="danger-btn" 
                                                onclick="return confirm('Revert to version <?= $version['version'] ?>? This will create a new version with these ingredients.')">
                                            Revert to This Version
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="version-content">
                            <?php if (!empty($version['change_notes'])): ?>
                                <div class="change-notes">
                                    <strong>Change Notes:</strong> <?= nl2br(htmlspecialchars($version['change_notes'])) ?>
                                </div>
                            <?php endif; ?>
                            
                            <table class="ingredients-table">
                                <thead>
                                    <tr>
                                        <th>Ingredient</th>
                                        <th>Baker's Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $versionIngredients = $calculator->getIngredients($recipeId, $version['version']);
                                    foreach ($versionIngredients as $ingredient): 
                                    ?>
                                        <tr>
                                            <td><?= htmlspecialchars($ingredient['ingredient_name']) ?></td>
                                            <td><?= $ingredient['baker_percentage'] ?>%</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <?php
                            $totalPercentage = array_sum(array_column($versionIngredients, 'baker_percentage'));
                            ?>
                            <p style="margin-top: 15px; font-weight: bold; color: #8B4513;">
                                Total Percentage: <?= round($totalPercentage, 2) ?>%
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="error">Recipe not found or invalid recipe ID.</div>
            <a href="edit_recipe.php" class="back-link">← Back to Recipe List</a>
        <?php endif; ?>
    </div>
</body>
</html>