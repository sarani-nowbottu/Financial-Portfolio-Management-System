<?php
require_once 'db_config.php';
session_start();

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $user, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Authentication Check
if (!isset($_SESSION['user_id'])) {
    header("Location: signin.php"); // Redirect to login
    exit;
}
$user_id = $_SESSION['user_id'];

// --- PHP Logic ---

// Helper function for JSON output
function sendJson($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['action']) && $_GET['action'] === 'getAccounts') {
            // --- GET Accounts ---
            $stmt = $conn->prepare("SELECT acc_id, account_name FROM accounts WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            sendJson($accounts);

        } elseif (isset($_GET['action']) && $_GET['action'] === 'getTransactions') {
            // --- GET Transactions ---
            $whereClauses = ['tr.user_id = ?'];
            $params = [$user_id];
        
            if (isset($_GET['acc_id']) && !empty($_GET['acc_id'])) {
                $whereClauses[] = 'tr.acc_id = ?';
                $params[] = $_GET['acc_id'];
            }
            if (isset($_GET['type']) && !empty($_GET['type'])) {
                $whereClauses[] = 'tr.type = ?';
                $params[] = $_GET['type'];
            }
            if (isset($_GET['category']) && !empty($_GET['category'])) {
                $whereClauses[] = 'tr.category = ?';
                $params[] = $_GET['category'];
            }
        
            $where = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
            $sql = "SELECT tr.tr_id, ac.account_name, tr.amount, tr.type, tr.category, tr.description, tr.tr_date 
                    FROM transactions tr
                    JOIN accounts ac ON tr.acc_id = ac.acc_id
                    $where 
                    ORDER BY tr.tr_date DESC";
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            sendJson($transactions);
        }

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // --- POST (Add) Transaction ---
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['acc_id'], $data['amount'], $data['type'], $data['tr_date'])) {
            $acc_id = $data['acc_id'];
            $amount = $data['amount'];
            $type = $data['type'];
            $category = $data['category'] ?? null;
            $description = $data['description'] ?? null;
            $tr_date = $data['tr_date'];

            $sql = "INSERT INTO transactions (user_id, acc_id, amount, type, category, description, tr_date) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$user_id, $acc_id, $amount, $type, $category, $description, $tr_date]);
            $new_transaction_id = $conn->lastInsertId();

            $updateAmount = ($type === 'income') ? $amount : -$amount;
            $updateSql = "UPDATE accounts SET balance = balance + ? WHERE acc_id = ? AND user_id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->execute([$updateAmount, $acc_id, $user_id]);

            sendJson(['message' => 'Transaction added successfully', 'tr_id' => $new_transaction_id]);
        } else {
            sendJson(['error' => 'Missing required fields'], 400);
        }

    } else {
        sendJson(['error' => 'Method not allowed'], 405);
    }

} catch (PDOException $e) {
    sendJson(['error' => 'Database error: ' . $e->getMessage()], 500);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance Tracker - Transactions</title>
    <link rel="stylesheet" href="transactions.css">  </head>
<body>

    <header>
        <div class="container">
            <h1>Finance Tracker</h1>
            <nav>
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="transactions.php" class="active">Transactions</a></li>
                    <li><a href="budgeting.php">Budgeting</a></li>
                    <li><a href="settings.html">Settings</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container transactions-page">
        
        <section class="transaction-list">
            <h2>Transaction History</h2>
            <div class="filter-options">
                <label for="filter-account">Filter by Account:</label>
                <select id="filter-account">
                    <option value="">All Accounts</option>
                </select>
                <label for="filter-type">Filter by Type:</label>
                <select id="filter-type">
                    <option value="">All Types</option>
                    <option value="income">Income</option>
                    <option value="expense">Expense</option>
                </select>
                <label for="filter-category">Filter by Category:</label>
                <input type="text" id="filter-category" placeholder="Enter category">
                <button class="button secondary">Filter</button>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Account</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody id="transactionsTableBody">
                </tbody>
            </table>
            <div class="pagination">
            </div>
        </section>

        <section class="transactions-charts">
            <h2>Transaction Insights</h2>
            <div class="charts-container">
                <div class="chart-item">
                    <h3>Expenses by Category</h3>
                    <canvas id="expensesByCategoryChart"></canvas>
                </div>
                <div class="chart-item">
                    <h3>Income vs. Expenses (Monthly)</h3>
                    <canvas id="incomeVsExpensesChart"></canvas>
                </div>
            </div>
        </section>

        <section class="add-transaction">
            <h2>Add New Transaction</h2>
            <form id="addTransactionForm">
                <div class="form-group">
                    <label for="acc_id">Account:</label>
                    <select id="acc_id" name="acc_id" required>
                        <option value="">Select Account</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="type">Type:</label>
                    <select id="type" name="type" required>
                        <option value="">Select Type</option>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="amount">Amount:</label>
                    <input type="number" id="amount" name="amount" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="category">Category:</label>
                    <input type="text" id="category" name="category">
                </div>
                <div class="form-group">
                    <label for="description">Description:</label>
                    <textarea id="description" name="description"></textarea>
                </div>
                <div class="form-group">
                    <label for="tr_date">Date:</label>
                    <input type="date" id="tr_date" name="tr_date" required>
                </div>
                <button type="submit" class="button primary">Add Transaction</button>
            </form>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2025 Finance Tracker. All rights reserved.</p>
            <nav>
                <ul>
                    <li><a href="#privacy">Privacy Policy</a></li>
                    <li><a href="#terms">Terms of Service</a></li>
                </ul>
            </nav>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            loadAccounts();
            loadAndRenderTransactions(); // FIX 1: Initial load uses loadAndRenderTransactions

            const addTransactionForm = document.getElementById('addTransactionForm');
            const transactionsTableBody = document.getElementById('transactionsTableBody');
            const filterAccountSelect = document.getElementById('filter-account');
            const filterTypeSelect = document.getElementById('filter-type');

            let expensesChart = null; // FIX 2: Chart instances
            let incomeVsChart = null;

            function loadAccounts() {
                fetch('transactions.php?action=getAccounts')
                    .then(response => response.json())
                    .then(accounts => {
                        const accountSelect = document.getElementById('acc_id');
                        accountSelect.innerHTML = '<option value="">Select Account</option>';
                        filterAccountSelect.innerHTML = '<option value="">All Accounts</option>';
                        accounts.forEach(account => {
                            const option = document.createElement('option');
                            option.value = account.acc_id;
                            option.textContent = account.account_name;
                            accountSelect.appendChild(option);

                            const filterOption = document.createElement('option');
                            filterOption.value = account.acc_id;
                            filterOption.textContent = account.account_name;
                            filterAccountSelect.appendChild(filterOption);
                        });
                    })
                    .catch(error => console.error('Error loading accounts:', error));
            }

            function loadAndRenderTransactions(filters = {}) { // Renamed function
                filters.action = 'getTransactions';
                const queryParams = new URLSearchParams(filters).toString();
                fetch('transactions.php?' + queryParams)
                    .then(response => response.json())
                    .then(transactions => {
                        transactionsTableBody.innerHTML = '';
                        if (transactions.length === 0) {
                            transactionsTableBody.innerHTML = '<tr><td colspan="6">No transactions found.</td></tr>';
                            return;
                        }
                        transactions.forEach(transaction => {
                            const row = transactionsTableBody.insertRow();
                            row.insertCell().textContent = transaction.tr_date;
                            row.insertCell().textContent = transaction.account_name;
                            row.insertCell().textContent = transaction.type;
                            row.insertCell().textContent = transaction.category || '-';
                            row.insertCell().textContent = transaction.description || '-';
                            row.insertCell().textContent = parseFloat(transaction.amount).toFixed(2);
                        });

                        renderCharts(transactions); // Call renderCharts here
                    })
                    .catch(error => console.error('Error loading transactions:', error));
            }

            function renderCharts(transactions) { // FIX 2: Chart rendering
                // Destroy previous charts
                if (expensesChart) expensesChart.destroy();
                if (incomeVsChart) incomeVsChart.destroy();

                const expensesData = groupByCategory(transactions, 'expense');
                const expensesCtx = document.getElementById('expensesByCategoryChart').getContext('2d');
                expensesChart = new Chart(expensesCtx, {
                    type: 'pie',
                    data: {
                        labels: Object.keys(expensesData),
                        datasets: [{
                            data: Object.values(expensesData),
                            backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#8AFFC1', '#A28AFF']
                        }]
                    }
                });

                const monthly = groupByMonth(transactions);
                const months = Object.keys(monthly).sort();
                const income = months.map(m => monthly[m].income);
                const expenses = months.map(m => monthly[m].expense);
                const incomeVsCtx = document.getElementById('incomeVsExpensesChart').getContext('2d');
                incomeVsChart = new Chart(incomeVsCtx, {
                    type: 'bar',
                    data: {
                        labels: months,
                        datasets: [
                            {
                                label: 'Income',
                                data: income,
                                backgroundColor: '#4CAF50'
                            },
                            {
                                label: 'Expense',
                                data: expenses,
                                backgroundColor: '#F44336'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: { beginAtZero: true }
                        }
                    }
                });
            }

            function groupByCategory(transactions, type) {
                return transactions.filter(t => t.type === type).reduce((acc, t) => {
                    acc[t.category || 'Uncategorized'] = (acc[t.category || 'Uncategorized'] || 0) + parseFloat(t.amount);
                    return acc;
                }, {});
            }

            function groupByMonth(transactions) {
                return transactions.reduce((acc, t) => {
                    const month = t.tr_date.substring(0, 7);
                    if (!acc[month]) {
                        acc[month] = { income: 0, expense: 0 };
                    }
                    acc[month][t.type] += parseFloat(t.amount);
                    return acc;
                }, {});
            }


            addTransactionForm.addEventListener('submit', function(event) {
                event.preventDefault();
                const formData = new FormData(addTransactionForm);
                const transactionData = Object.fromEntries(formData.entries());

                fetch('transactions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(transactionData)
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Transaction added:', data);
                    loadAndRenderTransactions(); // FIX 1: Reload with loadAndRenderTransactions
                    addTransactionForm.reset();
                })
                .catch(error => console.error('Error adding transaction:', error));
            });

            filterAccountSelect.addEventListener('change', function() {
                const accountId = this.value;
                const type = filterTypeSelect.value;
                const category = document.getElementById('filter-category').value; // Get category filter
                loadAndRenderTransactions({ acc_id: accountId, type: type, category: category }); // FIX 1: Use loadAndRenderTransactions
            });

            filterTypeSelect.addEventListener('change', function() {
                const type = this.value;
                const accountId = filterAccountSelect.value;
                const category = document.getElementById('filter-category').value; // Get category filter
                loadAndRenderTransactions({ acc_id: accountId, type: type, category: category }); // FIX 1: Use loadAndRenderTransactions
            });

            // Add button filter too:
            document.querySelector('.filter-options .button').addEventListener('click', function() {
                const accountId = filterAccountSelect.value;
                const type = filterTypeSelect.value;
                const category = document.getElementById('filter-category').value; // Get category filter
                loadAndRenderTransactions({ acc_id: accountId, type: type, category: category }); // FIX 1: Use loadAndRenderTransactions
            });
        });
    </script>

</body>
</html>