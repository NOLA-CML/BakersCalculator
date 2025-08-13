<?php
define('APP_ACCESS', true);

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="recipe_template.csv"');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');

// Create CSV template content
$csvContent = [
    // Header row
    ['Recipe Name', 'Description', 'Default Weight (g)', 'Default Count', 'Directions', 'Ingredient 1', 'Ingredient 2', 'Ingredient 3', 'Ingredient 4', 'Ingredient 5', 'Ingredient 6', 'Ingredient 7', 'Ingredient 8', 'Ingredient 9', 'Ingredient 10'],
    
    // Example recipes
    ['Basic White Bread', 'Simple everyday white bread', '800', '2', 'Mix all ingredients in bowl. Knead 8-10 minutes until smooth.

First rise 1 hour in oiled bowl until doubled.

Shape into loaf and place in pan. Second rise 45 minutes.

Bake at 375°F for 30-35 minutes until golden brown.', 'Bread Flour:100', 'Water:65', 'Salt:2', 'Yeast:1.5', '', '', '', '', '', ''],
    ['Pizza Dough', 'Classic pizza dough with olive oil', '300', '4', 'Combine flour, water, salt, yeast in mixer. Mix 2 minutes, add olive oil. Mix 5 more minutes.

Bulk ferment 2 hours with stretch and folds every 30 minutes.

Divide and shape into balls. Cold ferment 24-72 hours in fridge.

Bring to room temp before stretching and using.', 'Bread Flour:100', 'Water:70', 'Salt:2.5', 'Yeast:0.75', 'Olive Oil:3', '', '', '', '', ''],
    ['Sourdough Bread', 'Traditional sourdough with starter', '900', '2', 'Autolyse flour and water 30 minutes.

Add starter and salt, mix well by hand.

Bulk ferment 4-5 hours with 4 sets of coil folds every 30 min.

Pre-shape, rest 20 minutes. Final shape into boule.

Proof overnight in fridge. Bake in Dutch oven at 450°F.', 'Bread Flour:100', 'Water:75', 'Sourdough Starter:20', 'Salt:2.2', '', '', '', '', '', ''],
    ['Enriched Dough', 'Rich dough with eggs and butter', '600', '8', 'Mix dry ingredients in bowl.

Add eggs and water, mix until shaggy dough forms.

Add soft butter gradually while mixing until smooth and elastic, 10-12 minutes.

Rise until doubled in size. Shape as desired.

Final proof until puffy. Bake at 350°F until golden.', 'Bread Flour:100', 'Water:50', 'Eggs:18', 'Butter:15', 'Sugar:8', 'Salt:2', 'Yeast:2', '', '', ''],
    ['Whole Wheat Bread', 'Healthy whole wheat bread', '800', '2', 'Mix flours, add water and honey, autolyse 20 minutes.

Add yeast, salt, and olive oil. Knead 10 minutes until smooth.

Rise 1.5 hours in oiled bowl until doubled.

Shape into loaf, rise 1 hour until puffy.

Bake 375°F for 35-40 minutes. Cool completely before slicing.', 'Whole Wheat Flour:70', 'Bread Flour:30', 'Water:78', 'Honey:5', 'Salt:2.2', 'Yeast:1.8', 'Olive Oil:2', '', '', ''],
    
    // Empty rows for user input
    ['', '', '', '', '', '', '', '', '', '', '', '', '', '', ''],
    ['', '', '', '', '', '', '', '', '', '', '', '', '', '', ''],
    ['', '', '', '', '', '', '', '', '', '', '', '', '', '', ''],
    ['', '', '', '', '', '', '', '', '', '', '', '', '', '', ''],
    ['', '', '', '', '', '', '', '', '', '', '', '', '', '', '']
];

// Output CSV
$output = fopen('php://output', 'w');

foreach ($csvContent as $row) {
    fputcsv($output, $row);
}

fclose($output);
exit;
?>