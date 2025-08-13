# 🍞 Baker's Percentage Calculator

A PHP web application for storing and converting bread baking recipes using baker's percentage calculations. This tool helps bakers scale recipes up or down based on desired dough weight and quantity.

## Features

- **Recipe Management**: Store recipes with versioned ingredient lists and instructions
- **Baker's Percentage Conversion**: Convert recipes based on target dough weight and quantity
- **Version Control**: Track recipe changes over time with full audit history
- **Authentication**: Secure admin panel for recipe editing
- **Responsive Design**: Mobile-friendly interface

## How It Works

Baker's percentage expresses each ingredient as a percentage of the total flour weight. This calculator:

1. Takes your desired individual dough weight (e.g., 800g for a loaf) and quantity
2. Calculates the total flour needed for your batch
3. Scales all other ingredients proportionally using their baker's percentages
4. Provides exact weights for all ingredients

**Example**: For 2 loaves at 800g each = 1600g total dough needed

![Screenshot of page in use](image.png)

## Installation

### Requirements

- PHP 7.4 or higher
- MySQL/MariaDB
- Web server (Apache/Nginx)

### Setup

1. Clone the repository:
   ```bash
   git clone https://github.com/NOLA-CML/BakersCalculator.git
   cd BakersCalculator
   ```

2. Configure your database connection in `config/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'baking_calculator');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

3. Import the database schema:
   ```bash
   mysql -u your_username -p baking_calculator < database/schema.sql
   ```

4. Set up initial recipes (optional):
   ```bash
   mysql -u your_username -p baking_calculator < database/setup_database.sql
   ```

5. Configure your web server to serve the application from the project directory.

## Usage

### For Bakers

1. Visit the main page and select a recipe
2. Enter your desired dough weight per item (e.g., 800g for a large loaf)
3. Specify how many items you want to make
4. Click "Calculate Ingredients" to get exact measurements

### For Recipe Managers

Access the admin panel at `/auth.php` to:

- Add new recipes with ingredients and instructions
- Edit existing recipes (creates new versions automatically)
- View recipe version history
- Compare different versions of recipes
- Download recipe templates

## Project Structure

```
BakersCalculator/
├── classes/
│   ├── BakingCalculator.php    # Core calculation logic
│   ├── Database.php            # Database connection
│   └── RecipeAuth.php          # Authentication handling
├── config/
│   └── config.php              # Database configuration
├── database/
│   ├── schema.sql              # Database structure
│   └── setup_database.sql      # Sample data
├── includes/
│   ├── bootstrap.php           # Application bootstrap
│   └── navigation.php          # Navigation components
├── admin/                      # Admin interface files
├── templates/                  # Template files
├── index.php                   # Main calculator interface
├── add_recipe.php             # Add new recipes
└── auth.php                   # Authentication page
```

## Database Schema

The application uses four main tables:

- **recipes**: Store recipe metadata (name, description, directions)
- **ingredients**: Versioned ingredient lists with baker's percentages
- **recipe_audit_log**: Track all changes to recipes
- **editor_sessions**: Manage authenticated sessions

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Support

For support or questions, please open an issue on GitHub.

## Acknowledgments

Developed with assistance from Claude AI