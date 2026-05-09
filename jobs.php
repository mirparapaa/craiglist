<?php
session_start();
include 'config.php';

// ======================== UBAH INI ========================
// Set category untuk page jobs
$category = 'jobs';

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

// Job type filter (jika ada dalam table)
if(isset($_GET['type']) && !empty($_GET['type'])) {
    $sql_where .= " AND `condition` = ?"; // Guna condition untuk job type
    $sql_params[] = $_GET['type'];
    $sql_types .= "s";
    $filters['type'] = $_GET['type'];
}

// Price range filter (guna sebagai salary range)
if(isset($_GET['salary']) && !empty($_GET['salary'])) {
    $salary_range = $_GET['salary'];
    if($salary_range == '2000-4000') {
        $sql_where .= " AND price BETWEEN 2000 AND 4000";
    } elseif($salary_range == '4000-6000') {
        $sql_where .= " AND price BETWEEN 4000 AND 6000";
    } elseif($salary_range == '6000-8000') {
        $sql_where .= " AND price BETWEEN 6000 AND 8000";
    } elseif($salary_range == '8000+') {
        $sql_where .= " AND price > 8000";
    }
    $filters['salary'] = $salary_range;
}

// ======================== TAMBAH INI ========================
// Get total count untuk stats
$count_sql = "SELECT COUNT(*) as total FROM posts WHERE category = ?";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("s", $category);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_listings = $count_result->fetch_assoc()['total'];

// Get average price (salary)
$avg_sql = "SELECT AVG(price) as avg_price FROM posts WHERE category = ?";
$avg_stmt = $conn->prepare($avg_sql);
$avg_stmt->bind_param("s", $category);
$avg_stmt->execute();
$avg_result = $avg_stmt->get_result();
$avg_price = $avg_result->fetch_assoc()['avg_price'];

// ======================== TAMBAH INI ========================
// Get listings dengan filters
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
    <title>Jobs - Craigslist Malaysia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .jobs-filter {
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
        
        .filter-group select, .filter-group input {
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
        
        .jobs-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .job-card {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border-left: 4px solid var(--primary);
        }
        
        .job-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .job-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary);
        }
        
        .job-company {
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .job-salary {
            color: var(--accent);
            font-weight: bold;
            background-color: rgba(255, 102, 0, 0.1);
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 0.9rem;
        }
        
        .job-details {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .job-tag {
            background-color: var(--light-gray);
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        .job-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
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
            .filter-row {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .jobs-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 576px) {
            .filter-row {
                grid-template-columns: 1fr;
            }
            
            .job-header {
                flex-direction: column;
                gap: 10px;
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
                        <a href="jobs.php" class="active">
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
        
       
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <div class="page-content">
            <div class="page-header">
                <h1><i class="fas fa-briefcase"></i> JOBS</h1>
                <p>Find employment opportunities across Malaysia</p>
            </div>
            
          
            
            <!-- ======================== UBAH INI ======================== -->
            <!-- Jobs Filters Form -->
            <form method="GET" action="jobs.php" class="jobs-filter">
                <div class="filter-row">
                    <div class="filter-group">
                        <label>JOB TYPE</label>
                        <select name="type">
                            <option value="">All Types</option>
                            <option value="full-time" <?php echo isset($filters['type']) && $filters['type'] == 'full-time' ? 'selected' : ''; ?>>Full Time</option>
                            <option value="part-time" <?php echo isset($filters['type']) && $filters['type'] == 'part-time' ? 'selected' : ''; ?>>Part Time</option>
                            <option value="contract" <?php echo isset($filters['type']) && $filters['type'] == 'contract' ? 'selected' : ''; ?>>Contract</option>
                            <option value="internship" <?php echo isset($filters['type']) && $filters['type'] == 'internship' ? 'selected' : ''; ?>>Internship</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>LOCATION</label>
                        <select name="state">
                            <option value="">All States</option>
                            <option value="kuala lumpur" <?php echo isset($filters['state']) && $filters['state'] == 'kuala lumpur' ? 'selected' : ''; ?>>Kuala Lumpur</option>
                            <option value="selangor" <?php echo isset($filters['state']) && $filters['state'] == 'selangor' ? 'selected' : ''; ?>>Selangor</option>
                            <option value="johor" <?php echo isset($filters['state']) && $filters['state'] == 'johor' ? 'selected' : ''; ?>>Johor</option>
                            <option value="penang" <?php echo isset($filters['state']) && $filters['state'] == 'penang' ? 'selected' : ''; ?>>Penang</option>
                            <option value="sabah" <?php echo isset($filters['state']) && $filters['state'] == 'sabah' ? 'selected' : ''; ?>>Sabah</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>INDUSTRY</label>
                        <select name="industry">
                            <option value="">All Industries</option>
                            <option value="technology">Technology</option>
                            <option value="marketing">Marketing</option>
                            <option value="finance">Finance</option>
                            <option value="healthcare">Healthcare</option>
                            <option value="education">Education</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>SALARY RANGE</label>
                        <select name="salary">
                            <option value="">Any Salary</option>
                            <option value="2000-4000" <?php echo isset($filters['salary']) && $filters['salary'] == '2000-4000' ? 'selected' : ''; ?>>RM 2,000 - RM 4,000</option>
                            <option value="4000-6000" <?php echo isset($filters['salary']) && $filters['salary'] == '4000-6000' ? 'selected' : ''; ?>>RM 4,000 - RM 6,000</option>
                            <option value="6000-8000" <?php echo isset($filters['salary']) && $filters['salary'] == '6000-8000' ? 'selected' : ''; ?>>RM 6,000 - RM 8,000</option>
                            <option value="8000+" <?php echo isset($filters['salary']) && $filters['salary'] == '8000+' ? 'selected' : ''; ?>>RM 8,000+</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i> Search Jobs
                </button>
            </form>
            
            <!-- ======================== UBAH INI ======================== -->
            <!-- Jobs Listings Grid -->
            <div class="jobs-grid">
                <?php if($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <div class="job-card">
                            <div class="job-header">
                                <div>
                                    <h3 class="job-title"><?php echo htmlspecialchars($row['title']); ?></h3>
                                    <p class="job-company">
                                        <?php 
                                        // Extract company from description atau guna email sebagai company
                                        $company = "Company";
                                        if(!empty($row['description'])) {
                                            // Simple extraction - boleh improve
                                            if(strpos($row['description'], 'Company:') !== false) {
                                                $company = substr($row['description'], strpos($row['description'], 'Company:') + 8, 30);
                                            } else {
                                                $company = substr($row['description'], 0, 30) . "...";
                                            }
                                        }
                                        echo htmlspecialchars($company);
                                        ?>
                                    </p>
                                </div>
                                <div class="job-salary">RM <?php echo number_format($row['price'], 0); ?>/month</div>
                            </div>
                            <div class="job-details">
                                <span class="job-tag">
                                    <?php 
                                    // Determine job type from condition
                                    $job_type = ucfirst($row['condition'] ?? 'Full Time');
                                    echo $job_type;
                                    ?>
                                </span>
                                <span class="job-tag"><?php echo htmlspecialchars($row['city']); ?></span>
                                <span class="job-tag">
                                    <?php 
                                    // Determine job category
                                    $job_cat = $row['price_type'] == 'fixed' ? 'Permanent' : 'Contract';
                                    echo $job_cat;
                                    ?>
                                </span>
                            </div>
                            <p><?php echo substr(htmlspecialchars($row['description']), 0, 150); ?>...</p>
                            <div class="job-actions">
                                <a href="view_listing.php?id=<?php echo $row['id']; ?>" class="btn btn-primary">View Details</a>
                                <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>?subject=Job Application: <?php echo urlencode($row['title']); ?>" class="btn btn-outline">Apply Now</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-listings" style="grid-column: 1 / -1;">
                        <h3>No Job Listings Found</h3>
                        <p>Be the first to post a job listing!</p>
                        <a href="create_list.php" class="btn btn-primary">Post a Job</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <div style="text-align: center; margin-top: 30px;">
                <button class="btn btn-outline" style="margin: 0 5px;">Previous</button>
                <button class="btn btn-primary" style="margin: 0 5px;">1</button>
                <button class="btn btn-outline" style="margin: 0 5px;">2</button>
                <button class="btn btn-outline" style="margin: 0 5px;">3</button>
                <button class="btn btn-outline" style="margin: 0 5px;">Next</button>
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
            console.log('Jobs page loaded successfully');
            
            // Set active nav
            const currentPage = window.location.pathname.split('/').pop();
            document.querySelectorAll('.nav-links a, .dropdown-item').forEach(link => {
                if (link.getAttribute('href') === currentPage || 
                    (currentPage === 'jobs.php' && link.textContent.includes('JOBS'))) {
                    link.classList.add('active');
                }
            });
            
            // Job application button
            document.querySelectorAll('.job-actions .btn-primary').forEach(button => {
                if(!button.hasAttribute('href')) {
                    button.addEventListener('click', function() {
                        const jobTitle = this.closest('.job-card').querySelector('.job-title').textContent;
                        alert(`Viewing details for: ${jobTitle}\n\nYou will be redirected to the job details page.`);
                    });
                }
            });
        });
    </script>
</body>
</html>