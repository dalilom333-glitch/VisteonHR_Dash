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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visteon Dashboard</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/phosphor-icons"></script>
    <style>
        /* Base styles */
        body {
            font-family: 'Inter', sans-serif;
            background-size: cover;
            background-attachment: fixed;
            background-repeat: no-repeat;
            margin: 0;
            display: flex;
            overflow: hidden;
        }

        .main-content-wrapper {
            position: relative;
            z-index: 1;
        }

        .main-content-wrapper::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle, #ff9900 0%, transparent 70%);
            opacity: 0.1;
            filter: blur(50px);
            z-index: -1;
        }

        .circle-gradient {
            background: radial-gradient(circle, #ff99004d 0%, transparent 70%);
            z-index: -2;
            pointer-events: none;
            animation: moveCircle 15s linear infinite alternate;
        }

        @keyframes moveCircle {
            from {
                transform: translate(-50%, -50%) rotate(0deg);
            }
            to {
                transform: translate(50%, 50%) rotate(360deg);
            }
        }

        .nav-item {
            border-left: 3px solid #ff9900;
        }

        .nav-item.active {
            background: linear-gradient(166deg, #ff7401 45%, #90502b 100%);
        }

        .input-card {
            backdrop-filter: blur(10px);
            border-radius: 12px;
        }

        .delete-btn {
            background: #ef4444;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            cursor: pointer;
            border: none;
        }

        #right-panel {
            width: 200px;
            height: 100%;
            padding: 1rem;
            border-left: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            z-index: 20;
            position: fixed;
            right: 0;
            top: 0;
        }

        @media (max-width: 767px) {
            #right-panel {
                display: none;
            }
        }
        .dark-mode {
            background-image: url(darkmodeback.png);
            color: white;
        }

        .dark-mode .nav-item {
            background: rgba(255, 255, 255, 0.05);
            color: #a0aec0; 
        }

        .dark-mode .nav-item:not(.active):hover {
            color: white;
        }

        .dark-mode #nav-sidebar,
        .dark-mode #right-panel,
        .dark-mode #mobile-top-bar {
            background: rgba(0, 0, 0, 0.7);
        }

        .dark-mode .input-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .dark-mode input,
        .dark-mode select {
            background: #171717; /* neutral-900 */
            border: 1px solid #4a4a4a; /* neutral-700 */
            color: white;
        }

        .dark-mode input:focus,
        .dark-mode select:focus {
            border-color: #ff9900;
        }
        
        .dark-mode .text-neutral-200 { color: #e5e5e5; }
        .dark-mode .text-neutral-300 { color: #d4d4d4; }
        .dark-mode .text-neutral-400 { color: #a3a3a3; }
        .dark-mode .bg-neutral-800 { background-color: #262626; }
        .dark-mode .hover\:bg-neutral-700:hover { background-color: #404040; }
        .dark-mode .border-neutral-800 { border-color: #262626; }

        /* Light Mode */
        .light-mode {
            background-color: #e0e7e9;
            background-image: url("background.png");
            color: #333;
        }

        .light-mode .nav-item {
            background: rgba(0, 0, 0, 0.05);
            color: #555;
        }

        .light-mode .nav-item:not(.active):hover {
            color: #000;
        }

        .light-mode #nav-sidebar,
        .light-mode #right-panel,
        .light-mode #mobile-top-bar {
            background: rgba(255, 255, 255, 0.8);
            border-color: rgba(0, 0, 0, 0.1);
        }

        .light-mode .input-card {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(0, 0, 0, 0.1);
        }

        .light-mode input,
        .light-mode select {
            background: #fff;
            border: 1px solid #ccc;
            color: #333;
        }

        .light-mode input:focus,
        .light-mode select:focus {
            border-color: #ff9900;
        }

        .light-mode h1,
        .light-mode h2 {
            color: #333;
        }
        
        .light-mode .text-neutral-200,
        .light-mode .text-neutral-300,
        .light-mode .text-neutral-400 { color: #555; }
        .light-mode .bg-neutral-800 { background-color: #e5e5e5; }
        .light-mode .hover\:bg-neutral-700:hover { background-color: #d4d4d4; }
        .light-mode .border-neutral-800 { border-color: #ccc; }

        .mode-toggle {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.25rem;
            transition: color 0.3s;
        }

        .dark-mode .mode-toggle {
            color: #a0aec0;
        }

        .light-mode .mode-toggle {
            color: #555;
        }

    </style>
</head>
<body class="flex flex-col md:flex-row min-h-screen">

    <div id="mobile-top-bar"
         class="w-full border-b p-4 flex justify-between items-center md:hidden z-30">
        <div class="flex items-center">
            <div class="w-8 h-8 rounded-lg bg-orange-500 flex items-center justify-center font-bold text-white mr-2">V</div>
            <h1 class="text-xl font-bold"></h1>
        </div>
        <button id="menu-button" class="transition-colors">
            <i class="ph-list-fill text-2xl"></i>
        </button>
    </div>

    <aside id="nav-sidebar"
           class="fixed top-0 left-0 w-56 h-full p-3 border-r flex-col justify-between shadow-xl z-20 hidden md:flex">
        <div>
            <div class="flex items-center mb-8">
                <div class="w-10 h-10 rounded-lg bg-orange-500 flex items-center justify-center font-bold text-white mr-2">V</div>
                <div>
                    <h1 class="text-sm font-semibold">HR Responsible</h1>
                    <p class="text-xs text-neutral-400">hr@visteon.com</p>
                </div>
            </div>

            <div class="mb-8 text-sm">
                <div class="text-neutral-400" id="current-date"></div>
                <div id="clock"></div>
                <br>
                <p class="font-semibold">Daily Record</p>
                <a href="res.php"><div>View Dashboard</div></a>
            </div>

            <nav class="space-y-0.5">
                <a href="#" class="nav-item flex items-center p-3 rounded-lg hover:text-white transition-colors duration-200"
                   data-target="head-count"><i class="ph-chart-bar-fill mr-3"></i>Head Count</a>
                                <a href="#" class="nav-item flex items-center p-3 rounded-lg hover:text-white transition-colors duration-200" data-target="employees">
                    <i class="ph-users-fill text-lg mr-3"></i>
                    <span class="font-medium">Employees</span>
                </a>
                <a href="#" class="nav-item flex items-center p-3 rounded-lg hover:text-white transition-colors duration-200"
                   data-target="turnover-rate"><i class="ph-chart-pie-fill mr-3"></i>Turnover Rate</a>
                <a href="#" class="nav-item flex items-center p-3 rounded-lg hover:text-white transition-colors duration-200"
                   data-target="hiring"><i class="ph-currency-dollar-simple-fill mr-3"></i>Hiring</a>
                <a href="#" class="nav-item flex items-center p-3 rounded-lg hover:text-white transition-colors duration-200"
                   data-target="absenteeism"><i class="ph-user-minus-fill mr-3"></i>Absenteeism</a>
                <a href="#" class="nav-item flex items-center p-3 rounded-lg hover:text-white transition-colors duration-200"
                   data-target="training"><i class="ph-chart-line-fill mr-3"></i>Training</a>
                            <a class="nav-item flex items-center p-3 rounded-lg hover:text-white transition-colors duration-200" 
                   onclick="hr()"><i class="ph-calendar-check-fill mr-3"></i>Hiring Follow-up</a>
                <a href="#" class="nav-item flex items-center p-3 rounded-lg hover:text-white transition-colors duration-200"
                   data-target="internships"><i class="ph-users-three-fill mr-3"></i>Internships</a>
            </nav>
        </div>

    </aside>

    <main class="flex-1 p-8 relative flex flex-col items-center main-content-wrapper md:ml-56 md:mr-72">
        <div class="w-full flex items-center justify-between mb-8 hidden md:flex">
                    <button id="mode-toggle" class="mt-1 p-0 rounded-lg transition-colors duration-200">
                        Dark/Light Mode
            <i class="ph-sun-fill hidden dark-mode:inline"></i>
            <i class="ph-moon-fill dark-mode:hidden"></i>
        </button>
            <h1 class="text-3xl font-bold text-neutral-400"></h1>
            <a href="logout.php" class="text-neutral-200 hover:text-white transition-colors ">Log Out</a>
            
        </div>

        <div class="circle-gradient absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-[1000px] h-[1000px] rounded-full"></div>
        <div id="content-container" class="w-full max-w-lg mt-12 z-10 text-center"></div>
        
    </main>

    <div id="right-panel" class="md:block hidden">
        
        <div class="flex flex-col md:flex-row space-y-0 md:space-y-0 md:space-x-4  w-full max-w-lg">
            <div class="input-card p-1 text-center flex-1">
                <h2 class="text-xl font-bold text-neutral-100">Total Employees</h2>
                <p class="text-5xl font-extrabold text-orange-500 mt-4" id="total-employees-display">...</p>
            </div>
        </div>
        <div class="input-card p-4 text-center mt-2">
            <h2 class="text-xl font-bold text-neutral-100">Headcount Rate</h2>
            <p id="headcount-rate-display" class="text-2xl font-extrabold text-orange-500 mt-2">...</p>
            <h2 class="text-xl font-bold text-neutral-100">Absenteeism Rate</h2>
            <p id="absenteeism-rate-display" class="text-2xl font-extrabold text-orange-500 mt-2">...</p>
            <h2 class="text-xl font-bold text-neutral-100">Turnover Rate</h2>
            <p id="turnover-rate-display" class="text-2xl font-extrabold text-orange-500 mt-2">...</p>
            <h2 class="text-xl font-bold text-neutral-100">Hiring Rate</h2>
            <p id="hiring-rate-display" class="text-2xl font-extrabold text-orange-500 mt-2">...</p>
            
        </div>
    </div>
    


    <script>
        const navItems = document.querySelectorAll('.nav-item');
        const contentContainer = document.getElementById('content-container');
        const navSidebar = document.getElementById('nav-sidebar');
        const menuButton = document.getElementById('menu-button');
        const modeToggleBtn = document.getElementById('mode-toggle');
        const htmlBody = document.body;

        const setMode = (mode) => {
            htmlBody.className = mode;
            localStorage.setItem('theme', mode);
        };

        modeToggleBtn.addEventListener('click', () => {
            if (htmlBody.classList.contains('light-mode')) {
                setMode('dark-mode');
            } else {
                setMode('light-mode');
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            const savedMode = localStorage.getItem('theme') || 'dark-mode';
            setMode(savedMode);
        });

        function updateEmployeeCountDisplay() {
            fetch('get_employees.php')
                .then(response => response.json())
                .then(data => {
                    const displayElement = document.getElementById('total-employees-display');
                    if (displayElement) {
                        displayElement.textContent = data.total_employees || 'N/A';
                    }
                })
                .catch(error => {
                    console.error('Error fetching employee count:', error);
                    const displayElement = document.getElementById('total-employees-display');
                    if (displayElement) {
                        displayElement.textContent = 'Error';
                    }
                });
        }
        function updateAbsenteeismRateDisplay() {
            fetch('get_absenteeism_rate.php')
                .then(response => response.json())
                .then(data => {
                    const displayElement = document.getElementById('absenteeism-rate-display');
                    if (displayElement) {
                        displayElement.textContent = data.rate || 'N/A';
                    }
                })
                .catch(error => {
                    console.error('Error fetching absenteeism rate:', error);
                    const displayElement = document.getElementById('absenteeism-rate-display');
                    if (displayElement) {
                        displayElement.textContent = 'Error';
                    }
                });
        }
        function updateHeadCountRateDisplay() {
            fetch('get_headcount.php')
                .then(response => response.json())
                .then(data => {
                    const displayElement = document.getElementById('headcount-rate-display');
                    if (displayElement) {
                        displayElement.textContent = data.rate || 'N/A';
                    }
                })
                .catch(error => {
                    console.error('Error fetching headcount rate:', error);
                    const displayElement = document.getElementById('headcount-rate-display');
                    if (displayElement) {
                        displayElement.textContent = 'Error';
                    }
                });
        }
        function updateTurnoverRateDisplay() {
            fetch('get_turnover.php')
                .then(response => response.json())
                .then(data => {
                    const displayElement = document.getElementById('turnover-rate-display');
                    if (displayElement) {
                        displayElement.textContent = data.rate || 'N/A';
                    }
                })
                .catch(error => {
                    console.error('Error fetching headcount rate:', error);
                    const displayElement = document.getElementById('turnover-rate-display');
                    if (displayElement) {
                        displayElement.textContent = 'Error';
                    }
                });
        }
        function updateHiringRateDisplay() {
            fetch('get_hiring.php')
                .then(response => response.json())
                .then(data => {
                    const displayElement = document.getElementById('hiring-rate-display');
                    if (displayElement) {
                        displayElement.textContent = data.rate || 'N/A';
                    }
                })
                .catch(error => {
                    console.error('Error fetching headcount rate:', error);
                    const displayElement = document.getElementById('hiring-rate-display');
                    if (displayElement) {
                        displayElement.textContent = 'Error';
                    }
                });
        }
        async function updateDisplay(endpoint, elementId, key = "rate") {
            try {
                const res = await fetch(endpoint);
                const data = await res.json();
                document.getElementById(elementId).textContent = data[key] || "N/A";
            } catch {
                document.getElementById(elementId).textContent = "Error";
            }
        }
        // Clock + Date
        function updateDateAndClock() {
            const now = new Date();
            document.getElementById('current-date').textContent = now.toLocaleDateString('en-US', {
                weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
            });
            document.getElementById('clock').textContent = now.toLocaleTimeString();
        }

        // Init
        document.addEventListener('DOMContentLoaded', () => {
            updateDateAndClock();
            setInterval(updateDateAndClock, 1000);
            updateDisplay('get_employees.php', 'total-employees-display', 'total_employees');
            updateDisplay('get_absenteeism_rate.php', 'absenteeism-rate-display');
            updateDisplay('get_headcount.php', 'headcount-rate-display');
            updateDisplay('get_turnover.php', 'turnover-rate-display');
            updateDisplay('get_hiring.php', 'hiring-rate-display');
            document.querySelector('[data-target="head-count"]').click();
        });
        menuButton.addEventListener('click', () => navSidebar.classList.toggle('hidden'));
        navItems.forEach(item => {
            item.addEventListener('click', e => {
                e.preventDefault();
                if (window.innerWidth < 768) navSidebar.classList.add('hidden');
                navItems.forEach(n => n.classList.remove('active'));
                item.classList.add('active');
                const key = item.dataset.target;
                if (contentMap[key]) contentContainer.innerHTML = contentMap[key];
                if (key === 'training') fetchAndDisplayTrainingData();

            });
        });
              function hr() {
         location.replace("hiring-followup.php");
        
      }
       function fetchAndDisplayTrainingData() {
            contentContainer.innerHTML = `
                <h2 class="text-4xl font-semibold mb-8 text-neutral-100">Training Actions</h2>
                <div class="input-card p-6 overflow-x-auto">
                    <form id="training-form" action="save_training.php" method="POST" class="mb-4 flex items-center space-x-2">
                        <input type="text" name="action1" id="training-action" placeholder="Enter new training action" class="flex-1 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200 text-white">
                        <button type="submit" class="px-6 py-2 bg-neutral-800 text-neutral-300 rounded-lg hover:bg-neutral-700 transition-colors duration-200">Add</button>
                    </form>
                    <table id="training-list">
                        <thead>
                            <tr>
                                <th>Action</th>
                                <th>Date Added</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            `;
            loadTrainingData();
        }
        async function loadTrainingData() {
            const tableBody = document.querySelector("#training-list tbody");
            tableBody.innerHTML = '<tr><td colspan="3" class="text-center">Loading...</td></tr>';
            try {
                const response = await fetch('get_training_data.php');
                const data = await response.json();
                tableBody.innerHTML = '';
                if (data.length > 0) {
                    data.forEach(item => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td>${item.actions}</td>
                            <td>${new Date(item.c_date).toLocaleDateString()}</td>
                            <td><button class="delete-btn" data-id="${item.id}">Delete</button></td>
                        `;
                        tableBody.appendChild(tr);
                    });
                    attachDeleteListeners();
                } else {
                    tableBody.innerHTML = '<tr><td colspan="3" class="text-center">No training actions found.</td></tr>';
                }
            } catch (error) {
                console.error('Error fetching training data:', error);
                tableBody.innerHTML = '<tr><td colspan="3" class="text-center text-red-400">Error loading data.</td></tr>';
            }
        }
        function attachDeleteListeners() {
            const deleteButtons = document.querySelectorAll('.delete-btn');
            deleteButtons.forEach(button => {
                button.addEventListener('click', async (e) => {
                    if (confirm("Are you sure you want to delete this action?")) {
                        const id = e.target.getAttribute('data-id');
                        const formData = new FormData();
                        formData.append('id', id);

                        try {
                            const response = await fetch('delete_training.php', {
                                method: 'POST',
                                body: formData
                            });
                            const result = await response.json();
                            alert(result.message);
                            if (result.status === 'success') {
                                loadTrainingData();
                            }
                        } catch (error) {
                            console.error('Error deleting action:', error);
                            alert("An error occurred while deleting the action.");
                        }
                    }
                });
            });
        }        
        document.addEventListener('DOMContentLoaded', () => {
            updateDateAndClock();
            updateEmployeeCountDisplay();
            updateAbsenteeismRateDisplay();
            updateHeadCountRateDisplay();
            updateTurnoverRateDisplay();
            updateHiringRateDisplay();
            setInterval(updateDateAndClock, 1000);
            document.querySelector('[data-target="head-count"]').click();
        });
        function updateDateAndClock() {
            const today = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const formattedDate = today.toLocaleDateString('en-US', dateOptions);
            const timeString = today.toLocaleTimeString();
            document.getElementById('current-date').textContent = formattedDate;
            document.getElementById('clock').textContent = timeString;
        }
        const contentMap = {
        
            'head-count': `
                <h2 class="text-4xl font-semibold mb-8 text-neutral-100">Head Count</h2>
                <form id="headCountForm" action="headcount.php" method="POST">
                    <div class="input-card p-1 space-y-2">
                        <div class="flex items-center space-x-4">
                            <label for="salaried-hc" class="flex-1 text-left text-neutral-300">Salaried:</label>
                            <input type="number" id="salaried-hc" name="salhd" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <div class="flex items-center space-x-4">
                            <label for="indirect-hc" class="flex-1 text-left text-neutral-300">Indirect:</label>
                            <input type="number" name="idchd" id="indirect-hc" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <div class="flex items-center space-x-4">
                            <label for="direct-hc" class="flex-1 text-left text-neutral-300">Direct:</label>
                            <input type="number" name="dchd" id="direct-hc" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <button type="submit" class="px-6 py-2 bg-neutral-800 text-neutral-300 rounded-lg hover:bg-neutral-700 transition-colors duration-200">Submit</button>
                    </div>
                </form>
            `,
            'internships': `
                <h2 class="text-4xl font-semibold mb-8 text-neutral-100">Number of internships</h2>
                <form id="internshipForm" action="save_internships.php" method="POST">
                    <div class="input-card p-6 space-y-4">
                        <div class="flex items-center space-x-4">
                            <label for="intern-type" class="flex-1 text-left text-neutral-300">Intern Type:</label>
                            <select id="intern-type" name="intern_type" class="flex-2 w-48 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                                <option value="PFE">PFE</option>
                                <option value="Summer Internship">Summer Internship</option>
                                <option value="Employement Internship">Employement Internship</option>
                                <option value="Perfectionism">Perfectionism</option>
                            </select>
                        </div>
                        <div class="flex items-center space-x-4">
                            <label for="num-interns" class="flex-1 text-left text-neutral-300">Number of Interns:</label>
                            <input type="number" id="num-interns" name="nb_interns" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200" value="0">
                        </div>
                        <div class="flex justify-center">
                            <button type="submit" class="px-6 py-2 bg-neutral-800 text-neutral-300 rounded-lg hover:bg-neutral-700 transition-colors duration-200">Submit</button>
                        </div>
                    </div>
                </form>
            `,
            'employees': `
                <h2 class="text-4xl font-semibold mb-8 text-neutral-100">Employees</h2>
                <div class="input-card p-6 space-y-6">
                    <div class="flex items-center justify-between space-x-4">
                        <label class="flex-1 text-left text-neutral-300">Total Employees:</label>
                        <input type="number" id="total-employees" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200" value="0">
                    </div>
                    <div class="flex items-center justify-end space-x-4">
                        <button type="button" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-500 transition-colors duration-200" data-action="add">Add</button>
                        <button type="button" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-500 transition-colors duration-200" data-action="subtract">Subtract</button>
                        <button type="button" class="px-6 py-2 bg-neutral-800 text-neutral-300 rounded-lg hover:bg-neutral-700 transition-colors duration-200" data-action="save">Save</button>
                    </div>
                </div>
            `,
            'turnover-rate': `
                <h2 class="text-4xl font-semibold mb-8 text-neutral-100">Turnover Rate</h2>
                <form id="turnoverrate" action="save_turnover.php" method="POST">
                    <div class="input-card p-1 space-y-2">
                        <div class="flex items-center space-x-4">
                            <label for="tr-sal" class="flex-1 text-left text-neutral-300">Salaried:</label>
                            <input type="number" id="tr-sal" name="tr_sal" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <div class="flex items-center space-x-4">
                            <label for="tr-ind" class="flex-1 text-left text-neutral-300">Indirect:</label>
                            <input type="number" id="tr-ind" name="tr_ind" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <div class="flex items-center space-x-4">
                            <label for="tr-dir" class="flex-1 text-left text-neutral-300">Direct:</label>
                            <input type="number" id="tr-dir" name="tr_dir" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <button type="submit" class="px-6 py-2 bg-neutral-800 text-neutral-300 rounded-lg hover:bg-neutral-700 transition-colors duration-200">Submit</button>
                    </div>
                </form>
            `,
            'hiring': `
                <h2 class="text-4xl font-semibold mb-8 text-neutral-100">Hiring</h2>
                <form id="savehiring" action="save_hiring.php" method="POST">
                    <div class="input-card p-1 space-y-2">
                        <div class="flex items-center space-x-4">
                            <label for="hrg-sal" class="flex-1 text-left text-neutral-300">Salaried:</label>
                            <input type="number" name="hrg_sal" id="hrg-sal" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <div class="flex items-center space-x-4">
                            <label for="hrg-ind" class="flex-1 text-left text-neutral-300">Indirect:</label>
                            <input type="number" name="hrg_ind" id="hrg-ind" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <div class="flex items-center space-x-4">
                            <label for="hrg-dir" class="flex-1 text-left text-neutral-300">Direct:</label>
                            <input type="number" name="hrg_dir" id="hrg-dir" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <button type="submit" class="px-6 py-2 bg-neutral-800 text-neutral-300 rounded-lg hover:bg-neutral-700 transition-colors duration-200">Submit</button>
                    </div>
                </form>
            `,
            'absenteeism': `
                <h2 class="text-4xl font-semibold mb-8 text-neutral-100">Absenteeism</h2>
                <form id="absenteismForm" action="save_absenteism.php" method="POST">
                    <div class="input-card p-1 space-y-2">
                        <div class="flex items-center space-x-4">
                            <label for="absent-hourly" class="flex-1 text-left text-neutral-300">Hourly:</label>
                            <input type="number" id="absent-hourly" name="hourly" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <div class="flex items-center space-x-4">
                            <label for="absent-salaried" class="flex-1 text-left text-neutral-300">Salaried:</label>
                            <input type="number" id="absent-salaried" name="salaried" class="flex-2 w-28 px-4 py-2 bg-neutral-900 border border-neutral-700 rounded-lg focus:outline-none focus:border-orange-500 transition-colors duration-200">
                        </div>
                        <button type="submit" class="px-6 py-2 bg-neutral-800 text-neutral-300 rounded-lg hover:bg-neutral-700 transition-colors duration-200">Submit</button>
                    </div>
                </form>
            `,

        };
        
        navItems.forEach(item => {
            item.addEventListener('click', (event) => {
                event.preventDefault();
                
                if (window.innerWidth < 768) {
                    navSidebar.classList.add('hidden');
                }

                navItems.forEach(nav => {
                    nav.classList.remove('active');
                });
                item.classList.add('active');
                
                const contentKey = item.dataset.target;
                if (contentKey === 'hiring-follow-up') {
                    fetchAndDisplayHiringData();
                } else if (contentKey === 'training') {
                    fetchAndDisplayTrainingData();
                } else if (contentMap[contentKey]) {
                    contentContainer.innerHTML = contentMap[contentKey];
                    if (contentKey === 'employees') {
                        // Fetch the current employee count on load
                        fetch('get_employees.php')
                            .then(response => response.json())
                            .then(data => {
                                const employeeInput = document.getElementById('total-employees');
                                employeeInput.value = data.total_employees || 0;
                                const isLightMode = document.body.classList.contains('light-mode');
                                employeeInput.classList.toggle('text-white', !isLightMode);
                            })
                            .catch(error => console.error('Error fetching employee count:', error));
                        const employeeInput = document.getElementById('total-employees');
                        const addButton = document.querySelector('[data-action="add"]');
                        const subtractButton = document.querySelector('[data-action="subtract"]');
                        const saveButton = document.querySelector('[data-action="save"]');

                        addButton.addEventListener('click', () => {
                            employeeInput.value = parseInt(employeeInput.value) + 1;
                        });
                        
                        subtractButton.addEventListener('click', () => {
                            const currentValue = parseInt(employeeInput.value);
                            if (currentValue > 0) {
                                employeeInput.value = currentValue - 1;
                            }
                        });
                        
                        saveButton.addEventListener('click', () => {
                            const newCount = employeeInput.value;
                            fetch('save_employees.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `total_employees=${newCount}`
                            })
                                .then(response => {
                                    location.reload(); 
                                })
                            .catch(error => console.error('Error saving employee count:', error));
                        });
                    }
                }
            });
        });

        menuButton.addEventListener('click', () => {
            navSidebar.classList.toggle('hidden');
        });
    </script>
</body>
</html>