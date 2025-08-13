<?php
require_once 'includes/bootstrap.php';

// Generate additional CSRF token if needed
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$calculator = new BakingCalculator();
$message = '';
$error = '';

function sanitizeString($input, $maxLength = 255, $preserveNewlines = false) {
    $input = trim($input);
    
    // Fix common encoding issues from Windows-1252 to UTF-8
    $input = str_replace([
        "\xB0", // Replace \xB0 with degree symbol
        "\x97", // Replace \x97 with em dash
        "\x96", // Replace \x96 with en dash  
        "\x93", // Replace \x93 with left double quote
        "\x94", // Replace \x94 with right double quote
        "\x85", // Replace \x85 with ellipsis
        "\x95", // Replace \x95 with bullet
    ], [
        '°',    // degree symbol
        '—',    // em dash
        '–',    // en dash
        '"',    // left double quote
        '"',    // right double quote
        '…',    // ellipsis
        '•',    // bullet
    ], $input);
    
    // Ensure the string is valid UTF-8, remove any invalid sequences
    if (!mb_check_encoding($input, 'UTF-8')) {
        // Try to convert from common encodings
        $input = mb_convert_encoding($input, 'UTF-8', 'UTF-8,Windows-1252,ISO-8859-1');
        
        // If still invalid, remove invalid characters
        if (!mb_check_encoding($input, 'UTF-8')) {
            $input = mb_convert_encoding($input, 'UTF-8', 'UTF-8');
        }
    }
    
    if ($preserveNewlines) {
        // For directions, don't escape HTML yet - escape at display time
        // Just trim and limit length, preserving newlines
        return substr($input, 0, $maxLength);
    } else {
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
    return substr($input, 0, $maxLength);
}

function validatePercentage($value) {
    if (!is_numeric($value)) {
        return false;
    }
    $percentage = floatval($value);
    return $percentage > 0 && $percentage <= 10000; // Max 10000% for safety
}

function validateWeight($value) {
    if (!is_numeric($value)) {
        return false;
    }
    $weight = floatval($value);
    return $weight > 0 && $weight <= 50000; // Max 50kg for safety
}

function convertWeightsToPercentages($ingredients) {
    if (empty($ingredients)) {
        return [];
    }
    
    // Find all flour ingredients and calculate total flour weight
    $flourNames = ['flour', 'bread flour', 'all purpose flour', 'ap flour', 'strong flour', 'tipo 00', 'tipo 0', 'whole wheat', 'rye flour', 'spelt flour'];
    $flourIngredients = [];
    $totalFlourWeight = 0;
    
    foreach ($ingredients as $index => $ingredient) {
        $name = strtolower(trim($ingredient['name']));
        $isFlour = false;
        
        foreach ($flourNames as $flourName) {
            if (strpos($name, $flourName) !== false) {
                $isFlour = true;
                break;
            }
        }
        
        if ($isFlour) {
            $flourIngredients[] = $index;
            $totalFlourWeight += floatval($ingredient['weight']);
        }
    }
    
    // If no flour found, use first ingredient as base (100%)
    if (empty($flourIngredients)) {
        $totalFlourWeight = floatval($ingredients[0]['weight']);
    }
    
    if ($totalFlourWeight <= 0) {
        throw new Exception('Total flour weight must be greater than 0');
    }
    
    $percentageIngredients = [];
    foreach ($ingredients as $index => $ingredient) {
        $weight = floatval($ingredient['weight']);
        $name = strtolower(trim($ingredient['name']));
        
        // Check if this is a flour ingredient
        $isFlour = in_array($index, $flourIngredients);
        
        if ($isFlour && count($flourIngredients) > 1) {
            // For multiple flours, calculate percentage as: (this flour weight / total flour weight) * 100
            $percentage = ($weight / $totalFlourWeight) * 100;
        } else {
            // For non-flour ingredients or single flour, calculate relative to total flour weight
            $percentage = ($weight / $totalFlourWeight) * 100;
        }
        
        $percentageIngredients[] = [
            'name' => $ingredient['name'],
            'percentage' => round($percentage, 2)
        ];
    }
    
    return $percentageIngredients;
}

function handleCSVImport() {
    global $calculator, $message, $error;
    
    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please select a valid CSV file.';
        return;
    }
    
    $file = $_FILES['csv_file'];
    
    // Validate file type
    $allowedTypes = ['text/csv', 'text/plain', 'application/csv'];
    if (!in_array($file['type'], $allowedTypes) && !str_ends_with($file['name'], '.csv')) {
        $error = 'Please upload a CSV file.';
        return;
    }
    
    // Validate file size (max 1MB)
    if ($file['size'] > 1048576) {
        $error = 'File size must be less than 1MB.';
        return;
    }
    
    $handle = fopen($file['tmp_name'], 'r');
    if (!$handle) {
        $error = 'Could not read CSV file.';
        return;
    }
    
    $importedRecipes = 0;
    $errors = [];
    $lineNumber = 0;
    
    // Skip header row if exists
    $header = fgetcsv($handle);
    if ($header && (strtolower($header[0]) === 'recipe name' || strtolower($header[0]) === 'name')) {
        $lineNumber = 1;
    } else {
        rewind($handle);
    }
    
    while (($data = fgetcsv($handle)) !== FALSE) {
        $lineNumber++;
        
        if (count($data) < 6) {
            $errors[] = "Line $lineNumber: Not enough columns. Expected: Recipe Name, Description, Default Weight, Default Count, Directions, Ingredient1:Percentage1, Ingredient2:Percentage2, ...";
            continue;
        }
        
        $recipeName = sanitizeString(trim($data[0]), 100);
        $description = sanitizeString(trim($data[1]), 1000);
        $defaultWeight = filter_var(trim($data[2]), FILTER_VALIDATE_INT);
        $defaultCount = filter_var(trim($data[3]), FILTER_VALIDATE_INT);
        $directions = isset($data[4]) ? sanitizeString(trim($data[4]), 5000, true) : '';
        
        if (empty($recipeName)) {
            $errors[] = "Line $lineNumber: Recipe name is required.";
            continue;
        }
        
        if (strlen($recipeName) > 255) {
            $errors[] = "Line $lineNumber: Recipe name '$recipeName' is too long (max 255 characters).";
            continue;
        }
        
        // Validate default weight
        if ($defaultWeight === false || $defaultWeight < 5 || $defaultWeight > 32767) {
            $errors[] = "Line $lineNumber: Default weight must be between 5g and 32,767g.";
            continue;
        }
        
        // Validate default count
        if ($defaultCount === false || $defaultCount < 1 || $defaultCount > 100) {
            $errors[] = "Line $lineNumber: Default count must be between 1 and 100.";
            continue;
        }
        
        // Parse ingredients from remaining columns (starting at index 5 now)
        $ingredients = [];
        for ($i = 5; $i < count($data); $i++) {
            $ingredientData = trim($data[$i]);
            if (empty($ingredientData)) continue;
            
            // Expected format: "Ingredient Name:Percentage" or "Ingredient Name,Percentage"
            $parts = preg_split('/[,:;]/', $ingredientData, 2);
            if (count($parts) !== 2) {
                $errors[] = "Line $lineNumber, Column " . ($i + 1) . ": Invalid ingredient format. Use 'Ingredient:Percentage'";
                continue;
            }
            
            $ingredientName = sanitizeString(trim($parts[0]), 100);
            $percentage = trim($parts[1]);
            
            if (empty($ingredientName)) {
                $errors[] = "Line $lineNumber, Column " . ($i + 1) . ": Ingredient name is required.";
                continue;
            }
            
            if (strlen($ingredientName) > 255) {
                $errors[] = "Line $lineNumber, Column " . ($i + 1) . ": Ingredient name '$ingredientName' is too long (max 255 characters).";
                continue;
            }
            
            if (!validatePercentage($percentage)) {
                $errors[] = "Line $lineNumber, Column " . ($i + 1) . ": Invalid percentage '$percentage' for '$ingredientName'.";
                continue;
            }
            
            // Validate ingredient name pattern
            if (!preg_match('/^[a-zA-Z0-9\s\-_\.()]+$/', $ingredientName)) {
                $errors[] = "Line $lineNumber, Column " . ($i + 1) . ": Invalid characters in ingredient name '$ingredientName'.";
                continue;
            }
            
            $ingredients[] = [
                'name' => $ingredientName,
                'percentage' => floatval($percentage)
            ];
        }
        
        if (empty($ingredients)) {
            $errors[] = "Line $lineNumber: No valid ingredients found.";
            continue;
        }
        
        if (count($ingredients) < 2) {
            $errors[] = "Line $lineNumber: At least 2 ingredients are required.";
            continue;
        }
        
        // Check for flour at 100%
        $hasFlour = false;
        foreach ($ingredients as $ingredient) {
            if (stripos($ingredient['name'], 'flour') !== false && abs($ingredient['percentage'] - 100) < 0.01) {
                $hasFlour = true;
                break;
            }
        }
        
        if (!$hasFlour) {
            $errors[] = "Line $lineNumber: Recipe should include flour at 100%.";
            continue;
        }
        
        // Try to add recipe
        try {
            $calculator->addRecipe($recipeName, $description, $ingredients, $directions, $defaultWeight, $defaultCount);
            $importedRecipes++;
        } catch (Exception $e) {
            $errors[] = "Line $lineNumber: Database error for recipe '$recipeName': " . $e->getMessage();
            
            // Log detailed debugging info
            $debugInfo = [
                'recipe_name' => $recipeName,
                'description_preview' => substr($description, 0, 50),
                'directions_preview' => substr($directions, 0, 100),
                'ingredient_count' => count($ingredients),
                'raw_csv_data' => array_map(function($item) { 
                    return substr($item, 0, 30) . (strlen($item) > 30 ? '...' : ''); 
                }, $data)
            ];
            
            error_log("CSV import error for recipe '$recipeName': " . $e->getMessage() . " | Debug data: " . json_encode($debugInfo, JSON_UNESCAPED_UNICODE));
        }
    }
    
    fclose($handle);
    
    if ($importedRecipes > 0) {
        $message = "Successfully imported $importedRecipes recipe(s).";
        if (!empty($errors)) {
            $message .= " " . count($errors) . " error(s) occurred.";
        }
    } else {
        $error = "No recipes were imported.";
    }
    
    if (!empty($errors)) {
        $error = (empty($message) ? "Import failed. " : $message . " ") . "Errors:\n" . implode("\n", array_slice($errors, 0, 10));
        if (count($errors) > 10) {
            $error .= "\n... and " . (count($errors) - 10) . " more errors.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } elseif (isset($_POST['import_csv'])) {
        // Handle CSV import
        handleCSVImport();
    } else {
        $name = sanitizeString($_POST['name'] ?? '', 100);
        $description = sanitizeString($_POST['description'] ?? '', 1000);
        $directions = sanitizeString($_POST['directions'] ?? '', 5000, true);
        $defaultDoughWeight = filter_var($_POST['default_dough_weight'] ?? 800, FILTER_VALIDATE_FLOAT);
        $defaultCount = filter_var($_POST['default_count'] ?? 1, FILTER_VALIDATE_INT);
        $ingredients = $_POST['ingredients'] ?? [];
        $inputMode = $_POST['input_mode'] ?? 'percentage';
        
        // Validate recipe name
        if (empty($name) || strlen($name) < 2) {
            $error = 'Recipe name must be at least 2 characters long.';
        } elseif (!preg_match('/^[a-zA-Z0-9\s\-_\.]+$/', $name)) {
            $error = 'Recipe name contains invalid characters. Use only letters, numbers, spaces, hyphens, underscores, and periods.';
        } elseif (empty($ingredients) || count($ingredients) < 2) {
            $error = 'At least 2 ingredients are required.';
        } elseif (count($ingredients) > 20) {
            $error = 'Maximum 20 ingredients allowed.';
        } elseif ($defaultDoughWeight === false || $defaultDoughWeight < 5 || $defaultDoughWeight > 32767) {
            $error = 'Default dough weight must be between 5g and 32,767g.';
        } elseif ($defaultCount === false || $defaultCount < 1 || $defaultCount > 100) {
            $error = 'Default count must be between 1 and 100.';
        } else {
            $validIngredients = [];
            $hasFlour = false;
            $totalPercentage = 0;
            
            // Process ingredients based on input mode
            if ($inputMode === 'weight') {
                // Weight-based input - convert to percentages
                $weightIngredients = [];
                foreach ($ingredients as $ingredient) {
                    $ingredientName = sanitizeString($ingredient['name'] ?? '', 100);
                    $weight = $ingredient['weight'] ?? '';
                    
                    if (empty($ingredientName)) {
                        continue;
                    }
                    
                    // Validate ingredient name
                    if (!preg_match('/^[a-zA-Z0-9\s\-_\.()]+$/', $ingredientName)) {
                        $error = "Ingredient '$ingredientName' contains invalid characters.";
                        break;
                    }
                    
                    // Validate weight
                    if (!validateWeight($weight)) {
                        $error = "Invalid weight for '$ingredientName'. Must be a positive number.";
                        break;
                    }
                    
                    $weightIngredients[] = [
                        'name' => $ingredientName,
                        'weight' => floatval($weight)
                    ];
                }
                
                if (!$error && !empty($weightIngredients)) {
                    try {
                        $validIngredients = convertWeightsToPercentages($weightIngredients);
                        $hasFlour = true; // Assume conversion was done with flour as base
                        foreach ($validIngredients as $ingredient) {
                            $totalPercentage += $ingredient['percentage'];
                        }
                    } catch (Exception $e) {
                        $error = $e->getMessage();
                    }
                }
            } else {
                // Percentage-based input (original logic)
                foreach ($ingredients as $ingredient) {
                    $ingredientName = sanitizeString($ingredient['name'] ?? '', 100);
                    $percentage = $ingredient['percentage'] ?? '';
                    
                    if (empty($ingredientName)) {
                        continue;
                    }
                    
                    // Validate ingredient name
                    if (!preg_match('/^[a-zA-Z0-9\s\-_\.()]+$/', $ingredientName)) {
                        $error = "Ingredient '$ingredientName' contains invalid characters.";
                        break;
                    }
                    
                    // Validate percentage
                    if (!validatePercentage($percentage)) {
                        $error = "Invalid percentage for '$ingredientName'. Must be a positive number.";
                        break;
                    }
                    
                    $percentage = floatval($percentage);
                    $totalPercentage += $percentage;
                    
                    $validIngredients[] = [
                        'name' => $ingredientName,
                        'percentage' => $percentage
                    ];
                    
                    // Check for flour at 100%
                    if (stripos($ingredientName, 'flour') !== false && abs($percentage - 100) < 0.01) {
                        $hasFlour = true;
                    }
                }
            }
            
            if (!$error) {
                if (empty($validIngredients)) {
                    $error = 'At least one valid ingredient is required.';
                } elseif (count($validIngredients) < 2) {
                    $error = 'At least 2 valid ingredients are required.';
                } elseif ($inputMode === 'percentage' && $totalPercentage > 1000) {
                    $error = 'Total percentage seems too high. Please check your values.';
                } elseif ($inputMode === 'percentage' && !$hasFlour) {
                    $error = 'Recipe should include flour at 100% (or adjust percentages accordingly).';
                } else {
                    try {
                        $recipeId = $calculator->addRecipe($name, $description, $validIngredients, $directions, $defaultDoughWeight, $defaultCount);
                        $message = "Recipe successfully added!";
                        $_POST = []; // Clear form
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Generate new token
                    } catch (Exception $e) {
                        $error = 'Database error occurred: ' . $e->getMessage();
                        error_log("Recipe add error for '$name': " . $e->getMessage());
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Recipe - Bakers Percentage Calculator</title>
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
        textarea {
            height: 80px;
            resize: vertical;
        }
        button {
            background-color: #8B4513;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover {
            background-color: #A0522D;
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
        .bulk-add-controls {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        .bulk-add-controls input[type="number"] {
            width: 60px;
            padding: 5px;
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
            .bulk-add-controls {
                flex-direction: column;
                align-items: stretch;
                gap: 5px;
            }
            .bulk-add-controls input[type="number"] {
                width: 100%;
            }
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
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .tips {
            background-color: #e8f4f8;
            padding: 20px;
            border-radius: 5px;
            margin-top: 30px;
        }
        .import-section {
            background-color: #f8f9fa;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
        }
        .import-section h3 {
            color: #8B4513;
            margin-top: 0;
            margin-bottom: 15px;
        }
        .file-input-wrapper {
            position: relative;
            display: inline-block;
            margin-bottom: 15px;
        }
        .file-input {
            display: none;
        }
        .file-input-button {
            background-color: #6c757d;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 10px;
        }
        .file-input-button:hover {
            background-color: #5a6268;
        }
        .file-name {
            color: #666;
            font-style: italic;
        }
        .import-button {
            background-color: #17a2b8;
            margin-top: 10px;
        }
        .import-button:hover {
            background-color: #138496;
        }
        .download-template {
            background-color: #28a745;
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 14px;
            display: inline-block;
            margin-bottom: 15px;
        }
        .download-template:hover {
            background-color: #218838;
            color: white;
            text-decoration: none;
        }
        .csv-format {
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            margin-top: 15px;
            font-family: monospace;
            font-size: 12px;
        }
        .error-message {
            white-space: pre-line;
            max-height: 200px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🍞 Add New Recipe</h1>
        
        <?php renderNavigation('add_recipe.php'); ?>
        
        <?php if ($message): ?>
            <div class="message success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <!-- CSV Import Section -->
        <div class="import-section">
            <h3>📁 Import Recipes from CSV</h3>
            <p>Upload a CSV file to import multiple recipes at once.</p>
            
            <a href="templates/download_template.php" class="download-template">📥 Download CSV Template</a>
            
            <form method="POST" enctype="multipart/form-data" id="csvForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                
                <div class="file-input-wrapper">
                    <input type="file" name="csv_file" id="csv_file" accept=".csv" class="file-input" required>
                    <button type="button" class="file-input-button" onclick="document.getElementById('csv_file').click()">
                        Choose CSV File
                    </button>
                    <span class="file-name" id="fileName">No file selected</span>
                </div>
                
                <br>
                <button type="submit" name="import_csv" class="import-button">Import Recipes</button>
            </form>
            
            <div class="csv-format">
                <strong>CSV Format:</strong><br>
                Recipe Name, Description, Default Weight (g), Default Count, Directions, Ingredient1:Percentage1, Ingredient2:Percentage2, ...<br><br>
                <strong>Example:</strong><br>
                Basic Bread, Simple white bread, 800, 2, "Mix ingredients. Knead 10 min.

Rise 1 hour in oiled bowl.

Shape loaf, rise 45 min.

Bake 375°F 30 min.", Bread Flour:100, Water:65, Salt:2, Yeast:1.5<br><br>
                <em>💡 Tip: Default weight is in grams per item, count is how many items typically made. Separate direction steps with blank lines for automatic numbering. Download the template above for ready-to-use examples!</em>
            </div>
        </div>
        
        <hr style="border: 1px solid #dee2e6; margin: 30px 0;">
        
        <!-- Manual Recipe Form -->
        <h3>✍️ Add Recipe Manually</h3>
        
        <form method="POST" id="recipeForm">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            
            <div class="form-group">
                <label for="input_mode">Input Mode:</label>
                <select name="input_mode" id="input_mode" onchange="toggleInputMode()">
                    <option value="percentage" <?= ($_POST['input_mode'] ?? 'percentage') === 'percentage' ? 'selected' : '' ?>>Baker's Percentages</option>
                    <option value="weight" <?= ($_POST['input_mode'] ?? 'percentage') === 'weight' ? 'selected' : '' ?>>Weights (grams)</option>
                </select>
                <small style="display: block; margin-top: 5px; color: #666;">
                    <span id="percentage-help" style="<?= ($_POST['input_mode'] ?? 'percentage') === 'weight' ? 'display: none;' : '' ?>">Enter percentages with flour as 100%</span>
                    <span id="weight-help" style="<?= ($_POST['input_mode'] ?? 'percentage') === 'percentage' ? 'display: none;' : '' ?>">Enter weights in grams - flour will be used as the base (100%)</span>
                </small>
            </div>
            
            <div class="form-group">
                <label for="name">Recipe Name:</label>
                <input type="text" name="name" id="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" 
                       maxlength="100" pattern="[a-zA-Z0-9\s\-_\.]+" 
                       title="Use only letters, numbers, spaces, hyphens, underscores, and periods" required>
            </div>
            
            <div class="form-group">
                <label for="description">Description (optional):</label>
                <textarea name="description" id="description" maxlength="1000"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="default_dough_weight">Standard Individual Dough Weight (grams):</label>
                <input type="number" name="default_dough_weight" id="default_dough_weight" 
                       value="<?= htmlspecialchars($_POST['default_dough_weight'] ?? '800') ?>" 
                       min="5" max="32767" step="1" required>
                <small style="display: block; margin-top: 5px; color: #666;">
                    Recommended weight for one unit (e.g., 800g for a large loaf, 300g for pizza dough, 600g for rolls)
                </small>
            </div>
            
            <div class="form-group">
                <label for="default_count">Standard Number of Items:</label>
                <input type="number" name="default_count" id="default_count" 
                       value="<?= htmlspecialchars($_POST['default_count'] ?? '1') ?>" 
                       min="1" max="100" step="1" required>
                <small style="display: block; margin-top: 5px; color: #666;">
                    How many items typically made with this recipe (e.g., 2 loaves, 4 pizza doughs, 8 rolls)
                </small>
            </div>
            
            <div class="form-group">
                <label for="directions">Directions (optional):</label>
                <textarea name="directions" id="directions" maxlength="5000" rows="8" 
                         placeholder="Enter baking directions. Separate steps with blank lines for automatic numbering.

Example:
Mix flour, water, and salt in a large bowl. Let rest 30 minutes.

Add yeast and knead for 10 minutes until smooth and elastic.

First rise: Place in oiled bowl, cover, rise 1 hour until doubled.

Shape into loaf, second rise 45 minutes. Bake 375°F for 30-35 minutes."><?= htmlspecialchars($_POST['directions'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label id="ingredients-label">Ingredients & Baker's Percentages:</label>
                <div id="ingredients">
                    <div class="ingredient-row">
                        <input type="text" name="ingredients[0][name]" placeholder="Ingredient name" value="Bread Flour" 
                               maxlength="100" pattern="[a-zA-Z0-9\s\-_\.()]+" 
                               title="Use only letters, numbers, spaces, and basic punctuation" required>
                        <input type="number" name="ingredients[0][percentage]" placeholder="%" step="0.01" 
                               min="0.01" max="10000" value="100" class="percentage-input" required>
                        <input type="number" name="ingredients[0][weight]" placeholder="grams" step="0.1" 
                               min="0.1" max="50000" value="500" class="weight-input" style="display: none;" required>
                        <button type="button" class="remove-btn" onclick="removeIngredient(this)">Remove</button>
                    </div>
                    <div class="ingredient-row">
                        <input type="text" name="ingredients[1][name]" placeholder="Ingredient name" value="Water" 
                               maxlength="100" pattern="[a-zA-Z0-9\s\-_\.()]+" 
                               title="Use only letters, numbers, spaces, and basic punctuation" required>
                        <input type="number" name="ingredients[1][percentage]" placeholder="%" step="0.01" 
                               min="0.01" max="10000" value="65" class="percentage-input" required>
                        <input type="number" name="ingredients[1][weight]" placeholder="grams" step="0.1" 
                               min="0.1" max="50000" value="325" class="weight-input" style="display: none;" required>
                        <button type="button" class="remove-btn" onclick="removeIngredient(this)">Remove</button>
                    </div>
                </div>
                
                <div class="bulk-add-controls">
                    <button type="button" class="add-ingredient" onclick="addIngredient()">Add 1 Ingredient</button>
                    <span>or</span>
                    <input type="number" id="bulk-add-count" min="1" max="15" value="3">
                    <button type="button" class="add-ingredient" onclick="addMultipleIngredients()">Add Multiple</button>
                </div>
            </div>
            
            <button type="submit">Save Recipe</button>
        </form>
        
        <div class="tips">
            <h3>Tips for Baker's Percentages:</h3>
            <ul>
                <li><strong>Flour is always 100%</strong> - This is your base ingredient</li>
                <li><strong>Water:</strong> Usually 60-80% for bread, 70%+ for pizza</li>
                <li><strong>Salt:</strong> Typically 2-2.5% of flour weight</li>
                <li><strong>Yeast:</strong> Usually 0.5-2% depending on fermentation time</li>
                <li><strong>Example:</strong> For 1000g flour → 650g water (65%), 20g salt (2%), 10g yeast (1%)</li>
            </ul>
        </div>
    </div>

    <script>
        let ingredientCount = 2;
        
        // Handle file selection display
        document.getElementById('csv_file').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'No file selected';
            document.getElementById('fileName').textContent = fileName;
        });
        
        function toggleInputMode() {
            const mode = document.getElementById('input_mode').value;
            const percentageInputs = document.querySelectorAll('.percentage-input');
            const weightInputs = document.querySelectorAll('.weight-input');
            const label = document.getElementById('ingredients-label');
            const percentageHelp = document.getElementById('percentage-help');
            const weightHelp = document.getElementById('weight-help');
            
            if (mode === 'weight') {
                percentageInputs.forEach(input => {
                    input.style.display = 'none';
                    input.removeAttribute('required');
                });
                weightInputs.forEach(input => {
                    input.style.display = 'block';
                    input.setAttribute('required', 'required');
                });
                label.textContent = 'Ingredients & Weights (grams):';
                percentageHelp.style.display = 'none';
                weightHelp.style.display = 'block';
            } else {
                percentageInputs.forEach(input => {
                    input.style.display = 'block';
                    input.setAttribute('required', 'required');
                });
                weightInputs.forEach(input => {
                    input.style.display = 'none';
                    input.removeAttribute('required');
                });
                label.textContent = 'Ingredients & Baker\'s Percentages:';
                percentageHelp.style.display = 'block';
                weightHelp.style.display = 'none';
            }
        }
        
        function addIngredient() {
            const container = document.getElementById('ingredients');
            const mode = document.getElementById('input_mode').value;
            const div = document.createElement('div');
            div.className = 'ingredient-row';
            
            const percentageStyle = mode === 'weight' ? 'style="display: none;"' : '';
            const weightStyle = mode === 'percentage' ? 'style="display: none;"' : '';
            const percentageRequired = mode === 'percentage' ? 'required' : '';
            const weightRequired = mode === 'weight' ? 'required' : '';
            
            div.innerHTML = `
                <input type="text" name="ingredients[${ingredientCount}][name]" placeholder="Ingredient name" 
                       maxlength="100" pattern="[a-zA-Z0-9\\s\\-_\\.()+]+" 
                       title="Use only letters, numbers, spaces, and basic punctuation" required>
                <input type="number" name="ingredients[${ingredientCount}][percentage]" placeholder="%" 
                       step="0.01" min="0.01" max="10000" class="percentage-input" ${percentageStyle} ${percentageRequired}>
                <input type="number" name="ingredients[${ingredientCount}][weight]" placeholder="grams" 
                       step="0.1" min="0.1" max="50000" class="weight-input" ${weightStyle} ${weightRequired}>
                <button type="button" class="remove-btn" onclick="removeIngredient(this)">Remove</button>
            `;
            container.appendChild(div);
            ingredientCount++;
        }
        
        function addMultipleIngredients() {
            const count = parseInt(document.getElementById('bulk-add-count').value);
            if (count < 1 || count > 15) {
                alert('Please enter a number between 1 and 15');
                return;
            }
            
            for (let i = 0; i < count; i++) {
                addIngredient();
            }
        }
        
        function removeIngredient(button) {
            const container = document.getElementById('ingredients');
            if (container.children.length > 2) {
                button.parentElement.remove();
            } else {
                alert('You need at least 2 ingredients.');
            }
        }
        
        // Initialize the correct input mode on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleInputMode();
        });
    </script>
</body>
</html>