<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: signin.html");
    exit();
}

require_once 'db_config.php';
$user_id = $_SESSION["user_id"];

// Reusable query function
function executeQuery(PDO $conn, string $sql, array $params = []): PDOStatement|false {
    try {
        $stmt = $conn->prepare($sql);
        foreach ($params as $key => $value) {
            $paramType = is_int($value) ? PDO::PARAM_INT : (is_bool($value) ? PDO::PARAM_BOOL : PDO::PARAM_STR);
            $stmt->bindValue($key + 1, $value, $paramType);
        }
        $stmt->execute();
        return $stmt;
    } catch (PDOException $e) {
        error_log("DB Error: " . $e->getMessage());
        return false;
    }
}

// Get User Info
$user = [];
$sql_user = "SELECT name FROM users WHERE user_id = ?";
if ($stmt = executeQuery($conn, $sql_user, [$user_id])) {
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
}

// Get Current Balance
$current_balance = 0.00;
$sql_balance = "SELECT SUM(balance) AS current_balance FROM accounts WHERE user_id = ?";
if ($stmt = executeQuery($conn, $sql_balance, [$user_id])) {
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    $current_balance = $data['current_balance'] ?? 0.00;
    $stmt->closeCursor();
}

// Total Income & Expense
$total_income = $total_expense = 0.00;
$sql_income = "SELECT SUM(amount) AS total_income FROM transactions WHERE user_id = ? AND type = 'income'";
if ($stmt = executeQuery($conn, $sql_income, [$user_id])) {
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_income = $data['total_income'] ?? 0.00;
    $stmt->closeCursor();
}
$sql_expense = "SELECT SUM(amount) AS total_expense FROM transactions WHERE user_id = ? AND type = 'expense'";
if ($stmt = executeQuery($conn, $sql_expense, [$user_id])) {
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_expense = $data['total_expense'] ?? 0.00;
    $stmt->closeCursor();
}

// Recent Transactions
$recent_transactions = [];
$sql_recent = "SELECT tr.tr_date, ac.account_name, tr.type, tr.amount 
               FROM transactions tr
               JOIN accounts ac ON tr.acc_id = ac.acc_id
               WHERE tr.user_id = ?
               ORDER BY tr.tr_date DESC LIMIT 5";
if ($stmt = executeQuery($conn, $sql_recent, [$user_id])) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $recent_transactions[] = $row;
    }
    $stmt->closeCursor();
}

// Income vs Expense Monthly Data
$income_expense_data = [];
$sql_chart = "SELECT 
                DATE_FORMAT(tr_date, '%Y-%m') AS month,
                SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS income,
                SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS expense
              FROM transactions
              WHERE user_id = ?
              GROUP BY month
              ORDER BY month ASC";
if ($stmt = executeQuery($conn, $sql_chart, [$user_id])) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $income_expense_data[] = $row;
    }
    $stmt->closeCursor();
}

// Budget (Food)
$spent_food = 0.00;
$sql_spent = "SELECT SUM(amount) as spent_food FROM transactions WHERE user_id = ? AND category = 'Food' AND type = 'expense'";
if ($stmt = executeQuery($conn, $sql_spent, [$user_id])) {
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $spent_food = $row['spent_food'] ?? 0.00;
    $stmt->closeCursor();
}

$budgeted_food = 0.00;
$sql_budget = "SELECT limit_amount FROM budgets WHERE user_id = ? AND category = 'Food' ORDER BY created_at DESC LIMIT 1";
if ($stmt = executeQuery($conn, $sql_budget, [$user_id])) {
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $budgeted_food = $row['limit_amount'] ?? 0.00;
    $stmt->closeCursor();
}

$conn = null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Finance Tracker Dashboard</title>
    <link rel="stylesheet" href="dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<header>
    <div class="container">
        <h1>Welcome, <?= htmlspecialchars($user['name'] ?? 'User') ?>!</h1>
        <nav>
            <ul>
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="transactions.php">Transactions</a></li>
                <li><a href="budgeting.php">Budgeting</a></li>
                <li><a href="settings.html">Settings</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </div>
</header>

<main class="container">
    <section class="overview">
        <div class="balance-card">
            <h2>Current Balance</h2>
            <p class="amount">RM<?= htmlspecialchars(number_format($current_balance, 2)) ?></p>
        </div>
        <div class="income-expense-card">
            <div class="income-card">
                <h3>Total Income</h3>
                <p class="amount income">RM<?= htmlspecialchars(number_format($total_income, 2)) ?></p>
            </div>
            <div class="expense-card">
                <h3>Total Expenses</h3>
                <p class="amount expense">RM<?= htmlspecialchars(number_format($total_expense, 2)) ?></p>
            </div>
        </div>
    </section>

    <section class="recent-transactions">
        <h2>Recent Transactions</h2>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Date</th><th>Account</th><th>Type</th><th>Amount</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_transactions)): ?>
                        <tr><td colspan="4">No recent transactions.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_transactions as $tr): ?>
                            <tr>
                                <td><?= htmlspecialchars($tr['tr_date']) ?></td>
                                <td><?= htmlspecialchars($tr['account_name']) ?></td>
                                <td><?= htmlspecialchars($tr['type']) ?></td>
                                <td class="<?= $tr['type'] ?>">RM<?= htmlspecialchars(number_format($tr['amount'], 2)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="transactions.php" class="button secondary">View All Transactions</a>
    </section>

    <section class="charts">
        <div class="chart-container">
            <h2>Income vs. Expenses</h2>
            <canvas id="incomeExpenseChart"></canvas>
        </div>
        <div class="chart-container">
            <h2>Budget Progress (Food)</h2>
            <canvas id="budgetProgressChart"></canvas>
        </div>
    </section>
</main>

<footer>
    <div class="container">
        <p>&copy; 2024 Finance Tracker. All rights reserved.</p>
    </div>
</footer>

<script>
    const incomeExpenseChart = new Chart(document.getElementById('incomeExpenseChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($income_expense_data, 'month')) ?>,
            datasets: [
                {
                    label: 'Income',
                    data: <?= json_encode(array_column($income_expense_data, 'income')) ?>,
                    borderColor: '#28a745',
                    backgroundColor: 'transparent'
                },
                {
                    label: 'Expenses',
                    data: <?= json_encode(array_column($income_expense_data, 'expense')) ?>,
                    borderColor: '#dc3545',
                    backgroundColor: 'transparent'
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' },
                tooltip: { mode: 'index', intersect: false }
            },
            interaction: { mode: 'nearest', axis: 'x', intersect: false },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    const budgetProgressChart = new Chart(document.getElementById('budgetProgressChart'), {
        type: 'doughnut',
        data: {
            labels: ['Spent', 'Remaining'],
            datasets: [{
                data: [<?= round($spent_food) ?>, <?= round(max(0, $budgeted_food - $spent_food)) ?>],
                backgroundColor: ['#ffc107', '#6c757d'],
                borderWidth: 0
            }]
        }
    });
</script>
</body>
</html>
