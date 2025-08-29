<?php
session_start();

// Optional: You can add logic here to check if the user is logged in
// if (!isset($_SESSION['user_badge'])) {
//     header("Location: login.php");
//     exit();
// }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose Your Plan - Visteon HR Analytics</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Custom styles to enhance the design beyond default Tailwind */
        body {
            font-family: 'Poppins', sans-serif;
            background: radial-gradient(circle at center, #004080 0%, #002040 100%);
            color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        /* Card styles for a polished look */
        .plan-card {
            background-color: rgba(255, 255, 255, 0.98);
            color: #333;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            text-align: left;
        }
        
        .plan-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.3);
        }

        .plan-card h2 {
            font-weight: 600;
            color: #003366; /* Visteon dark blue */
            margin-bottom: 1rem;
        }
        
        .plan-card hr {
            width: 100%;
            border-color: #e0e0e0;
            margin-bottom: 1.5rem;
        }
        
        .plan-card h3 {
            font-weight: 600;
            color: #003366;
            font-size: 1rem;
            margin-top: 0;
        }

        .plan-card p {
            color: #555;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        .main-heading {
            font-size: 2.8rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
            text-align: center;
        }

        /* The orange touch on the main heading */
        .main-heading span {
            color: #ff9900;
        }
        
        .logout-btn {
            position: absolute;
            top: 2rem;
            right: 2rem;
            color: #fff;
            background-color: rgba(255, 255, 255, 0.2);
            padding: 8px 16px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background-color: rgba(255, 255, 255, 0.4);
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="text-white">
    <div class="relative w-full min-h-screen flex flex-col items-center justify-center p-4">
        <a href="logout.php" class="logout-btn">
            Log Out
        </a>
        
        <h1 class="main-heading">
            Choose Your <span>Plan</span>
        </h1>

        <div class="w-full max-w-6xl flex flex-col lg:flex-row items-stretch justify-center gap-8">
            <a href="inputs.php" class="w-full lg:w-1/2 flex flex-col items-start transition-transform duration-300 transform-gpu">
                <div class="plan-card w-full h-full">
                    <h2 class="text-2xl">Daily HR KPIs</h2>
                    <hr>
                    <div class="w-full space-y-6">
                        <div>
                            <h3>Effortless Data Entry</h3>
                            <p class="mt-1">
                                Quickly input your daily HR metrics like turnover rates, time to hire, and employee satisfaction scores.
                            </p>
                        </div>
                        <div>
                            <h3>Customizable Metrics</h3>
                            <p class="mt-1">
                                Choose the KPIs that matter most to your organization for a truly personalized experience.
                            </p>
                        </div>
                        <div>
                            <h3>Historical Tracking</h3>
                            <p class="mt-1">
                                Keep a permanent record of your data to analyze long-term performance and measure the impact of your HR initiatives.
                            </p>
                        </div>
                    </div>
                </div>
            </a>
            
            <a href="get_monthly_data.php" class="w-full lg:w-1/2 flex flex-col items-start transition-transform duration-300 transform-gpu">
                <div class="plan-card w-full h-full">
                    <h2 class="text-2xl">Monthly Hiring KPIs</h2>
                    <hr>
                    <div class="w-full space-y-6">
                        <div>
                            <h3>Centralized Data Storage</h3>
                            <p class="mt-1">
                                Effortlessly log your monthly hiring metrics, including Time to Hire, Cost per Hire, and Offer Acceptance Rate.
                            </p>
                        </div>
                        <div>
                            <h3>Customizable Metrics</h3>
                            <p class="mt-1">
                                Choose the KPIs that matter most to your organization for a truly personalized experience.
                            </p>
                        </div>
                        <div>
                            <h3>Historical Performance Trends</h3>
                            <p class="mt-1">
                                Analyze month-over-month performance with interactive charts that highlight progress and areas for improvement.
                            </p>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>
</body>
</html>