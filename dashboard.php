<?php
session_start();

// Sekat user kalau tak login
if(!isset($_SESSION['email'])){
    header("Location: signin.html");
    exit();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Craigslist Malaysia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        
        .dashboard-card {
            background-color: white;
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        
        .dashboard-card h2 {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: var(--primary);
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: var(--light-gray);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .activity-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-info h4 {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--dark);
        }
        
        .activity-price {
            font-weight: bold;
            color: var(--accent);
        }
        
        .activity-status {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-delivered {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-dispatched {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            top: 0;
            bottom: 0;
            left: 10px;
            width: 2px;
            background-color: var(--border);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            top: 5px;
            left: -20px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: var(--border);
        }
        
        .timeline-item.active::before {
            background-color: var(--accent);
        }
        
        .timeline-item.completed::before {
            background-color: var(--primary);
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }
        
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
        }
        
        .user-info h3 {
            margin-bottom: 5px;
            color: var(--primary);
        }
        
        .user-info p {
            color: var(--gray);
            margin-bottom: 10px;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        
        .quick-action-btn {
            padding: 15px;
            background-color: var(--light-gray);
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid transparent;
        }
        
        .quick-action-btn:hover {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .quick-action-btn i {
            font-size: 1.5rem;
            margin-bottom: 10px;
            display: block;
        }
        
        .listings-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .listings-table th {
            text-align: left;
            padding: 12px 15px;
            background-color: var(--light-gray);
            color: var(--primary);
            font-weight: 600;
        }
        
        .listings-table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .listing-actions {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.8rem;
            cursor: pointer;
            border: none;
        }
        
        .action-edit {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .action-delete {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .action-view {
            background-color: #d4edda;
            color: #155724;
        }
        
        @media (max-width: 992px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .quick-actions {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid, .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .user-profile {
                flex-direction: column;
                text-align: center;
            }
            
            .listings-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="top-header">
            <div class="container">
                <div class="logo">CRAIGS<span>LIST</span> MALAYSIA</div>
                <div class="auth-buttons">
                    <a href="signin.html" class="btn btn-primary">LOGOUT</a>
                    <a href="create_list.html" class="btn btn-primary">CREATE LIST</a>
                </div>
            </div>
        </div>
        
        <div class="main-nav container">
            <button class="mobile-menu-btn" onclick="toggleMobileMenu()">
                <i class="fas fa-bars"></i>
            </button>
            
            <ul class="nav-links">
                <li><a href="index.html">HOME</a></li>
                <li><a href="about.html">ABOUT</a></li>
                <li><a href="#" id="categoryLink">CATEGORY</a>
                    <div class="category-dropdown">
                        <a href="housing.php">
                            <i class="fas fa-home"></i> HOUSING
                        </a>
                        <a href="jobs.php" >
                            <i class="fas fa-briefcase"></i> JOBS
                        </a>
                        <a href="community.html" class="active">
                            <i class="fas fa-users"></i> COMMUNITY
                        </a>
                        <a href="services.html">
                            <i class="fas fa-concierge-bell"></i> SERVICES
                        </a>
                        <a href="promotion.php">
                            <i class="fas fa-tags"></i> PROMOTION
                        </a>
                    </div>
                </li>
                <li><a href="contact.html">CONTACT US</a></li>
            </ul>
        </div>
        
       
                
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <div class="page-content">
            <div class="page-header">
                <h1>USER DASHBOARD</h1>
                <p>Manage your listings, track activities, and view statistics</p>
            </div>
            
               <!-- User Profile -->
            <div class="user-profile">
                <div class="user-avatar">
                    <img src="image/izzati.jpg<?php echo $_SESSION['IZ']; ?>" 
                        alt="Avatar" style="width:80px;height:80px;border-radius:50%;">
                </div>
                <div class="user-info">
                    <h3><?php echo $_SESSION['name']; ?></h3>
                    <p><i class="fas fa-envelope"></i> <?php echo $_SESSION['email']; ?></p>
                </div>
            </div>

            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value">10</div>
                    <div class="stat-label">Active Listings</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">24</div>
                    <div class="stat-label">Total Listings</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">18</div>
                    <div class="stat-label">Items Sold</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">4.8</div>
                    <div class="stat-label">User Rating</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">45</div>
                    <div class="stat-label">Messages</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">12</div>
                    <div class="stat-label">Saved Items</div>
                </div>
            </div>
            
            <div class="dashboard-grid">
                <div>
                    <div class="dashboard-card">
                        <h2>Recent Activity</h2>
                        <div class="activity-item">
                            <div class="activity-info">
                                <h4>iPhone 15 Pro Max</h4>
                                <p>Electronics • Listed 2 days ago</p>
                            </div>
                            <div>
                                <span class="activity-price">RM 4,500</span>
                                <span class="activity-status status-pending">Pending</span>
                            </div>
                        </div>
                        
                        <div class="activity-item">
                            <div class="activity-info">
                                <h4>Perodua Myvi 2020</h4>
                                <p>Cars • Sold 5 days ago</p>
                            </div>
                            <div>
                                <span class="activity-price">RM 42,000</span>
                                <span class="activity-status status-delivered">Sold</span>
                            </div>
                        </div>
                        
                        <div class="activity-item">
                            <div class="activity-info">
                                <h4>Apartment Damansara</h4>
                                <p>Housing • Rented 1 week ago</p>
                            </div>
                            <div>
                                <span class="activity-price">RM 1,500/mo</span>
                                <span class="activity-status status-delivered">Rented</span>
                            </div>
                        </div>
                        
                        <div class="activity-item">
                            <div class="activity-info">
                                <h4>Samsung TV 55"</h4>
                                <p>Electronics • Delivery in progress</p>
                            </div>
                            <div>
                                <span class="activity-price">RM 2,800</span>
                                <span class="activity-status status-dispatched">Dispatched</span>
                            </div>
                        </div>
                        
                        <div style="text-align: center; margin-top: 20px;">
                            <a href="#" class="btn btn-outline">View All Activities</a>
                        </div>
                    </div>
                    
                    <div class="dashboard-card">
                        <h2>Your Listings</h2>
                        <div class="quick-actions" style="margin-bottom: 20px;">
                            <div class="quick-action-btn" onclick="window.location.href='create_list.php'">
                                <i class="fas fa-plus-circle"></i>
                                <span>New Listing</span>
                            </div>
                            <div class="quick-action-btn" onclick="filterListings('active')">
                                <i class="fas fa-eye"></i>
                                <span>Active (10)</span>
                            </div>
                            <div class="quick-action-btn" onclick="filterListings('pending')">
                                <i class="fas fa-clock"></i>
                                <span>Pending (2)</span>
                            </div>
                            <div class="quick-action-btn" onclick="filterListings('sold')">
                                <i class="fas fa-check-circle"></i>
                                <span>Sold (18)</span>
                            </div>
                        </div>
                        
                        <table class="listings-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody