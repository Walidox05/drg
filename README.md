# 🏪 Droguerie Management System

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
**Last Updated**: 2025-08-12
**Version**: 1.0.0
