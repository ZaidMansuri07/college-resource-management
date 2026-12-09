<?php
/**
 * Admin: equipment inventory (projectors, PCs, smart boards, ACs …) with location, condition and warranty.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Equipment inventory';
include __DIR__ . '/../includes/header.php';

if (($_GET['action'] ?? 'list') === 'list') {
    $byStatus = \App\Services\Container::utilisation()->assetsByStatus();
    echo '<div class="stats">';
    foreach (['working' => 'Working', 'needs_repair' => 'Needs repair', 'under_repair' => 'Under repair', 'retired' => 'Retired'] as $k => $l) {
        echo '<div class="stat"><b>' . (int)$byStatus[$k] . '</b><span>' . e($l) . '</span></div>';
    }
    echo '</div>';
}

crud([
    'table' => 'assets', 'title' => 'Equipment', 'singular' => 'Equipment item',
    'fields' => [
        'asset_tag' => ['label' => 'Asset tag (unique)', 'required' => true],
        'name' => ['label' => 'Name / model', 'required' => true],
        'category' => ['label' => 'Category', 'type' => 'select', 'required' => true, 'options' => array_combine(
            $c = ['Projector', 'Smart board', 'Computer', 'Air conditioner', 'Networking', 'Audio', 'Lab instrument', 'Furniture', 'Other'], $c)],
        'classroom_id' => ['label' => 'Located in', 'type' => 'select', 'options' => "SELECT id, name FROM classrooms ORDER BY name"],
        'status' => ['label' => 'Condition', 'type' => 'select', 'required' => true, 'default' => 'working',
            'options' => ['working' => 'Working', 'needs_repair' => 'Needs repair', 'under_repair' => 'Under repair', 'retired' => 'Retired']],
        'purchase_date' => ['label' => 'Purchase date', 'type' => 'date'],
        'warranty_until' => ['label' => 'Warranty until', 'type' => 'date'],
        'cost' => ['label' => 'Cost (₹)', 'type' => 'number'],
        'notes' => ['label' => 'Notes'],
    ],
    'columns' => ['asset_tag' => 'Tag', 'name' => 'Name', 'category' => 'Category', 'room' => 'Location', 'status_label' => 'Condition', 'warranty' => 'Warranty until'],
    'list_sql' => "SELECT a.id, a.asset_tag, a.name, a.category, COALESCE(c.name, 'Store room') AS room,
                   REPLACE(CONCAT(UPPER(LEFT(a.status, 1)), SUBSTRING(a.status, 2)), '_', ' ') AS status_label,
                   COALESCE(DATE_FORMAT(a.warranty_until, '%d %b %Y'), '-') AS warranty
                   FROM assets a LEFT JOIN classrooms c ON c.id = a.classroom_id ORDER BY a.asset_tag",
]);
include __DIR__ . '/../includes/footer.php';
