<?php

class BakingCalculator {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function getRecipes() {
        $stmt = $this->db->query("SELECT * FROM recipes ORDER BY name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getRecipe($id) {
        $stmt = $this->db->prepare("SELECT * FROM recipes WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getIngredients($recipeId, $version = null) {
        if ($version !== null) {
            // Get specific version
            $stmt = $this->db->prepare("SELECT * FROM ingredients WHERE recipe_id = ? AND version = ? ORDER BY baker_percentage DESC");
            $stmt->execute([$recipeId, $version]);
        } else {
            // Get active version only
            $stmt = $this->db->prepare("SELECT * FROM ingredients WHERE recipe_id = ? AND is_active = TRUE ORDER BY baker_percentage DESC");
            $stmt->execute([$recipeId]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function convertFromTotalWeight($recipeId, $totalWeight) {
        $ingredients = $this->getIngredients($recipeId);
        $totalPercentage = 0;
        $convertedIngredients = [];
        
        // Calculate sum of all percentages
        foreach ($ingredients as $ingredient) {
            $totalPercentage += $ingredient['baker_percentage'];
        }
        
        // Calculate conversion factor
        $conversionFactor = $totalWeight / $totalPercentage;
        
        // Calculate actual weights using conversion factor
        foreach ($ingredients as $ingredient) {
            $actualWeight = $ingredient['baker_percentage'] * $conversionFactor;
            $convertedIngredients[] = [
                'name' => $ingredient['ingredient_name'],
                'percentage' => $ingredient['baker_percentage'],
                'weight' => round($actualWeight, 2)
            ];
        }
        
        return $convertedIngredients;
    }
    
    public function convertFromDoughWeight($recipeId, $doughWeight, $count = 1) {
        $totalDoughNeeded = $doughWeight * $count;
        $ingredients = $this->convertFromTotalWeight($recipeId, $totalDoughNeeded);
        
        return [
            'ingredients' => $ingredients,
            'total_weight' => $totalDoughNeeded,
            'individual_weight' => $doughWeight,
            'count' => $count
        ];
    }
    
    public function convertToBakersPercentage($ingredients, $baseIngredientWeight) {
        $bakerPercentages = [];
        
        foreach ($ingredients as $name => $weight) {
            $percentage = ($weight / $baseIngredientWeight) * 100;
            $bakerPercentages[] = [
                'name' => $name,
                'weight' => $weight,
                'percentage' => round($percentage, 2)
            ];
        }
        
        return $bakerPercentages;
    }
    
    public function calculateTotalDoughWeight($recipeId, $desiredTotalWeight) {
        $ingredients = $this->convertFromTotalWeight($recipeId, $desiredTotalWeight);
        $totalWeight = 0;
        
        foreach ($ingredients as $ingredient) {
            $totalWeight += $ingredient['weight'];
        }
        
        return round($totalWeight, 2);
    }
    
    public function addRecipe($name, $description, $ingredients, $directions = '', $defaultDoughWeight = 800, $defaultCount = 1, $updatedBy = 'system') {
        $this->db->beginTransaction();
        
        try {
            $stmt = $this->db->prepare("INSERT INTO recipes (name, description, directions, default_dough_weight, default_count) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $directions, $defaultDoughWeight, $defaultCount]);
            $recipeId = $this->db->lastInsertId();
            
            $stmt = $this->db->prepare("INSERT INTO ingredients (recipe_id, ingredient_name, baker_percentage, version, is_active, updated_by) VALUES (?, ?, ?, 1, TRUE, ?)");
            
            foreach ($ingredients as $ingredient) {
                $stmt->execute([$recipeId, $ingredient['name'], $ingredient['percentage'], $updatedBy]);
            }
            
            // Add audit log entry
            $this->addAuditLog($recipeId, 'create', null, 1, $updatedBy, 'Recipe created');
            
            $this->db->commit();
            return $recipeId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    
    public function updateRecipeBasicInfo($recipeId, $name = null, $description = null, $directions = null, $defaultDoughWeight = null, $defaultCount = null) {
        $updates = [];
        $values = [];
        
        if ($name !== null) {
            $updates[] = "name = ?";
            $values[] = $name;
        }
        if ($description !== null) {
            $updates[] = "description = ?";
            $values[] = $description;
        }
        if ($directions !== null) {
            $updates[] = "directions = ?";
            $values[] = $directions;
        }
        if ($defaultDoughWeight !== null) {
            $updates[] = "default_dough_weight = ?";
            $values[] = $defaultDoughWeight;
        }
        if ($defaultCount !== null) {
            $updates[] = "default_count = ?";
            $values[] = $defaultCount;
        }
        
        if (!empty($updates)) {
            $values[] = $recipeId;
            $sql = "UPDATE recipes SET " . implode(", ", $updates) . " WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($values);
        }
    }
    
    public function updateRecipePercentages($recipeId, $newIngredients, $updatedBy, $changeNotes = '') {
        $this->db->beginTransaction();
        
        try {
            // Get current version
            $currentVersion = $this->getCurrentVersion($recipeId);
            $newVersion = $currentVersion + 1;
            
            // Deactivate current version
            $stmt = $this->db->prepare("UPDATE ingredients SET is_active = FALSE WHERE recipe_id = ? AND is_active = TRUE");
            $stmt->execute([$recipeId]);
            
            // Insert new version
            $stmt = $this->db->prepare("INSERT INTO ingredients (recipe_id, ingredient_name, baker_percentage, version, is_active, updated_by, change_notes) VALUES (?, ?, ?, ?, TRUE, ?, ?)");
            
            foreach ($newIngredients as $ingredient) {
                $stmt->execute([$recipeId, $ingredient['name'], $ingredient['percentage'], $newVersion, $updatedBy, $changeNotes]);
            }
            
            // Add audit log entry
            $this->addAuditLog($recipeId, 'update', $currentVersion, $newVersion, $updatedBy, $changeNotes);
            
            $this->db->commit();
            return $newVersion;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    
    public function getRecipeVersions($recipeId) {
        $stmt = $this->db->prepare("
            SELECT DISTINCT version, updated_by, created_at, is_active, change_notes
            FROM ingredients 
            WHERE recipe_id = ? 
            ORDER BY version DESC
        ");
        $stmt->execute([$recipeId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCurrentVersion($recipeId) {
        $stmt = $this->db->prepare("SELECT MAX(version) as max_version FROM ingredients WHERE recipe_id = ?");
        $stmt->execute([$recipeId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['max_version'] ?? 1;
    }
    
    public function revertToVersion($recipeId, $targetVersion, $updatedBy) {
        $this->db->beginTransaction();
        
        try {
            // Check if target version exists
            $targetIngredients = $this->getIngredients($recipeId, $targetVersion);
            if (empty($targetIngredients)) {
                throw new Exception("Version $targetVersion not found");
            }
            
            $currentVersion = $this->getCurrentVersion($recipeId);
            $newVersion = $currentVersion + 1;
            
            // Deactivate current version
            $stmt = $this->db->prepare("UPDATE ingredients SET is_active = FALSE WHERE recipe_id = ? AND is_active = TRUE");
            $stmt->execute([$recipeId]);
            
            // Copy target version as new version
            $stmt = $this->db->prepare("INSERT INTO ingredients (recipe_id, ingredient_name, baker_percentage, version, is_active, updated_by) VALUES (?, ?, ?, ?, TRUE, ?)");
            
            foreach ($targetIngredients as $ingredient) {
                $stmt->execute([$recipeId, $ingredient['ingredient_name'], $ingredient['baker_percentage'], $newVersion, $updatedBy]);
            }
            
            // Add audit log entry
            $this->addAuditLog($recipeId, 'revert', $currentVersion, $newVersion, $updatedBy, "Reverted to version $targetVersion");
            
            $this->db->commit();
            return $newVersion;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    
    public function getAuditLog($recipeId) {
        $stmt = $this->db->prepare("
            SELECT * FROM recipe_audit_log 
            WHERE recipe_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$recipeId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function addAuditLog($recipeId, $action, $oldVersion, $newVersion, $updatedBy, $changeNotes) {
        $stmt = $this->db->prepare("
            INSERT INTO recipe_audit_log (recipe_id, action, old_version, new_version, updated_by, change_notes) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$recipeId, $action, $oldVersion, $newVersion, $updatedBy, $changeNotes]);
    }
    
    public function compareVersions($recipeId, $version1, $version2) {
        $ingredients1 = $this->getIngredients($recipeId, $version1);
        $ingredients2 = $this->getIngredients($recipeId, $version2);
        
        $comparison = [
            'version1' => $version1,
            'version2' => $version2,
            'changes' => []
        ];
        
        // Create lookup arrays
        $lookup1 = [];
        $lookup2 = [];
        
        foreach ($ingredients1 as $ing) {
            $lookup1[$ing['ingredient_name']] = $ing['baker_percentage'];
        }
        
        foreach ($ingredients2 as $ing) {
            $lookup2[$ing['ingredient_name']] = $ing['baker_percentage'];
        }
        
        // Find all ingredient names
        $allIngredients = array_unique(array_merge(array_keys($lookup1), array_keys($lookup2)));
        
        foreach ($allIngredients as $ingredient) {
            $percentage1 = $lookup1[$ingredient] ?? null;
            $percentage2 = $lookup2[$ingredient] ?? null;
            
            if ($percentage1 === null) {
                $comparison['changes'][] = [
                    'ingredient' => $ingredient,
                    'type' => 'added',
                    'old_percentage' => null,
                    'new_percentage' => $percentage2
                ];
            } elseif ($percentage2 === null) {
                $comparison['changes'][] = [
                    'ingredient' => $ingredient,
                    'type' => 'removed',
                    'old_percentage' => $percentage1,
                    'new_percentage' => null
                ];
            } elseif ($percentage1 != $percentage2) {
                $comparison['changes'][] = [
                    'ingredient' => $ingredient,
                    'type' => 'modified',
                    'old_percentage' => $percentage1,
                    'new_percentage' => $percentage2
                ];
            }
        }
        
        return $comparison;
    }
}