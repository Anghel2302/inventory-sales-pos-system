<?php
/*
 * System configuration: name, colors, menu, roles, settings and the
 * simple record screens handled by manage.php.
 */
$APP = [
    'name'    => 'Inventory and Sales System',
    'tagline' => 'Point of Sale & Inventory',
    'icon'    => 'cart4',
    'color'   => '#1b4332',
    'color2'  => '#2d6a4f',
    'roles'   => ['Admin', 'Cashier'],
    'menu'    => [
        ['dashboard.php', 'speedometer2', 'Dashboard'],
        ['pos.php', 'cart4', 'POS / Checkout', ['Cashier']],
        ['sales.php', 'receipt', 'Sales', ['Cashier']],
        'Inventory',
        ['manage.php?e=products', 'box-seam', 'Products', ['Admin']],
        ['stock.php', 'box-arrow-in-down', 'Stock In / Adjust', ['Admin']],
        ['manage.php?e=categories', 'tags', 'Categories', ['Admin']],
        ['manage.php?e=suppliers', 'truck', 'Suppliers', ['Admin']],
        ['reports.php', 'bar-chart', 'Reports', ['Admin']],
    ],
    'settings' => [
        'system_name'    => ['label' => 'Store Name'],
        'store_address'  => ['label' => 'Store Address'],
        'vat_rate'       => ['label' => 'VAT Rate (%)', 'type' => 'decimal', 'help' => 'Prices are VAT-inclusive. Set to 0 if the store is not VAT-registered.'],
        'receipt_footer' => ['label' => 'Receipt Footer Message'],
    ],
];

$ENTITIES = [
    'products' => [
        'table' => 'products', 'title' => 'Products', 'singular' => 'Product', 'roles' => ['Admin'],
        'order' => 'name',
        'delete_check' => ['sale_items' => 'product_id', 'stock_movements' => 'product_id'],
        'fields' => [
            'barcode'       => ['label' => 'Barcode / Code', 'required' => true, 'unique' => true, 'list' => true, 'col' => 4],
            'name'          => ['label' => 'Product Name', 'required' => true, 'list' => true, 'col' => 8],
            'category_id'   => ['label' => 'Category', 'type' => 'select', 'sql' => 'SELECT id, name AS label FROM categories ORDER BY name', 'list' => true, 'col' => 4],
            'unit'          => ['label' => 'Unit', 'required' => true, 'default' => 'pc', 'list' => true, 'col' => 2, 'placeholder' => 'pc'],
            'cost_price'    => ['label' => 'Cost Price', 'type' => 'decimal', 'required' => true, 'min' => 0, 'money' => true, 'col' => 3],
            'selling_price' => ['label' => 'Selling Price', 'type' => 'decimal', 'required' => true, 'min' => 0, 'money' => true, 'list' => true, 'col' => 3],
            'stock'         => ['label' => 'Stock', 'type' => 'number', 'readonly' => true, 'list' => true, 'col' => 3, 'help' => 'Change stock in Stock In / Adjust.'],
            'reorder_level' => ['label' => 'Reorder Level', 'type' => 'number', 'required' => true, 'min' => 0, 'default' => 5, 'col' => 3],
            'status'        => ['label' => 'Status', 'type' => 'select', 'options' => ['Active', 'Inactive'], 'default' => 'Active', 'list' => true, 'col' => 3,
                                'badges' => ['Active' => 'success', 'Inactive' => 'secondary']],
        ],
        'validate' => function ($d, $id) {
            return (isset($d['selling_price'], $d['cost_price']) && $d['selling_price'] < $d['cost_price'])
                ? ['Selling price is lower than cost price.'] : [];
        },
    ],
    'categories' => [
        'table' => 'categories', 'title' => 'Categories', 'singular' => 'Category', 'roles' => ['Admin'],
        'order' => 'name', 'delete_check' => ['products' => 'category_id'],
        'fields' => ['name' => ['label' => 'Category Name', 'required' => true, 'unique' => true, 'list' => true, 'col' => 12]],
    ],
    'suppliers' => [
        'table' => 'suppliers', 'title' => 'Suppliers', 'singular' => 'Supplier', 'roles' => ['Admin'],
        'order' => 'name', 'delete_check' => ['stock_movements' => 'supplier_id'],
        'fields' => [
            'name'           => ['label' => 'Supplier Name', 'required' => true, 'list' => true],
            'contact_person' => ['label' => 'Contact Person', 'list' => true],
            'contact_no'     => ['label' => 'Contact No.', 'type' => 'tel', 'list' => true],
            'address'        => ['label' => 'Address', 'list' => true],
        ],
    ],
];
