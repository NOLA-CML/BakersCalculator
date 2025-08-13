-- Cooking Recipe Calculator Database Setup
-- This script creates a fresh database with all required tables and default data
-- Usage: mysql -u username -p < setup_database.sql

-- Create database (uncomment if needed)
-- CREATE DATABASE IF NOT EXISTS cooking;
-- USE cooking;

-- Drop tables if they exist (for clean reinstall)
DROP TABLE IF EXISTS recipe_audit_log;
DROP TABLE IF EXISTS ingredients;
DROP TABLE IF EXISTS recipes;
DROP TABLE IF EXISTS editor_sessions;

-- Create recipes table
CREATE TABLE recipes (
    id INT(11) NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    default_dough_weight SMALLINT DEFAULT 800,
    default_count INT DEFAULT 1,
    directions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create ingredients table with versioning support
CREATE TABLE ingredients (
    id INT(11) NOT NULL AUTO_INCREMENT,
    recipe_id INT(11),
    ingredient_name VARCHAR(255) NOT NULL,
    baker_percentage DECIMAL(6,2) NOT NULL,
    version INT(11) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1,
    updated_by VARCHAR(100) DEFAULT 'system',
    change_notes TEXT NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
    INDEX idx_recipe_version (recipe_id, version),
    INDEX idx_active (recipe_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create audit log table for tracking changes
CREATE TABLE recipe_audit_log (
    id INT(11) NOT NULL AUTO_INCREMENT,
    recipe_id INT(11),
    action VARCHAR(50) NOT NULL,
    old_version INT(11),
    new_version INT(11),
    updated_by VARCHAR(100),
    change_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
    INDEX idx_recipe_action (recipe_id, action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create editor sessions table for authentication
CREATE TABLE editor_sessions (
    id INT(11) NOT NULL AUTO_INCREMENT,
    session_id VARCHAR(128) NOT NULL UNIQUE,
    editor_id VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    PRIMARY KEY (id),
    INDEX idx_session_id (session_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample recipes with proper baker's percentages

-- Basic White Bread
INSERT INTO recipes (name, description, default_dough_weight, default_count, directions) VALUES 
('Basic White Bread', 'Simple everyday white bread perfect for sandwiches', 800, 2, 'Mix all ingredients in bowl. Knead 8-10 minutes until smooth.

First rise 1 hour in oiled bowl until doubled.

Shape into loaf and place in pan. Second rise 45 minutes.

Bake at 375°F for 30-35 minutes until golden brown.');

SET @recipe_id = LAST_INSERT_ID();
INSERT INTO ingredients (recipe_id, ingredient_name, baker_percentage, version, updated_by) VALUES
(@recipe_id, 'Bread Flour', 100.00, 1, 'system'),
(@recipe_id, 'Water', 65.00, 1, 'system'),
(@recipe_id, 'Salt', 2.00, 1, 'system'),
(@recipe_id, 'Active Dry Yeast', 1.50, 1, 'system');

-- Pizza Dough
INSERT INTO recipes (name, description, default_dough_weight, default_count, directions) VALUES 
('Pizza Dough', 'Classic pizza dough with olive oil for flexibility', 300, 4, 'Combine flour, water, salt, yeast in mixer. Mix 2 minutes, add olive oil. Mix 5 more minutes.

Bulk ferment 2 hours with stretch and folds every 30 minutes.

Divide and shape into balls. Cold ferment 24-72 hours in fridge.

Bring to room temp before stretching and using.');

SET @recipe_id = LAST_INSERT_ID();
INSERT INTO ingredients (recipe_id, ingredient_name, baker_percentage, version, updated_by) VALUES
(@recipe_id, 'Bread Flour', 100.00, 1, 'system'),
(@recipe_id, 'Water', 70.00, 1, 'system'),
(@recipe_id, 'Salt', 2.50, 1, 'system'),
(@recipe_id, 'Active Dry Yeast', 0.75, 1, 'system'),
(@recipe_id, 'Olive Oil', 3.00, 1, 'system');

-- Sourdough Bread
INSERT INTO recipes (name, description, default_dough_weight, default_count, directions) VALUES 
('Sourdough Bread', 'Traditional sourdough with natural starter', 900, 2, 'Autolyse flour and water 30 minutes.

Add starter and salt, mix well by hand.

Bulk ferment 4-5 hours with 4 sets of coil folds every 30 min.

Pre-shape, rest 20 minutes. Final shape into boule.

Proof overnight in fridge. Bake in Dutch oven at 450°F.');

SET @recipe_id = LAST_INSERT_ID();
INSERT INTO ingredients (recipe_id, ingredient_name, baker_percentage, version, updated_by) VALUES
(@recipe_id, 'Bread Flour', 100.00, 1, 'system'),
(@recipe_id, 'Water', 75.00, 1, 'system'),
(@recipe_id, 'Sourdough Starter', 20.00, 1, 'system'),
(@recipe_id, 'Salt', 2.20, 1, 'system');

-- Enriched Dough (for rolls, brioche, etc.)
INSERT INTO recipes (name, description, default_dough_weight, default_count, directions) VALUES 
('Enriched Dough', 'Rich dough with eggs and butter for rolls and sweet breads', 600, 8, 'Mix dry ingredients in bowl.

Add eggs and water, mix until shaggy dough forms.

Add soft butter gradually while mixing until smooth and elastic, 10-12 minutes.

Rise until doubled in size. Shape as desired.

Final proof until puffy. Bake at 350°F until golden.');

SET @recipe_id = LAST_INSERT_ID();
INSERT INTO ingredients (recipe_id, ingredient_name, baker_percentage, version, updated_by) VALUES
(@recipe_id, 'Bread Flour', 100.00, 1, 'system'),
(@recipe_id, 'Water', 50.00, 1, 'system'),
(@recipe_id, 'Eggs', 18.00, 1, 'system'),
(@recipe_id, 'Butter', 15.00, 1, 'system'),
(@recipe_id, 'Sugar', 8.00, 1, 'system'),
(@recipe_id, 'Salt', 2.00, 1, 'system'),
(@recipe_id, 'Active Dry Yeast', 2.00, 1, 'system');

-- Whole Wheat Bread
INSERT INTO recipes (name, description, default_dough_weight, default_count, directions) VALUES 
('Whole Wheat Bread', 'Healthy whole wheat bread with honey', 800, 2, 'Mix flours, add water and honey, autolyse 20 minutes.

Add yeast, salt, and olive oil. Knead 10 minutes until smooth.

Rise 1.5 hours in oiled bowl until doubled.

Shape into loaf, rise 1 hour until puffy.

Bake 375°F for 35-40 minutes. Cool completely before slicing.');

SET @recipe_id = LAST_INSERT_ID();
INSERT INTO ingredients (recipe_id, ingredient_name, baker_percentage, version, updated_by) VALUES
(@recipe_id, 'Whole Wheat Flour', 70.00, 1, 'system'),
(@recipe_id, 'Bread Flour', 30.00, 1, 'system'),
(@recipe_id, 'Water', 78.00, 1, 'system'),
(@recipe_id, 'Honey', 5.00, 1, 'system'),
(@recipe_id, 'Salt', 2.20, 1, 'system'),
(@recipe_id, 'Active Dry Yeast', 1.80, 1, 'system'),
(@recipe_id, 'Olive Oil', 2.00, 1, 'system');

-- Create a view for easy recipe browsing with ingredient counts
CREATE VIEW recipe_summary AS
SELECT 
    r.id,
    r.name,
    r.description,
    r.created_at,
    COUNT(i.id) as ingredient_count,
    SUM(i.baker_percentage) as total_percentage
FROM recipes r
LEFT JOIN ingredients i ON r.id = i.recipe_id AND i.is_active = 1
GROUP BY r.id, r.name, r.description, r.created_at
ORDER BY r.name;

-- Insert initial audit log entries for the sample recipes
INSERT INTO recipe_audit_log (recipe_id, action, old_version, new_version, updated_by, change_notes)
SELECT id, 'create', NULL, 1, 'system', 'Initial recipe creation' FROM recipes;

-- Display setup completion message
SELECT 'Database setup completed successfully!' as message;
SELECT 'Sample recipes created:' as info;
SELECT name, description FROM recipes ORDER BY id;