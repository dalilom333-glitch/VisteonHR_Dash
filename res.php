<?php
session_start();
if (!isset($_SESSION['badge_number']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.html');
    exit;
}
header('Content-Type: text/html; charset=utf-8');
include 'db_config.php';
set_time_limit(300);    
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hr_dashboard";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
function fetchDataForChart($conn, $table, $columns, $startDate = null, $endDate = null) {
    $data = [];
    $sql = "SELECT c_date, $columns FROM $table";
    $whereClauses = [];
    if ($startDate) {
        $whereClauses[] = "c_date >= '$startDate'";
    }
    if ($endDate) {
        $whereClauses[] = "c_date <= '$endDate'";
    }
    if (!empty($whereClauses)) {
        $sql .= " WHERE " . implode(" AND ", $whereClauses);
    }
    $sql .= " ORDER BY c_date ASC";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    return $data;
}
function fetchValidatedHiringDataForChart($conn, $startDate = null, $endDate = null) {
    $data = [];
    $sql = "SELECT DATE(date_added) AS chart_date, COUNT(*) AS count FROM validated_hiring_data";
    $whereClauses = [];
    if ($startDate) {
        $whereClauses[] = "DATE(date_added) >= '$startDate'";
    }
    if ($endDate) {
        $whereClauses[] = "DATE(date_added) <= '$endDate'";
    }
    if (!empty($whereClauses)) {
        $sql .= " WHERE " . implode(" AND ", $whereClauses);
    }
    $sql .= " GROUP BY chart_date ORDER BY chart_date ASC";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    return $data;
}
function fetchInternshipDataForChart($conn, $startDate = null, $endDate = null) {
    $data = [];
    $sql = "SELECT 
                DATE_FORMAT(internship_date, '%Y-%m') AS month,
                intern_type,
                SUM(nb_interns) AS total_interns
            FROM internships";
    
    $whereClauses = [];
    if ($startDate) {
        $whereClauses[] = "internship_date >= '$startDate'";
    }
    if ($endDate) {
        $whereClauses[] = "internship_date <= '$endDate'";
    }
    if (!empty($whereClauses)) {
        $sql .= " WHERE " . implode(" AND ", $whereClauses);
    }
    
    $sql .= " GROUP BY month, intern_type ORDER BY month ASC";
    
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    return $data;
}
$startDate = $_POST['startDate'] ?? null;
$endDate = $_POST['endDate'] ?? null;
$headcountChartData = fetchDataForChart($conn, 'headcount', 'hc_salaried, hc_indirect, hc_direct', $startDate, $endDate);
$turnoverChartData = fetchDataForChart($conn, 'turnoverrate', 'tr_salaried, tr_indirect, tr_direct', $startDate, $endDate);
$hiringChartData = fetchDataForChart($conn, 'hiring', 'hrg_salaried, hrg_indirect, hrg_direct', $startDate, $endDate);
$absenteeismChartData = fetchDataForChart($conn, 'absenteismrate', 'hourly, a_salaried', $startDate, $endDate);
$validatedHiringChartData = fetchValidatedHiringDataForChart($conn, $startDate, $endDate);
$internshipChartData = fetchInternshipDataForChart($conn, $startDate, $endDate);
$sql_employees = "SELECT SUM(total_employees) AS total_employees FROM employees_data";
$result_employees = $conn->query($sql_employees);
$total_employees = 0;
if ($result_employees && $result_employees->num_rows > 0) {
    $row_employees = $result_employees->fetch_assoc();
    $total_employees = (int)$row_employees['total_employees'];
}

$sql_headcount = "SELECT SUM(hc_salaried) AS total_salaried, SUM(hc_indirect) AS total_indirect, SUM(hc_direct) AS total_direct FROM headcount";
$result_headcount = $conn->query($sql_headcount);
$total_headcount = 0;
if ($result_headcount && $result_headcount->num_rows > 0) {
    $row_headcount = $result_headcount->fetch_assoc();
    $total_salaried = (int)$row_headcount['total_salaried'];
    $total_indirect = (int)$row_headcount['total_indirect'];
    $total_direct = (int)$row_headcount['total_direct'];
    $total_headcount = $total_salaried + $total_indirect + $total_direct;
}
$headcountRate = ($total_employees > 0) ? number_format(($total_headcount / $total_employees) * 100, 2) . '%' : '0.00%';

$sql_turnover = "SELECT SUM(tr_salaried) AS total_salaried, SUM(tr_indirect) AS total_indirect, SUM(tr_direct) AS total_direct FROM turnoverrate";
$result_turnover = $conn->query($sql_turnover);
$total_turnover = 0;
if ($result_turnover && $result_turnover->num_rows > 0) {
    $row_turnover = $result_turnover->fetch_assoc();
    $total_turnover = (int)$row_turnover['total_salaried'] + (int)$row_turnover['total_indirect'] + (int)$row_turnover['total_direct'];
}
$turnoverRate = ($total_employees > 0) ? number_format(($total_turnover / $total_employees) * 100, 2) . '%' : '0.00%';

$sql_absent = "SELECT SUM(hourly) AS total_hourly, SUM(a_salaried) AS total_salaried FROM absenteismrate";
$result_absent = $conn->query($sql_absent);
$total_absent = 0;
if ($result_absent && $result_absent->num_rows > 0) {
    $row_absent = $result_absent->fetch_assoc();
    $total_absent = (int)$row_absent['total_hourly'] + (int)$row_absent['total_salaried'];
}
$absenteeismRate = ($total_employees > 0) ? number_format(($total_absent / $total_employees) * 100, 2) . '%' : '0.00%';

$sql_hiring = "SELECT SUM(hrg_salaried) AS total_salaried, SUM(hrg_indirect) AS total_indirect, SUM(hrg_direct) AS total_direct FROM hiring";
$result_hiring = $conn->query($sql_hiring);
$total_hired = 0;
if ($result_hiring && $result_hiring->num_rows > 0) {
    $row_hiring = $result_hiring->fetch_assoc();
    $total_hired = (int)$row_hiring['total_salaried'] + (int)$row_hiring['total_indirect'] + (int)$row_hiring['total_direct'];
}
$hiringRate = ($total_employees > 0) ? number_format(($total_hired / $total_employees) * 100, 2) . '%' : '0.00%';

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Dashboard</title>
    <link href='https://fonts.googleapis.com/css?family=Inter' rel='stylesheet'>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>

        h1 { color: darkorange; }
        h2 { font-family: 'Inter', sans-serif; font-size: 12px; font-style: Medium; }
        body { font-family: 'Inter', sans-serif; font-style: Medium; background-image: url(darkmodeback.png); background-repeat: no-repeat; background-size: cover; background-position: center; color: #fff; padding: 20px; }
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px; }
        .chart-container { background: linear-gradient(166deg, rgba(6, 11, 40, 0.40) 94%, rgba(10, 14, 35, 0.35) 49%); border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); padding: 20px; height: 400px; display: flex; flex-direction: column; justify-content: center; font-family: 'Inter', sans-serif; font-style: Medium; }
        .metrics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .metric-card { background: linear-gradient(166deg, rgba(6, 11, 40, 0.40) 94%, rgba(10, 14, 35, 0.35) 49%); border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); padding: 20px; text-align: center; }
        .metric-value { font-size: 2.5rem; font-weight: bold; color: darkorange; margin-top: 10px; }
        .logout-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        .logout-button {
            background-color: transparent;
            border: 1px solid #ccc;
            color: #ccc;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: background-color 0.3s, color 0.3s, border-color 0.3s;
        }
        .logout-button:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: #fff;
            border-color: #fff;
        }
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .filter-button {
            background-color: transparent;
            border: 1px solid #ccc;
            color: #ccc;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: background-color 0.3s, color 0.3s, border-color 0.3s;
        }
        .filter-button:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: #fff;
            border-color: #fff;
        }
        .modal {
            display: none; 
            position: fixed;
            z-index: 1001; 
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7); 
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: linear-gradient(166deg, rgba(6, 11, 40, 0.9) 94%, rgba(10, 14, 35, 0.85) 49%);
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            position: relative;
            color: white;
            font-family: 'Inter', sans-serif;
        }
        .close-button {
            color: #aaa;
            position: absolute;
            top: 10px;
            right: 20px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close-button:hover, .close-button:focus {
            color: white;
            text-decoration: none;
            cursor: pointer;
        }
        .modal-content h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        .modal-content form label {
            display: block;
            margin-top: 15px;
            margin-bottom: 5px;
        }
        .modal-content form input[type="date"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 6px;
            border: 1px solid #555;
            background-color: #333;
            color: white;
        }
        .apply-filter-button {
            width: 100%;
            margin-top: 20px;
        }
        body.light-mode {
            background-image: url(background.png);
            background-color: #f0f0f0; 
            color: #333;
        }
        body.light-mode h1 {
            color: #007bff;
        }
        body.light-mode h2,
        body.light-mode .metric-card,
        body.light-mode .chart-container {
            color: #333;
            background: #fff;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        body.light-mode .metric-value {
            color: #333;
        }
        body.light-mode .filter-button,
        body.light-mode .logout-button {
            border-color: #333;
            color: #333;
        }
        body.light-mode .filter-button:hover,
        body.light-mode .logout-button:hover {
            background-color: rgba(0, 0, 0, 0.05);
            color: #000;
        }
        body.light-mode .modal-content {
            background: #fff;
            color: #333;
        }
        body.light-mode .modal-content form input[type="date"] {
            border: 1px solid #ccc;
            background-color: #f9f9f9;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="logout-container">

    </div>
    
    
    <div class="header-container">
        <h1 style="color:darkorange;">DAILY DASHBOARD</h1>
        
        <button id="filterButton" class="filter-button">Filter Charts</button>
        <button id="theme-toggle-button" class="filter-button">Switch to Light Mode</button>
                <a href="logout.php">
            <button id="filterButton" class="filter-button">
                Log Out
            </button></a>
            <a href="choice.php">
                <button id="filterButton" class="filter-button">
                Go Back 
            </button></a>
        
        
        
    </div>

    <div id="filterModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Filter Charts by Date</h2>
            <form id="filterForm" action="" method="post">
                <label for="startDate">Start Date:</label>
                <input type="date" id="startDate" name="startDate">
                <label for="endDate">End Date:</label>
                <input type="date" id="endDate" name="endDate">
                <button type="submit" class="apply-filter-button">Apply Filter</button>
            </form>
        </div>
    </div>

    <div class="metrics-grid">
        <div class="metric-card">
            <h2>Total Employees</h2>
            <p id="total-employees-display" class="metric-value"><?php echo $total_employees; ?></p>
        </div>
        <div class="metric-card">
            <h2>Headcount Rate</h2>
            <p id="headcount-rate-display" class="metric-value"><?php echo $headcountRate; ?></p>
        </div>
        <div class="metric-card">
            <h2>Turnover Rate</h2>
            <p id="turnover-rate-display" class="metric-value"><?php echo $turnoverRate; ?></p>
        </div>
        <div class="metric-card">
            <h2>Absenteeism Rate</h2>
            <p id="absenteeism-rate-display" class="metric-value"><?php echo $absenteeismRate; ?></p>
        </div>
        <div class="metric-card">
            <h2>Hiring Rate</h2>
            <p id="hiring-rate-display" class="metric-value"><?php echo $hiringRate; ?></p>
        </div>
    </div>
    
    <div class="dashboard-grid">
        <div class="chart-container">
            <h2 style="text-align: left;">Headcount Trend</h2>
            <canvas id="headcount-chart"></canvas>
        </div>
        <div class="chart-container">
            <h2 style="text-align: left;">Turnover Rate</h2>
            <canvas id="turnover-chart"></canvas>
        </div>
        <div class="chart-container">
            <h2 style="text-align: left;">Absenteeism Trend</h2>
            <canvas id="absenteeism-chart"></canvas>
        </div>
        <div class="chart-container">
            <h2 style="text-align: left;">Hiring Rate</h2>
            <canvas id="hiring-chart"></canvas>
        </div>
        <div class="chart-container">
            <h2 style="text-align: left;">Validated Hires Trend</h2>
            <canvas id="validated-hiring-chart"></canvas>
        </div>
        <div class="chart-container">
            <h2 style="text-align: left;">Internships by Month and Type</h2>
            <canvas id="internship-chart"></canvas>
        </div>
    </div>
    <script>
        let charts = {};
        function getChartColors() {
            const isLightMode = document.body.classList.contains('light-mode');
            return {
                textColor: isLightMode ? '#333' : 'white',
                gridColor: isLightMode ? 'rgba(0,0,0,0.1)' : 'rgba(255,255,255,0.1)',
                chartColors: {
                    salaried: 'rgba(255, 159, 64, 1)', 
                    indirect: 'rgba(37, 87, 145, 1)', 
                    direct: 'rgba(107, 97, 255, 1)', 
                    hourly: 'rgba(54, 162, 235, 1)',
                    'Summer Internship': 'rgba(255, 99, 132, 1)',
                    'PFE Internship': 'rgba(54, 162, 235, 1)',
                    'Project Internship': 'rgba(75, 192, 192, 1)'
                }
            };
        }

        function createChart(id, type, data, options) {
            const ctx = document.getElementById(id).getContext('2d');
            if (charts[id]) {
                charts[id].destroy(); // Destroy previous chart instance
            }
            charts[id] = new Chart(ctx, { type, data, options });
        }

        function renderCharts() {
            const { textColor, gridColor, chartColors } = getChartColors();
            const commonScales = {
                x: { ticks: { color: textColor }, grid: { color: gridColor } },
                y: { ticks: { color: textColor }, grid: { color: gridColor }, beginAtZero: true }
            };
            const commonPlugins = {
                title: { display: true, text: '', color: textColor },
                legend: { labels: { color: textColor } }
            };

            const headcountData = <?php echo json_encode($headcountChartData); ?>;
            const turnoverData = <?php echo json_encode($turnoverChartData); ?>;
            const absenteeismData = <?php echo json_encode($absenteeismChartData); ?>;
            const hiringData = <?php echo json_encode($hiringChartData); ?>;
            const validatedHiringData = <?php echo json_encode($validatedHiringChartData); ?>;
            const internshipChartData = <?php echo json_encode($internshipChartData); ?>;

            // Headcount Chart
            if (headcountData.length > 0) {
                const dates = headcountData.map(record => new Date(record.c_date).toLocaleDateString());
                const datasets = [
                    { label: 'Salaried', data: headcountData.map(record => parseInt(record.hc_salaried)), backgroundColor: chartColors.salaried },
                    { label: 'Indirect', data: headcountData.map(record => parseInt(record.hc_indirect)), backgroundColor: chartColors.indirect },
                    { label: 'Direct', data: headcountData.map(record => parseInt(record.hc_direct)), backgroundColor: chartColors.direct }
                ];
                const options = { responsive: true, maintainAspectRatio: false, plugins: { ...commonPlugins, title: { ...commonPlugins.title, text: 'Headcount by Employee Type' } }, scales: { ...commonScales, x: { ...commonScales.x, stacked: true }, y: { ...commonScales.y, stacked: true, title: { display: true, text: 'Number of Employees', color: textColor } } } };
                createChart('headcount-chart', 'bar', { labels: dates, datasets }, options);
            }

            // Turnover Chart
            if (turnoverData.length > 0) {
                const dates = turnoverData.map(record => new Date(record.c_date).toLocaleDateString());
                
                // Aggregate turnover data for the pie chart
                const totalSalaried = turnoverData.reduce((sum, record) => sum + parseFloat(record.tr_salaried), 0);
                const totalIndirect = turnoverData.reduce((sum, record) => sum + parseFloat(record.tr_indirect), 0);
                const totalDirect = turnoverData.reduce((sum, record) => sum + parseFloat(record.tr_direct), 0);
                
                const labels = ['Salaried Turnover', 'Indirect Turnover', 'Direct Turnover'];
                const data = [totalSalaried, totalIndirect, totalDirect];
                const backgroundColors = [
                    'rgba(255, 159, 64, 1)',
                    '#ff7300ff',
                    '#dd3e0eff'
                ];

                const datasets = [{
                    label: 'Turnover Rate',
                    data: data,
                    backgroundColor: backgroundColors,
                    hoverOffset: 4
                }];
                
                const options = {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        ...commonPlugins,
                        title: {
                            ...commonPlugins.title,
                            text: 'Overall Turnover by Employee Type'
                        },
                        legend: {
                            position: 'top',
                            labels: {
                                color: textColor
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed;
                                    const total = context.dataset.data.reduce((acc, curr) => acc + curr, 0);
                                    const percentage = (total > 0) ? (value / total * 100).toFixed(2) + '%' : '0.00%';
                                    return `${label}: ${value} (${percentage})`;
                                }
                            }
                        }
                    }
                };
                createChart('turnover-chart', 'pie', { labels: labels, datasets: datasets }, options);
            }

            // Absenteeism Chart
            if (absenteeismData.length > 0) {
                const dates = absenteeismData.map(record => new Date(record.c_date).toLocaleDateString());
                const datasets = [
                    { label: 'Salaried Absenteeism', data: absenteeismData.map(record => parseFloat(record.a_salaried)), borderColor: chartColors.hourly, backgroundColor: chartColors.hourly, fill: false, tension: 0.1 },
                    { label: 'Hourly Absenteeism', data: absenteeismData.map(record => parseFloat(record.hourly)), borderColor: chartColors.salaried, backgroundColor: chartColors.salaried, fill: false, tension: 0.1 }
                ];
                const options = { responsive: true, maintainAspectRatio: false, plugins: { ...commonPlugins, title: { ...commonPlugins.title, text: 'Absenteeism Trend' } }, scales: { ...commonScales, y: { ...commonScales.y, title: { display: true, text: 'Average Days Absent', color: textColor } } } };
                createChart('absenteeism-chart', 'line', { labels: dates, datasets }, options);
            }

            // Hiring Chart
            if (hiringData.length > 0) {
                const dates = hiringData.map(record => new Date(record.c_date).toLocaleDateString());
                const datasets = [
                    { label: 'Salaried', data: hiringData.map(record => parseInt(record.hrg_salaried)), backgroundColor: chartColors.salaried },
                    { label: 'Indirect', data: hiringData.map(record => parseInt(record.hrg_indirect)), backgroundColor: chartColors.indirect },
                    { label: 'Direct', data: hiringData.map(record => parseInt(record.hrg_direct)), backgroundColor: chartColors.direct }
                ];
                const options = { responsive: true, maintainAspectRatio: false, plugins: { ...commonPlugins, title: { ...commonPlugins.title, text: 'Hiring' } }, scales: { ...commonScales, y: { ...commonScales.y, title: { display: true, text: 'Number of Employees', color: textColor } } } };
                createChart('hiring-chart', 'bar', { labels: dates, datasets }, options);
            }

            // Validated Hires Chart - SEMI-CIRCLE DOUGHNUT CHART (without hidden data point)
            if (validatedHiringData.length > 0) {
                const dates = validatedHiringData.map(record => new Date(record.chart_date).toLocaleDateString());
                const counts = validatedHiringData.map(record => parseInt(record.count));
                const totalHires = counts.reduce((sum, count) => sum + count, 0);

                const datasets = [{
                    label: 'Validated Hires',
                    data: counts,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.8)', 
                        'rgba(54, 162, 235, 0.8)', 
                        'rgba(255, 206, 86, 0.8)',
                        'rgba(75, 192, 192, 0.8)', 
                        'rgba(153, 102, 255, 0.8)', 
                        'rgba(255, 159, 64, 0.8)'
                    ],
                    borderColor: 'transparent',
                    hoverOffset: 4
                }];
                
                const options = {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%', // Adjust the thickness of the doughnut
                    rotation: 270, // Start the chart at the bottom
                    circumference: 180, // Render only 180 degrees (a semi-circle)
                    plugins: {
                        title: { 
                            display: true, 
                            text: 'Validated Hires Trend', 
                            color: textColor 
                        },
                        legend: { 
                            labels: { color: textColor }
                        },
                        tooltip: { 
                            callbacks: { 
                                label: function(context) { 
                                    let label = context.label || ''; 
                                    const value = context.parsed;
                                    const percentage = (value / totalHires * 100).toFixed(2);
                                    return `${label}: ${value} (${percentage}%)`; 
                                } 
                            } 
                        }
                    }
                };
                createChart('validated-hiring-chart', 'doughnut', { labels: dates, datasets: datasets }, options);
            }

            // Internships Chart
            if (internshipChartData.length > 0) {
                const months = [...new Set(internshipChartData.map(record => record.month))];
                const internshipTypes = [...new Set(internshipChartData.map(record => record.intern_type))];

                const datasets = internshipTypes.map(type => {
                    return {
                        label: type,
                        data: months.map(month => {
                            const record = internshipChartData.find(d => d.month === month && d.intern_type === type);
                            return record ? parseInt(record.total_interns) : 0;
                        }),
                        // FIX: Correctly access the chartColors object
                        backgroundColor: chartColors[type] || 'rgba(224, 124, 31, 1)', 
                    };
                });
                const options = { responsive: true, maintainAspectRatio: false, plugins: { ...commonPlugins, title: { ...commonPlugins.title, text: 'Internships by Month and Type' } }, scales: { ...commonScales, x: { ...commonScales.x, stacked: true }, y: { ...commonScales.y, stacked: true, title: { display: true, text: 'Number of Interns', color: textColor } } } };
                createChart('internship-chart', 'bar', { labels: months, datasets: datasets }, options);
            }
        }

        // Modal and filter button logic
        const filterButton = document.getElementById('filterButton');
        const modal = document.getElementById('filterModal');
        const closeButton = document.querySelector('.close-button');

        filterButton.addEventListener('click', () => {
            modal.style.display = 'flex';
        });

        closeButton.addEventListener('click', () => {
            modal.style.display = 'none';
        });

        window.addEventListener('click', (event) => {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });

        // Dark/Light Mode Toggle Logic
        const themeToggleButton = document.getElementById('theme-toggle-button');
        const body = document.body;

        // Function to set the theme
        function setTheme(mode) {
            if (mode === 'light') {
                body.classList.add('light-mode');
                themeToggleButton.textContent = 'Switch to Dark Mode';
                localStorage.setItem('theme', 'light');
            } else {
                body.classList.remove('light-mode');
                themeToggleButton.textContent = 'Switch to Light Mode';
                localStorage.setItem('theme', 'dark');
            }
            renderCharts(); // Re-render charts with the new theme colors
        }

        // Check for a saved theme in local storage on page load
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) {
            setTheme(savedTheme);
        } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) {
            // Fallback: Check for system preference
            setTheme('light');
        } else {
            setTheme('dark'); // Default to dark if no preference is found
        }

        // Add click event listener to the button
        themeToggleButton.addEventListener('click', () => {
            if (body.classList.contains('light-mode')) {
                setTheme('dark');
            } else {
                setTheme('light');
            }
        });
        renderCharts();
    </script>
</body>
</html>     