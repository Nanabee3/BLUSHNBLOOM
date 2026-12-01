
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

// Search and filter inputs
$search = trim($_GET['search'] ?? '');
$actionFilter = trim($_GET['action'] ?? '');

// Pagination settings
$recordsPerPage = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $recordsPerPage;

// Fetch available activity types
$actionStmt = $pdo->query("
    SELECT DISTINCT action
    FROM activity_logs
    ORDER BY action ASC
");

$actions = $actionStmt->fetchAll(PDO::FETCH_COLUMN);

// Build search conditions
$where = [];
$params = [];

if ($search !== '') {

    $where[] = "(
        u.full_name LIKE :name_search
        OR al.action LIKE :action_search
        OR al.description LIKE :description_search
    )";

    $searchValue = '%' . $search . '%';

    $params[':name_search'] = $searchValue;
    $params[':action_search'] = $searchValue;
    $params[':description_search'] = $searchValue;
}

if ($actionFilter !== '') {
    $where[] = "al.action = :action_filter";
    $params[':action_filter'] = $actionFilter;
}

// Prepare WHERE clause
$whereSQL = '';

if (!empty($where)) {
    $whereSQL = ' WHERE ' . implode(' AND ', $where);
}

// Count matching records for pagination
$countSQL = "
    SELECT COUNT(*)
    FROM activity_logs al
    LEFT JOIN users u
        ON al.user_id = u.user_id
    $whereSQL
";

$countStmt = $pdo->prepare($countSQL);
$countStmt->execute($params);

$totalRecords = (int) $countStmt->fetchColumn();

$totalPages = max(
    1,
    (int) ceil($totalRecords / $recordsPerPage)
);

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $recordsPerPage;
}

// Fetch activity records
$sql = "
    SELECT
        al.log_id,
        al.user_id,
        al.action,
        al.description,
        al.ip_address,
        al.created_at,
        u.full_name,
        u.role

    FROM activity_logs al

    LEFT JOIN users u
        ON al.user_id = u.user_id

    $whereSQL

    ORDER BY al.created_at DESC, al.log_id DESC

    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

// Bind search and filter parameters
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_STR);
}

// Bind pagination values as integers
$stmt->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$activityLogs = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Activity Logs - Blush & Bloom</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #fff5f7;
            margin: 0;
            padding: 30px;
            color: #4b2630;
        }

        h1 {
            color: #b76e79;
        }

        .description {
            color: #76545b;
        }

        .filter-section {
            background-color: white;
            padding: 20px;
            margin-top: 25px;
            border: 1px solid #ead5da;
            border-radius: 8px;
        }

        input, select, button {
            padding: 10px;
            margin: 5px;
            border: 1px solid #d9b5bd;
            border-radius: 5px;
        }

        button {
            background-color: #b76e79;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background-color: #96515d;
        }

        .reset-link {
            color: #b76e79;
            margin-left: 10px;
        }

        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
            background-color: white;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ead5da;
            text-align: left;
        }

        th {
            background-color: #e8b4bd;
            color: #4b2630;
        }

        tr:nth-child(even) {
            background-color: #fffafb;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #76545b;
        }

        .action-label {
            font-weight: bold;
            color: #96515d;
        }

        .description-cell {
            max-width: 300px;
            overflow-wrap: anywhere;
        }

        .pagination {
            margin-top: 25px;
            text-align: center;
        }

        .pagination a,
        .pagination span {
            display: inline-block;
            padding: 9px 13px;
            margin: 3px;
            border: 1px solid #d9b5bd;
            border-radius: 5px;
            text-decoration: none;
            color: #96515d;
            background-color: white;
        }

        .pagination .current {
            background-color: #b76e79;
            color: white;
        }

        .pagination .disabled {
            color: #aaa;
            pointer-events: none;
        }

        .summary {
            margin-top: 20px;
            font-weight: bold;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .filter-section {
                padding: 12px;
            }
        }
        .back-link {
    display: inline-block;
    margin-bottom: 20px;
    padding: 10px 18px;
    background-color: #b76e79;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: bold;
}

.back-link:hover {
    background-color: #9f5965;
}
    </style>
</head>

<body>

    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>

    <h1>Activity Logs</h1>

    <p class="description">
        Monitor and review important activities performed in Blush & Bloom.
    </p>

    <div class="filter-section">

        <h3>Search and Filter Activity Logs</h3>

        <form method="GET" action="activity_logs.php">

            <input
                type="text"
                name="search"
                placeholder="Search user or activity"
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <select name="action">

                <option value="">All Activities</option>

                <?php foreach ($actions as $action): ?>

                    <option
                        value="<?php echo htmlspecialchars($action); ?>"
                        <?php echo $actionFilter === $action ? 'selected' : ''; ?>
                    >
                        <?php echo htmlspecialchars($action); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit">Search</button>

            <a class="reset-link" href="activity_logs.php">
                Reset
            </a>

        </form>

    </div>

    <div class="summary">
        Total Activity Records: <?php echo $totalRecords; ?>
    </div>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>Log ID</th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Action</th>
                    <th>Description</th>
                    <th>IP Address</th>
                    <th>Date and Time</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($activityLogs) > 0): ?>

                    <?php foreach ($activityLogs as $log): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($log['log_id']); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $log['full_name'] ?? 'Deleted User'
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $log['role'] ?? 'N/A'
                                );
                                ?>
                            </td>

                            <td class="action-label">
                                <?php echo htmlspecialchars($log['action']); ?>
                            </td>

                            <td class="description-cell">
                                <?php echo htmlspecialchars($log['description']); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $log['ip_address'] ?? 'N/A'
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    date('d M Y, h:i A', strtotime($log['created_at']))
                                );
                                ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty-message">
                            No activity records found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <?php if ($totalPages > 1): ?>

        <div class="pagination">

            <?php
            $queryParams = [
                'search' => $search,
                'action' => $actionFilter
            ];
            ?>

            <?php if ($page > 1): ?>

                <?php
                $queryParams['page'] = $page - 1;
                $previousUrl = '?' . http_build_query($queryParams);
                ?>

                <a href="<?php echo htmlspecialchars($previousUrl); ?>">
                    Previous
                </a>

            <?php else: ?>

                <span class="disabled">Previous</span>

            <?php endif; ?>

            <span class="current">
                Page <?php echo $page; ?> of <?php echo $totalPages; ?>
            </span>

            <?php if ($page < $totalPages): ?>

                <?php
                $queryParams['page'] = $page + 1;
                $nextUrl = '?' . http_build_query($queryParams);
                ?>

                <a href="<?php echo htmlspecialchars($nextUrl); ?>">
                    Next
                </a>

            <?php else: ?>

                <span class="disabled">Next</span>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</body>
</html>
