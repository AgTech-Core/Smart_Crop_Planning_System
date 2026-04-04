<?php
/*
include '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../farmer/login.php");
    exit();
}
$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'User'; 
*/
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgTech Core | Dashboard</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --sidebar-green: #90CC38;
            --bg-light-green: #D9F791;
            --card-header: #88B476;
            --card-bg: #FDFFEF;
            --active-green: #3D8C1B;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--bg-light-green);
            overflow: hidden; /* Keeps the layout contained to the viewport */
        }

        .container {
            display: flex;
            height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            background: var(--sidebar-green);
            padding: 40px 20px;
            display: flex;
            flex-direction: column;
        }

        .sidebar h2 {
            color: #1a3300;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 40px;
            padding-left: 10px;
        }

        /* MENU */
        .menu {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .menu a {
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 25px;
            background: #FFFFFF;
            color: #333;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .menu a.active {
            background: var(--active-green);
            color: #fff;
        }

        .menu a:hover:not(.active) {
            background: #f0f0f0;
            transform: translateX(5px);
        }

        /* MAIN CONTENT AREA */
        .main {
            flex: 1;
            padding: 40px;
            background: linear-gradient(135deg, #D9F791 0%, #E6F9B8 100%);
            overflow-y: auto;
        }

        /* HEADER ROW */
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header-row h1 {
            font-size: 32px;
            font-weight: 700;
            color: #1a3300;
        }

        .user-profile-icon {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 500;
        }

        .circle-avatar {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            border: 1px solid #ccc;
        }

        /* DASHBOARD CARDS GRID */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr); /* Exactly 2 columns as per picture */
            gap: 25px;
        }

        .card {
            height: 250px;
            background: var(--card-bg);
            border-radius: 20px; /* Rounded corners as per picture */
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08); /* Soft shadow as per picture */
            border: 1px solid rgba(0,0,0,0.05);
        }

    </style>
</head>
<body>

<div class="container">

    <aside class="sidebar">
        <h2>AgTech Core</h2>
        <nav class="menu">
            <a href="#" class="active">Dashboard</a>
            <a href="#">Farmer Profile</a>
            <a href="#">Recommendations</a>
            <a href="#">Market Prices</a>
            <a href="#">Planting Calendar</a>
        </nav>
    </aside>

    <main class="main">
        <header class="header-row">
            <h1>Welcome!</h1>
            <div class="user-profile-icon">
                <span>User</span>
                <div class="circle-avatar"></div>
            </div>
        </header>

        <section class="cards-grid">
            <div class="card"></div>
            <div class="card"></div>
            <div class="card"></div>
            <div class="card"></div>
        </section>
    </main>

</div>

</body>
</html>