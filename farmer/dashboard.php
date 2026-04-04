<?php
/*session_start();
$farmer_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User';
?>

<?php
// START
include '../includes/db_connect.php';
session_start();

// check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../farmer/login.php");
    exit();
}

// include header
include '../includes/header.php';

// get session name
$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Farmer'; */
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgTech Core | Dashboard</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #eaeaea;
        }

        .container {
            display: flex;
            height: 100vh;
        }

/* SIDEBAR */
.sidebar {
    width: 220px;
    background: #9acd32;
    padding: 20px;
    display: flex;
    flex-direction: column;
}

.sidebar h2 {
    margin-bottom: 30px;
}

/* MENU */
.menu {
    display: flex;
    flex-direction: column;
    margin-top: 10px;
    gap: 20px;
}

/* BUTTON STYLE */
.menu a {
    text-decoration: none;
    padding: 10px;
    border-radius: 20px;
    background: #f4f4f4;
    color: #333;
    font-size: 14px;
    text-align: center;

    /* smooth animation */
    transition: all 0.3s ease;
}


.menu a.active {
    background: #2e7d32;
    color: #fff;
}


.menu a:hover {
    background: #2e7d32;
    color: #fff;

    /* animation effects */
    transform: translateX(6px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}

        /* MAIN */
        .main {
            flex: 1;
            padding: 20px;
            background: linear-gradient(to bottom right, #d4f5a3, #e9f8b5);
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .top h1 {
            font-size: 28px;
            font-weight: 600;
        }

        .user {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .circle {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #ddd;
            border: 1px solid #888;
        }

        /* CARDS */
        .cards {
            margin-top: 20px;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .card {
            height: 280px;
            background: #FDFFEF;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.2);
        }

    </style>
</head>
<body>

<div class="container">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h2>AgTech Core</h2>

        <div class="menu">
            <a href="#" class="active">Dashboard</a>
            <a href="#">Farmer Profile</a>
            <a href="#">Recommendations</a>
            <a href="#">Market Prices</a>
            <a href="#">Planting Calendar</a>
        </div>
    </div>

        <!-- MAIN -->
        <div class="main">

            <div class="top">
                <h1>Welcome!</h1>

            </div>

            <!-- CARDS -->
            <div class="cards">
                <div class="card"></div>
                <div class="card"></div>
                <div class="card"></div>
                <div class="card"></div>
            </div>

        </div>

    </div>

    </body>
    </html>