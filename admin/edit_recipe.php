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
        <title>Admin Login - Recipe Editor</title>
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
$message = '';
$error = '';
$recipeId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);

// If no recipe ID provided, show recipe selection
$showRecipeList = !$recipeId;
$recipes = $showRecipeList ? $calculator->getRecipes() : [];

$recipe = $calculator->getRecipe($recipeId);
if (!$recipe) {
    $error = 'Recipe not found.';
    $recipeId = null;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $recipeId) {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_percentages') {
            $ingredients = $_POST['ingredients'] ?? [];
            $changeNotes = trim($_POST['change_notes'] ?? '');
            $defaultDoughWeight = filter_var($_POST['default_dough_weight'] ?? 800, FILTER_VALIDATE_FLOAT);
            $defaultCount = filter_var($_POST['default_count'] ?? 1, FILTER_VALIDATE_INT);
            
            if (empty($ingredients) || count($ingredients) < 2) {
                $error = 'At least 2 ingredients are required.';
            } elseif ($defaultDoughWeight === false || $defaultDoughWeight < 5 || $defaultDoughWeight > 32767) {
                $error = 'Default dough weight must be between 5g and 32,767g.';
            } elseif ($defaultCount === false || $defaultCount < 1 || $defaultCount > 100) {
                $error = 'Default count must be between 1 and 100.';
            } else {
                $validIngredients = [];
                
                foreach ($ingredients as $ingredient) {
                    $ingredientName = trim($ingredient['name'] ?? '');
                    $percentage = $ingredient['percentage'] ?? '';
                    
                    if (empty($ingredientName)) {
                        continue;
                    }
                    
                    if (!is_numeric($percentage) || floatval($percentage) <= 0) {
                        $error = "Invalid percentage for '$ingredientName'. Must be a positive number.";
                        break;
                    }
                    
                    $validIngredients[] = [
                        'name' => $ingredientName,
                        'percentage' => floatval($percentage)
                    ];
                }
                
                if (!$error && !empty($validIngredients)) {
                    try {
                        $editorId = $auth->getEditorId();
                        
                        // Update recipe basic info (including default weight and count)
                        $calculator->updateRecipeBasicInfo($recipeId, null, null, null, $defaultDoughWeight, $defaultCount);
                        
                        // Update ingredients and create new version
                        $newVersion = $calculator->updateRecipePercentages($recipeId, $validIngredients, $editorId, $changeNotes);
                        
                        $message = "Recipe updated successfully! New version: $newVersion";
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Generate new token
                        
                        // Refresh recipe data to show updated values
                        $recipe = $calculator->getRecipe($recipeId);
                    } catch (Exception $e) {
                        $error = 'Database error occurred: ' . $e->getMessage();
                        error_log("Recipe update error for recipe $recipeId: " . $e->getMessage());
                    }
                }
            }
        } elseif ($action === 'revert_version') {
            $targetVersion = filter_var($_POST['target_version'], FILTER_VALIDATE_INT);
            if ($targetVersion) {
                try {
                    $editorId = $auth->getEditorId();
                    $newVersion = $calculator->revertToVersion($recipeId, $targetVersion, $editorId);
                    $message = "Recipe reverted to version $targetVersion. New version: $newVersion";
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                } catch (Exception $e) {
                    $error = 'Revert failed: ' . $e->getMessage();
                }
            } else {
                $error = 'Invalid version number.';
            }
        }
    }
}

// Get current ingredients and versions
$currentIngredients = $recipeId ? $calculator->getIngredients($recipeId) : [];
$versions = $recipeId ? $calculator->getRecipeVersions($recipeId) : [];
$currentVersion = $recipeId ? $calculator->getCurrentVersion($recipeId) : 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Recipe - Bakers Percentage Calculator</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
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
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        input[type="text"], input[type="number"], textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
        }
        button {
            background-color: #8B4513;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            margin-right: 10px;
            margin-bottom: 10px;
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
        .ingredient-row {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }
        .ingredient-row input[type="text"] {
            flex: 2;
        }
        .ingredient-row input[type="number"] {
            flex: 1;
        }
        .remove-btn {
            background-color: #dc3545;
            padding: 8px 12px;
            font-size: 14px;
        }
        .remove-btn:hover {
            background-color: #c82333;
        }
        .add-ingredient {
            background-color: #28a745;
            margin-bottom: 20px;
        }
        .add-ingredient:hover {
            background-color: #218838;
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
        .versions {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .version-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        .version-item:last-child {
            border-bottom: none;
        }
        .current-version {
            background-color: #d4edda;
            font-weight: bold;
        }
        .auth-info {
            background-color: #e2e3e5;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        @media (max-width: 768px) {
            .ingredient-row {
                flex-direction: column;
                gap: 5px;
            }
            .ingredient-row input[type="text"],
            .ingredient-row input[type="number"] {
                width: 100%;
                margin-bottom: 5px;
            }
            .remove-btn {
                width: 100%;
                margin-top: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔒 Edit Recipe</h1>
        
        <?php renderNavigation('edit_recipe.php'); ?>
        
        <div class="auth-info">
            ✅ Authenticated as Editor | Session expires in <?= $auth->getSessionTimeRemaining() ?> minutes | 
            <a href="?logout=1" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
        </div>
        
        <?php if ($auth->isUsingDefaultPassword()): ?>
            <div class="error">
                ⚠️ <strong>Security Warning:</strong> You're using the default password. Please change it immediately!
                <a href="change_password.php">Change Password</a>
            </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($showRecipeList): ?>
            <h2>Select Recipe to Edit</h2>
            <div class="recipe-list">
                <?php if (empty($recipes)): ?>
                    <p>No recipes found. <a href="../add_recipe.php">Add a recipe first</a>.</p>
                <?php else: ?>
                    <div style="display: grid; gap: 15px;">
                        <?php foreach ($recipes as $recipe): ?>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #8B4513;">
                                <h3 style="margin: 0 0 10px 0;">
                                    <a href="edit_recipe.php?id=<?= $recipe['id'] ?>" style="color: #8B4513; text-decoration: none;">
                                        <?= htmlspecialchars($recipe['name']) ?>
                                    </a>
                                </h3>
                                <?php if ($recipe['description']): ?>
                                    <p style="margin: 0; color: #666; font-style: italic;">
                                        <?= htmlspecialchars(substr($recipe['description'], 0, 100)) ?>
                                        <?= strlen($recipe['description']) > 100 ? '...' : '' ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
        <?php elseif ($recipeId && $recipe): ?>
            <h2><?= htmlspecialchars($recipe['name']) ?></h2>
            <?php if ($recipe['description']): ?>
                <p><em><?= htmlspecialchars($recipe['description']) ?></em></p>
            <?php endif; ?>
            
            <div class="versions">
                <h3>Version History (Current: v<?= $currentVersion ?>)</h3>
                <?php foreach ($versions as $version): ?>
                    <div class="version-item <?= $version['is_active'] ? 'current-version' : '' ?>">
                        <span>
                            Version <?= $version['version'] ?> 
                            <?php if ($version['is_active']): ?>
                                <strong>(Current)</strong>
                            <?php endif; ?>
                            - <?= htmlspecialchars($version['updated_by']) ?>
                            - <?= date('M j, Y g:i A', strtotime($version['created_at'])) ?>
                        </span>
                        <?php if (!$version['is_active']): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="revert_version">
                                <input type="hidden" name="target_version" value="<?= $version['version'] ?>">
                                <button type="submit" class="danger-btn" onclick="return confirm('Revert to version <?= $version['version'] ?>?')">
                                    Revert
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <form method="POST" id="editForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="update_percentages">
                
                <div class="form-group">
                    <label for="default_dough_weight">Standard Individual Dough Weight (grams):</label>
                    <input type="number" name="default_dough_weight" id="default_dough_weight" 
                           value="<?= htmlspecialchars($recipe['default_dough_weight'] ?? 800) ?>" 
                           min="5" max="32767" step="1" required>
                    <small style="display: block; margin-top: 5px; color: #666;">
                        Recommended weight for one unit (e.g., 800g for a large loaf, 300g for pizza dough)
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="default_count">Standard Number of Items:</label>
                    <input type="number" name="default_count" id="default_count" 
                           value="<?= htmlspecialchars($recipe['default_count'] ?? 1) ?>" 
                           min="1" max="100" step="1" required>
                    <small style="display: block; margin-top: 5px; color: #666;">
                        How many items typically made with this recipe (e.g., 2 loaves, 4 pizza doughs, 8 rolls)
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="change_notes">Change Notes (recommended):</label>
                    <textarea name="change_notes" id="change_notes" rows="3" 
                              placeholder="Describe what changes you're making and why..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Ingredients & Baker's Percentages:</label>
                    <div id="ingredients">
                        <?php foreach ($currentIngredients as $index => $ingredient): ?>
                            <div class="ingredient-row">
                                <input type="text" name="ingredients[<?= $index ?>][name]" 
                                       value="<?= htmlspecialchars($ingredient['ingredient_name']) ?>" 
                                       placeholder="Ingredient name" required>
                                <input type="number" name="ingredients[<?= $index ?>][percentage]" 
                                       value="<?= $ingredient['baker_percentage'] ?>" 
                                       placeholder="%" step="0.01" min="0.01" max="10000" required>
                                <button type="button" class="remove-btn" onclick="removeIngredient(this)">Remove</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <button type="button" class="add-ingredient" onclick="addIngredient()">Add Ingredient</button>
                </div>
                
                <button type="submit" onclick="return confirm('Save changes to recipe?')">Save Changes</button>
                <button type="button" onclick="window.location.href='../index.php'">Cancel</button>
            </form>
            
            <div style="margin-top: 30px;">
                <a href="version_history.php?id=<?= $recipeId ?>">📋 View Detailed Version History</a>
            </div>
            
        <?php else: ?>
            <div class="error">Recipe not found or invalid recipe ID.</div>
            <a href="../index.php">← Back to Recipe List</a>
        <?php endif; ?>
    </div>

    <script>
        let ingredientCount = <?= count($currentIngredients) ?>;
        
        function addIngredient() {
            const container = document.getElementById('ingredients');
            const div = document.createElement('div');
            div.className = 'ingredient-row';
            div.innerHTML = `
                <input type="text" name="ingredients[${ingredientCount}][name]" placeholder="Ingredient name" required>
                <input type="number" name="ingredients[${ingredientCount}][percentage]" placeholder="%" 
                       step="0.01" min="0.01" max="10000" required>
                <button type="button" class="remove-btn" onclick="removeIngredient(this)">Remove</button>
            `;
            container.appendChild(div);
            ingredientCount++;
        }
        
        function removeIngredient(button) {
            const container = document.getElementById('ingredients');
            if (container.children.length > 2) {
                button.parentElement.remove();
            } else {
                alert('You need at least 2 ingredients.');
            }
        }
        
        // Handle logout
        if (window.location.search.includes('logout=1')) {
            if (confirm('Are you sure you want to logout?')) {
                // This would need to be handled by a logout script
                window.location.href = 'logout.php';
            }
        }
    </script>
</body>
</html>