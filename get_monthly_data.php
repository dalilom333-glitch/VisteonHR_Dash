<?php
$servername = "localhost";
$username = "root"; // Your database username
$password = ""; // Your database password
$dbname = "hr_dashboard"; // The name of your database
session_start();
if (!isset($_SESSION['badge_number']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.html');
    exit;
}

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Prepare an array to hold all the monthly data
$monthly_data = [];
$error_message = null;

// Get the selected month and year from the URL or default to "all" and the current year
$selected_month = isset($_GET['month']) ? $_GET['month'] : 'all';
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Check connection
if ($conn->connect_error) {
    $error_message = "Connection failed: " . $conn->connect_error;
} else {
    // A function to generate and execute queries based on the selected month
    function get_data($conn, $table, $columns, $selected_year, $selected_month) {
        $data = [];
        $sql = "
            SELECT
                YEAR(c_date) AS year,
                MONTH(c_date) AS month,
                " . implode(', ', $columns) . "
            FROM $table
        ";
        
        $params = [];
        $param_types = '';

        if ($selected_month !== 'all') {
            $sql .= " WHERE YEAR(c_date) = ? AND MONTH(c_date) = ?";
            $params[] = $selected_year;
            $params[] = (int)$selected_month;
            $param_types = 'ii';
        } else {
            $sql .= " WHERE YEAR(c_date) = ?";
            $params[] = $selected_year;
            $param_types = 'i';
        }
        
        $sql .= " GROUP BY YEAR(c_date), MONTH(c_date) ORDER BY year, month;";
        
        $stmt = $conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($param_types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        $stmt->close();
        return $data;
    }

    // --- Query 1: Absenteism Rate ---
    $monthly_data['absenteeism'] = get_data($conn, 'absenteismrate', ['SUM(hourly) AS total_hourly_absenteeism', 'SUM(a_salaried) AS total_salaried_absenteeism'], $selected_year, $selected_month);

    // --- Query 2: Headcount ---
    $monthly_data['headcount'] = get_data($conn, 'headcount', ['SUM(hc_salaried) AS total_salaried_headcount', 'SUM(hc_indirect) AS total_indirect_headcount', 'SUM(hc_direct) AS total_direct_headcount'], $selected_year, $selected_month);

    // --- Query 3: Hiring ---
    $monthly_data['hiring'] = get_data($conn, 'hiring', ['SUM(hrg_salaried) AS total_salaried_hiring', 'SUM(hrg_indirect) AS total_indirect_hiring', 'SUM(hrg_direct) AS total_direct_hiring'], $selected_year, $selected_month);

    // --- Query 4: Turnover Rate ---
    $monthly_data['turnover'] = get_data($conn, 'turnoverrate', ['SUM(tr_salaried) AS total_salaried_turnover', 'SUM(tr_indirect) AS total_indirect_turnover', 'SUM(tr_direct) AS total_direct_turnover'], $selected_year, $selected_month);

    // Close the database connection
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly HR Dashboard</title>
    <style>
        /* General styling for both modes */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            transition: background-color 0.3s, color 0.3s;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            padding: 20px 40px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.5);
            transition: background-color 0.3s, box-shadow 0.3s;
        }

        h1 {
            text-align: center;
            color: #ff8c00;
        }

        p {
            text-align: center;
            margin-bottom: 30px;
        }

        .filter-section {
            text-align: center;
            margin-bottom: 20px;
        }

        .filter-section select {
            padding: 8px 12px;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: border-color 0.3s, background-color 0.3s, color 0.3s;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .card {
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            border-left: 5px solid #ff8c00;
            transition: background-color 0.3s, box-shadow 0.3s;
        }

        .card h2 {
            margin-top: 0;
            color: #ff8c00;
            font-size: 1.5em;
            text-align: center;
        }
        
        .loading-state, .error-state {
            text-align: center;
            font-size: 1.2em;
            grid-column: 1 / -1;
        }
        
        /* Light/Dark Mode Specific Styles */
        body.dark-mode {
            background-image:url(darkmodeback.png);
            color: #fff;
        }

        .dark-mode .container {
            background-color: #1a1a1a81;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.5);
        }

        .dark-mode p {
            color: #ddd;
        }
        
        .dark-mode .filter-section select {
            border: 1px solid #ffffff2f;
            background-color: hsla(229, 63%, 19%, 0.68);
;
            color: #fff;
        }

        .dark-mode .card {
            background-color: hsla(229, 63%, 19%, 0.68);
        }

        .dark-mode .loading-state {
            color: #888;
        }

        .dark-mode .error-state {
            color: #ff4500;
        }

        /* Light Mode Styles */
        body.light-mode {
            background-image: url(background.png);
            color: #333;
        }

        .light-mode .container {
            background-color: #ffffff2a;
             backdrop-filter: blur(5px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .light-mode p {
            color: #555;
        }

        .light-mode .filter-section select {
            border: 1px solid #ccc;
            background-color: #fff;
            color: #333;
        }

        .light-mode .card {
            background-color: #f9f9f9be;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .light-mode .loading-state {
            color: #666;
        }

        .light-mode .error-state {
            color: #d9534f;
        }
        
        /* Go Back & Light/Dark Mode Button */
        .header-buttons {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header-buttons .filter-button,
        .header-buttons .mode-toggle {
            background-color: transparent;
            border: 1px solid;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: background-color 0.3s, color 0.3s, border-color 0.3s;
        }

        .dark-mode .header-buttons .filter-button,
        .dark-mode .header-buttons .mode-toggle {
            color: #ccc;
            border-color: #ccc;
        }

        .dark-mode .header-buttons .filter-button:hover,
        .dark-mode .header-buttons .mode-toggle:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: #fff;
            border-color: #fff;
        }

        .light-mode .header-buttons .filter-button,
        .light-mode .header-buttons .mode-toggle {
            color: #555;
            border-color: #555;
        }

        .light-mode .header-buttons .filter-button:hover,
        .light-mode .header-buttons .mode-toggle:hover {
            background-color: rgba(0, 0, 0, 0.05);
            color: #333;
            border-color: #333;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
</head>
<body class="dark-mode"> <div class="container">
        <div class="header-buttons">
            <a href="choice.php">
                <button class="filter-button">Go Back</button>
            </a>
            <button id="mode-toggle" class="mode-toggle">Toggle Light/Dark Mode</button>
        </div>

        <h1>Monthly HR Dashboard</h1>
        <p>This page shows a summary of monthly HR metrics.</p>

        <div class="filter-section">
            <form id="filterForm" method="GET" action="">
                <label for="month">Select Month:</label>
                <select name="month" id="month">
                    <option value="all" <?php echo ($selected_month === 'all') ? 'selected' : ''; ?>>All Months</option>
                    <?php 
                        $months = [
                            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
                            7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                        ];
                        foreach ($months as $num => $name) {
                            $selected = ($num == $selected_month) ? 'selected' : '';
                            echo "<option value=\"$num\" $selected>$name</option>";
                        }
                    ?>
                </select>
            </form>
        </div>

        <div class="dashboard-grid" id="dashboard-content">
            <div class="loading-state" id="loading">Loading data...</div>
        </div>
    </div>
    
    <script>
        const monthlyData = <?php echo json_encode($monthly_data); ?>;
        const errorMessage = <?php echo json_encode($error_message); ?>;
        const selectedMonth = <?php echo json_encode($selected_month); ?>;

        document.addEventListener("DOMContentLoaded", () => {
            renderCharts();
            // Set initial mode from localStorage
            const savedMode = localStorage.getItem('theme') || 'dark-mode';
            document.body.className = savedMode;
        });

        document.getElementById('month').addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
        
        // Light/Dark Mode Toggle Logic
        document.getElementById('mode-toggle').addEventListener('click', function() {
            if (document.body.classList.contains('dark-mode')) {
                document.body.classList.remove('dark-mode');
                document.body.classList.add('light-mode');
                localStorage.setItem('theme', 'light-mode');
            } else {
                document.body.classList.remove('light-mode');
                document.body.classList.add('dark-mode');
                localStorage.setItem('theme', 'dark-mode');
            }
        });

        const getMonthName = (monthNumber) => {
            const date = new Date();
            date.setMonth(monthNumber - 1);
            return date.toLocaleString('en-US', { month: 'short' }); 
        };

        const renderCharts = () => {
            const dashboardContent = document.getElementById('dashboard-content');
            const loadingElement = document.getElementById('loading');
            
            if (loadingElement) {
                loadingElement.style.display = 'none';
            }

            if (errorMessage) {
                dashboardContent.innerHTML = `<div class="error-state">Error: ${errorMessage}</div>`;
                return;
            }

            dashboardContent.innerHTML = ''; // Clear previous content

            // Render Absenteism Rate Chart
            renderChart(
                'Absenteism Rate',
                monthlyData.absenteeism,
                'line',
                ['total_hourly_absenteeism', 'total_salaried_absenteeism'],
                ['Hourly Absenteeism', 'Salaried Absenteeism'],
                ['#ff6384', '#36a2eb']
            );

            // Render Headcount Chart
            renderChart(
                'Headcount',
                monthlyData.headcount,
                'bar',
                ['total_salaried_headcount', 'total_indirect_headcount', 'total_direct_headcount'],
                ['Salaried Headcount', 'Indirect Headcount', 'Direct Headcount'],
                ['#ffcd56', '#4bc0c0', '#9966ff']
            );

            // Render Hiring Chart
            renderChart(
                'Hiring',
                monthlyData.hiring,
                'bar',
                ['total_salaried_hiring', 'total_indirect_hiring', 'total_direct_hiring'],
                ['Salaried Hiring', 'Indirect Hiring', 'Direct Hiring'],
                ['#c9cbcf', '#ff9f40', '#42b983']
            );

            // Render Turnover Rate Chart
            renderChart(
                'Turnover Rate',
                monthlyData.turnover,
                'line',
                ['total_salaried_turnover', 'total_indirect_turnover', 'total_direct_turnover'],
                ['Salaried Turnover', 'Indirect Turnover', 'Direct Turnover'],
                ['#ff6384', '#36a2eb', '#ffcd56']
            );
        };

        const renderChart = (title, data, type, dataKeys, labelNames, colors) => {
            const dashboardContent = document.getElementById('dashboard-content');
            const card = document.createElement('div');
            card.className = 'card';
            
            const h2 = document.createElement('h2');
            h2.textContent = title;
            card.appendChild(h2);

            const canvas = document.createElement('canvas');
            canvas.id = `chart-${title.replace(/\s+/g, '-')}`;
            card.appendChild(canvas);

            dashboardContent.appendChild(card);

            if (data.length === 0) {
                const noData = document.createElement('p');
                noData.textContent = 'No data available for this month.';
                noData.style.textAlign = 'center';
                card.appendChild(noData);
                return;
            }

            const labels = data.map(item => `${getMonthName(item.month)} ${item.year}`);
            const datasets = dataKeys.map((key, index) => ({
                label: labelNames[index],
                data: data.map(item => item[key]),
                borderColor: colors[index],
                backgroundColor: colors[index],
                fill: false,
                tension: 0.1
            }));

            const config = {
                type: type,
                data: {
                    labels: labels,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        x: {
                            ticks: {
                                color: '#ddd'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            }
                        },
                        y: {
                            ticks: {
                                color: '#ddd'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: '#ddd'
                            }
                        },
                        title: {
                            display: true,
                            text: title,
                            color: '#ff8c00'
                        }
                    }
                }
            };
            
            // Function to update chart colors based on mode
            const updateChartColors = (mode) => {
                const isLight = mode === 'light-mode';
                const textColor = isLight ? '#333' : '#ddd';
                const gridColor = isLight ? 'rgba(0, 0, 0, 0.1)' : 'rgba(255, 255, 255, 0.1)';
                
                config.options.scales.x.ticks.color = textColor;
                config.options.scales.x.grid.color = gridColor;
                config.options.scales.y.ticks.color = textColor;
                config.options.scales.y.grid.color = gridColor;
                config.options.plugins.legend.labels.color = textColor;
            };

            // Initial color setup
            updateChartColors(localStorage.getItem('theme') || 'dark-mode');

            const newChart = new Chart(canvas, config);

            // Re-render chart on mode change
            document.getElementById('mode-toggle').addEventListener('click', () => {
                updateChartColors(document.body.className);
                newChart.update();
            });
        };
    </script>
</body>
</html>