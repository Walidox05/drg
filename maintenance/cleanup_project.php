<?php
/**
 * Project Cleanup and Organization Script
 * This script helps organize and clean up the droguerie project
 */

echo "<h2>🧹 Project Cleanup and Organization</h2>";

// Define the clean project structure
$cleanStructure = [
    'core' => [
        'index.php',
        'login.php', 
        'logout.php',
        'products.php',
        'sales.php',
        'credits.php',
        'expenses.php',
        'reports.php',
        'settings.php',
        'contacts.php',
        'print_sale.php',
        'add_sale.php',
        'add_payment.php',
        'add_expense.php',
        'add_credit.php',
        'edit_credit.php',
        'delete_credit.php',
        'delete_expense.php',
        'export_excel.php',
        'export_pdf.php'
    ],
    'config' => [
        'database.php',
        'constants.php'
    ],
    'includes' => [
        'functions.php',
        'security.php',
        'header.php',
        'footer.php'
    ],
    'api' => [
        'update_theme.php',
        'get_products.php',
        'get_sales.php'
    ],
    'uploads' => [
        'products/',
        'temp/'
    ],
    'logs' => [
        'error.log',
        'access.log'
    ],
    'database' => [
        'database_complete.sql',
        'database_backup.sql'
    ],
    'docs' => [
        'README.md',
        'SECURITY.md',
        'CHANGELOG.md',
        'PROJECT_COMPLETE.md'
    ],
    'maintenance' => [
        'debug_login.php',
        'check_database.php',
        'reset_admin_password.php',
        'add_actif_column.php'
    ]
];

// Files that can be safely removed (temporary/debug files)
$filesToRemove = [
    // Temporary debug files
    'debug_login.php',
    'add_actif_column.php',
    'add_actif_column.sql',
    'check_database.php',
    'reset_admin_password.php',
    
    // Old database files
    'database.sql',
    
    // Temporary SQL files
    'add_contacts_table.sql',
    'add_role_column.sql',
    'add_credit_translations.sql',
    'add_missing_translations.sql',
    'fix_expense_status_enum.sql',
    'add_virement_to_paiements_credits.sql',
    'add_payment_method_column.sql',
    'add_client_fields.sql',
    
    // Temporary PHP files
    'install_contacts.php',
    'test_security.php',
    'add_credit_translations.php',
    'verify_system.php',
    'add_new_categories.php',
    'test_charts.php',
    'add_translations.php',
    'add_expense.php',
    'add_credit.php',
    'add_client_fields.php',
    
    // Documentation that can be consolidated
    'CONTACTS_README.md'
];

// Directories that can be removed
$dirsToRemove = [
    'infinityfree_deploy',
    'deployment'
];

echo "<h3>📋 Current Project Analysis</h3>";

// Check current files
$currentFiles = glob('*.php');
$currentFiles = array_merge($currentFiles, glob('*.sql'), glob('*.md'));

echo "<h4>Current Files in Root Directory:</h4>";
echo "<ul>";
foreach ($currentFiles as $file) {
    if (in_array($file, $filesToRemove)) {
        echo "<li style='color: red;'>🗑️ $file (can be removed)</li>";
    } else {
        echo "<li style='color: green;'>✅ $file (keep)</li>";
    }
}
echo "</ul>";

echo "<h4>Current Directories:</h4>";
$currentDirs = glob('*/', GLOB_ONLYDIR);
echo "<ul>";
foreach ($currentDirs as $dir) {
    $dir = rtrim($dir, '/');
    if (in_array($dir, $dirsToRemove)) {
        echo "<li style='color: red;'>🗑️ $dir/ (can be removed)</li>";
    } else {
        echo "<li style='color: green;'>✅ $dir/ (keep)</li>";
    }
}
echo "</ul>";

// Check for potential issues
echo "<h3>🔍 Potential Issues Found</h3>";
$issues = [];

// Check for duplicate files
$duplicateCheck = [];
foreach ($currentFiles as $file) {
    if (isset($duplicateCheck[$file])) {
        $issues[] = "Duplicate file: $file";
    }
    $duplicateCheck[$file] = true;
}

// Check for missing essential files
$essentialFiles = ['index.php', 'login.php', 'config/database.php', 'includes/functions.php'];
foreach ($essentialFiles as $file) {
    if (!file_exists($file)) {
        $issues[] = "Missing essential file: $file";
    }
}

if (empty($issues)) {
    echo "<p style='color: green;'>✅ No critical issues found</p>";
} else {
    echo "<ul>";
    foreach ($issues as $issue) {
        echo "<li style='color: orange;'>⚠️ $issue</li>";
    }
    echo "</ul>";
}

// Cleanup actions
echo "<h3>🧹 Cleanup Actions</h3>";

if ($_POST['action'] ?? '' === 'cleanup') {
    echo "<div style='background-color: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4 style='color: #155724; margin-top: 0;'>Cleaning up project...</h4>";
    
    $removedFiles = 0;
    $removedDirs = 0;
    
    // Remove unnecessary files
    foreach ($filesToRemove as $file) {
        if (file_exists($file)) {
            if (unlink($file)) {
                echo "<p>✅ Removed: $file</p>";
                $removedFiles++;
            } else {
                echo "<p style='color: red;'>❌ Failed to remove: $file</p>";
            }
        }
    }
    
    // Remove unnecessary directories
    foreach ($dirsToRemove as $dir) {
        if (is_dir($dir)) {
            if (deleteDirectory($dir)) {
                echo "<p>✅ Removed directory: $dir/</p>";
                $removedDirs++;
            } else {
                echo "<p style='color: red;'>❌ Failed to remove directory: $dir/</p>";
            }
        }
    }
    
    echo "<p><strong>Cleanup completed:</strong> $removedFiles files and $removedDirs directories removed.</p>";
    echo "</div>";
} else {
    echo "<form method='POST' action=''>";
    echo "<input type='hidden' name='action' value='cleanup'>";
    echo "<button type='submit' style='background-color: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;'>";
    echo "🧹 Start Cleanup";
    echo "</button>";
    echo "</form>";
}

// Recommended project structure
echo "<h3>📁 Recommended Project Structure</h3>";
echo "<div style='background-color: #e7f3ff; border: 1px solid #b3d9ff; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
echo "<pre style='margin: 0;'>";
echo "droguerie_project/
├── 📄 Core Files
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── products.php
│   ├── sales.php
│   ├── credits.php
│   ├── expenses.php
│   ├── reports.php
│   ├── settings.php
│   └── contacts.php
├── 📁 config/
│   ├── database.php
│   └── constants.php
├── 📁 includes/
│   ├── functions.php
│   ├── security.php
│   ├── header.php
│   └── footer.php
├── 📁 api/
│   ├── update_theme.php
│   └── get_products.php
├── 📁 uploads/
│   ├── products/
│   └── temp/
├── 📁 logs/
├── 📁 database/
│   └── database_complete.sql
├── 📁 docs/
│   ├── README.md
│   ├── SECURITY.md
│   └── CHANGELOG.md
└── 📁 maintenance/
    ├── debug_login.php
    └── check_database.php
</pre>";
echo "</div>";

// Security recommendations
echo "<h3>🔒 Security Recommendations</h3>";
echo "<ul>";
echo "<li>✅ Keep .htaccess file for security</li>";
echo "<li>✅ Ensure config files are not accessible via web</li>";
echo "<li>✅ Use proper file permissions (644 for files, 755 for directories)</li>";
echo "<li>✅ Regularly backup database</li>";
echo "<li>✅ Keep logs directory secure</li>";
echo "</ul>";

// Performance recommendations
echo "<h3>⚡ Performance Recommendations</h3>";
echo "<ul>";
echo "<li>✅ Enable PHP OPcache</li>";
echo "<li>✅ Use database indexes for frequently queried columns</li>";
echo "<li>✅ Optimize images in uploads directory</li>";
echo "<li>✅ Regular cleanup of temporary files</li>";
echo "</ul>";

echo "<hr style='margin: 30px 0;'>";
echo "<p><a href='index.php' style='color: #007bff; text-decoration: none;'>🏠 Back to Home</a></p>";

// Helper function to delete directories recursively
function deleteDirectory($dir) {
    if (!is_dir($dir)) {
        return false;
    }
    
    $files = array_diff(scandir($dir), array('.', '..'));
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        if (is_dir($path)) {
            deleteDirectory($path);
        } else {
            unlink($path);
        }
    }
    
    return rmdir($dir);
}
?>
