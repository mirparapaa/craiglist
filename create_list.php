<?php

session_start();
include 'config.php';

// Handle step change from URL parameter (for back buttons) - TAMBAH INI
if(isset($_GET['step'])) {
    $step_from_url = (int)$_GET['step'];
    
    // Validate the step
    if($step_from_url >= 1 && $step_from_url <= 3) {
        $step = $step_from_url;
        $_SESSION['step'] = $step;
        
        // If going back to step 2, make sure verification status is reset
        if($step == 2) {
            unset($_SESSION['code_verified']);
        }
    }
}

$step = $_SESSION['step'] ?? 1;
$success = $error = "";
// =======================
// Step 1: Save Details
// =======================
if(isset($_POST['save_details'])){
    // Validate required fields
    $required_fields = ['posting_title', 'price', 'email', 'description', 'city', 'condition'];
    $missing_fields = [];
    
    foreach($required_fields as $field) {
        if(empty($_POST[$field])) {
            $missing_fields[] = $field;
        }
    }
    
    if(!empty($missing_fields)) {
        $error = "Please fill in all required fields: " . implode(', ', $missing_fields);
        $step = 1;
    } else {
        // Save all data step 1 to session
        $_SESSION['post_data'] = [
            'title' => $_POST['posting_title'] ?? '',
            'price' => $_POST['price'] ?? 0,
            'price_type' => $_POST['price_type'] ?? 'fixed',
            'city' => $_POST['city'] ?? '',
            'delivery' => $_POST['delivery'] ?? 'yes',
            'email' => $_POST['email'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'show_number' => $_POST['show_number'] ?? 'yes',
            'category' => $_POST['category'] ?? '',
            'description' => $_POST['description'] ?? '',
            'size' => $_POST['size'] ?? '',
            'condition' => $_POST['condition'] ?? ''
        ];
        
        // Generate new verification code
        $_SESSION['verify_code'] = rand(100000, 999999);
        $success = "Verification code generated: " . $_SESSION['verify_code'];
        
        $step = 2;
        $_SESSION['step'] = 2;
    }
}

// =======================
// Step 2: Verification
// =======================
// Reset verification jika perlu
if(!isset($_SESSION['verify_code'])) {
    $_SESSION['verify_code'] = rand(100000, 999999);
}

// HANDLE GENERATE NEW CODE
if(isset($_POST['generate_new_code'])) {
    $_SESSION['verify_code'] = rand(100000, 999999);
    $_SESSION['success'] = "New verification code generated: " . $_SESSION['verify_code'];
    $_SESSION['step'] = 2;
    header("Location: ".$_SERVER['PHP_SELF']."?step=2");
    exit();
}

// HANDLE VERIFY
if(isset($_POST['verify_submit'])) {
    $input_code = trim($_POST['verify_code'] ?? '');
    $stored_code = $_SESSION['verify_code'] ?? '';
    
    // Debug: Uncomment untuk check
    // echo "Input: $input_code | Stored: $stored_code";
    
    if(empty($input_code)) {
        $_SESSION['error'] = "Please enter verification code!";
    } elseif((string)$input_code === (string)$stored_code) {
        // PASTIKAN compare sebagai string
        $_SESSION['code_verified'] = true;
        $_SESSION['success'] = "Verification successful!";
        $_SESSION['step'] = 3;
        header("Location: ".$_SERVER['PHP_SELF']."?step=3");
        exit();
    } else {
        $_SESSION['error'] = "Verification code is incorrect!";
    }
    
    header("Location: ".$_SERVER['PHP_SELF']."?step=2");
    exit();
}

// =======================
// Step 3: Publish
// =======================
if(isset($_POST['publish'])){
    // Check if code is verified
    if(!isset($_SESSION['code_verified']) || $_SESSION['code_verified'] !== true){
        $error = "Please verify the code first!";
        $step = 2;
        $_SESSION['step'] = 2;
    } else {
        $data = $_SESSION['post_data'];

        // Handle images upload
        $image_paths = [];
        if(!empty($_FILES['images']['name'][0])){
            $uploadDir = 'uploads/';
            if(!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            foreach($_FILES['images']['tmp_name'] as $key => $tmp_name){
                if($_FILES['images']['error'][$key] === 0){
                    $filename = basename($_FILES['images']['name'][$key]);
                    $targetFile = $uploadDir . time() . "_" . $filename;
                    if(move_uploaded_file($tmp_name, $targetFile)){
                        $image_paths[] = $targetFile;
                    }
                }
            }
        }
        $images = !empty($image_paths) ? implode(',', $image_paths) : '';

        // Insert into database
        $stmt = $conn->prepare("INSERT INTO posts (title, price, price_type, city, delivery, email, phone, show_number, category, description, size, `condition`, images, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sdsssssssssss", 
            $data['title'], 
            $data['price'], 
            $data['price_type'], 
            $data['city'], 
            $data['delivery'], 
            $data['email'], 
            $data['phone'], 
            $data['show_number'], 
            $data['category'], 
            $data['description'], 
            $data['size'], 
            $data['condition'], 
            $images
        );

        if($stmt->execute()){
            $success = "Your listing has been published successfully!";
            
            // Clear session data
            unset($_SESSION['post_data'], $_SESSION['verify_code'], $_SESSION['code_verified'], $_SESSION['step']);
            
            // Reset to step 1
            $step = 1;
        } else {
            $error = "Database Error: " . $stmt->error;
            $step = 3;
            $_SESSION['step'] = 3;
        }
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Listing</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
    --primary: #5a2d81;
    --accent: #28a745;
    --gray: #555;
    --dark: #333;
    --light-gray: #f5f5f5;
    --border: #ddd;
}
body {
    font-family: Arial, sans-serif;
    background-color: #f0f2f5;
    margin: 0;
    padding: 20px;
}
.container {
    max-width: 1000px;
    margin: 0 auto;
}
.page-content {
    background: white;
    border-radius: 10px;
    padding: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.page-header {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid var(--primary);
}
.page-header h1 {
    color: var(--primary);
    margin: 0;
}
.alert {
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
}
.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.alert-error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.create-list-steps {
    display: flex;
    justify-content: space-between;
    margin-bottom: 40px;
    position: relative;
}
.create-list-steps::before {
    content: '';
    position: absolute;
    top: 25px;
    left: 0;
    right: 0;
    height: 2px;
    background-color: var(--border);
    z-index: 1;
}
.step {
    text-align: center;
    position: relative;
    z-index: 2;
    flex: 1;
}
.step-number {
    width: 50px;
    height: 50px;
    background-color: var(--light-gray);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 10px;
    font-weight: bold;
    color: var(--gray);
    border: 3px solid var(--border);
    transition: all 0.3s;
}
.step.active .step-number {
    background-color: var(--primary);
    color: white;
    border-color: var(--primary);
}
.step.completed .step-number {
    background-color: var(--accent);
    color: white;
    border-color: var(--accent);
}
.step-label {
    font-weight: 500;
    color: var(--gray);
    transition: all 0.3s;
}
.step.active .step-label {
    color: var(--primary);
    font-weight: 600;
}
.step.completed .step-label {
    color: var(--accent);
}
.create-list-form, .publish-preview {
    background-color: white;
    border-radius: 8px;
    padding: 30px;
    border: 1px solid var(--border);
    margin-bottom: 30px;
}
.create-list-form h2, .publish-preview h2 {
    color: var(--primary);
    margin-top: 0;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--border);
}
.form-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 20px;
}
.form-full {
    margin-bottom: 20px;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.form-group label {
    font-weight: 500;
    color: var(--dark);
}
.form-group label.required::after {
    content: ' *';
    color: red;
}
.form-group input, .form-group textarea, .form-group select {
    padding: 12px 15px;
    border: 1px solid var(--border);
    border-radius: 4px;
    font-size: 1rem;
    transition: border-color 0.3s;
}
.form-group input:focus, .form-group textarea:focus, .form-group select:focus {
    outline: none;
    border-color: var(--primary);
}
.form-group textarea {
    min-height: 150px;
    resize: vertical;
}
.form-radio-group {
    display: flex;
    gap: 20px;
    margin-top: 5px;
}
.radio-option {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}
.radio-option input[type="radio"] {
    margin: 0;
}
.btn {
    padding: 12px 30px;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.3s;
}
.btn-primary {
    background-color: var(--primary);
    color: white;
}
.btn-primary:hover {
    background-color: #4a2570;
    transform: translateY(-2px);
}
.btn-secondary {
    background-color: var(--gray);
    color: white;
}
.btn-secondary:hover {
    background-color: #444;
}
.btn-success {
    background-color: var(--accent);
    color: white;
}
.btn-success:hover {
    background-color: #218838;
}
.form-actions {
    display: flex;
    justify-content: space-between;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid var(--border);
}
.verify-box {
    background: var(--light-gray);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}
.verify-code-display {
    font-family: monospace;
    font-size: 24px;
    letter-spacing: 5px;
    text-align: center;
    background: white;
    padding: 15px;
    border-radius: 5px;
    margin: 15px 0;
    border: 2px dashed var(--primary);
}
.preview-content {
    background: var(--light-gray);
    padding: 20px;
    border-radius: 8px;
}
.preview-content p {
    margin: 10px 0;
    padding: 10px;
    background: white;
    border-radius: 5px;
}
.preview-content strong {
    color: var(--primary);
    min-width: 120px;
    display: inline-block;
}
@media (max-width: 768px) {
    .form-row { grid-template-columns: 1fr; }
    .form-actions { flex-direction: column; gap: 10px; }
    .form-actions .btn { width: 100%; }
    .step-label { font-size: 14px; }
}
</style>
</head>
<body>
<div class="container">
    <div class="page-content">
        <div class="page-header">
            <h1>CREATE A POST</h1>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="create-list-steps">
            <div class="step <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">
                <div class="step-number">1</div>
                <div class="step-label">Details</div>
            </div>
            <div class="step <?php echo $step >= 2 ? 'active' : ''; ?> <?php echo $step > 2 ? 'completed' : ''; ?>">
                <div class="step-number">2</div>
                <div class="step-label">Verification</div>
            </div>
            <div class="step <?php echo $step == 3 ? 'active' : ''; ?>">
                <div class="step-number">3</div>
                <div class="step-label">Publish</div>
            </div>
        </div>

<form id="multi-step-form" method="POST" enctype="multipart/form-data" novalidate>


            <!-- STEP 1: DETAILS -->
            <div class="create-list-form" id="step-1" style="<?php echo $step == 1 ? '' : 'display:none;'; ?>">
                <h2>POST DETAILS</h2>
                
                <div class="form-full">
                    <div class="form-group">
                        <label for="posting_title" class="required">Posting Title</label>
                        <input type="text" id="posting_title" name="posting_title" required 
                               value="<?php echo htmlspecialchars($_POST['posting_title'] ?? ''); ?>"
                               placeholder="e.g. Apple iPhone 15 Pro Max 256GB - Brand New">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="price" class="required">Price (RM)</label>
                        <input type="number" id="price" name="price" required 
                               value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>"
                               placeholder="e.g. 4500" min="0" step="0.01">
                    </div>
                    <div class="form-group">
                        <label class="required">Price Type</label>
                        <div class="form-radio-group">
                            <div class="radio-option">
                                <input type="radio" id="fixed-price" name="price_type" value="fixed" 
                                    <?php echo ($_POST['price_type'] ?? 'fixed') == 'fixed' ? 'checked' : ''; ?>>
                                <label for="fixed-price">Fixed Price</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" id="negotiable" name="price_type" value="negotiable"
                                    <?php echo ($_POST['price_type'] ?? '') == 'negotiable' ? 'checked' : ''; ?>>
                                <label for="negotiable">Negotiable</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="city" class="required">City or Neighborhood</label>
                        <input type="text" id="city" name="city" required
                               value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>"
                               placeholder="e.g. Kuala Lumpur">
                    </div>
                    <div class="form-group">
                        <label class="required">Delivery Available?</label>
                        <div class="form-radio-group">
                            <div class="radio-option">
                                <input type="radio" id="delivery-yes" name="delivery" value="yes"
                                    <?php echo ($_POST['delivery'] ?? 'yes') == 'yes' ? 'checked' : ''; ?>>
                                <label for="delivery-yes">YES</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" id="delivery-no" name="delivery" value="no"
                                    <?php echo ($_POST['delivery'] ?? '') == 'no' ? 'checked' : ''; ?>>
                                <label for="delivery-no">NO</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email" class="required">Email Address</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                               placeholder="e.g. ali@gmail.com">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone"
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                               placeholder="e.g. 012-3456789">
                    </div>
                </div>

                <div class="form-full">
                    <div class="form-group">
                        <label for="description" class="required">Description</label>
                        <textarea id="description" name="description" required
                                  placeholder="Describe your item in detail..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="size">Size / Dimensions</label>
                        <input type="text" id="size" name="size"
                               value="<?php echo htmlspecialchars($_POST['size'] ?? ''); ?>"
                               placeholder="e.g. 20cm x 30cm">
                    </div>
                    <div class="form-group">
                        <label for="condition" class="required">Condition</label>
                        <select id="condition" name="condition" required>
                            <option value="">Select Condition</option>
                            <option value="new" <?php echo ($_POST['condition'] ?? '') == 'new' ? 'selected' : ''; ?>>Brand New</option>
                            <option value="like-new" <?php echo ($_POST['condition'] ?? '') == 'like-new' ? 'selected' : ''; ?>>Like New</option>
                            <option value="good" <?php echo ($_POST['condition'] ?? '') == 'good' ? 'selected' : ''; ?>>Good</option>
                            <option value="fair" <?php echo ($_POST['condition'] ?? '') == 'fair' ? 'selected' : ''; ?>>Fair</option>
                            <option value="poor" <?php echo ($_POST['condition'] ?? '') == 'poor' ? 'selected' : ''; ?>>Poor</option>
                        </select>
                    </div>
                </div>

                <div class="form-full">
                    <div class="form-group">
                        <label for="images">Upload Images (Max 5)</label>
                        <input type="file" id="images" name="images[]" multiple accept="image/*">
                        <small>Supported formats: JPG, PNG, GIF. Max size: 2MB each.</small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="required">Show Phone Number?</label>
                        <div class="form-radio-group">
                            <div class="radio-option">
                                <input type="radio" id="show-number-yes" name="show_number" value="yes"
                                    <?php echo ($_POST['show_number'] ?? 'yes') == 'yes' ? 'checked' : ''; ?>>
                                <label for="show-number-yes">YES</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" id="show-number-no" name="show_number" value="no"
                                    <?php echo ($_POST['show_number'] ?? '') == 'no' ? 'checked' : ''; ?>>
                                <label for="show-number-no">NO</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="category" class="required">Category</label>
                        <select id="category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="housing" <?php echo ($_POST['category'] ?? '') == 'housing' ? 'selected' : ''; ?>>Housing</option>
                            <option value="jobs" <?php echo ($_POST['category'] ?? '') == 'jobs' ? 'selected' : ''; ?>>Jobs</option>
                            <option value="services" <?php echo ($_POST['category'] ?? '') == 'services' ? 'selected' : ''; ?>>Services</option>
                            <option value="for-sale" <?php echo ($_POST['category'] ?? '') == 'for-sale' ? 'selected' : ''; ?>>For Sale</option>
                            <option value="community" <?php echo ($_POST['category'] ?? '') == 'community' ? 'selected' : ''; ?>>Community</option>
                            <option value="promotion" <?php echo ($_POST['category'] ?? '') == 'promotion' ? 'selected' : ''; ?>>Promotion</option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="save_details" class="btn btn-primary">Next: Verification</button>
                </div>
            </div>

      <!-- STEP 2: VERIFICATION -->
<?php if($step >= 2): ?>
<div class="create-list-form" id="step-2" style="<?php echo $step == 2 ? '' : 'display:none;'; ?>">
    <h2>VERIFICATION</h2>
    
    <!-- Display Messages -->
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error" style="color:red; padding:10px; margin-bottom:15px;">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success" style="color:green; padding:10px; margin-bottom:15px;">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <div class="verify-box">
        <p>Please enter the verification code below to continue:</p>
        
        <?php if(isset($_SESSION['verify_code'])): ?>
        <div class="verify-code-display" style="background:#f5f5f5; padding:15px; margin:10px 0; font-weight:bold;">
            VERIFICATION CODE: <?php echo $_SESSION['verify_code']; ?>
        </div>
        <p><small>Copy the code above and paste it in the input field below.</small></p>
        <?php endif; ?>
        
            <div class="form-row">
                <div class="form-group">
                    <label for="verify_code" class="required">Enter Verification Code</label>
                    <input type="text" id="verify_code" name="verify_code" 
                           maxlength="6" 
                           placeholder="Enter 6-digit code"
                           value="<?php echo $_POST['verify_code'] ?? ''; ?>"
                           style="border:1px solid #ccc; padding:8px; width:200px;">
                    <small style="color:#666;">Enter the 6-digit code shown above</small>
                </div>
            </div>

            <div class="form-actions" style="margin-top:20px;">
                <button type="submit" name="back_to_details" value="1" class="btn btn-secondary">Back to Details</button>
                <button type="submit" name="verify_submit" class="btn btn-primary">Verify & Continue</button>
                <button type="submit" name="generate_new_code" class="btn btn-success">Generate New Code</button>
            </div>
    
    </div>
</div>
<?php endif; ?>

            <!-- STEP 3: PREVIEW & PUBLISH -->
            <?php if($step == 3): ?>
            <div class="publish-preview" id="step-3" style="<?php echo $step == 3 ? '' : 'display:none;'; ?>">
                <h2>PREVIEW & PUBLISH</h2>
                
                <div class="preview-content">
                    <p><strong>Title:</strong> <?php echo htmlspecialchars($_SESSION['post_data']['title'] ?? ''); ?></p>
                    <p><strong>Price:</strong> RM <?php echo number_format($_SESSION['post_data']['price'] ?? 0, 2); ?> 
                    (<?php echo ($_SESSION['post_data']['price_type'] ?? 'fixed') == 'fixed' ? 'Fixed Price' : 'Negotiable'; ?>)</p>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($_SESSION['post_data']['city'] ?? ''); ?></p>
                    <p><strong>Delivery:</strong> <?php echo ($_SESSION['post_data']['delivery'] ?? 'yes') == 'yes' ? 'Available' : 'Not Available'; ?></p>
                    <p><strong>Category:</strong> <?php echo htmlspecialchars(ucfirst($_SESSION['post_data']['category'] ?? '')); ?></p>
                    <p><strong>Condition:</strong> <?php echo htmlspecialchars(ucfirst(str_replace('-', ' ', $_SESSION['post_data']['condition'] ?? ''))); ?></p>
                    <p><strong>Contact Email:</strong> <?php echo htmlspecialchars($_SESSION['post_data']['email'] ?? ''); ?></p>
                    <p><strong>Contact Phone:</strong> <?php echo htmlspecialchars($_SESSION['post_data']['phone'] ?? ''); ?> 
                    (<?php echo ($_SESSION['post_data']['show_number'] ?? 'yes') == 'yes' ? 'Shown' : 'Hidden'; ?>)</p>
                    <p><strong>Size/Dimensions:</strong> <?php echo htmlspecialchars($_SESSION['post_data']['size'] ?? 'Not specified'); ?></p>
                    <p><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($_SESSION['post_data']['description'] ?? '')); ?></p>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="location.href='?step=2'">Back to Verification</button>
                    <button type="submit" name="publish" class="btn btn-primary">Publish Listing</button>
                </div>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
// Form validation before proceeding
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('multi-step-form');
    
    // Validate required fields on step 1
    if(document.getElementById('step-1').style.display !== 'none') {
        form.addEventListener('submit', function(e) {
            if(e.submitter && e.submitter.name === 'save_details') {
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if(!field.value.trim()) {
                        isValid = false;
                        field.style.borderColor = 'red';
                        field.focus();
                    } else {
                        field.style.borderColor = '';
                    }
                });
                
                if(!isValid) {
                    e.preventDefault();
                    alert('Please fill in all required fields marked with *.');
                }
            }
        });
    }
    
    // Validate verification code on step 2
    if(document.getElementById('step-2').style.display !== 'none') {
        const verifyInput = document.getElementById('verify_code');
        if(verifyInput) {
            verifyInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        }
    }
});
</script>
</body>
</html> 