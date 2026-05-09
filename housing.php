<?php
session_start();
include 'config.php';

// Set category
$category = 'housing';

// Get filter parameters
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

// Condition filter
if(isset($_GET['condition']) && !empty($_GET['condition'])) {
    $sql_where .= " AND `condition` = ?";
    $sql_params[] = $_GET['condition'];
    $sql_types .= "s";
    $filters['condition'] = $_GET['condition'];
}

// Price range filter
if(isset($_GET['price']) && !empty($_GET['price'])) {
    $price_range = $_GET['price'];
    if($price_range == '0-200000') {
        $sql_where .= " AND price <= 200000";
    } elseif($price_range == '200000-400000') {
        $sql_where .= " AND price BETWEEN 200000 AND 400000";
    } elseif($price_range == '400000-600000') {
        $sql_where .= " AND price BETWEEN 400000 AND 600000";
    } elseif($price_range == '600000-800000') {
        $sql_where .= " AND price BETWEEN 600000 AND 800000";
    } elseif($price_range == '800000+') {
        $sql_where .= " AND price > 800000";
    }
    $filters['price'] = $price_range;
}

// Get total count for stats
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

// Get listings
$sql = "SELECT * FROM posts $sql_where ORDER BY created_at DESC LIMIT 20";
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
    <title>Housing - Craigslist Malaysia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Housing Page Specific Styles - SAME AS YOUR CSS */
        .housing-filters {
            background-color: white;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        
        .filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .quick-filters {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-check {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .filter-check input {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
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
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 4px;
            font-size: 1rem;
            background-color: white;
        }
        
        .filter-actions {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            margin-top: 10px;
        }
        
        /* Housing Listings */
        .housing-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .housing-card {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
        }
        
        .housing-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .property-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background-color: var(--accent);
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
            z-index: 2;
        }
        
        .property-badge.hot {
            background-color: #dc3545;
        }
        
        .property-badge.best {
            background-color: #28a745;
        }
        
        .property-image {
            height: 200px;
            background-color: #ddd;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        
        .property-info {
            padding: 20px;
        }
        
        .property-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--primary);
        }
        
        .property-price {
            color: var(--accent);
            font-weight: bold;
            font-size: 1.3rem;
            margin-bottom: 8px;
        }
        
        .property-location {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .property-features {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .feature {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        .feature i {
            color: var(--primary);
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 40px;
        }
        
        .page-btn {
            padding: 10px 15px;
            border: 1px solid var(--border);
            background-color: white;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .page-btn:hover {
            background-color: var(--light-gray);
        }
        
        .page-btn.active {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .page-btn i {
            margin-left: 5px;
        }
        
        /* Stats */
        .housing-stats {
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
        
        /* Responsive */
        @media (max-width: 992px) {
            .housing-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .filter-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .housing-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-filters {
                flex-direction: column;
                gap: 10px;
            }
        }
        
        @media (max-width: 576px) {
            .housing-grid {
                grid-template-columns: 1fr;
            }
            
            .housing-stats {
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
                        <a href="housing.php" class="active">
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
                        <a href="promotion.php">
                            <i class="fas fa-tags"></i> PROMOTION
                        </a>
                    </div>
                </li>
                
                <li><a href="contact.html">CONTACT US</a></li>
            </ul>
        </div>
        
        
        <!-- Mobile Menu -->
        <div class="mobile-menu" id="mobileMenu">
            <div class="mobile-menu-header">
                <div class="logo">CRAIGS<span>LIST</span></div>
                <button onclick="toggleMobileMenu()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <div class="page-content">
            <div class="page-header">
                <h1><i class="fas fa-home"></i> HOUSING</h1>
                <p>Find apartments, houses, rooms for rent and sale across Malaysia</p>
            </div>
            
            <!-- Housing Stats -->
            <div class="housing-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_listings; ?></div>
                    <div class="stat-label">Active Listings</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">RM <?php echo number_format($avg_price ?? 0, 0); ?></div>
                    <div class="stat-label">Average Price</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">16</div>
                    <div class="stat-label">States Covered</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">98%</div>
                    <div class="stat-label">Verified Sellers</div>
                </div>
            </div>
            
            <!-- Housing Filters Form -->
            <form method="GET" action="housing.php" class="housing-filters">
                <div class="filter-header">
                    <h3>Filter Properties</h3>
                    <a href="housing.php" class="btn btn-outline btn-small">Reset Filters</a>
                </div>
                
                <div class="quick-filters">
                    <div class="filter-check">
                        <input type="checkbox" id="verifiedOnly" checked disabled>
                        <label for="verifiedOnly">Verified Seller Only</label>
                    </div>
                    <div class="filter-check">
                        <input type="checkbox" id="availableOnly" checked disabled>
                        <label for="availableOnly">Available Only</label>
                    </div>
                    <div class="filter-check">
                        <input type="checkbox" id="imageOnly" checked disabled>
                        <label for="imageOnly">With Images</label>
                    </div>
                </div>
                
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="state">STATE</label>
                        <select id="state" name="state">
                            <option value="">All States</option>
                            <option value="johor" <?php echo isset($filters['state']) && $filters['state'] == 'johor' ? 'selected' : ''; ?>>Johor</option>
                            <option value="kuala lumpur" <?php echo isset($filters['state']) && $filters['state'] == 'kuala lumpur' ? 'selected' : ''; ?>>Kuala Lumpur</option>
                            <option value="selangor" <?php echo isset($filters['state']) && $filters['state'] == 'selangor' ? 'selected' : ''; ?>>Selangor</option>
                            <option value="penang" <?php echo isset($filters['state']) && $filters['state'] == 'penang' ? 'selected' : ''; ?>>Penang</option>
                            <option value="perak" <?php echo isset($filters['state']) && $filters['state'] == 'perak' ? 'selected' : ''; ?>>Perak</option>
                            <option value="melaka" <?php echo isset($filters['state']) && $filters['state'] == 'melaka' ? 'selected' : ''; ?>>Melaka</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="type">PROPERTY TYPE</label>
                        <select id="type" name="type">
                            <option value="">All Types</option>
                            <option value="bungalow">Bungalow</option>
                            <option value="terrace">Terrace House</option>
                            <option value="apartment">Apartment</option>
                            <option value="condo">Condominium</option>
                            <option value="flat">Flat</option>
                            <option value="room">Room</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="price">PRICE RANGE</label>
                        <select id="price" name="price">
                            <option value="">Any Price</option>
                            <option value="0-200000" <?php echo isset($filters['price']) && $filters['price'] == '0-200000' ? 'selected' : ''; ?>>Under RM 200,000</option>
                            <option value="200000-400000" <?php echo isset($filters['price']) && $filters['price'] == '200000-400000' ? 'selected' : ''; ?>>RM 200,000 - RM 400,000</option>
                            <option value="400000-600000" <?php echo isset($filters['price']) && $filters['price'] == '400000-600000' ? 'selected' : ''; ?>>RM 400,000 - RM 600,000</option>
                            <option value="600000-800000" <?php echo isset($filters['price']) && $filters['price'] == '600000-800000' ? 'selected' : ''; ?>>RM 600,000 - RM 800,000</option>
                            <option value="800000+" <?php echo isset($filters['price']) && $filters['price'] == '800000+' ? 'selected' : ''; ?>>RM 800,000+</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="condition">CONDITION</label>
                        <select id="condition" name="condition">
                            <option value="">Any Condition</option>
                            <option value="new" <?php echo isset($filters['condition']) && $filters['condition'] == 'new' ? 'selected' : ''; ?>>New</option>
                            <option value="like-new" <?php echo isset($filters['condition']) && $filters['condition'] == 'like-new' ? 'selected' : ''; ?>>Like New</option>
                            <option value="good" <?php echo isset($filters['condition']) && $filters['condition'] == 'good' ? 'selected' : ''; ?>>Good</option>
                            <option value="fair" <?php echo isset($filters['condition']) && $filters['condition'] == 'fair' ? 'selected' : ''; ?>>Fair</option>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                    </div>
                </div>
            </form>
            
            <!-- Housing Listings Grid -->
            <div class="housing-grid">
                <?php if($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <div class="housing-card">
                            <?php if(!empty($row['images'])): 
                                $images = explode(',', $row['images']);
                                $firstImage = $images[0];
                            ?>
                            <div class="property-image" style="background-image: url('<?php echo $firstImage; ?>');">
                                <span class="property-badge">VERIFIED</span>
                            </div>
                            <?php else: ?>
                            <div class="property-image" style="background-image: url('https://images.unsplash.com/photo-1568605114967-8130f3a36994?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80');">
                                <span class="property-badge">NEW</span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="property-info">
                                <h3 class="property-title"><?php echo htmlspecialchars($row['title']); ?></h3>
                                <div class="property-price">RM <?php echo number_format($row['price'], 2); ?></div>
                                <div class="property-location">
                                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($row['city']); ?>
                                </div>
                                <div class="property-features">
                                    <span class="feature"><i class="fas fa-tag"></i> <?php echo $row['price_type'] == 'fixed' ? 'Fixed Price' : 'Negotiable'; ?></span>
                                    <span class="feature"><i class="fas fa-truck"></i> <?php echo $row['delivery'] == 'yes' ? 'Delivery' : 'No Delivery'; ?></span>
                                    <span class="feature"><i class="fas fa-star"></i> <?php echo ucfirst($row['condition']); ?></span>
                                </div>
                                <a href="view_listing.php?id=<?php echo $row['id']; ?>" class="btn btn-primary">View Details</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-listings" style="grid-column: 1 / -1;">
                        <h3>No Housing Listings Found</h3>
                        <p>Be the first to post a housing listing!</p>
                        <a href="create_list.php" class="btn btn-primary">Create New Listing</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination (Simplified for now) -->
            <div class="pagination">
                <button class="page-btn active">1</button>
                <button class="page-btn">2</button>
                <button class="page-btn">3</button>
                <button class="page-btn">4</button>
                <button class="page-btn">5</button>
                <button class="page-btn">Next <i class="fas fa-arrow-right"></i></button>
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
        // Housing Page Specific JavaScript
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
            console.log('Housing page loaded successfully');
            
            // Set active nav
            const currentPage = window.location.pathname.split('/').pop();
            document.querySelectorAll('.nav-links a, .dropdown-item').forEach(link => {
                if (link.getAttribute('href') === currentPage || 
                    (currentPage === 'housing.php' && link.textContent.includes('HOUSING'))) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>