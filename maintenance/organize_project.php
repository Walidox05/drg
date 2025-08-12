<?php
/**
 * Project Organization Script
 * This script organizes the project into a clean, professional structure
 */

echo "<h2>📁 Project Organization</h2>";

// Define the organization structure
$organization = [
    'database' => [
        'files' => ['database_complete.sql'],
        'description' => 'Database files and backups'
    ],
    'docs' => [
        'files' => ['README.md', 'SECURITY.md', 'CHANGELOG.md', 'PROJECT_COMPLETE.md'],
        'description' => 'Documentation files'
    ],
    'maintenance' => [
        'files' => ['debug_login.php', 'check_database.php', 'reset_admin_password.php', 'add_actif_column.php', 'cleanup_project.php', 'organize_project.php'],
        'description' => 'Maintenance and debug scripts'
    ]
];

// Files that should stay in root (core application files)
$rootFiles = [
    'index.php', 'login.php', 'logout.php', 'products.php', 'sales.php', 
    'credits.php', 'expenses.php', 'reports.php', 'settings.php', 'contacts.php',
    'print_sale.php', 'add_sale.php', 'add_payment.php', 'add_expense.php', 
    'add_credit.php', 'edit_credit.php', 'delete_credit.php', 'delete_expense.php',
    'export_excel.php', 'export_pdf.php', '.htaccess'
];

echo "<h3>📋 Organization Plan</h3>";

// Show current structure
echo "<h4>Current Structure:</h4>";
$currentFiles = glob('*.php');
$currentFiles = array_merge($currentFiles, glob('*.sql'), glob('*.md'));

echo "<ul>";
foreach ($currentFiles as $file) {
    if (in_array($file, $rootFiles)) {
        echo "<li style='color: green;'>✅ $file (stays in root)</li>";
    } else {
        $moved = false;
        foreach ($organization as $dir => $config) {
            if (in_array($file, $config['files'])) {
                echo "<li style='color: blue;'>📁 $file → $dir/</li>";
                $moved = true;
                break;
            }
        }
        if (!$moved) {
            echo "<li style='color: orange;'>⚠️ $file (no specific location)</li>";
        }
    }
}
echo "</ul>";

// Organization action
if ($_POST['action'] ?? '' === 'organize') {
    echo "<div style='background-color: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4 style='color: #155724; margin-top: 0;'>Organizing project...</h4>";
    
    $movedFiles = 0;
    $createdDirs = 0;
    
    // Create directories and move files
    foreach ($organization as $dir => $config) {
        // Create directory if it doesn't exist
        if (!is_dir($dir)) {
            if (mkdir($dir, 0755, true)) {
                echo "<p>✅ Created directory: $dir/</p>";
                $createdDirs++;
            } else {
                echo "<p style='color: red;'>❌ Failed to create directory: $dir/</p>";
                continue;
            }
        }
        
        // Move files to directory
        foreach ($config['files'] as $file) {
            if (file_exists($file)) {
                $newPath = $dir . '/' . $file;
                if (rename($file, $newPath)) {
                    echo "<p>✅ Moved: $file → $newPath</p>";
                    $movedFiles++;
                } else {
                    echo "<p style='color: red;'>❌ Failed to move: $file</p>";
                }
            }
        }
    }
    
    echo "<p><strong>Organization completed:</strong> $movedFiles files moved, $createdDirs directories created.</p>";
    echo "</div>";
    
    // Show new structure
    echo "<h4>New Structure:</h4>";
    echo "<pre style='background-color: #f8f9fa; padding: 15px; border-radius: 5px;'>";
    echo "📁 Project Root\n";
    echo "├── 📄 Core Application Files\n";
    foreach ($rootFiles as $file) {
        if (file_exists($file)) {
            echo "│   ├── $file\n";
        }
    }
    echo "│\n";
    foreach ($organization as $dir => $config) {
        if (is_dir($dir)) {
            echo "├── 📁 $dir/\n";
            foreach ($config['files'] as $file) {
                if (file_exists($dir . '/' . $file)) {
                    echo "│   ├── $file\n";
                }
            }
        }
    }
    echo "├── 📁 config/\n";
    echo "├── 📁 includes/\n";
    echo "├── 📁 api/\n";
    echo "├── 📁 uploads/\n";
    echo "└── 📁 logs/\n";
    echo "</pre>";
    
} else {
    echo "<form method='POST' action=''>";
    echo "<input type='hidden' name='action' value='organize'>";
    echo "<button type='submit' style='background-color: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;'>";
    echo "📁 Organize Project";
    echo "</button>";
    echo "</form>";
}

// Create a comprehensive README
echo "<h3>📝 Creating Updated README</h3>";

$readmeContent = "# 🏪 Droguerie Management System

## 📋 Overview
A comprehensive PHP-based management system for droguerie/hardware stores with inventory management, sales tracking, credit management, and reporting capabilities.

## 🚀 Features
- **Product Management**: Add, edit, delete products with barcode support
- **Sales Management**: Process sales with multiple payment methods
- **Credit Management**: Track client and supplier credits
- **Expense Tracking**: Monitor business expenses
- **Reporting**: Generate detailed reports and analytics
- **Multi-language**: French and Arabic support
- **Responsive Design**: Works on desktop and mobile devices

## 📁 Project Structure
```
droguerie_project/
├── 📄 Core Application Files
│   ├── index.php          # Dashboard
│   ├── login.php          # Authentication
│   ├── products.php       # Product management
│   ├── sales.php          # Sales management
│   ├── credits.php        # Credit management
│   ├── expenses.php       # Expense tracking
│   ├── reports.php        # Reporting system
│   └── settings.php       # System settings
├── 📁 config/
│   ├── database.php       # Database configuration
│   └── constants.php      # Application constants
├── 📁 includes/
│   ├── functions.php      # Helper functions
│   ├── security.php       # Security functions
│   ├── header.php         # Page header
│   └── footer.php         # Page footer
├── 📁 api/
│   └── update_theme.php   # Theme API
├── 📁 uploads/
│   └── products/          # Product images
├── 📁 logs/               # Application logs
├── 📁 database/
│   └── database_complete.sql
├── 📁 docs/               # Documentation
└── 📁 maintenance/        # Maintenance scripts
```

## 🛠️ Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

### Setup Steps
1. **Clone/Download** the project to your web server directory
2. **Create Database**:
   ```sql
   CREATE DATABASE droguerie_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. **Import Database**:
   ```bash
   mysql -u username -p droguerie_db < database/database_complete.sql
   ```
4. **Configure Database**:
   - Edit `config/database.php`
   - Update database credentials
5. **Set Permissions**:
   ```bash
   chmod 755 uploads/
   chmod 755 logs/
   ```
6. **Access Application**:
   - Navigate to your web server URL
   - Login with default credentials:
     - Email: `admin@droguerie.com`
     - Password: `admin123`

## 🔐 Security Features
- Password hashing with bcrypt
- CSRF protection
- SQL injection prevention
- XSS protection
- Session security
- Brute force protection

## 📊 Default Data
The system comes with:
- Default admin user
- Sample categories (Électricité, Plomberie, etc.)
- Sample contacts
- Complete translation system

## 🎨 Customization
- **Themes**: Light/Dark mode support
- **Languages**: French and Arabic
- **Colors**: Customizable color scheme
- **Layout**: Responsive Bootstrap design

## 🔧 Maintenance
- Use `maintenance/debug_login.php` for login issues
- Use `maintenance/check_database.php` for database diagnostics
- Use `maintenance/reset_admin_password.php` to reset passwords

## 📈 Reporting
- Daily/Monthly sales reports
- Product performance analytics
- Credit tracking reports
- Expense analysis
- Export to Excel/PDF

## 🆘 Support
For issues or questions:
1. Check the maintenance scripts
2. Review error logs in `logs/` directory
3. Verify database connectivity
4. Check file permissions

## 📝 Changelog
See `docs/CHANGELOG.md` for version history and updates.

## 🔒 License
This project is developed for internal business use.

---
**Last Updated**: " . date('Y-m-d') . "
**Version**: 1.0.0
";

if ($_POST['action'] ?? '' === 'create_readme') {
    if (file_put_contents('README.md', $readmeContent)) {
        echo "<p style='color: green;'>✅ README.md updated successfully</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to update README.md</p>";
    }
} else {
    echo "<form method='POST' action=''>";
    echo "<input type='hidden' name='action' value='create_readme'>";
    echo "<button type='submit' style='background-color: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;'>";
    echo "📝 Update README";
    echo "</button>";
    echo "</form>";
}

echo "<hr style='margin: 30px 0;'>";
echo "<p><a href='index.php' style='color: #007bff; text-decoration: none;'>🏠 Back to Home</a></p>";
echo "<p><a href='cleanup_project.php' style='color: #007bff; text-decoration: none;'>🧹 Cleanup Project</a></p>";
?>
