<?php
session_start();
require_once 'db_connect.php';

// Redirect if user is not logged in or not a lecturer
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

// Get lecturer data from session and database
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'lecturer'");
$stmt->execute([$user_id]);
$lecturer = $stmt->fetch();

if (!$lecturer) {
    header("Location: login.html");
    exit();
}

$lecturerName = $lecturer['full_name'];
$lecturerEmail = $lecturer['email'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecturer Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Your original CSS remains exactly the same */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            color: white;
        }

        .header-left h1 {
            font-size: 1.8rem;
            font-weight: 600;
        }

        .header-right {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        /* Status Toggle */
        .status-container {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .status-label {
            font-size: 0.95rem;
            font-weight: 500;
        }

        .toggle-switch {
            position: relative;
            width: 70px;
            height: 36px;
            background-color: #ccc;
            border-radius: 18px;
            cursor: pointer;
            transition: background-color 0.3s;
            border: none;
        }

        .toggle-switch.active {
            background-color: #10b981;
        }

        .toggle-slider {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 32px;
            height: 32px;
            background-color: white;
            border-radius: 50%;
            transition: left 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-switch.active .toggle-slider {
            left: 36px;
        }

        .status-icon {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: #ef4444;
            display: inline-block;
        }

        .toggle-switch.active .status-icon {
            background-color: #10b981;
        }

        /* Profile Button */
        .profile-btn {
            background-color: rgba(255,255,255,0.2);
            border: 2px solid white;
            color: white;
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 500;
            transition: all 0.3s;
        }

        .profile-btn:hover {
            background-color: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 30px rgba(0,0,0,0.3);
            animation: slideIn 0.3s;
            max-height: 85vh;
            overflow-y: auto;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #667eea;
            padding-bottom: 1rem;
        }

        .modal-header h2 {
            font-size: 1.5rem;
            color: #333;
        }

        .close-modal {
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
            background: none;
            border: none;
        }

        .close-modal:hover {
            color: #333;
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #333;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .profile-preview {
            text-align: center;
            margin-bottom: 1.2rem;
        }

        .profile-pic {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1rem;
            color: #667eea;
            overflow: hidden;
        }

        .profile-pic img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            flex: 1;
            padding: 0.75rem;
            border: none;
            border-radius: 5px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background-color: #e9ecef;
            color: #333;
        }

        .btn-secondary:hover {
            background-color: #dee2e6;
        }

        /* Navigation */
        .nav-section {
            background: white;
            padding: 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            display: flex;
            overflow-x: auto;
        }

        .nav-btn {
            flex: 1;
            padding: 1.2rem 1.5rem;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 500;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .nav-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
            background-color: #f8f9ff;
        }

        .nav-btn:hover {
            color: #667eea;
        }

        /* Main Content */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Content Sections */
        .content-section {
            display: none;
        }

        .content-section.active {
            display: block;
            animation: fadeIn 0.3s;
        }

        /* Overview Section */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #667eea;
            cursor: pointer;
        }

        .stat-card.students {
            border-left-color: #10b981;
        }

        .stat-card.materials {
            border-left-color: #f59e0b;
        }

        .stat-card h3 {
            color: #666;
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card .number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #333;
        }

        .stat-icon {
            font-size: 2rem;
            color: #667eea;
            margin-top: 1rem;
        }

        .stat-card.students .stat-icon {
            color: #10b981;
        }

        .stat-card.materials .stat-icon {
            color: #f59e0b;
        }

        /* Recent Activity */
        .recent-section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
        }

        .recent-section h3 {
            margin-bottom: 1rem;
            color: #333;
            font-size: 1.1rem;
        }

        .activity-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-info {
            flex: 1;
        }

        .activity-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.25rem;
        }

        .activity-time {
            font-size: 0.85rem;
            color: #999;
        }

        .activity-status {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .activity-status.completed {
            background-color: #d1fae5;
            color: #065f46;
        }

        .activity-status.pending {
            background-color: #fed7aa;
            color: #92400e;
        }

        /* Bookings Section */
        .booking-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            border-left: 4px solid #667eea;
        }

        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .booking-student {
            font-weight: 600;
            color: #333;
            font-size: 1.1rem;
        }

        .booking-time {
            color: #667eea;
            font-weight: 500;
        }

        .booking-details {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }

        .booking-actions {
            display: flex;
            gap: 0.75rem;
        }

        .btn-small {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-accept {
            background-color: #10b981;
            color: white;
        }

        .btn-accept:hover {
            background-color: #059669;
        }

        .btn-decline {
            background-color: #ef4444;
            color: white;
        }

        .btn-decline:hover {
            background-color: #dc2626;
        }

        /* Chats Section */
        .chat-container {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 1.5rem;
            height: 600px;
        }

        .chat-list {
            background: white;
            border-radius: 10px;
            overflow-y: auto;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .chat-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: all 0.3s;
        }

        .chat-item:hover {
            background-color: #f8f9ff;
        }

        .chat-item.active {
            background-color: #f8f9ff;
            border-left: 3px solid #667eea;
        }

        .chat-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.25rem;
        }

        .chat-preview {
            font-size: 0.85rem;
            color: #999;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .chat-box {
            background: white;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .chat-header {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            font-weight: 600;
            color: #333;
        }

        .messages {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .message {
            max-width: 80%;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            font-size: 0.95rem;
            word-wrap: break-word;
        }

        .message.sent {
            align-self: flex-end;
            background-color: #667eea;
            color: white;
            border-radius: 15px 15px 0 15px;
        }

        .message.received {
            align-self: flex-start;
            background-color: #e9ecef;
            color: #333;
            border-radius: 15px 15px 15px 0;
        }

        .chat-input-area {
            padding: 1rem;
            border-top: 1px solid #eee;
            display: flex;
            gap: 0.5rem;
        }

        .chat-input {
            flex: 1;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 20px;
            font-family: inherit;
            font-size: 0.95rem;
        }

        .chat-input:focus {
            outline: none;
            border-color: #667eea;
        }

        .send-btn {
            background-color: #667eea;
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            cursor: pointer;
            font-size: 1.1rem;
            transition: all 0.3s;
        }

        .send-btn:hover {
            background-color: #764ba2;
        }

        /* Schedule Section */
        .calendar-container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .calendar-nav {
            display: flex;
            gap: 1rem;
        }

        .calendar-nav button {
            background-color: #667eea;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .calendar-nav button:hover {
            background-color: #764ba2;
        }

        .calendar {
            width: 100%;
        }

        .calendar-weekdays {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .weekday {
            text-align: center;
            font-weight: 600;
            color: #667eea;
            padding: 0.75rem;
        }

        .calendar-days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0.5rem;
        }

        .calendar-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            position: relative;
        }

        .calendar-day:hover {
            background-color: #f8f9ff;
            border-color: #667eea;
        }

        .calendar-day.other-month {
            color: #ccc;
            background-color: #f5f7fa;
        }

        .calendar-day.today {
            background-color: #667eea;
            color: white;
            font-weight: bold;
        }

        .calendar-day.booked {
            background-color: #d1fae5;
            border-color: #10b981;
            color: #065f46;
        }

        .calendar-day::after {
            content: attr(data-events);
            position: absolute;
            bottom: 2px;
            font-size: 0.7rem;
            color: #10b981;
        }

        /* Materials Upload */
        .upload-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .upload-area {
            border: 2px dashed #667eea;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background-color: #f8f9ff;
        }

        .upload-area:hover {
            border-color: #764ba2;
            background-color: #f0f2ff;
        }

        .upload-area.dragover {
            border-color: #764ba2;
            background-color: #f0f2ff;
        }

        .upload-icon {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 1rem;
        }

        .upload-text {
            color: #333;
            margin-bottom: 0.5rem;
        }

        .upload-subtext {
            color: #999;
            font-size: 0.9rem;
        }

        .file-input {
            display: none;
        }

        .materials-list {
            margin-top: 2rem;
        }

        .material-item {
            background: #f8f9ff;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 0.75rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .material-name {
            font-weight: 500;
            color: #333;
        }

        .material-date {
            font-size: 0.85rem;
            color: #999;
        }

        .material-delete {
            background: none;
            border: none;
            color: #ef4444;
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.3s;
        }

        .material-delete:hover {
            color: #dc2626;
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #999;
        }

        /* Modal open state */
        body.modal-open {
            overflow: hidden;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 1rem;
            }

            .header-right {
                flex-direction: column;
                width: 100%;
                gap: 1rem;
            }

            .chat-container {
                grid-template-columns: 1fr;
                height: auto;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .nav-btn {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <h1><i class="fas fa-chalkboard-user"></i> Lecturer Dashboard</h1>
        </div>
        <div class="header-right">
            <div class="status-container">
                <span class="status-label">Consultation Status:</span>
                <button class="toggle-switch <?php echo $lecturer['consultation_status'] ? 'active' : ''; ?>" id="statusToggle">
                    <div class="toggle-slider">
                        <span class="status-icon"></span>
                    </div>
                </button>
            </div>
            <button class="profile-btn" id="profileBtn">
                <i class="fas fa-user-cog"></i> Profile Settings
            </button>
        </div>
    </div>

    <!-- Profile Modal -->
    <div id="profileModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Profile Settings</h2>
                <button class="close-modal" onclick="closeProfileModal()">&times;</button>
            </div>
            <form id="profileForm" enctype="multipart/form-data">
                <div class="profile-preview">
                    <div class="profile-pic" id="profilePic">
                        <?php 
                        if (!empty($lecturer['profile_photo'])) {
                            echo '<img src="'.$lecturer['profile_photo'].'" alt="Profile">';
                        } else {
                            echo '<i class="fas fa-user"></i>';
                        }
                        ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="profileImage">Profile Picture</label>
                    <input type="file" id="profileImage" name="profile_photo" accept="image/*" onchange="previewImage(this)">
                </div>
                <div class="form-group">
                    <label for="fullName">Full Name</label>
                    <input type="text" id="fullName" name="full_name" value="<?php echo htmlspecialchars($lecturerName); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($lecturerEmail); ?>" required>
                </div>
                <div class="form-group">
                    <label for="specialization">Specialization</label>
                    <input type="text" id="specialization" name="specialization" value="<?php echo htmlspecialchars($lecturer['specialization'] ?? ''); ?>" placeholder="e.g., Mathematics, Physics">
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($lecturer['phone'] ?? ''); ?>" placeholder="Enter your phone number">
                </div>
                <div class="form-group">
                    <label for="office">Office Location</label>
                    <input type="text" id="office" name="office_location" value="<?php echo htmlspecialchars($lecturer['office_location'] ?? ''); ?>" placeholder="Enter your office location">
                </div>
                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" placeholder="Tell something about yourself"><?php echo htmlspecialchars($lecturer['bio'] ?? ''); ?></textarea>
                </div>
                <div class="modal-buttons">
                    <a href="logout.php" class="btn btn-secondary" style="text-decoration: none; text-align: center;">🚪 Log Out</a>
                    <div style="display: flex; gap: 1rem;">
                        <button type="button" class="btn btn-secondary" onclick="closeProfileModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Profile</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Navigation -->
    <div class="nav-section">
        <button class="nav-btn active" data-section="overview">
            <i class="fas fa-chart-pie"></i> Overview
        </button>
        <button class="nav-btn" data-section="bookings">
            <i class="fas fa-calendar-check"></i> Booking Requests
        </button>
        <button class="nav-btn" data-section="chats">
            <i class="fas fa-comments"></i> Messages
        </button>
        <button class="nav-btn" data-section="schedule">
            <i class="fas fa-calendar-alt"></i> Schedule
        </button>
        <button class="nav-btn" data-section="materials">
            <i class="fas fa-file-upload"></i> Upload Materials
        </button>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Overview Section -->
        <div id="overview" class="content-section active">
            <div class="stats-grid">
                <div class="stat-card" onclick="showBookings()">
                    <h3>Weekly Consultations</h3>
                    <div class="number" id="weeklyCount">0</div>
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-card students" onclick="showStudents()">
                    <h3>Students Helped</h3>
                    <div class="number" id="studentsCount">0</div>
                    <div class="stat-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                </div>
                <div class="stat-card materials" onclick="showMaterials()">
                    <h3>Materials Uploaded</h3>
                    <div class="number" id="materialsCount">0</div>
                    <div class="stat-icon">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                </div>
            </div>

            <div class="recent-section">
                <h3><i class="fas fa-history"></i> Recent Bookings</h3>
                <div id="recentBookings">
                    <!-- Recent bookings will be loaded here -->
                </div>
            </div>

            <div class="recent-section">
                <h3><i class="fas fa-comment"></i> Recent Messages</h3>
                <div id="recentMessages">
                    <!-- Recent messages will be loaded here -->
                </div>
            </div>
        </div>

        <!-- Bookings Section -->
        <div id="bookings" class="content-section">
            <h2 style="margin-bottom: 1.5rem; color: #333;">Booking Requests</h2>
            <div id="bookingsList">
                <!-- Booking requests will be loaded here -->
            </div>
            <div id="noBookings" class="empty-state" style="display: none;">
                <i class="fas fa-inbox" style="font-size: 3rem; color: #ddd; margin-bottom: 1rem;"></i>
                <p>No booking requests at the moment</p>
            </div>
        </div>

        <!-- Chats Section -->
        <div id="chats" class="content-section">
            <h2 style="margin-bottom: 1.5rem; color: #333;">Messages</h2>
            <div class="chat-container">
                <div class="chat-list" id="chatList">
                    <!-- Chat list will be loaded here -->
                </div>
                <div class="chat-box">
                    <div class="chat-header" id="chatHeader">Select a student to start chatting</div>
                    <div class="messages" id="messagesContainer"></div>
                    <div class="chat-input-area">
                        <input type="text" class="chat-input" id="messageInput" placeholder="Type your message...">
                        <button class="send-btn" onclick="sendMessage()">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Schedule Section -->
        <div id="schedule" class="content-section">
            <h2 style="margin-bottom: 1.5rem; color: #333;">Consultation Schedule</h2>
            <div class="calendar-container">
                <div class="calendar-header">
                    <h3 id="monthYear"></h3>
                    <div class="calendar-nav">
                        <button onclick="previousMonth()"><i class="fas fa-chevron-left"></i> Previous</button>
                        <button onclick="todayMonth()">Today</button>
                        <button onclick="nextMonth()">Next <i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
                <div class="calendar">
                    <div class="calendar-weekdays">
                        <div class="weekday">Sun</div>
                        <div class="weekday">Mon</div>
                        <div class="weekday">Tue</div>
                        <div class="weekday">Wed</div>
                        <div class="weekday">Thu</div>
                        <div class="weekday">Fri</div>
                        <div class="weekday">Sat</div>
                    </div>
                    <div class="calendar-days" id="calendarDays"></div>
                </div>
            </div>

            <div class="recent-section" style="margin-top: 2rem;">
                <h3><i class="fas fa-list"></i> Upcoming Consultations</h3>
                <div id="upcomingConsultations">
                    <!-- Upcoming consultations will be loaded here -->
                </div>
            </div>
        </div>

        <!-- Materials Section -->
        <div id="materials" class="content-section">
            <h2 style="margin-bottom: 1.5rem; color: #333;">Upload Reading Materials</h2>
            <div class="upload-section">
                <div class="upload-area" id="uploadArea">
                    <div class="upload-icon">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <div class="upload-text">Click to upload or drag and drop</div>
                    <div class="upload-subtext">PDF, DOC, DOCX, PPT up to 10MB</div>
                    <input type="file" id="fileInput" class="file-input" multiple accept=".pdf,.doc,.docx,.ppt,.pptx">
                </div>
                <div class="materials-list">
                    <div id="uploadedMaterials" style="display: none;">
                        <h4 style="margin-bottom: 1rem; color: #333;">Uploaded Materials:</h4>
                        <div id="materialsContainer"></div>
                    </div>
                    <div id="noMaterials" class="empty-state">
                        <i class="fas fa-folder-open" style="font-size: 3rem; color: #ddd; margin-bottom: 1rem;"></i>
                        <p>No materials uploaded yet</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add jQuery for easier DOM manipulation
        const $ = jQuery = (selector) => document.querySelector(selector);
        const $$ = (selector) => document.querySelectorAll(selector);

        const socket = new WebSocket("ws://localhost:8080");
        let currentConversationId = null;
        let currentStudentId = null;

        // State Management
        let appState = {
            isOnline: <?php echo $lecturer['consultation_status'] ? 'true' : 'false'; ?>,
            currentMonth: new Date(),
            materials: [],
            profile: {
                name: '<?php echo $lecturerName; ?>',
                email: '<?php echo $lecturerEmail; ?>',
                specialization: '<?php echo $lecturer['specialization'] ?? ''; ?>',
                phone: '<?php echo $lecturer['phone'] ?? ''; ?>',
                office: '<?php echo $lecturer['office_location'] ?? ''; ?>',
                bio: '<?php echo $lecturer['bio'] ?? ''; ?>',
                image: '<?php echo $lecturer['profile_photo'] ?? ''; ?>'
            }
        };

        // Initialize WebSocket connection
        socket.onopen = function() {
            console.log("WebSocket connected");
            // Authenticate with server
            socket.send(JSON.stringify({
                type: 'auth',
                user_id: <?php echo $user_id; ?>,
                role: 'lecturer'
            }));
            
            loadInitialData();
        };

        socket.onmessage = function(event) {
            const data = JSON.parse(event.data);
            handleWebSocketMessage(data);
        };

        socket.onclose = function() {
            console.log("WebSocket disconnected");
        };

        // Handle incoming WebSocket messages
        function handleWebSocketMessage(data) {
            switch(data.type) {
                case 'chat_message':
                    if (data.conversation_id === currentConversationId) {
                        displayMessage(data.message, 'student');
                    }
                    loadChats();
                    break;
                    
                case 'new_booking':
                    showNotification(`New booking request from ${data.student_name}`);
                    loadBookings();
                    loadOverviewStats();
                    break;
            }
        }

        // Initialize application
        document.addEventListener('DOMContentLoaded', function() {
            checkProfileStatus();
            initializeApp();
            initializeEventListeners();
        });

        function checkProfileStatus() {
            // Check if profile needs completion
            if (!<?php echo $lecturer['profile_completed'] ? 'true' : 'false'; ?>) {
                setTimeout(() => {
                    openProfileModal();
                    alert('Please complete your profile to continue.');
                }, 1000);
            }
        }

        function initializeApp() {
            setupEventListeners();
            renderCalendar();
            updateStatusToggle();
        }

        // Enhanced Event Listeners
        function initializeEventListeners() {
            // Profile form submission
            $('#profileForm').addEventListener('submit', function(e) {
                e.preventDefault();
                saveProfile();
            });

            // File upload handling
            const uploadArea = $('#uploadArea');
            const fileInput = $('#fileInput');

            uploadArea.addEventListener('click', () => fileInput.click());
            
            fileInput.addEventListener('change', (e) => {
                handleFiles(e.target.files);
            });

            // Enhanced chat input handling
            const messageInput = $('#messageInput');
            messageInput.addEventListener('keypress', (e) => {
                if (e.key === "Enter") {
                    sendMessage();
                }
            });

            // Enable send button when conversation is selected
            messageInput.addEventListener('input', function() {
                const sendBtn = $('.send-btn');
                if (this.value.trim() && currentConversationId) {
                    sendBtn.style.opacity = '1';
                    sendBtn.style.cursor = 'pointer';
                } else {
                    sendBtn.style.opacity = '0.6';
                    sendBtn.style.cursor = 'not-allowed';
                }
            });
        }

        // ===== Navigation =====
        function setupEventListeners() {
            // Navigation
            $$('.nav-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const section = this.dataset.section;
                    showSection(section);
                    updateActiveNav(this);
                });
            });

            // Status Toggle
            $('#statusToggle').addEventListener('click', toggleStatus);

            // Profile
            $('#profileBtn').addEventListener('click', openProfileModal);

            // Upload
            const uploadArea = $('#uploadArea');
            const fileInput = $('#fileInput');

            uploadArea.addEventListener('click', () => fileInput.click());
            uploadArea.addEventListener('dragover', (e) => {
                e.preventDefault();
                uploadArea.classList.add('dragover');
            });
            uploadArea.addEventListener('dragleave', () => {
                uploadArea.classList.remove('dragover');
            });
            uploadArea.addEventListener('drop', (e) => {
                e.preventDefault();
                uploadArea.classList.remove('dragover');
                handleFiles(e.dataTransfer.files);
            });

            fileInput.addEventListener('change', (e) => {
                handleFiles(e.target.files);
            });
        }

        function showSection(sectionId) {
            $$('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            $(`#${sectionId}`).classList.add('active');

            // Load section data
            switch(sectionId) {
                case 'overview':
                    loadOverviewStats();
                    break;
                case 'bookings':
                    loadBookings();
                    break;
                case 'chats':
                    loadChats();
                    break;
                case 'schedule':
                    loadSchedule();
                    break;
                case 'materials':
                    loadMaterials();
                    break;
            }
        }

        function updateActiveNav(btn) {
            $$('.nav-btn').forEach(b => {
                b.classList.remove('active');
            });
            btn.classList.add('active');
        }

        // ===== Status Toggle =====
        function toggleStatus() {
            const toggle = $('#statusToggle');
            appState.isOnline = !appState.isOnline;
            toggle.classList.toggle('active');
            
            // Update in database
            fetch('update_consultation_status.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({status: appState.isOnline})
            });

            // Broadcast status change
            socket.send(JSON.stringify({
                type: 'consultation_status',
                lecturer_id: <?php echo $user_id; ?>,
                status: appState.isOnline
            }));

            const statusText = appState.isOnline ? 'Online' : 'Offline';
            showNotification(`Consultation status changed to: ${statusText}`);
        }

        function updateStatusToggle() {
            const toggle = $('#statusToggle');
            if (appState.isOnline) {
                toggle.classList.add('active');
            } else {
                toggle.classList.remove('active');
            }
        }

        // ===== Profile Modal =====
        function openProfileModal() {
            $('#profileModal').style.display = 'block';
            document.body.classList.add('modal-open');
        }

        function closeProfileModal() {
            $('#profileModal').style.display = 'none';
            document.body.classList.remove('modal-open');
        }

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#profilePic').innerHTML = `<img src="${e.target.result}" alt="Profile Preview">`;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function saveProfile() {
            console.log("💾 Saving lecturer profile...");
            
            const formData = new FormData($('#profileForm'));
            
            fetch('save_lecturer_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showNotification('Profile saved successfully!');
                    closeProfileModal();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    alert('Error saving profile: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Profile save error:', error);
                alert('Error saving profile. Please try again.');
            });
        }

        // ===== Overview =====
        function loadOverviewStats() {
            fetch('get_lecturer_stats.php')
                .then(res => res.json())
                .then(stats => {
                    $('#weeklyCount').textContent = stats.weekly_consultations;
                    $('#studentsCount').textContent = stats.students_helped;
                    $('#materialsCount').textContent = stats.materials_uploaded;
                    
                    // Load recent bookings
                    let recentBookingsHtml = '';
                    if (stats.recent_bookings && stats.recent_bookings.length > 0) {
                        stats.recent_bookings.forEach(booking => {
                            recentBookingsHtml += `
                                <div class="activity-item">
                                    <div class="activity-info">
                                        <div class="activity-name">${booking.student_name}</div>
                                        <div class="activity-time">${booking.booking_date} at ${booking.booking_time} - ${booking.subject}</div>
                                    </div>
                                    <div class="activity-status ${booking.status}">${booking.status}</div>
                                </div>
                            `;
                        });
                    } else {
                        recentBookingsHtml = '<div class="empty-state">No recent bookings</div>';
                    }
                    $('#recentBookings').innerHTML = recentBookingsHtml;
                    
                    // Load recent messages
                    let recentMessagesHtml = '';
                    if (stats.recent_messages && stats.recent_messages.length > 0) {
                        stats.recent_messages.forEach(message => {
                            recentMessagesHtml += `
                                <div class="activity-item">
                                    <div class="activity-info">
                                        <div class="activity-name">${message.student_name}</div>
                                        <div class="activity-time">${message.time_ago}</div>
                                        <p style="margin-top: 0.75rem; color: #666;">${message.message}</p>
                                    </div>
                                </div>
                            `;
                        });
                    } else {
                        recentMessagesHtml = '<div class="empty-state">No recent messages</div>';
                    }
                    $('#recentMessages').innerHTML = recentMessagesHtml;
                })
                .catch(error => {
                    console.error('Error loading overview stats:', error);
                });
        }

        function showBookings() {
            $('[data-section="bookings"]').click();
        }

        function showStudents() {
            showNotification('Showing students helped');
        }

        function showMaterials() {
            $('[data-section="materials"]').click();
        }

        // ===== Bookings =====
        function loadBookings() {
            fetch('get_lecturer_bookings.php')
                .then(res => res.json())
                .then(bookings => {
                    const container = $('#bookingsList');
                    const noBookings = $('#noBookings');
                    
                    if (bookings.length === 0) {
                        container.style.display = 'none';
                        noBookings.style.display = 'block';
                        return;
                    }
                    
                    container.style.display = 'block';
                    noBookings.style.display = 'none';
                    
                    let bookingsHtml = '';
                    bookings.forEach(booking => {
                        bookingsHtml += `
                            <div class="booking-card">
                                <div class="booking-header">
                                    <span class="booking-student">${booking.student_name}</span>
                                    <span class="booking-time">${booking.booking_date} - ${booking.booking_time}</span>
                                </div>
                                <div class="booking-details">
                                    <strong>Type:</strong> ${booking.booking_type}<br>
                                    <strong>Duration:</strong> ${booking.duration}<br>
                                    <strong>Subject:</strong> ${booking.subject}<br>
                                    <strong>Message:</strong> ${booking.message || 'No message'}
                                </div>
                                <div class="booking-actions">
                                    <button class="btn-small btn-accept" onclick="acceptBooking(${booking.id})">
                                        <i class="fas fa-check"></i> Accept
                                    </button>
                                    <button class="btn-small btn-decline" onclick="declineBooking(${booking.id})">
                                        <i class="fas fa-times"></i> Decline
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                    container.innerHTML = bookingsHtml;
                });
        }

        function acceptBooking(bookingId) {
            fetch('update_booking_status.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    booking_id: bookingId,
                    status: 'accepted'
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showNotification('Booking accepted!');
                    loadBookings();
                    loadOverviewStats();
                    renderCalendar();
                }
            });
        }

        function declineBooking(bookingId) {
            fetch('update_booking_status.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    booking_id: bookingId,
                    status: 'declined'
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showNotification('Booking declined');
                    loadBookings();
                    loadOverviewStats();
                }
            });
        }

        // ===== Chats =====
        function loadChats() {
            fetch('get_lecturer_chats.php')
                .then(res => res.json())
                .then(chats => {
                    const container = $('#chatList');
                    let chatsHtml = '';
                    
                    if (chats.length === 0) {
                        chatsHtml = '<div class="empty-state">No conversations yet</div>';
                    } else {
                        chats.forEach(chat => {
                            const activeClass = chat.conversation_id === currentConversationId ? 'active' : '';
                            chatsHtml += `
                                <div class="chat-item ${activeClass}" onclick="selectChat(${chat.conversation_id}, ${chat.student_id}, '${chat.student_name.replace(/'/g, "\\'")}')">
                                    <div class="chat-name">${chat.student_name}</div>
                                    <div class="chat-preview">${chat.last_message || 'No messages yet'}</div>
                                </div>
                            `;
                        });
                    }
                    container.innerHTML = chatsHtml;
                });
        }

        function selectChat(conversationId, studentId, studentName) {
            currentConversationId = conversationId;
            currentStudentId = studentId;
            
            $('#chatHeader').textContent = `Chat with ${studentName}`;
            
            // Enable chat input
            $('#messageInput').disabled = false;
            $('.send-btn').style.opacity = '1';
            $('.send-btn').style.cursor = 'pointer';
            
            loadChatMessages(conversationId);
            
            // Update active chat in list
            $$('.chat-item').forEach(item => {
                item.classList.remove('active');
            });
            event.currentTarget.classList.add('active');
        }

        function loadChatMessages(conversationId) {
            fetch(`get_messages.php?conversation_id=${conversationId}`)
                .then(res => res.json())
                .then(messages => {
                    const container = $('#messagesContainer');
                    container.innerHTML = '';
                    
                    if (messages.length === 0) {
                        container.innerHTML = '<div class="empty-state">No messages yet. Start the conversation!</div>';
                        return;
                    }
                    
                    messages.forEach(msg => {
                        displayMessage(msg.message, msg.sender_role);
                    });
                    
                    container.scrollTop = container.scrollHeight;
                });
        }

        function displayMessage(message, senderRole) {
            const container = $('#messagesContainer');
            const messageDiv = document.createElement('div');
            messageDiv.className = senderRole === 'lecturer' ? 'message sent' : 'message received';
            messageDiv.textContent = message;
            container.appendChild(messageDiv);
            container.scrollTop = container.scrollHeight;
        }

        function sendMessage() {
            const input = $('#messageInput');
            const message = input.value.trim();
            
            if (message && currentConversationId) {
                console.log("📤 Lecturer sending message:", message);
                
                // Display message immediately
                displayMessage(message, 'lecturer');
                input.value = '';
                
                // Send via WebSocket
                if (socket.readyState === WebSocket.OPEN) {
                    socket.send(JSON.stringify({
                        type: 'chat_message',
                        conversation_id: currentConversationId,
                        sender_id: <?php echo $user_id; ?>,
                        sender_role: 'lecturer',
                        message: message
                    }));
                } else {
                    // Fallback: Save via AJAX
                    fetch('send_message.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({
                            conversation_id: currentConversationId,
                            message: message
                        })
                    });
                }
            } else {
                if (!currentConversationId) {
                    alert('Please select a conversation first.');
                }
            }
        }

        // ===== Schedule =====
       function loadSchedule() {
    renderCalendar();
    loadUpcomingConsultations();
}

function renderCalendar() {
    const year = appState.currentMonth.getFullYear();
    const month = appState.currentMonth.getMonth();

    $('#monthYear').textContent = 
        appState.currentMonth.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

    // Load booked dates from server
    fetch(`get_lecturer_booked_dates.php?year=${year}&month=${month + 1}`)
        .then(res => res.json())
        .then(bookedDates => {
            console.log("📅 Booked dates received:", bookedDates);
            
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            const startingDayOfWeek = firstDay.getDay(); // 0 = Sunday, 1 = Monday, etc.
            const totalDays = lastDay.getDate();

            const calendarDays = $('#calendarDays');
            calendarDays.innerHTML = '';

            // Previous month's days
            const prevMonthLastDay = new Date(year, month, 0).getDate();
            for (let i = startingDayOfWeek - 1; i >= 0; i--) {
                const day = prevMonthLastDay - i;
                const dayEl = createDayElement(day, true);
                calendarDays.appendChild(dayEl);
            }

            // Current month's days
            for (let day = 1; day <= totalDays; day++) {
                const currentDate = new Date(year, month, day);
                const isToday = isDateToday(currentDate);
                
                // Check if this date is booked
                const dateString = formatDateForComparison(currentDate);
                const isBooked = bookedDates.some(booking => 
                    formatDateForComparison(new Date(booking.booking_date)) === dateString
                );
                
                const dayEl = createDayElement(day, false, isToday, isBooked);
                calendarDays.appendChild(dayEl);
            }

            // Next month's days - fill remaining cells to complete the grid (42 total cells)
            const totalCells = 42; // 6 rows x 7 days
            const daysSoFar = startingDayOfWeek + totalDays;
            const nextMonthDaysNeeded = totalCells - daysSoFar;
            
            for (let day = 1; day <= nextMonthDaysNeeded; day++) {
                const dayEl = createDayElement(day, true);
                calendarDays.appendChild(dayEl);
            }
        })
        .catch(error => {
            console.error("❌ Error loading calendar:", error);
            // Show basic calendar even if API fails
            renderBasicCalendar(year, month);
        });
}

function renderBasicCalendar(year, month) {
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const startingDayOfWeek = firstDay.getDay();
    const totalDays = lastDay.getDate();

    const calendarDays = $('#calendarDays');
    calendarDays.innerHTML = '';

    // Previous month's days
    const prevMonthLastDay = new Date(year, month, 0).getDate();
    for (let i = startingDayOfWeek - 1; i >= 0; i--) {
        const day = prevMonthLastDay - i;
        const dayEl = createDayElement(day, true);
        calendarDays.appendChild(dayEl);
    }

    // Current month's days
    for (let day = 1; day <= totalDays; day++) {
        const currentDate = new Date(year, month, day);
        const isToday = isDateToday(currentDate);
        const dayEl = createDayElement(day, false, isToday, false);
        calendarDays.appendChild(dayEl);
    }

    // Next month's days
    const totalCells = 42;
    const daysSoFar = startingDayOfWeek + totalDays;
    const nextMonthDaysNeeded = totalCells - daysSoFar;
    
    for (let day = 1; day <= nextMonthDaysNeeded; day++) {
        const dayEl = createDayElement(day, true);
        calendarDays.appendChild(dayEl);
    }
}

function formatDateForComparison(date) {
    // Format date as YYYY-MM-DD for consistent comparison
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function createDayElement(day, otherMonth = false, isToday = false, isBooked = false) {
    const dayEl = document.createElement('div');
    dayEl.className = 'calendar-day';
    
    if (otherMonth) {
        dayEl.classList.add('other-month');
        dayEl.style.color = '#ccc';
        dayEl.style.backgroundColor = '#f5f7fa';
    }
    
    if (isToday) {
        dayEl.classList.add('today');
        dayEl.style.backgroundColor = '#667eea';
        dayEl.style.color = 'white';
        dayEl.style.fontWeight = 'bold';
    }
    
    if (isBooked) {
        dayEl.classList.add('booked');
        dayEl.style.backgroundColor = '#d1fae5';
        dayEl.style.borderColor = '#10b981';
        dayEl.style.color = '#065f46';
        dayEl.setAttribute('data-events', '●');
        dayEl.title = 'Booked consultation';
    }

    dayEl.textContent = day;
    
    // Add click handler for booking
    if (!otherMonth) {
        dayEl.style.cursor = 'pointer';
        dayEl.addEventListener('click', function() {
            if (isBooked) {
                showNotification(`You have a booking on ${appState.currentMonth.getMonth() + 1}/${day}/${appState.currentMonth.getFullYear()}`);
            } else {
                showNotification(`Click to book on ${appState.currentMonth.getMonth() + 1}/${day}/${appState.currentMonth.getFullYear()}`);
            }
        });
    }

    return dayEl;
}

function isDateToday(date) {
    const today = new Date();
    return date.getDate() === today.getDate() &&
           date.getMonth() === today.getMonth() &&
           date.getFullYear() === today.getFullYear();
}

function previousMonth() {
    appState.currentMonth.setMonth(appState.currentMonth.getMonth() - 1);
    renderCalendar();
}

function nextMonth() {
    appState.currentMonth.setMonth(appState.currentMonth.getMonth() + 1);
    renderCalendar();
}

function todayMonth() {
    appState.currentMonth = new Date();
    renderCalendar();
}

function loadUpcomingConsultations() {
    fetch('get_upcoming_consultations.php')
        .then(res => res.json())
        .then(consultations => {
            const container = $('#upcomingConsultations');
            let consultationsHtml = '';
            
            if (consultations.length === 0) {
                consultationsHtml = '<div class="empty-state">No upcoming consultations</div>';
            } else {
                consultations.forEach(consultation => {
                    const bookingDate = new Date(consultation.booking_date + ' ' + consultation.booking_time);
                    const formattedDate = bookingDate.toLocaleDateString();
                    const formattedTime = bookingDate.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                    
                    consultationsHtml += `
                        <div class="activity-item">
                            <div class="activity-info">
                                <div class="activity-name">${consultation.student_name}</div>
                                <div class="activity-time">${formattedDate} at ${formattedTime}</div>
                                <p style="margin-top: 0.5rem; color: #666;">${consultation.subject} - ${consultation.duration}</p>
                            </div>
                            <div class="activity-status completed">Confirmed</div>
                        </div>
                    `;
                });
            }
            container.innerHTML = consultationsHtml;
        })
        .catch(error => {
            console.error("❌ Error loading consultations:", error);
            $('#upcomingConsultations').innerHTML = '<div class="empty-state">Error loading consultations</div>';
        });
}
        // ===== Materials =====
        function loadMaterials() {
            fetch('get_lecturer_materials.php')
                .then(res => res.json())
                .then(materials => {
                    const uploadedDiv = $('#uploadedMaterials');
                    const noMaterials = $('#noMaterials');
                    const container = $('#materialsContainer');

                    if (materials.length === 0) {
                        uploadedDiv.style.display = 'none';
                        noMaterials.style.display = 'block';
                        return;
                    }

                    uploadedDiv.style.display = 'block';
                    noMaterials.style.display = 'none';
                    
                    let materialsHtml = '';
                    materials.forEach(material => {
                        materialsHtml += `
                            <div class="material-item">
                                <div>
                                    <div class="material-name">
                                        <i class="fas fa-file"></i> ${material.title}
                                    </div>
                                    <div class="material-date">${material.uploaded_at} • ${material.file_size} KB</div>
                                </div>
                                <button class="material-delete" onclick="deleteMaterial(${material.id})">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        `;
                    });
                    container.innerHTML = materialsHtml;
                });
        }

        function handleFiles(files) {
            Array.from(files).forEach(file => {
                if (file.size > 10 * 1024 * 1024) {
                    alert(`File ${file.name} is too large. Maximum size is 10MB.`);
                    return;
                }

                const formData = new FormData();
                formData.append('file', file);
                formData.append('title', file.name);
                formData.append('description', 'Uploaded material');

                fetch('upload_material.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Material uploaded successfully!');
                        
                        // Notify students via WebSocket
                        if (socket.readyState === WebSocket.OPEN) {
                            socket.send(JSON.stringify({
                                type: 'new_material',
                                material: data.material,
                                lecturer_name: '<?php echo $lecturerName; ?>'
                            }));
                        }
                        
                        loadMaterials();
                        loadOverviewStats();
                    } else {
                        alert('Error uploading file: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Upload error:', error);
                    alert('Error uploading file. Please try again.');
                });
            });
        }

        function deleteMaterial(materialId) {
            if (confirm('Are you sure you want to delete this material?')) {
                fetch('delete_material.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({material_id: materialId})
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Material deleted successfully');
                        loadMaterials();
                        loadOverviewStats();
                    }
                });
            }
        }

        // ===== Utility Functions =====
        function showNotification(message) {
            // Create toast notification
            const toast = document.createElement('div');
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #10b981;
                color: white;
                padding: 12px 20px;
                border-radius: 8px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.2);
                z-index: 1001;
            `;
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }

        function loadInitialData() {
            loadOverviewStats();
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = $('#profileModal');
            if (event.target == modal) {
                closeProfileModal();
            }
        }

        // Close with ESC key
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeProfileModal();
            }
        });

        console.log("🎯 Lecturer dashboard initialized successfully!");
    </script>
</body>
</html>