<?php
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Redirection si déjà connecté
if (isLoggedIn()) {
    $redirectUrl = $_SESSION['redirect_after_login'] ?? 'index.php';
    unset($_SESSION['redirect_after_login']);
    redirect($redirectUrl);
}

$error = '';
$success = '';

// Récupérer le thème depuis la session ou utiliser le thème par défaut
$theme = $_SESSION['theme'] ?? 'light';

// Traitement de la connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification du token CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Erreur de sécurité. Veuillez réessayer.';
    } else {
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $language = 'fr'; // Force French language
        
        // Vérifier la protection contre la force brute
        if (!checkBruteForce($email)) {
            $error = 'Trop de tentatives de connexion. Veuillez réessayer dans 15 minutes.';
        } elseif (empty($email)) {
            $error = 'L\'email est obligatoire.';
        } elseif (empty($password)) {
            $error = 'Le mot de passe est obligatoire.';
        } else {
            // Vérification des identifiants
            $sql = "SELECT id, nom, email, mot_de_passe, langue FROM utilisateurs WHERE email = ?";
            $user = fetchOne($sql, [$email]);
            
            if ($user && verifyPassword($password, $user['mot_de_passe'])) {
                // Réinitialiser les tentatives échouées
                resetFailedAttempts($email);
                
                // Logger la connexion réussie
                logSecurityEvent('login_success', ['email' => $email]);
                
                // Connexion réussie
                startSession();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['nom'];
                $_SESSION['user_email'] = $user['email'];
                
                // Vérifier si la colonne role existe et récupérer le rôle
                try {
                    $roleSql = "SELECT role FROM utilisateurs WHERE id = ?";
                    $roleResult = fetchOne($roleSql, [$user['id']]);
                    $_SESSION['user_role'] = $roleResult['role'] ?? 'admin';
                } catch (Exception $e) {
                    // Si la colonne role n'existe pas, utiliser 'admin' par défaut
                    $_SESSION['user_role'] = 'admin';
                }
                $_SESSION['language'] = 'fr';
                $_SESSION['theme'] = $theme;
                $_SESSION['last_activity'] = time();
                
                // Force French language
                $_SESSION['language'] = 'fr';
                $sql = "UPDATE utilisateurs SET langue = 'fr' WHERE id = ?";
                executeQuery($sql, [$user['id']]);
                
                // Redirection vers la page demandée ou index
                $redirectUrl = $_SESSION['redirect_after_login'] ?? 'index.php';
                unset($_SESSION['redirect_after_login']);
                redirect($redirectUrl);
            } else {
                // Enregistrer la tentative échouée
                recordFailedAttempt($email);
                
                // Logger la tentative échouée
                logSecurityEvent('login_failed', ['email' => $email], 'WARNING');
                
                $error = 'Email ou mot de passe incorrect.';
            }
        }
    }
}

// Récupération des traductions
$translations = [
    'login' => 'Connexion',
    'email' => 'Email',
    'password' => 'Mot de passe',
    'welcome' => t('welcome'),
    'login_success' => t('login_success'),
    'login_error' => t('login_error')
];
?>
<!DOCTYPE html>
<html lang="fr" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - <?php echo $translations['login']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            
            /* Light theme variables */
            --bg-primary: #f8f9fa;
            --bg-secondary: #ffffff;
            --bg-tertiary: #e9ecef;
            --text-primary: #212529;
            --text-secondary: #6c757d;
            --border-color: #dee2e6;
            --card-bg: #ffffff;
            --shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        [data-theme="dark"] {
            /* Dark theme variables */
            --bg-primary: #1a1a1a;
            --bg-secondary: #2d2d2d;
            --bg-tertiary: #404040;
            --text-primary: #ffffff;
            --text-secondary: #b0b0b0;
            --border-color: #404040;
            --card-bg: #2d2d2d;
            --shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.3);
        }

        body {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            transition: all 0.3s ease;
        }

        .login-container {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 400px;
            border: 1px solid var(--border-color);
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }

        .login-body {
            padding: 2rem;
            background: var(--card-bg);
            color: var(--text-primary);
        }

        .form-floating {
            margin-bottom: 1rem;
            position: relative;
        }

        .form-control {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        .form-control:focus {
            background-color: var(--bg-secondary);
            border-color: var(--primary-color);
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        /* Password toggle button styles */
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            z-index: 10;
            padding: 8px;
            border-radius: 4px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            min-height: 32px;
        }

        .password-toggle:hover {
            color: var(--primary-color);
            background-color: rgba(102, 126, 234, 0.1);
        }

        .password-toggle:focus {
            outline: none;
            color: var(--primary-color);
            background-color: rgba(102, 126, 234, 0.15);
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.25);
        }

        .password-toggle:active {
            transform: translateY(-50%) scale(0.95);
        }



        .form-select {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        .form-select:focus {
            background-color: var(--bg-secondary);
            border-color: var(--primary-color);
            color: var(--text-primary);
        }

        .form-label {
            color: var(--text-primary);
        }

        .btn-login {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            width: 100%;
            padding: 12px;
            font-weight: 600;
            border-radius: 8px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }



        .alert {
            border-radius: 8px;
            border: none;
        }

        /* Fix form floating labels and inputs for left-to-right layout */
        .form-floating > label {
            left: 0.75rem;
            right: auto;
            transform-origin: left top;
        }

        .form-floating > .form-control {
            padding-left: 0.75rem;
            padding-right: 1rem;
        }

        /* Password field specific padding to accommodate toggle button */
        .form-floating > .form-control[type="password"],
        .form-floating > .form-control[type="text"] {
            padding-right: 40px;
        }

        /* Ensure proper text alignment */
        .form-control::placeholder {
            text-align: left;
        }

        .logo {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        /* Theme toggle button */
        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1001;
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .theme-toggle:hover {
            transform: scale(1.1);
        }

        .theme-toggle i {
            color: var(--text-primary);
            font-size: 1.2rem;
        }

        /* Dark mode specific styles */
        [data-theme="dark"] .login-container {
            background: var(--card-bg);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .login-body {
            background: var(--card-bg);
            color: var(--text-primary);
        }

        [data-theme="dark"] .form-control {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        [data-theme="dark"] .form-control:focus {
            background-color: var(--bg-secondary);
            border-color: var(--primary-color);
            color: var(--text-primary);
        }

        [data-theme="dark"] .form-select {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        [data-theme="dark"] .form-select:focus {
            background-color: var(--bg-secondary);
            border-color: var(--primary-color);
            color: var(--text-primary);
        }

        [data-theme="dark"] .form-label {
            color: var(--text-primary);
        }

        [data-theme="dark"] .alert {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        /* Dark theme password toggle button */
        [data-theme="dark"] .password-toggle {
            color: var(--text-secondary);
        }

        [data-theme="dark"] .password-toggle:hover {
            color: var(--primary-color);
            background-color: rgba(102, 126, 234, 0.2);
        }

        [data-theme="dark"] .password-toggle:focus {
            color: var(--primary-color);
            background-color: rgba(102, 126, 234, 0.25);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .theme-toggle {
                top: 10px;
                right: 10px;
                width: 40px;
                height: 40px;
            }

            .theme-toggle i {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Theme Toggle Button -->
    <div class="theme-toggle" id="themeToggle" title="Toggle Theme">
        <i class="fas fa-<?php echo $theme === 'dark' ? 'sun' : 'moon'; ?>"></i>
    </div>

    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <i class="fas fa-store"></i>
            </div>
            <h2><?php echo $translations['welcome']; ?></h2>
            <p class="mb-0"><?php echo APP_NAME; ?></p>
        </div>
        
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-floating">
                    <input type="email" class="form-control" id="email" name="email" 
                           placeholder="<?php echo $translations['email']; ?>" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                    <label for="email"><?php echo $translations['email']; ?></label>
                </div>
                
                <div class="form-floating">
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="<?php echo $translations['password']; ?>" required>
                    <label for="password"><?php echo $translations['password']; ?></label>
                    <button type="button" class="password-toggle" id="togglePassword" title="Afficher/Masquer le mot de passe">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                
                <button type="submit" class="btn btn-primary btn-login">
                    <i class="fas fa-sign-in-alt me-2"></i>
                    <?php echo $translations['login']; ?>
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>


        // Theme toggle functionality
        document.getElementById('themeToggle').addEventListener('click', function() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            // Update the theme
            html.setAttribute('data-theme', newTheme);
            
            // Update the icon
            const icon = this.querySelector('i');
            icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            
            // Store the theme preference
            localStorage.setItem('theme', newTheme);
            
            // Send theme to server via AJAX
            fetch('api/update_theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ theme: newTheme })
            }).catch(error => {
                console.log('Theme preference saved locally');
            });
        });

        // Load theme from localStorage on page load
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme) {
                document.documentElement.setAttribute('data-theme', savedTheme);
                const icon = document.querySelector('#themeToggle i');
                if (icon) {
                    icon.className = savedTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                }
            } else {
                // If no theme in localStorage, use the theme from PHP
                const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
                localStorage.setItem('theme', currentTheme);
            }
        });

        // Password visibility toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const toggleButton = document.getElementById('togglePassword');
            const icon = toggleButton.querySelector('i');

            if (passwordInput && toggleButton) {
                // Toggle password visibility on button click
                toggleButton.addEventListener('click', function() {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    icon.className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
                    
                    // Update button title for accessibility
                    toggleButton.title = type === 'password' ? 'Afficher le mot de passe' : 'Masquer le mot de passe';
                    
                    // Focus back to password input for better UX
                    passwordInput.focus();
                });

                // Keyboard support - Enter and Space keys
                toggleButton.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        toggleButton.click();
                    }
                });

                // Auto-hide password after 5 seconds if visible
                let hideTimeout;
                passwordInput.addEventListener('input', function() {
                    if (passwordInput.getAttribute('type') === 'text') {
                        clearTimeout(hideTimeout);
                        hideTimeout = setTimeout(() => {
                            passwordInput.setAttribute('type', 'password');
                            icon.className = 'fas fa-eye';
                            toggleButton.title = 'Afficher le mot de passe';
                        }, 5000);
                    }
                });
            }
        });
    </script>
</body>
</html>
