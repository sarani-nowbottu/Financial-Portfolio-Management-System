<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: signin.html.php");
    exit;
}

// Generate CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token']; ?>">
    <title>Finance Tracker - Budgeting</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.1/chart.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="budgeting.css">
</head>
<body>
    <header class="header">
        <div class="container header-container">
            <h1 class="logo">Finance Tracker</h1>
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php" style="text-decoration: none;">Dashboard</a></li>
                    <li><a href="transactions.php" style="text-decoration: none;">Transactions</a></li>
                    <li><a href="budgeting.php" class="nav-link active" style="text-decoration: none;">Budgeting</a></li>
                    <li><a href="settings.html" style="text-decoration: none;">Settings</a></li>
                    <li><a href="logout.php" style="text-decoration: none;">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <section class="budget-section current-budgets">
            <h2 class="section-title">Current Budgets</h2>
            <div class="budget-controls">
                <button id="refreshBudgets" class="button secondary">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
            <table class="budgets-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Limit Amount</th>
                        <th>Period</th>
                        <th>Spent Amount</th>
                        <th>Remaining Amount</th>
                        <th>Progress</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="budgetsTableBody">
                    <tr><td colspan="7">Loading budgets...</td></tr>
                </tbody>
            </table>
            
            <div class="budget-summary">
                <div class="summary-card">
                    <h3>Total Budget</h3>
                    <p id="totalBudgetAmount">RM0.00</p>
                </div>
                <div class="summary-card">
                    <h3>Total Spent</h3>
                    <p id="totalSpentAmount">RM0.00</p>
                </div>
                <div class="summary-card">
                    <h3>Total Remaining</h3>
                    <p id="totalRemainingAmount">RM0.00</p>
                </div>
            </div>
        </section>

        <section class="budget-section budget-charts">
            <h2 class="section-title">Budget Insights</h2>
            <div class="charts-container">
                <div class="chart-card">
                    <h3 class="chart-title">Spending vs. Budget</h3>
                    <canvas id="spendingVsBudgetChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3 class="chart-title">Budget Utilization</h3>
                    <canvas id="budgetUtilizationChart"></canvas>
                </div>
            </div>
        </section>

        <section class="budget-section add-budget">
            <h2 class="section-title">Add New Budget</h2>
            <form id="addBudgetForm" class="add-budget-form">
                <div class="form-group">
                    <label for="category" class="form-label">Category:</label>
                    <input type="text" id="category" name="category" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="limit_amount" class="form-label">Limit Amount (RM):</label>
                    <input type="number" id="limit_amount" name="limit_amount" class="form-control" 
                           step="0.01" min="0.01" required>
                </div>
                <div class="form-group">
                    <label for="period" class="form-label">Period:</label>
                    <select id="period" name="period" class="form-control" required>
                        <option value="monthly" selected>Monthly</option>
                        <option value="weekly">Weekly</option>
                    </select>
                </div>
                <button type="submit" class="button primary">Add Budget</button>
            </form>
        </section>
    </main>

    <div id="notification" class="notification"></div>

    <!-- Your existing footer code remains the same -->
    <footer class="footer">
        <!-- ... existing footer code ... -->
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.1/chart.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            let spendingVsBudgetChart, budgetUtilizationChart;
            let allBudgetsData = [];

            // Initialize charts
            function initCharts() {
                const ctx1 = document.getElementById('spendingVsBudgetChart').getContext('2d');
                const ctx2 = document.getElementById('budgetUtilizationChart').getContext('2d');

                // Spending vs Budget Chart
                spendingVsBudgetChart = new Chart(ctx1, {
                    type: 'bar',
                    data: {
                        labels: [],
                        datasets: [
                            {
                                label: 'Budget Limit',
                                data: [],
                                backgroundColor: 'rgba(54, 162, 235, 0.7)',
                                borderColor: 'rgba(54, 162, 235, 1)',
                                borderWidth: 1
                            },
                            {
                                label: 'Amount Spent',
                                data: [],
                                backgroundColor: 'rgba(255, 99, 132, 0.7)',
                                borderColor: 'rgba(255, 99, 132, 1)',
                                borderWidth: 1
                            },
                            {
                                label: 'Remaining Amount',
                                data: [],
                                backgroundColor: 'rgba(75, 192, 192, 0.7)',
                                borderColor: 'rgba(75, 192, 192, 1)',
                                borderWidth: 1
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'RM' + value.toLocaleString('en-MY');
                                    }
                                }
                            }
                        },
                        plugins: {
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.dataset.label + ': RM' + context.raw.toLocaleString('en-MY');
                                    }
                                }
                            }
                        }
                    }
                });

                // Budget Utilization Chart
                budgetUtilizationChart = new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: ['Spent', 'Remaining'],
                        datasets: [{
                            data: [0, 100],
                            backgroundColor: [
                                'rgba(255, 99, 132, 0.7)',
                                'rgba(75, 192, 192, 0.7)'
                            ],
                            borderColor: [
                                'rgba(255, 99, 132, 1)',
                                'rgba(75, 192, 192, 1)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.label + ': RM' + context.raw.toLocaleString('en-MY');
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Load budgets from server
            async function loadBudgets() {
                try {
                    const response = await fetch('budgeting_api.php', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                    
                    if (!response.ok) throw new Error('Network response was not ok');
                    
                    const budgets = await response.json();
                    allBudgetsData = budgets;
                    renderBudgetsTable(budgets);
                    updateCharts();
                    updateSummaryCards(budgets);
                } catch (error) {
                    console.error('Error loading budgets:', error);
                    showNotification('Failed to load budgets. Please try again.', 'error');
                }
            }

            // Render budgets table
            function renderBudgetsTable(budgets) {
                const tableBody = document.getElementById('budgetsTableBody');
                tableBody.innerHTML = '';

                if (budgets.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="7">No budgets set.</td></tr>';
                    return;
                }

                budgets.forEach(budget => {
                    const spent = budget.limit_amount - budget.remaining_amount;
                    const progress = (spent / budget.limit_amount) * 100;
                    
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${escapeHtml(budget.category)}</td>
                        <td>RM${budget.limit_amount.toLocaleString('en-MY')}</td>
                        <td>${capitalizeFirstLetter(budget.period)}</td>
                        <td>RM${spent.toLocaleString('en-MY')}</td>
                        <td class="${budget.remaining_amount < 0 ? 'negative' : ''}">
                            RM${budget.remaining_amount.toLocaleString('en-MY')}
                        </td>
                        <td>
                            <div class="progress-container">
                                <div class="progress-bar ${progress > 100 ? 'over-budget' : ''}" 
                                     style="width: ${Math.min(progress, 100)}%">
                                    <span class="progress-text">${Math.round(progress)}%</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <button class="action-btn delete" data-id="${budget.budget_id}">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    `;
                    tableBody.appendChild(row);
                });

                // Add event listeners to delete buttons
                document.querySelectorAll('.action-btn.delete').forEach(btn => {
                    btn.addEventListener('click', deleteBudget);
                });
            }

            // Update charts with current data
            // Update your updateCharts function:

            function updateCharts() {
                if (allBudgetsData.length === 0) {
                    // Reset charts if no data
                    spendingVsBudgetChart.data.labels = [];
                    spendingVsBudgetChart.data.datasets.forEach(dataset => dataset.data = []);
                    spendingVsBudgetChart.update();
                    
                    budgetUtilizationChart.data.datasets[0].data = [0, 100];
                    budgetUtilizationChart.update();
                    return;
                }

                // Prepare data for charts
                const categories = [];
                const limits = [];
                const spent = [];
                const remaining = [];
                
                allBudgetsData.forEach(budget => {
                    categories.push(budget.category);
                    limits.push(parseFloat(budget.limit_amount));
                    spent.push(parseFloat(budget.limit_amount) - parseFloat(budget.remaining_amount));
                    remaining.push(parseFloat(budget.remaining_amount));
                });

                // Update Spending vs Budget Chart
                spendingVsBudgetChart.data.labels = categories;
                spendingVsBudgetChart.data.datasets[0].data = limits;
                spendingVsBudgetChart.data.datasets[1].data = spent;
                spendingVsBudgetChart.data.datasets[2].data = remaining;
                spendingVsBudgetChart.update();

                // Update Budget Utilization Chart - FIXED VERSION
                const totalLimit = limits.reduce((a, b) => a + b, 0);
                const totalSpent = spent.reduce((a, b) => a + b, 0);
                const totalRemaining = remaining.reduce((a, b) => a + b, 0);
                
                // Calculate percentages only if totalLimit > 0
                if (totalLimit > 0) {
                    const spentPercent = (totalSpent / totalLimit) * 100;
                    const remainingPercent = (totalRemaining / totalLimit) * 100;
                    
                    budgetUtilizationChart.data.datasets[0].data = [
                    parseFloat(spentPercent.toFixed(2)),
                    parseFloat(remainingPercent.toFixed(2))
                    ];
                } else {
                    budgetUtilizationChart.data.datasets[0].data = [0, 100];
                }
                
                budgetUtilizationChart.update();
            }

            // Update summary cards
            // In your budgeting.js file, update the updateSummaryCards function:

            function updateSummaryCards(budgets) {
              let totalBudget = 0;
              let totalSpent = 0;
              let totalRemaining = 0;

              budgets.forEach(budget => {
                totalBudget += parseFloat(budget.limit_amount);
                totalSpent += parseFloat(budget.limit_amount) - parseFloat(budget.remaining_amount);
                totalRemaining += parseFloat(budget.remaining_amount);
              });

              // Format with Indian Rupee symbol and proper number formatting
              document.getElementById('totalBudgetAmount').textContent = 
                'RM' + totalBudget.toLocaleString('en-MY', {maximumFractionDigits: 2});
              document.getElementById('totalSpentAmount').textContent = 
                'RM' + totalSpent.toLocaleString('en-MY', {maximumFractionDigits: 2});
              document.getElementById('totalRemainingAmount').textContent = 
                'RM' + totalRemaining.toLocaleString('en-MY', {maximumFractionDigits: 2});
            }

            // Delete budget
            async function deleteBudget(event) {
                const budgetId = event.currentTarget.getAttribute('data-id');
                if (!confirm('Are you sure you want to delete this budget?')) return;

                try {
                    const response = await fetch('budgeting_api.php', {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ budget_id: budgetId })
                    });

                    const result = await response.json();
                    if (result.success) {
                        showNotification('Budget deleted successfully!', 'success');
                        loadBudgets();
                    } else {
                        showNotification(result.error || 'Failed to delete budget', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showNotification('Failed to delete budget. Please try again.', 'error');
                }
            }

            // Add new budget
            document.getElementById('addBudgetForm').addEventListener('submit', async function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const data = Object.fromEntries(formData.entries());
                data.limit_amount = parseFloat(data.limit_amount);

                try {
                    const response = await fetch('budgeting_api.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify(data)
                    });

                    const result = await response.json();
                    if (result.success) {
                        showNotification('Budget added successfully!', 'success');
                        this.reset();
                        loadBudgets();
                    } else {
                        showNotification(result.error || 'Failed to add budget', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showNotification('Failed to add budget. Please try again.', 'error');
                }
            });

            // Refresh budgets
            document.getElementById('refreshBudgets').addEventListener('click', loadBudgets);

            // Helper functions
            function showNotification(message, type) {
                const notification = document.getElementById('notification');
                notification.textContent = message;
                notification.className = `notification ${type}`;
                notification.style.display = 'block';

                setTimeout(() => {
                    notification.style.display = 'none';
                }, 5000);
            }

            function escapeHtml(unsafe) {
                return unsafe
                    .replace(/&/g, "&amp;")
                    .replace(/</g, "&lt;")
                    .replace(/>/g, "&gt;")
                    .replace(/"/g, "&quot;")
                    .replace(/'/g, "&#039;");
            }

            function capitalizeFirstLetter(string) {
                return string.charAt(0).toUpperCase() + string.slice(1);
            }

            // Initialize everything
            initCharts();
            loadBudgets();
        });
    </script>
</body>
</html>