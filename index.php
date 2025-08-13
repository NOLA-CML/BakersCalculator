<?php
require_once 'includes/bootstrap.php';

$calculator = new BakingCalculator();
$recipes = $calculator->getRecipes();

$selectedRecipe = null;
$result = null;
$doughWeight = 800;
$count = 1;
$error = '';

if (isset($_GET['recipe_id']) && isset($_GET['dough_weight']) && isset($_GET['count'])) {
    $recipeId = filter_var($_GET['recipe_id'], FILTER_VALIDATE_INT);
    $doughWeight = filter_var($_GET['dough_weight'], FILTER_VALIDATE_FLOAT);
    $count = filter_var($_GET['count'], FILTER_VALIDATE_INT);
    
    // Validate inputs
    if ($recipeId === false || $recipeId <= 0) {
        $error = 'Invalid recipe selection.';
    } elseif ($doughWeight === false || $doughWeight <= 0 || $doughWeight > 50000) {
        $error = 'Dough weight must be between 0.1g and 50,000g.';
    } elseif ($count === false || $count <= 0 || $count > 1000) {
        $error = 'Count must be between 1 and 1000.';
    } else {
        try {
            $selectedRecipe = $calculator->getRecipe($recipeId);
            if ($selectedRecipe) {
                $result = $calculator->convertFromDoughWeight($recipeId, $doughWeight, $count);
            } else {
                $error = 'Recipe not found.';
            }
        } catch (Exception $e) {
            $error = 'An error occurred while calculating. Please try again.';
            error_log("Calculation error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bakers Percentage Calculator</title>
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
        select, input[type="number"] {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        button {
            background-color: #8B4513;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
        }
        button:hover {
            background-color: #A0522D;
        }
        .results {
            margin-top: 30px;
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
            border-left: 4px solid #8B4513;
        }
        .recipe-title {
            color: #8B4513;
            font-size: 1.5em;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        @media (max-width: 768px) {
            th, td {
                padding: 8px;
                font-size: 0.9em;
            }
        }
        th {
            background-color: #8B4513;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .total-weight {
            font-size: 1.2em;
            font-weight: bold;
            color: #8B4513;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🍞 Bakers Percentage Calculator</h1>
        
        <?php renderNavigation('index.php'); ?>
        
        <?php if ($error): ?>
            <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="GET">
            <div class="form-group">
                <label for="recipe_id">Select Recipe:</label>
                <select name="recipe_id" id="recipe_id" required onchange="updateRecipeDefaults()">
                    <option value="">Choose a recipe...</option>
                    <?php foreach ($recipes as $recipe): ?>
                        <option value="<?= (int)$recipe['id'] ?>" 
                                data-default-weight="<?= htmlspecialchars($recipe['default_dough_weight'] ?? 800) ?>"
                                data-default-count="<?= htmlspecialchars($recipe['default_count'] ?? 1) ?>"
                                <?= (isset($_GET['recipe_id']) && $_GET['recipe_id'] == $recipe['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($recipe['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="dough_weight">Individual Dough Weight (grams):</label>
                <input type="number" name="dough_weight" id="dough_weight" 
                       value="<?= htmlspecialchars($doughWeight) ?>" min="0.1" max="50000" step="0.1" required>
            </div>
            
            <div class="form-group">
                <label for="count">Number of Items:</label>
                <input type="number" name="count" id="count" 
                       value="<?= (int)$count ?>" min="1" max="1000" step="1" required>
            </div>
            
            <button type="submit">Calculate Ingredients</button>
        </form>
        
        <?php if ($selectedRecipe && $result): ?>
            <div class="results">
                <div class="recipe-title"><?= htmlspecialchars($selectedRecipe['name']) ?></div>
                <?php if ($selectedRecipe['description']): ?>
                    <p><em><?= htmlspecialchars($selectedRecipe['description']) ?></em></p>
                <?php endif; ?>
                
                <div style="background-color: #fff3cd; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #ffeaa7;">
                    <strong>Recipe Summary:</strong><br>
                    Making <?= $result['count'] ?> × <?= $result['individual_weight'] ?>g = <?= $result['total_weight'] ?>g total
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Ingredient</th>
                            <th>Baker's %</th>
                            <th>Weight (g)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result['ingredients'] as $ingredient): ?>
                            <tr>
                                <td><?= htmlspecialchars($ingredient['name']) ?></td>
                                <td><?= $ingredient['percentage'] ?>%</td>
                                <td><?= $ingredient['weight'] ?>g</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (!empty($selectedRecipe['directions'])): ?>
                    <div style="margin-top: 25px; padding: 20px; background-color: #fff3cd; border-radius: 5px; border: 1px solid #ffeaa7;">
                        <h4 style="color: #8B4513; margin-top: 0;">📝 Directions:</h4>
                        <?php 
                        // Split directions by double newlines for numbered steps
                        $steps = preg_split('/\n\s*\n/', trim($selectedRecipe['directions']));
                        if (count($steps) > 1): ?>
                            <ol style="line-height: 1.8; margin: 0; padding-left: 20px;">
                                <?php foreach ($steps as $step): ?>
                                    <?php $step = trim($step); ?>
                                    <?php if (!empty($step)): ?>
                                        <li style="margin-bottom: 12px; padding-left: 8px;">
                                            <?= nl2br(htmlspecialchars($step)) ?>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ol>
                        <?php else: ?>
                            <!-- Single paragraph directions -->
                            <div style="white-space: pre-line; line-height: 1.6;"><?= htmlspecialchars($selectedRecipe['directions']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 40px; padding: 20px; background-color: #e8f4f8; border-radius: 5px;">
            <h3>How It Works</h3>
            <p>Enter the weight you want each individual item to be (e.g., 800g for a large loaf) and how many you want to make. 
            The calculator uses baker's percentages to determine the exact flour weight needed, then calculates all other ingredients proportionally.</p>
            <p><strong>Example:</strong> For 2 loaves at 800g each, it calculates the flour needed for 1600g total dough, 
            then scales all ingredients accordingly.</p>
        </div>
    </div>

    <script>
        function updateRecipeDefaults() {
            const select = document.getElementById('recipe_id');
            const weightInput = document.getElementById('dough_weight');
            const countInput = document.getElementById('count');
            const selectedOption = select.options[select.selectedIndex];
            
            if (selectedOption && selectedOption.dataset.defaultWeight) {
                const defaultWeight = selectedOption.dataset.defaultWeight;
                const defaultCount = selectedOption.dataset.defaultCount;
                
                weightInput.value = defaultWeight;
                if (countInput && defaultCount) {
                    countInput.value = defaultCount;
                }
            }
        }
        
        // Auto-fill defaults on page load if a recipe is already selected
        document.addEventListener('DOMContentLoaded', function() {
            const select = document.getElementById('recipe_id');
            if (select.value && !<?= json_encode(isset($_GET['dough_weight']) || isset($_GET['count'])) ?>) {
                updateRecipeDefaults();
            }
        });
    </script>
</body>
</html>
