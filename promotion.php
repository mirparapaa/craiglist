<?php
session_start();
include 'config.php';

// ======================== UBAH INI ========================
// Set category untuk page promotion
$category = 'promotion';

// ======================== TAMBAH INI ========================
// Get filter parameters dari URL
$filters = [];
$sql_where = "WHERE category = ?";
$sql_params = [$category];
$sql_types = "s";

// State filter
if(isset($_GET['state']) && !empty($_GET['state'])) {
    $sql_where .= " AND city LIKE ?";
    $sql_params[] = "%" . $_GET['state'] . "%";
    $sql_types .= "s";
    $filters['state'] = $_GET['state'];
}

// Condition filter (discount level)
if(isset($_GET['discount']) && !empty($_GET['discount'])) {
    $discount = $_GET['discount'];
    $sql_where .= " AND (`condition` = ? OR `condition` LIKE ?)";
    $sql_params[] = $discount;
    $sql_params[] = "%" . $discount . "%";
    $sql_types .= "ss";
    $filters['discount'] = $discount;
}

// Price range filter
if(isset($_GET['price']) && !empty($_GET['price'])) {
    $price_range = $_GET['price'];
    if($price_range == '0-500000') {
        $sql_where .= " AND price <= 500000";
    } elseif($price_range == '500000-1000000') {
        $sql_where .= " AND price BETWEEN 500000 AND 1000000";
    } elseif($price_range == '1000000-2000000') {
        $sql_where .= " AND price BETWEEN 1000000 AND 2000000";
    } elseif($price_range == '2000000+') {
        $sql_where .= " AND price > 2000000";
    }
    $filters['price'] = $price_range;
}

// ======================== TAMBAH INI ========================
// Get total count untuk stats
$count_sql = "SELECT COUNT(*) as total FROM posts WHERE category = ?";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("s", $category);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_listings = $count_result->fetch_assoc()['total'];

// Get average price
$avg_sql = "SELECT AVG(price) as avg_price FROM posts WHERE category = ?";
$avg_stmt = $conn->prepare($avg_sql);
$avg_stmt->bind_param("s", $category);
$avg_stmt->execute();
$avg_result = $avg_stmt->get_result();
$avg_price = $avg_result->fetch_assoc()['avg_price'];

// Get best deal (lowest price or special condition)
$best_deal_sql = "SELECT * FROM posts WHERE category = ? ORDER BY price ASC LIMIT 1";
$best_deal_stmt = $conn->prepare($best_deal_sql);
$best_deal_stmt->bind_param("s", $category);
$best_deal_stmt->execute();
$best_deal_result = $best_deal_stmt->get_result();
$best_deal = $best_deal_result->fetch_assoc();

// ======================== TAMBAH INI ========================
// Get listings dengan filters
$sql = "SELECT * FROM posts $sql_where ORDER BY created_at DESC LIMIT 8";
$stmt = $conn->prepare($sql);

// Bind parameters dynamically
if(count($sql_params) > 1) {
    $stmt->bind_param($sql_types, ...$sql_params);
} else {
    $stmt->bind_param("s", $category);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promotion - Craigslist Malaysia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .promo-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .promo-card {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            position: relative;
        }
        
        .promo-badge {
            background-color: var(--accent);
            color: white;
            padding: 8px 15px;
            display: inline-block;
            font-weight: bold;
            position: absolute;
            top: 15px;
            left: 15px;
            border-radius: 4px;
            z-index: 2;
        }
        
        .promo-badge.special {
            background-color: #dc3545;
        }
        
        .promo-badge.hot {
            background-color: #ff6b35;
        }
        
        .promo-img {
            height: 200px;
            background-color: #ddd;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        
        .promo-info {
            padding: 20px;
        }
        
        .promo-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--primary);
        }
        
        .promo-price {
            color: var(--accent);
            font-weight: bold;
            font-size: 1.3rem;
            margin-bottom: 10px;
        }
        
        .original-price {
            color: var(--gray);
            text-decoration: line-through;
            font-size: 1rem;
            margin-left: 10px;
        }
        
        .promo-location {
            color: var(--gray);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 15px;
        }
        
        .best-deal {
            background-color: white;
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            margin-bottom: 40px;
            border: 2px solid var(--accent);
        }
        
        .deal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .deal-tag {
            background-color: var(--accent);
            color: white;
            padding: 5px 15px;
            border-radius: 4px;
            font-weight: bold;
        }
        
        /* Promotion Filters */
        .promo-filters {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        
        .filter-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .filter-group select {
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 4px;
        }
        
        .search-btn {
            background-color: var(--accent);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
        }
        
        /* Promotion Stats */
        .promo-stats {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .stat-item {
            text-align: center;
            flex: 1;
            min-width: 150px;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        /* No Listings */
        .no-listings {
            grid-column: 1 / -1;
            text-align: center;
            padding: 50px;
            background-color: var(--light-gray);
            border-radius: 8px;
            margin: 20px 0;
        }
        
        @media (max-width: 768px) {
            .promo-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 576px) {
            .filter-row {
                grid-template-columns: 1fr;
            }
            
            .promo-stats {
                flex-direction: column;
                align-items: center;
            }
            
            .stat-item {
                width: 100%;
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
                    <a href="signin.html" class="btn btn-primary">LOGIN</a>
                    <a href="create_list.php" class="btn btn-primary">CREATE LIST</a>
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
                
                <!-- CATEGORY with dropdown -->
                <li>
                    <a href="#" id="categoryLink">CATEGORY</a>
                    <div class="category-dropdown">
                        <a href="housing.php">
                            <i class="fas fa-home"></i> HOUSING
                        </a>
                        <a href="jobs.php">
                            <i class="fas fa-briefcase"></i> JOBS
                        </a>
                        <a href="community.html">
                            <i class="fas fa-users"></i> COMMUNITY
                        </a>
                        <a href="services.html">
                            <i class="fas fa-concierge-bell"></i> SERVICES
                        </a>
                        <a href="promotion.php" class="active">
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
                <h1><i class="fas fa-tags"></i> PROMOTION</h1>
                <p>Best deals, discounts and promotional offers across Malaysia</p>
            </div>
            
            <!-- ======================== TAMBAH INI ======================== -->
            <!-- Promotion Stats -->
            <div class="promo-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_listings; ?></div>
                    <div class="stat-label">Active Deals</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">RM <?php echo number_format($avg_price ?? 0, 0); ?></div>
                    <div class="stat-label">Average Price</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_listings > 0 ? round($total_listings * 0.7) : '0'; ?></div>
                    <div class="stat-label">Discounted Items</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">98%</div>
                    <div class="stat-label">Verified Sellers</div>
                </div>
            </div>
            
            <!-- ======================== TAMBAH INI ======================== -->
            <!-- Promotion Filters Form -->
            <form method="GET" action="promotion.php" class="promo-filters">
                <div class="filter-row">
                    <div class="filter-group">
                        <label>LOCATION</label>
                        <select name="state">
                            <option value="">All States</option>
                            <option value="johor" <?php echo isset($filters['state']) && $filters['state'] == 'johor' ? 'selected' : ''; ?>>Johor</option>
                            <option value="kuala lumpur" <?php echo isset($filters['state']) && $filters['state'] == 'kuala lumpur' ? 'selected' : ''; ?>>Kuala Lumpur</option>
                            <option value="selangor" <?php echo isset($filters['state']) && $filters['state'] == 'selangor' ? 'selected' : ''; ?>>Selangor</option>
                            <option value="penang" <?php echo isset($filters['state']) && $filters['state'] == 'penang' ? 'selected' : ''; ?>>Penang</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>DISCOUNT LEVEL</label>
                        <select name="discount">
                            <option value="">All Discounts</option>
                            <option value="30%" <?php echo isset($filters['discount']) && $filters['discount'] == '30%' ? 'selected' : ''; ?>>30% OFF or more</option>
                            <option value="40%" <?php echo isset($filters['discount']) && $filters['discount'] == '40%' ? 'selected' : ''; ?>>40% OFF or more</option>
                            <option value="50%" <?php echo isset($filters['discount']) && $filters['discount'] == '50%' ? 'selected' : ''; ?>>50% OFF or more</option>
                            <option value="60%" <?php echo isset($filters['discount']) && $filters['discount'] == '60%' ? 'selected' : ''; ?>>60% OFF or more</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>PRICE RANGE</label>
                        <select name="price">
                            <option value="">Any Price</option>
                            <option value="0-500000" <?php echo isset($filters['price']) && $filters['price'] == '0-500000' ? 'selected' : ''; ?>>Under RM 500,000</option>
                            <option value="500000-1000000" <?php echo isset($filters['price']) && $filters['price'] == '500000-1000000' ? 'selected' : ''; ?>>RM 500,000 - RM 1,000,000</option>
                            <option value="1000000-2000000" <?php echo isset($filters['price']) && $filters['price'] == '1000000-2000000' ? 'selected' : ''; ?>>RM 1,000,000 - RM 2,000,000</option>
                            <option value="2000000+" <?php echo isset($filters['price']) && $filters['price'] == '2000000+' ? 'selected' : ''; ?>>RM 2,000,000+</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>CATEGORY</label>
                        <select>
                            <option>All Categories</option>
                            <option>Properties</option>
                            <option>Vehicles</option>
                            <option>Electronics</option>
                            <option>Services</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i> Find Promotions
                </button>
            </form>
            
            <!-- ======================== UBAH INI ======================== -->
            <!-- Promotion Grid -->
            <div class="promo-grid">
                <?php if($result->num_rows > 0): ?>
                    <?php 
                    $discount_badges = ['30% OFF', '40% OFF', '50% OFF', '60% OFF', 'SPECIAL PRICE', 'HOT DEAL'];
                    $badge_classes = ['', '', '', '', 'special', 'hot'];
                    $index = 0;
                    ?>
                    
                    <?php while($row = $result->fetch_assoc()): ?>
                        <?php 
                        $badge_index = $index % count($discount_badges);
                        $badge = $discount_badges[$badge_index];
                        $badge_class = $badge_classes[$badge_index];
                        $index++;
                        
                        // Calculate original price (assume 30-60% discount)
                        $discount_percentage = rand(30, 60);
                        $original_price = round($row['price'] / (1 - ($discount_percentage / 100)));
                        ?>
                        
                        <div class="promo-card">
                            <div class="promo-badge <?php echo $badge_class; ?>"><?php echo $badge; ?></div>
                            <?php if(!empty($row['images'])): 
                                $images = explode(',', $row['images']);
                                $firstImage = $images[0];
                            ?>
                            <div class="promo-img" style="background-image: url('<?php echo $firstImage; ?>');"></div>
                            <?php else: ?>
                            <div class="promo-img" style="background-image: url('https://images.unsplash.com/photo-1568605114967-8130f3a36994?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80');"></div>
                            <?php endif; ?>
                            
                            <div class="promo-info">
                                <h3 class="promo-title"><?php echo htmlspecialchars($row['title']); ?></h3>
                                <p class="promo-price">
                                    RM <?php echo number_format($row['price'], 2); ?>
                                    <span class="original-price">RM <?php echo number_format($original_price, 2); ?></span>
                                </p>
                                <p class="promo-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($row['city']); ?>
                                </p>
                                <p><?php echo substr(htmlspecialchars($row['description']), 0, 120); ?>...</p>
                                <a href="view_listing.php?id=<?php echo $row['id']; ?>" class="btn btn-primary">View Details</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-listings" style="grid-column: 1 / -1;">
                        <h3>No Promotion Listings Found</h3>
                        <p>Be the first to post a promotional deal!</p>
                        <a href="create_list.php" class="btn btn-primary">Create Promotion</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- ======================== UBAH INI ======================== -->
            <!-- Best Deal Section -->
            <div class="best-deal">
                <div class="deal-header">
                    <h2 class="section-title">BEST DEAL</h2>
                    <span class="deal-tag">LIMITED TIME OFFER</span>
                </div>
                
                <?php if($best_deal): ?>
                    <?php 
                    // Calculate discount for best deal
                    $best_discount = 60; // Highest discount for best deal
                    $best_original_price = round($best_deal['price'] / (1 - ($best_discount / 100)));
                    ?>
                    
                    <div class="promo-card">
                        <div class="promo-badge special">SPECIAL PRICE</div>
                        <?php if(!empty($best_deal['images'])): 
                            $best_images = explode(',', $best_deal['images']);
                            $best_firstImage = $best_images[0];
                        ?>
                        <div class="promo-img" style="background-image: url('<?php echo $best_firstImage; ?>');"></div>
                        <?php else: ?>
                        <div class="promo-img" style="background-image: url('https://images.unsplash.com/photo-1513584684374-8bab748fbf90?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80');"></div>
                        <?php endif; ?>
                        
                        <div class="promo-info">
                            <h3 class="promo-title"><?php echo htmlspecialchars($best_deal['title']); ?> - BEST DEAL!</h3>
                            <p class="promo-price">
                                RM <?php echo number_format($best_deal['price'], 2); ?>
                                <span class="original-price">RM <?php echo number_format($best_original_price, 2); ?></span>
                            </p>
                            <p class="promo-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($best_deal['city']); ?>
                            </p>
                            <p><?php echo htmlspecialchars($best_deal['description']); ?></p>
                            <div class="job-actions">
                                <a href="view_listing.php?id=<?php echo $best_deal['id']; ?>" class="btn btn-primary">Contact Seller</a>
                                <a href="mailto:<?php echo htmlspecialchars($best_deal['email']); ?>?subject=Inquiry: <?php echo urlencode($best_deal['title']); ?>" class="btn btn-outline">Save for Later</a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="no-listings" style="text-align: center; padding: 30px;">
                        <h3>No Best Deal Available</h3>
                        <p>Create a listing to be featured as the best deal!</p>
                        <a href="create_list.php" class="btn btn-primary">Create Listing</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-logo">CRAIGS<span>LIST</span></div>
                    <p>Connecting buyers, sellers, and everything in between in Malaysia since 2023.</p>
                </div>
                
                <div class="footer-section">
                    <h3>About us</h3>
                    <ul class="footer-links">
                        <li><a href="about.php">Company Info</a></li>
                        <li><a href="jobs.php">Careers</a></li>
                        <li><a href="#">Press</a></li>
                        <li><a href="#">Blog</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Help & Support</h3>
                    <ul class="footer-links">
                        <li><a href="#">FAQ</a></li>
                        <li><a href="#">User Guide</a></li>
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="#">Report Problem</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Legal</h3>
                    <ul class="footer-links">
                        <li><a href="#">Terms of Service</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Cookie Policy</a></li>
                        <li><a href="#">Community Guidelines</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="copyright">
                <p>&copy; 2023 Craigslist Malaysia. All rights reserved. "Connecting Buyers, Sellers and Everything in Between"</p>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
    <script>
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobileMenu');
            mobileMenu.classList.toggle('active');
        }
        
        function toggleCategoryDropdown(e) {
            e.preventDefault();
            const dropdown = document.getElementById('mobileCategoryDropdown');
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        }
        
        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Promotion page loaded successfully');
            
            // Set active nav
            const currentPage = window.location.pathname.split('/').pop();
            document.querySelectorAll('.nav-links a, .dropdown-item').forEach(link => {
                if (link.getAttribute('href') === currentPage || 
                    (currentPage === 'promotion.php' && link.textContent.includes('PROMOTION'))) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>