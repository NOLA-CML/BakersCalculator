-- Cooking Recipe Calculator Database Schema
-- Contains only table structure, indexes, and views (no sample data)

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

SELECT 'Database schema created successfully!' as message;