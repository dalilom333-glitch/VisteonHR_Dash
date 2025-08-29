<?php
session_start();
if (
    !isset($_SESSION['badge_number']) ||
    $_SESSION['loggedin'] !== true ||
    $_SESSION['role'] !== 'admin'
) {
    header('Location: login.html');
    exit;
}
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hr_dashboard";
$table_name = "validated_hiring_data";
try {
    $dsn = "mysql:host={$servername};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
$sheetID = "11Yvv_3wq19RbZxDFm5DbdW5Zk5n46fNJFf5JgUTNUcI";
$url = "https://opensheet.elk.sh/{$sheetID}/1";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_USERAGENT, 'PHP-Data-Fetcher/1.0');

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

$data = null;
if ($http_code === 200 && $response) {
    $data = json_decode($response, true);
}

if (empty($data)) {
    $error_message = "Error loading data. HTTP Code: {$http_code}. cURL Error: {$error}";
}
$success_message = null;
$db_error_message = null;
$delete_success_message = null;
$delete_error_message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['validated_rows'])) {
    if (!empty($data)) {
        $column_mapping = [
            'id' => 'id',
            'name' => 'name',
            'email' => 'email',
            'level of study' => 'Level Of Study',
            'university' => 'University',
            'seniority' => 'Seniority',
            'company last experience' => 'Company Last Experience',
            'cv' => 'CV',
            'date_added' => 'date_added',
            'is_validated' => 'is_validated',
            'comments' => 'comments', // New column for comments
        ];

        $db_columns = array_values($column_mapping);
        $mapped_headers = array_keys($column_mapping);

        $columns = implode(", ", array_map(function($column) {
            return "`" . trim($column) . "`";
        }, $db_columns));
        
        $placeholders = implode(", ", array_fill(0, count($db_columns), '?'));
        
        $sql_check = "SELECT id FROM " . $table_name . " WHERE name = ? AND email = ?";
        $stmt_check = $pdo->prepare($sql_check);

        $sql_insert = "INSERT INTO " . $table_name . " ({$columns}) VALUES ({$placeholders})";
        $stmt_insert = $pdo->prepare($sql_insert);
        
        $insert_count = 0;
        $duplicate_count = 0;

        foreach ($_POST['validated_rows'] as $validated_row_json) {
            $row_data = json_decode($validated_row_json, true);
            $row = $row_data['data']; // The original row data from the sheet
            $comments = $row_data['comments']; // The new comments field
            
            $row_normalized = array_change_key_case($row, CASE_LOWER);
            
            $name = $row_normalized['name'] ?? null;
            $email = $row_normalized['email'] ?? null;
            
            $stmt_check->execute([$name, $email]);
            $existing_record = $stmt_check->fetch(PDO::FETCH_ASSOC);

            if (!$existing_record) {
                $values = [];
                $record_id = uniqid();
                foreach ($mapped_headers as $sheet_header) {
                    if ($sheet_header === 'id') {
                        $values[] = $record_id;
                    } elseif ($sheet_header === 'date_added') {
                        if (!empty($row['Timestamp'])) {
                            $dateObject = DateTime::createFromFormat('d/m/Y H:i:s', $row['Timestamp']);
                            $values[] = $dateObject ? $dateObject->format('Y-m-d H:i:s') : date('Y-m-d H:i:s');
                        } else {
                            $values[] = date('Y-m-d H:i:s');
                        }
                    } elseif ($sheet_header === 'is_validated') {
                        $values[] = 1;
                    } elseif ($sheet_header === 'comments') {
                        $values[] = $comments; // ADDED: include comments in the values
                    } elseif (isset($row_normalized[$sheet_header])) {
                        $values[] = $row_normalized[$sheet_header];
                    } else {
                        $values[] = null;
                    }
                }
                
                $stmt_insert->execute($values);
                $insert_count++;
            } else {
                $duplicate_count++;
            }
        }
        $success_message = "Successfully validated and saved " . $insert_count . " new entries to the database. " . $duplicate_count . " entries were already in the database and were not re-added.";
    } else {
        $db_error_message = "No data loaded from the sheet to process.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = $_POST['delete_id'];
    try {
        $sql_delete = "DELETE FROM " . $table_name . " WHERE id = ?";
        $stmt_delete = $pdo->prepare($sql_delete);
        $stmt_delete->execute([$delete_id]);
        $delete_success_message = "Entry with ID " . htmlspecialchars($delete_id) . " has been successfully deleted.";
    } catch (PDOException $e) {
        $delete_error_message = "Error deleting entry: " . $e->getMessage();
    }
}
$validated_data = [];
try {
    $sql_fetch = "SELECT * FROM " . $table_name;
    $stmt_fetch = $pdo->query($sql_fetch);
    $validated_data = $stmt_fetch->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $db_fetch_error = "Error fetching data: " . $e->getMessage();
}

function formatCellContent($content) {
    if (filter_var($content, FILTER_VALIDATE_URL)) {
        return "<a href=\"" . htmlspecialchars($content) . "\" target=\"_blank\" rel=\"noopener noreferrer\" style=\"color: #FFA500;\">" . htmlspecialchars($content) . "</a>";
    }
    return htmlspecialchars($content);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hiring Follow Up</title>
    <style>
        /* Base styles */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            transition: background-color 0.3s, color 0.3s;
        }

        .container {
            max-width: 80%;
            width: 80%;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            position: relative;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            transition: background-color 0.3s, border 0.3s;
        }
        
        .header-container {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            gap: 1rem;
        }

        .message-box {
            position: absolute;
            top: 1rem;
            left: 50%;
            transform: translateX(-50%);
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: bold;
            z-index: 100;
            opacity: 0;
            transition: opacity 0.5s ease-in-out;
        }

        .message-box.show {
            opacity: 1;
        }

        .message-box.success {
            background-color: #4CAF50;
            color: white;
        }

        .message-box.error {
            background-color: #F44336;
            color: white;
        }
        
        h1 {
            font-size: 2.5rem;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }

        h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 1rem;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }
        table {
            border-collapse: collapse;
            width: 80%;
            margin: 5 auto;
            border-radius: 10px;
            overflow: hidden;
        }
        
        th, td {
            padding:8px;
            text-align: left;
            border: none;
        }
        
        thead {
            font-weight: bold;
        }
        
        tbody tr:hover {
            transition: background-color 0.3s ease;
        }
        .btn-submit {
            display: block;
            width: 200px;
            padding: 12px;
            margin: 20px auto 0;
            color: black;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.1s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .btn-delete {
            background-color: #FF6347;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 8px 12px;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.1s ease;
            margin-top: 10px;
        }
        
        .btn-delete:hover {
            background-color: #E55347;
            transform: translateY(-1px);
        }
        .results-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .result-item {
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .result-item h3 {
            margin: 0 0 10px 0;
        }

        .result-item p {
            margin: 5px 0;
        }
        
        .error {
            text-align: center;
            font-weight: bold;
            font-size: 1.2rem;
            margin-top: 2rem;
        }
        .comments-input {
            width: 100%;
            height: 50px; /* Shorter height */
            box-sizing: border-box;
            border-radius: 5px;
            padding: 5px;
            resize: vertical;
            display: none; /* Initially hidden */
        }
        .comment-container {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .mode-toggle {
            background: none;
            border: 2px solid;
            border-radius: 8px;
            padding: 8px 12px;
            cursor: pointer;
            font-weight: bold;
            transition: color 0.3s, background-color 0.3s;
        }

        /* Dark Mode */
        .dark-mode {
            background-color: #0f1127ff;
            color: white;
        }
        .dark-mode .container {
            background-color: rgba(31, 26, 26, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .dark-mode h1, .dark-mode h2, .dark-mode h3, .dark-mode a {
            color: #FFA500;
        }
        .dark-mode thead {
            background-color: #FFA500;
            color: black;
        }
        .dark-mode tbody tr:nth-child(even) {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .dark-mode tbody tr:nth-child(odd) {
            background-color: rgba(0, 0, 0, 0.1);
        }
        .dark-mode tbody tr:hover {
            background-color: rgba(255, 165, 0, 0.3);
        }
        .dark-mode .btn-submit {
            background-color: #FFA500;
        }
        .dark-mode .result-item {
            background-color: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }
        .dark-mode .result-item strong {
            color: #FFB733;
        }
        .dark-mode .comments-input {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .dark-mode .mode-toggle {
            color: #fff;
            border-color: #fff;
        }

        /* Light Mode */
        .light-mode {
            background-color: #f0f2f5;
            color: #333;
        }
        .light-mode .container {
            background-color: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            border: 1px solid rgba(0, 0, 0, 0.1);
        }
        .light-mode h1, .light-mode h2, .light-mode h3, .light-mode a {
            color: #d66400;
        }
        .light-mode thead {
            background-color: #d66400;
            color: white;
        }
        .light-mode tbody tr:nth-child(even) {
            background-color: rgba(0, 0, 0, 0.05);
        }
        .light-mode tbody tr:nth-child(odd) {
            background-color: rgba(255, 255, 255, 0.9);
        }
        .light-mode tbody tr:hover {
            background-color: rgba(214, 100, 0, 0.1);
        }
        .light-mode .btn-submit {
            background-color: #d66400;
            color: white;
        }
        .light-mode .result-item {
            background-color: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(0, 0, 0, 0.1);
        }
        .light-mode .result-item strong {
            color: #ff6600;
        }
        .light-mode .comments-input {
            background-color: rgba(240, 240, 240, 0.8);
            color: #333;
            border: 1px solid rgba(0, 0, 0, 0.3);
        }
        .light-mode .mode-toggle {
            color: #333;
            border-color: #333;
        }

        
        @media screen and (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .container {
                padding: 1rem;
            }
            
            table, thead, tbody, th, td, tr { 
                display: block; 
            }
            
            thead {
                display: none;
            }
            
            tr {
                margin-bottom: 15px;
                border-radius: 10px;
            }

            .dark-mode tr {
                background: rgba(255, 255, 255, 0.15);
            }
            .light-mode tr {
                background: rgba(0, 0, 0, 0.05);
            }

            
            td {
                text-align: right;
                padding-left: 50%;
                position: relative;
                border: none;
            }
            
            td:before {
                content: attr(data-label);
                position: absolute;
                left: 10px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                text-align: left;
                font-weight: bold;
            }

            .dark-mode td:before {
                color: #FFA500;
            }
            .light-mode td:before {
                color: #d66400;
            }
        }
    </style>
</head>
<body class="dark-mode">
    <div class="container">
        <div class="header-container">
            <h1>Hiring Follow UP</h1>
            <button id="mode-toggle" class="mode-toggle"></button>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div id="messageBox" class="message-box success show">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php elseif (isset($db_error_message)): ?>
            <div id="messageBox" class="message-box error show">
                <?php echo htmlspecialchars($db_error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($delete_success_message)): ?>
            <div id="messageBox" class="message-box success show">
                <?php echo htmlspecialchars($delete_success_message); ?>
            </div>
        <?php elseif (isset($delete_error_message)): ?>
            <div id="messageBox" class="message-box error show">
                <?php echo htmlspecialchars($delete_error_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($data): ?>
            <form action="" method="post">
                <table id="sheet-data">
                    <thead>
                        <tr>
                            <?php 
                            $headers = array_keys($data[0]);
                            foreach ($headers as $header) {
                                echo "<th>" . htmlspecialchars($header) . "</th>";
                            }
                            ?>
                            <th>Validation & Comments</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        foreach ($data as $rowIndex => $row) {
                            echo "<tr>";
                            foreach ($headers as $header) {
                                echo "<td data-label=\"" . htmlspecialchars($header) . "\">" . formatCellContent($row[$header]) . "</td>";
                            }
                            echo "<td data-label=\"Validation & Comments\">";
                            
                            // The checkbox and textarea are wrapped in a div
                            // The value of the checkbox now contains both the row data AND an empty 'comments' field
                            // This ensures the comments field is always part of the POST data for each checked row
                            echo "<div class='comment-container'>";
                            echo "<input type=\"checkbox\" name=\"validated_rows[]\" data-row-index=\"{$rowIndex}\" value=\"" . htmlspecialchars(json_encode(['data' => $row, 'comments' => ''])) . "\" onchange=\"toggleComments(this)\" />";
                            
                            // ADDED: New comments textarea
                            // The name attribute is an array with the row index as the key to associate it with the correct checkbox
                            echo "<textarea name=\"comments[{$rowIndex}]\" class=\"comments-input\" placeholder=\"Add comments...\"></textarea>";

                            echo "</div>";
                            echo "</td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
                <button type="submit" class="btn-submit">Validate & Save</button>
            </form>
        <?php else: ?>
            <p class="error"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <?php if (!empty($validated_data)): ?>
            <hr style="width: 100%; border: 0; height: 1px; background: rgba(255, 255, 255, 0.2);">
            <h2>Validated Entries</h2>
            <div class="results-list">
                <?php foreach ($validated_data as $row): ?>
                    <div class="result-item">
                        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($row['email']); ?></p>
                        <p><strong>Level Of Study:</strong> <?php echo htmlspecialchars($row['Level Of Study']); ?></p>
                        <p><strong>University:</strong> <?php echo htmlspecialchars($row['University']); ?></p>
                        <p><strong>Seniority:</strong> <?php echo htmlspecialchars($row['Seniority']); ?></p>
                        <p><strong>Company Last Experience:</strong> <?php echo htmlspecialchars($row['Company Last Experience']); ?></p>
                        <p><strong>CV:</strong> <?php echo formatCellContent($row['CV']); ?></p>
                        <p><strong>Date Added:</strong> <?php echo htmlspecialchars($row['date_added']); ?></p>
                        <p><strong>Comments:</strong> <?php echo htmlspecialchars($row['comments']); ?></p>
                        <form action="" method="post" onsubmit="return confirm('Are you sure you want to delete this entry?');">
                            <input type="hidden" name="delete_id" value="<?php echo htmlspecialchars($row['id']); ?>">
                            <button type="submit" class="btn-delete">Delete</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif (isset($db_fetch_error)): ?>
            <p class="error"><?php echo htmlspecialchars($db_fetch_error); ?></p>
        <?php endif; ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modeToggleBtn = document.getElementById('mode-toggle');
            const htmlBody = document.body;

            const setMode = (mode) => {
                htmlBody.className = mode;
                localStorage.setItem('theme', mode);
                if (mode === 'dark-mode') {
                    modeToggleBtn.textContent = 'Light Mode';
                } else {
                    modeToggleBtn.textContent = 'Dark Mode';
                }
            };

            const savedMode = localStorage.getItem('theme') || 'dark-mode';
            setMode(savedMode);

            modeToggleBtn.addEventListener('click', () => {
                if (htmlBody.classList.contains('light-mode')) {
                    setMode('dark-mode');
                } else {
                    setMode('light-mode');
                }
            });
        });

        function toggleComments(checkbox) {
            const commentsField = checkbox.closest('.comment-container').querySelector('.comments-input');
            const hiddenInput = checkbox;
            
            if (checkbox.checked) {
                commentsField.style.display = 'block';
                commentsField.required = true;

                commentsField.oninput = function() {
                    let value = JSON.parse(hiddenInput.value);
                    value.comments = this.value;
                    hiddenInput.value = JSON.stringify(value);
                };

            } else {
                commentsField.style.display = 'none';
                commentsField.required = false;
                commentsField.value = '';
                let value = JSON.parse(hiddenInput.value);
                value.comments = '';
                hiddenInput.value = JSON.stringify(value);
            }
        }
    </script>
</body>
</html>