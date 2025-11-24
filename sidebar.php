<?php
// sidebar.php
?>
<style>
    :root {
        --sidebar-width: 200px;
        --primary-color: #1e88e5;
        --text-dark: #333;
        --bg-light: #f9f9f9;
    }

    .sidebar {
        margin-top: 0px;
        width: var(--sidebar-width);
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        /* full height */
        background: #fff;
        border-right: 1px solid #ddd;
        display: flex;
        flex-direction: column;
        padding: 20px;
        box-sizing: border-box;
        font-family: 'Inter', sans-serif;
    }

    .sidebar .logo-text {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--primary-color);
        font-weight: 600;
        margin-bottom: 30px;
        margin-top: 30px;
        /* extra top margin */
    }

    .sidebar a {
        display: flex;
        align-items: center;
        padding: 10px;
        color: var(--text-dark);
        text-decoration: none;
        margin-bottom: 5px;
        transition: background 0.2s;
    }

    .sidebar a i {
        margin-right: 10px;
        font-size: 18px;
        width: 20px;
        text-align: center;
    }

    .sidebar a:hover {
        background: #f1f1f1;
    }
</style>

<div class="sidebar">
    <div class="logo-text">
        <i class="fas fa-user-shield fa-lg"></i>
        <span>Admin Panel</span>
    </div>
    <a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="diary_summary.php"><i class="fas fa-book"></i> Diary</a>
    <a href="exercise_summary.php"><i class="fas fa-dumbbell"></i> Exercise</a>
    <a href="money_summary.php"><i class="fas fa-wallet"></i> Money</a>
    <a href="habit_summary.php"><i class="fas fa-check-square"></i> Habits</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>