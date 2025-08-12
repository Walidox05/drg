        </div> <!-- Content Wrapper -->
    </div> <!-- Main Content -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar
        document.getElementById('toggle-sidebar').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            const sidebarHeader = document.getElementById('sidebar-header');
            
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
            sidebarHeader.classList.toggle('collapsed');
        });

        // Sidebar mobile - JavaScript complètement réécrit
        let mobileSidebarReady = false;
        
        function setupMobileSidebar() {
            if (mobileSidebarReady) return;
            
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('toggle-sidebar');
            const mainContent = document.querySelector('.main-content');
            
            if (!sidebar || !toggleBtn || !mainContent) return;
            
            // Nettoyer tous les event listeners existants
            const newToggleBtn = toggleBtn.cloneNode(true);
            toggleBtn.parentNode.replaceChild(newToggleBtn, toggleBtn);
            
            // Nouveau event listener simple
            newToggleBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                console.log('Sidebar toggle clicked');
                
                const isOpen = sidebar.classList.contains('show');
                
                if (isOpen) {
                    // Fermer le sidebar
                    sidebar.classList.remove('show');
                    mainContent.classList.remove('sidebar-open');
                    
                    const overlay = document.querySelector('.sidebar-overlay');
                    if (overlay) {
                        overlay.remove();
                    }
                } else {
                    // Ouvrir le sidebar
                    sidebar.classList.add('show');
                    mainContent.classList.add('sidebar-open');
                    
                    // Créer overlay
                    const overlay = document.createElement('div');
                    overlay.className = 'sidebar-overlay';
                    overlay.style.cssText = `
                        position: fixed;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                        background: rgba(0, 0, 0, 0.5);
                        z-index: 9998;
                        opacity: 0;
                        transition: opacity 0.3s ease;
                    `;
                    
                    document.body.appendChild(overlay);
                    setTimeout(() => overlay.style.opacity = '1', 10);
                    
                    overlay.addEventListener('click', function() {
                        sidebar.classList.remove('show');
                        mainContent.classList.remove('sidebar-open');
                        overlay.remove();
                    });
                }
            });
            
            mobileSidebarReady = true;
        }
        
        // Initialiser le sidebar mobile
        if (window.innerWidth <= 768) {
            setupMobileSidebar();
        }
        
        // Gérer le redimensionnement de la fenêtre
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.querySelector('.main-content');
            const overlay = document.querySelector('.sidebar-overlay');
            
            if (window.innerWidth > 768) {
                // Desktop: sidebar normal
                sidebar.classList.remove('show');
                mainContent.classList.remove('sidebar-open');
                if (overlay) overlay.remove();
                mobileSidebarReady = false;
            } else {
                // Mobile: sidebar simple
                setupMobileSidebar();
            }
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                if (!alert.classList.contains('alert-permanent')) {
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.remove();
                    }, 300);
                }
            });
        }, 5000);

        // Confirm delete actions
        document.querySelectorAll('.btn-delete').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                if (!confirm('<?php echo t("confirm_delete"); ?>')) {
                    e.preventDefault();
                }
            });
        });

        // Auto-submit forms with data-auto-submit attribute
        document.querySelectorAll('form[data-auto-submit]').forEach(function(form) {
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(function(input) {
                input.addEventListener('change', function() {
                    form.submit();
                });
            });
        });

        // Format currency inputs
        document.querySelectorAll('.currency-input').forEach(function(input) {
            input.addEventListener('input', function(e) {
                let value = e.target.value.replace(/[^\d.,]/g, '');
                value = value.replace(',', '.');
                if (value.includes('.')) {
                    const parts = value.split('.');
                    if (parts[1].length > 2) {
                        parts[1] = parts[1].substring(0, 2);
                    }
                    value = parts[0] + '.' + parts[1];
                }
                e.target.value = value;
            });
        });

        // Format number inputs
        document.querySelectorAll('.number-input').forEach(function(input) {
            input.addEventListener('input', function(e) {
                e.target.value = e.target.value.replace(/[^\d]/g, '');
            });
        });

        // Search functionality
        document.querySelectorAll('.search-input').forEach(function(input) {
            input.addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                const table = e.target.closest('.table-container').querySelector('table');
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(function(row) {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        });
        
        // Mobile table improvements
        function enhanceMobileTables() {
            const tables = document.querySelectorAll('.table-responsive table');
            
            tables.forEach(function(table) {
                // Ajouter des attributs pour améliorer l'accessibilité mobile
                table.setAttribute('role', 'table');
                table.setAttribute('aria-label', 'Data table');
                
                // Améliorer l'affichage des cellules sur mobile
                const cells = table.querySelectorAll('td, th');
                cells.forEach(function(cell) {
                    if (window.innerWidth <= 768) {
                        cell.style.minWidth = '80px';
                        cell.style.maxWidth = '200px';
                        cell.style.overflow = 'hidden';
                        cell.style.textOverflow = 'ellipsis';
                    }
                });
            });
        }
        
        // Améliorer les formulaires mobiles
        function enhanceMobileForms() {
            const forms = document.querySelectorAll('form');
            
            forms.forEach(function(form) {
                // Ajouter des attributs pour améliorer l'expérience mobile
                const inputs = form.querySelectorAll('input, select, textarea');
                inputs.forEach(function(input) {
                    if (input.type === 'text' || input.type === 'email' || input.type === 'tel') {
                        input.setAttribute('autocomplete', 'off');
                        input.setAttribute('autocorrect', 'off');
                        input.setAttribute('autocapitalize', 'off');
                    }
                    
                    // Améliorer l'expérience de saisie sur mobile
                    if (input.type === 'number') {
                        input.setAttribute('inputmode', 'numeric');
                    }
                    
                    if (input.type === 'tel') {
                        input.setAttribute('inputmode', 'tel');
                    }
                });
            });
        }
        
        // Améliorer les modales mobiles
        function enhanceMobileModals() {
            const modals = document.querySelectorAll('.modal');
            
            modals.forEach(function(modal) {
                // Ajouter des styles pour améliorer l'affichage mobile
                if (window.innerWidth <= 768) {
                    modal.style.padding = '0';
                }
                
                // Améliorer la fermeture des modales sur mobile
                const closeButtons = modal.querySelectorAll('[data-bs-dismiss="modal"], .btn-close');
                closeButtons.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        // Fermer le sidebar si ouvert
                        const sidebar = document.getElementById('sidebar');
                        if (sidebar && sidebar.classList.contains('show')) {
                            sidebar.classList.remove('show');
                            const overlay = document.querySelector('.sidebar-overlay');
                            if (overlay) overlay.remove();
                        }
                    });
                });
            });
        }
        
        // Initialiser les améliorations mobiles
        document.addEventListener('DOMContentLoaded', function() {
            enhanceMobileTables();
            enhanceMobileForms();
            enhanceMobileModals();
        });
        
        // Réappliquer les améliorations lors du redimensionnement
        window.addEventListener('resize', function() {
            enhanceMobileTables();
            enhanceMobileForms();
            enhanceMobileModals();
        });

        // Script pour révéler le contenu après le chargement du thème
        (function() {
            // Attendre que le DOM soit complètement chargé
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', revealContent);
            } else {
                revealContent();
            }
            
            function revealContent() {
                // Révéler le contenu avec une transition douce
                document.body.style.visibility = 'visible';
                document.body.style.opacity = '1';
                
                // Retirer la classe de chargement
                document.documentElement.classList.remove('theme-loading');
                
                // Sauvegarder le thème dans localStorage pour la persistance
                const currentTheme = document.documentElement.getAttribute('data-theme');
                if (currentTheme) {
                    localStorage.setItem('theme', currentTheme);
                }
            }
        })();

        // Print functionality
        document.querySelectorAll('.btn-print').forEach(function(btn) {
            btn.addEventListener('click', function() {
                window.print();
            });
        });

        // Theme toggle functionality
        document.getElementById('themeToggle').addEventListener('click', function(e) {
            e.preventDefault(); // Prevent the default link behavior
            
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            // Masquer le contenu pendant le changement de thème
            document.body.style.opacity = '0.8';
            document.body.style.transition = 'opacity 0.1s ease';
            
            // Update the theme
            html.setAttribute('data-theme', newTheme);
            
            // Update the icon
            const icon = this.querySelector('i');
            icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            
            // Save to localStorage
            localStorage.setItem('theme', newTheme);
            
            // Révéler le contenu après un court délai
            setTimeout(() => {
                document.body.style.opacity = '1';
            }, 50);
            
            // Save the theme preference to server
            fetch('api/update_theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ theme: newTheme })
            }).catch(error => {
                console.error('Error saving theme preference:', error);
            });
        });

        // Initialize theme on page load
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme') || '<?php echo $theme; ?>';
            const html = document.documentElement;
            const themeToggle = document.getElementById('themeToggle');
            
            // Apply theme immediately
            html.setAttribute('data-theme', savedTheme);
            
            if (themeToggle) {
                const icon = themeToggle.querySelector('i');
                icon.className = savedTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
            
            // Update session theme if different (en arrière-plan)
            if (savedTheme !== '<?php echo $theme; ?>') {
                setTimeout(() => {
                    fetch('api/update_theme.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ theme: savedTheme })
                    }).catch(error => {
                        console.log('Theme preference saved locally');
                    });
                }, 1000); // Délai pour ne pas ralentir le chargement
            }
        });

        // Dynamic page functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize dynamic features
            initializeDynamicFeatures();
            
            // Add smooth page transitions
            addPageTransitions();
            
            // Initialize real-time updates
            initializeRealTimeUpdates();
        });
        
        // Dynamic features initialization
        function initializeDynamicFeatures() {
            // Add loading states to buttons
            document.querySelectorAll('.btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    if (!this.classList.contains('btn-refresh')) {
                        this.classList.add('loading');
                        setTimeout(() => {
                            this.classList.remove('loading');
                        }, 1000);
                    }
                });
            });
            
            // Add dynamic search functionality
            const searchInputs = document.querySelectorAll('input[type="search"], .search-input');
            searchInputs.forEach(function(input) {
                input.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const table = this.closest('.card').querySelector('table');
                    if (table) {
                        const rows = table.querySelectorAll('tbody tr');
                        let visibleCount = 0;
                        
                        rows.forEach(function(row) {
                            const text = row.textContent.toLowerCase();
                            const isVisible = text.includes(searchTerm);
                            row.style.display = isVisible ? '' : 'none';
                            if (isVisible) visibleCount++;
                        });
                        
                        // Update product count if it exists
                        const countElement = document.getElementById('products-count');
                        if (countElement) {
                            countElement.textContent = visibleCount;
                        }
                        
                        // Update search results info
                        const searchResultsInfo = document.getElementById('search-results-info');
                        const searchResultsCount = document.getElementById('search-results-count');
                        if (searchResultsInfo && searchResultsCount) {
                            if (searchTerm.length > 0) {
                                searchResultsCount.textContent = visibleCount;
                                searchResultsInfo.style.display = 'inline';
                            } else {
                                searchResultsInfo.style.display = 'none';
                            }
                        }
                        
                        // Add visual feedback
                        if (searchTerm.length > 0) {
                            input.style.borderColor = '#28a745';
                            input.style.boxShadow = '0 0 0 0.2rem rgba(40, 167, 69, 0.25)';
                        } else {
                            input.style.borderColor = '';
                            input.style.boxShadow = '';
                        }
                    }
                });
                
                // Add focus effects
                input.addEventListener('focus', function() {
                    this.style.borderColor = '#007bff';
                    this.style.boxShadow = '0 0 0 0.2rem rgba(0, 123, 255, 0.25)';
                });
                
                input.addEventListener('blur', function() {
                    if (this.value.length === 0) {
                        this.style.borderColor = '';
                        this.style.boxShadow = '';
                    }
                });
                
                // Add keyboard shortcuts
                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        this.value = '';
                        this.dispatchEvent(new Event('input'));
                        this.blur();
                    }
                });
            });
            
            // Add dynamic refresh functionality
            document.querySelectorAll('.btn-refresh').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    this.classList.add('loading');
                    setTimeout(() => {
                        this.classList.remove('loading');
                        location.reload();
                    }, 1000);
                });
            });
        }
        
        // Page transitions
        function addPageTransitions() {
            // Add fade-in effect to content
            const contentWrapper = document.querySelector('.content-wrapper');
            if (contentWrapper) {
                contentWrapper.style.opacity = '0';
                setTimeout(() => {
                    contentWrapper.style.opacity = '1';
                }, 100);
            }
            
            // Add smooth navigation transitions
            document.querySelectorAll('.nav-link').forEach(function(link) {
                link.addEventListener('click', function() {
                    const contentWrapper = document.querySelector('.content-wrapper');
                    if (contentWrapper) {
                        contentWrapper.style.opacity = '0.5';
                        contentWrapper.style.transform = 'translateY(10px)';
                    }
                });
            });
        }
        
        // Real-time updates
        function initializeRealTimeUpdates() {
            // Auto-refresh data every 30 seconds
            setInterval(function() {
                updatePageData();
            }, 30000);
        }
        
        // Update page data dynamically
        function updatePageData() {
            const currentPage = window.location.pathname.split('/').pop();
            
            // Update based on current page
            switch(currentPage) {
                case 'index.php':
                    updateDashboardData();
                    break;
                case 'products.php':
                    updateProductsData();
                    break;
                case 'sales.php':
                    updateSalesData();
                    break;
                case 'credits.php':
                    updateCreditsData();
                    break;
                case 'expenses.php':
                    updateExpensesData();
                    break;
                case 'reports.php':
                    updateReportsData();
                    break;
            }
        }
        
        // Dashboard data update
        function updateDashboardData() {
            fetch('api/dashboard_stats.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update statistics cards
                        updateStatsCard('today-sales', data.todaySales);
                        updateStatsCard('monthly-profit', data.monthlyProfit);
                        updateStatsCard('total-products', data.totalProducts);
                        updateStatsCard('low-stock', data.lowStockCount);
                    }
                })
                .catch(error => console.log('Dashboard update failed:', error));
        }
        
        // Update stats card with animation
        function updateStatsCard(cardId, newValue) {
            const card = document.getElementById(cardId);
            if (card) {
                const valueElement = card.querySelector('.stats-value');
                if (valueElement) {
                    const oldValue = parseFloat(valueElement.textContent.replace(/[^\d.-]/g, ''));
                    const newValueNum = parseFloat(newValue);
                    
                    if (oldValue !== newValueNum) {
                        valueElement.style.transform = 'scale(1.1)';
                        valueElement.style.color = '#28a745';
                        setTimeout(() => {
                            valueElement.textContent = newValue;
                            valueElement.style.transform = 'scale(1)';
                            valueElement.style.color = '';
                        }, 300);
                    }
                }
            }
        }
        
        // Products data update
        function updateProductsData() {
            fetch('api/products_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update products table
                        updateTableData('products-table', data.products);
                    }
                })
                .catch(error => console.log('Products update failed:', error));
        }
        
        // Sales data update
        function updateSalesData() {
            fetch('api/sales_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update sales table
                        updateTableData('sales-table', data.sales);
                    }
                })
                .catch(error => console.log('Sales update failed:', error));
        }
        
        // Credits data update
        function updateCreditsData() {
            fetch('api/credits_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update credits table
                        updateTableData('credits-table', data.credits);
                    }
                })
                .catch(error => console.log('Credits update failed:', error));
        }
        
        // Expenses data update
        function updateExpensesData() {
            fetch('api/expenses_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update expenses table
                        updateTableData('expenses-table', data.expenses);
                    }
                })
                .catch(error => console.log('Expenses update failed:', error));
        }
        
        // Reports data update
        function updateReportsData() {
            fetch('api/reports_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update reports data
                        updateCharts(data.charts);
                    }
                })
                .catch(error => console.log('Reports update failed:', error));
        }
        
        // Update table data with animation
        function updateTableData(tableId, newData) {
            const table = document.getElementById(tableId);
            if (table && newData) {
                const tbody = table.querySelector('tbody');
                if (tbody) {
                    // Add fade-out effect
                    tbody.style.opacity = '0.5';
                    setTimeout(() => {
                        // Update table content here
                        tbody.style.opacity = '1';
                    }, 300);
                }
            }
        }
        
        // Update charts
        function updateCharts(chartData) {
            if (window.charts && chartData) {
                Object.keys(chartData).forEach(chartId => {
                    const chart = window.charts[chartId];
                    if (chart) {
                        chart.data = chartData[chartId];
                        chart.update('none');
                    }
                });
            }
        }
        
        // Export functionality
        document.querySelectorAll('.btn-export').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const format = this.dataset.format || 'pdf';
                const table = document.querySelector(this.dataset.target || 'table');
                
                if (format === 'excel') {
                    exportToExcel(table);
                } else if (format === 'pdf') {
                    exportToPDF(table);
                }
            });
        });

        function exportToExcel(table) {
            const rows = table.querySelectorAll('tr');
            let csv = [];
            
            rows.forEach(function(row) {
                const cols = row.querySelectorAll('td, th');
                const rowData = [];
                cols.forEach(function(col) {
                    rowData.push('"' + col.textContent.replace(/"/g, '""') + '"');
                });
                csv.push(rowData.join(','));
            });
            
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'export.csv';
            link.click();
        }

        function exportToPDF(table) {
            // Simple PDF export using window.print()
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Export PDF</title>
                        <style>
                            table { border-collapse: collapse; width: 100%; }
                            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                            th { background-color: #f2f2f2; }
                        </style>
                    </head>
                    <body>
                        ${table.outerHTML}
                    </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }

        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Initialize popovers
        var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
        var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
            return new bootstrap.Popover(popoverTriggerEl);
        });

        // Global AJAX error handler
        document.addEventListener('DOMContentLoaded', function() {
            // Add global AJAX error handling
            if (typeof $ !== 'undefined') {
                $(document).ajaxError(function(event, xhr, settings, error) {
                    console.error('AJAX Error:', error);
                    alert('Une erreur est survenue. Veuillez réessayer.');
                });
            }
            
            // Initialize notification system
            initializeNotificationSystem();
        });

        // Notification System
        function initializeNotificationSystem() {
            const notificationBadge = document.getElementById('notificationBadge');
            const notificationList = document.getElementById('notificationList');
            const notificationDropdown = document.getElementById('notificationDropdown');
            
            if (!notificationBadge || !notificationList) return;
            
            // Load initial notifications
            loadNotifications();
            
            // Check for new notifications every 30 seconds
            setInterval(checkNewNotifications, 30000);
            
            // Check for new notifications when dropdown is opened
            notificationDropdown.addEventListener('show.bs.dropdown', function() {
                loadNotifications();
            });
        }
        
        function loadNotifications() {
            fetch('api/check_notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateNotificationBadge(data.unread_count);
                        updateNotificationList(data.notifications);
                    }
                })
                .catch(error => console.log('Error loading notifications:', error));
        }
        
        function checkNewNotifications() {
            const lastCheck = localStorage.getItem('lastNotificationCheck') || new Date().toISOString();
            
            fetch(`api/check_notifications.php?last_check=${encodeURIComponent(lastCheck)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.new_notifications > 0) {
                        updateNotificationBadge(data.unread_count);
                        
                        // Show toast notification for new notifications
                        if (data.notifications && data.notifications.length > 0) {
                            const notification = data.notifications[0];
                            showNotificationToast(notification.titre, notification.message);
                        }
                    }
                    
                    localStorage.setItem('lastNotificationCheck', new Date().toISOString());
                })
                .catch(error => console.log('Error checking notifications:', error));
        }
        
        function updateNotificationBadge(count) {
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                if (count > 0) {
                    badge.textContent = count > 99 ? '99+' : count;
                    badge.style.display = 'flex';
                    
                    // Add animation
                    badge.style.transform = 'scale(1.2)';
                    setTimeout(() => {
                        badge.style.transform = 'scale(1)';
                    }, 200);
                } else {
                    badge.style.display = 'none';
                }
            }
        }
        
        function updateNotificationList(notifications) {
            const notificationList = document.getElementById('notificationList');
            if (!notificationList) return;
            
            if (notifications.length === 0) {
                notificationList.innerHTML = `
                    <li class="dropdown-item text-center text-muted py-3">
                        <i class="fas fa-bell-slash fa-2x mb-2"></i>
                        <div>Aucune notification</div>
                    </li>
                `;
                return;
            }
            
            let html = '';
            notifications.slice(0, 5).forEach(notification => {
                const timeAgo = getTimeAgo(notification.date_creation);
                const icon = getNotificationIcon(notification.type);
                
                html += `
                    <li class="dropdown-item notification-item" data-notification-id="${notification.id}">
                        <div class="d-flex align-items-start">
                            <div class="flex-shrink-0 me-3">
                                <i class="${icon} fa-lg text-${getNotificationColor(notification.type)}"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="notification-title">${notification.titre}</div>
                                <div class="notification-message">${notification.message}</div>
                                <div class="notification-time">${timeAgo}</div>
                            </div>
                            <div class="flex-shrink-0 ms-2">
                                <button class="btn btn-sm btn-outline-primary mark-read-btn" 
                                        onclick="markNotificationAsRead(${notification.id})" 
                                        title="Marquer comme lu">
                                    <i class="fas fa-check"></i>
                                </button>
                            </div>
                        </div>
                    </li>
                `;
            });
            
            if (notifications.length > 5) {
                html += `
                    <li class="dropdown-item text-center">
                        <a href="notifications.php" class="text-decoration-none">
                            Voir toutes les notifications (${notifications.length})
                        </a>
                    </li>
                `;
            }
            
            notificationList.innerHTML = html;
        }
        
        function getNotificationIcon(type) {
            switch (type) {
                case 'stock': return 'fas fa-box';
                case 'sales': return 'fas fa-shopping-cart';
                case 'credit': return 'fas fa-credit-card';
                case 'system': return 'fas fa-cog';
                default: return 'fas fa-bell';
            }
        }
        
        function getNotificationColor(type) {
            switch (type) {
                case 'stock': return 'danger';
                case 'sales': return 'success';
                case 'credit': return 'warning';
                case 'system': return 'info';
                default: return 'primary';
            }
        }
        
        function getTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffInSeconds = Math.floor((now - date) / 1000);
            
            if (diffInSeconds < 60) return 'À l\'instant';
            if (diffInSeconds < 3600) return `Il y a ${Math.floor(diffInSeconds / 60)} min`;
            if (diffInSeconds < 86400) return `Il y a ${Math.floor(diffInSeconds / 3600)}h`;
            return `Il y a ${Math.floor(diffInSeconds / 86400)}j`;
        }
        
        function markNotificationAsRead(notificationId) {
            fetch('notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=mark_read&notification_id=${notificationId}&csrf_token=${getCSRFToken()}`
            })
            .then(response => response.text())
            .then(() => {
                // Reload notifications
                loadNotifications();
            })
            .catch(error => console.log('Error marking notification as read:', error));
        }
        
        function showNotificationToast(title, message) {
            // Create toast container if it doesn't exist
            let toastContainer = document.getElementById('toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toast-container';
                toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                toastContainer.style.zIndex = '9999';
                document.body.appendChild(toastContainer);
            }
            
            // Create toast
            const toastHtml = `
                <div class="toast align-items-center text-white bg-primary border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <strong>${title}</strong><br>
                            ${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            
            const toast = toastContainer.lastElementChild;
            const bsToast = new bootstrap.Toast(toast);
            bsToast.show();
            
            // Remove toast after 5 seconds
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 5000);
        }
        
        function getCSRFToken() {
            const tokenInput = document.querySelector('input[name="csrf_token"]');
            return tokenInput ? tokenInput.value : '';
        }
    </script>
</body>
</html>
