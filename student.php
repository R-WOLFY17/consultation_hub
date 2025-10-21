<?php
session_start();
require_once 'db_connect.php';

// Redirect if user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

// Get user data from session and database
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$studentName = $user['full_name'];
$studentEmail = $user['email'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Consultation Hub</title>
    <link rel="stylesheet" href="student.css">
</head>
<body>
    <div class="dashboard-container" id="dashboardContainer">

        <!-- Header Section -->
        <div class="header">
            <div class="header-left">
                <h1>Find Your Lecturer</h1>
                <p>Connect with available faculty Lecturers for consultations and guidance</p>
            </div>
            
            <div class="student-profile" onclick="openStudentProfile()">
                <div class="profile-avatar" id="studentAvatar">
                    <?php 
                    if (!empty($user['profile_photo'])) {
                        echo '<img src="'.$user['profile_photo'].'" alt="Profile">';
                    } else {
                        echo strtoupper(substr($studentName, 0, 2)); 
                    }
                    ?>
                </div>
                <div class="profile-info">
                    <h3 id="studentName"><?php echo htmlspecialchars($studentName); ?></h3>
                    <p id="studentProgram">Student</p>
                    <p id="studentEmail" style="color:white; font-size:0.85rem; margin-top:4px;">
                        <?php echo htmlspecialchars($studentEmail); ?>
                    </p>
                </div>
            </div> 
        </div>

        <!-- Search and Filter Section -->
        <div class="search-filter-section">
            <div class="search-bar-container">
                <div class="search-bar">
                    <div class="search-icon">🔍</div>
                    <input type="text" class="search-input" id="searchInput" 
                        placeholder="Search lecturers by name, subject, or department..." onkeyup="searchLecturers()">
                </div>
                <button class="refresh-btn" onclick="refreshData()">
                    <span>🔄</span> Refresh
                </button>
            </div>
        </div>

        <!-- Tabs Section -->
        <div class="main-tabs" id="mainTabs">
            <nav class="tabs-nav">
                <button class="tab-btn active" data-tab="lecturers">Lecturers</button>
                <button class="tab-btn" data-tab="chats">Chats</button>
                <button class="tab-btn" data-tab="notifications">Notifications <span class="badge" id="badge-notifications"></span></button>
                <button class="tab-btn" data-tab="library">Library </button>
            </nav>

            <div class="tabs-content">
                <!-- Lecturers Tab -->
                <section id="tab-lecturers" class="tab-content" style="display:block;">
                    <div class="lecturers-grid" id="lecturersGrid">
                        <!-- Lecturers will be loaded here -->
                    </div>
                </section>

                <!-- Chats Tab -->
                <section id="tab-chats" class="tab-content" style="display:none;">
                    <div class="chat-wrapper">
                        <div class="chat-list" id="chatList">
                            <!-- Chat list will be loaded here -->
                        </div>
                        <div class="chat-panel" id="chatPanel">
                            <div class="chat-header" id="chatHeader">
                                <div id="chatLecturerInfo">Select a lecturer to start chatting</div>
                                <div>
                                    <button id="bookBtn" class="header-book-btn" style="display:none;" onclick="openBookingModal()"></button>
                                </div>
                            </div>
                            <div class="messages" id="messagesContainer"></div>
                            <div class="chat-input-area">
                                <input type="text" id="messageInput" placeholder="Type your message..." />
                                <button id="sendMessageBtn" onclick="sendMessage()">Send</button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Notifications Tab -->
                <section id="tab-notifications" class="tab-content" style="display:none;">
                    <div class="notifications-list" id="notificationsList"></div>
                </section>

                <!-- Library Tab -->
                <section id="tab-library" class="tab-content" style="display:none;">
                    <div class="library-grid" id="libraryGrid"></div>
                </section>
            </div>
        </div>

        <!-- Profile Modal -->
        <div class="profile-modal" id="profileModal">
            <div class="modal-content scrollable">
                <div class="modal-header">
                    <h2>Student Profile</h2>
                    <button class="close-modal" onclick="closeStudentProfile()">✕</button>
                </div>

                <form id="profileForm" class="profile-form" enctype="multipart/form-data">
                    <div class="profile-top">
                        <div class="profile-avatar-large">
                            <div class="profile-avatar" id="profileAvatarPreview">
                                <?php 
                                if (!empty($user['profile_photo'])) {
                                    echo '<img src="'.$user['profile_photo'].'" alt="Profile">';
                                } else {
                                    echo strtoupper(substr($studentName, 0, 2)); 
                                }
                                ?>
                            </div>
                        </div>
                        <div class="photo-upload">
                            <label class="file-label">Change photo</label>
                            <input type="file" id="profilePhotoInput" name="profile_photo" accept="image/*" onchange="previewProfilePhoto(this)" />
                        </div>
                    </div>

                    <div class="profile-fields">
                        <label>Full name</label>
                        <input id="profileFullName" name="full_name" value="<?php echo htmlspecialchars($studentName); ?>" required />

                        <label>Registration No</label>
                        <input id="profileRegNo" name="registration_no" value="<?php echo htmlspecialchars($user['registration_no'] ?? ''); ?>" />

                        <label>Program</label>
                        <input id="profileProgram" name="program" value="<?php echo htmlspecialchars($user['program'] ?? ''); ?>" />

                        <label>Year</label>
                        <input id="profileYear" name="year" value="<?php echo htmlspecialchars($user['year'] ?? ''); ?>" />

                        <label>Email</label>
                        <input id="profileEmail" type="email" name="email" value="<?php echo htmlspecialchars($studentEmail); ?>" required />

                        <label>Phone</label>
                        <input id="profilePhone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" />
                    </div>

                    <div class="profile-actions">
                        <a href="logout.php" class="logout-btn">🚪 Log Out</a>
                        <div>
                            <button type="button" id="cancelProfileBtn" onclick="closeStudentProfile()">Cancel</button>
                            <button type="submit" id="saveProfileBtn">Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Booking Modal -->
        <div class="booking-modal" id="bookingModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2>Book Consultation</h2>
                    <button class="close-modal" onclick="closeBookingModal()">✕</button>
                </div>
                <form id="bookingForm">
                    <input type="hidden" id="bookingLecturerId">
                    <div class="form-group">
                        <label>Booking Type</label>
                        <select id="bookingType" required>
                            <option value="">Select type</option>
                            <option value="individual">Individual</option>
                            <option value="group">Group</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Duration</label>
                        <select id="bookingDuration" required>
                            <option value="">Select duration</option>
                            <option value="30min">30 minutes</option>
                            <option value="1hour">1 hour</option>
                            <option value="1.5hour">1.5 hours</option>
                            <option value="2hour">2 hours</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" id="bookingDate" required>
                    </div>
                    <div class="form-group">
                        <label>Time</label>
                        <input type="time" id="bookingTime" required>
                    </div>
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" id="bookingSubject" required>
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <textarea id="bookingMessage" rows="3"></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="button" onclick="closeBookingModal()">Cancel</button>
                        <button type="submit">Book Now</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <script>
const socket = new WebSocket("ws://localhost:8080");
let currentConversationId = null;
let currentLecturerId = null;

// Initialize WebSocket connection
socket.onopen = function() {
    console.log("WebSocket connected");
    // Authenticate with server
    socket.send(JSON.stringify({
        type: 'auth',
        user_id: <?php echo $user_id; ?>,
        role: 'student'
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
                displayMessage(data.message, data.sender_role);
            }
            updateChatBadge();
            break;
            
        case 'consultation_status':
            updateLecturerStatus(data.lecturer_id, data.status);
            break;
            
        case 'new_material':
            showNotification(`New material uploaded by ${data.lecturer_name}: ${data.material.title}`);
            loadLibraryMaterials();
            break;
    }
}

// Initialize application
document.addEventListener("DOMContentLoaded", () => {
    checkProfileStatus();
    setupEventListeners();
});

function checkProfileStatus() {
    fetch("check_profile_status.php")
        .then(res => res.json())
        .then(data => {
            if (data.status === "completed") {
                enableDashboard();
            } else {
                openStudentProfile();
            }
        })
        .catch(err => console.error("Error checking profile status:", err));
}

function enableDashboard() {
    const dashboard = document.getElementById("dashboardContainer");
    if (dashboard) {
        dashboard.style.pointerEvents = "auto";
        dashboard.style.opacity = "1";
    }
}

function setupEventListeners() {
    // Tab handling
    const tabButtons = document.querySelectorAll(".tab-btn");
    const tabContents = document.querySelectorAll(".tab-content");

    tabButtons.forEach(btn => {
        btn.addEventListener("click", () => {
            const target = btn.getAttribute("data-tab");

            // Switch active tab button
            tabButtons.forEach(b => b.classList.remove("active"));
            btn.classList.add("active");

            // Display relevant tab content
            tabContents.forEach(content => {
                content.style.display = content.id === `tab-${target}` ? "block" : "none";
            });

            // Load tab data
            switch(target) {
                case 'lecturers':
                    loadLecturers();
                    break;
                case 'chats':
                    loadChats();
                    break;
                case 'notifications':
                    loadNotifications();
                    break;
                case 'library':
                    loadLibraryMaterials();
                    break;
            }
        });
    });

    // Profile form submission
    const profileForm = document.getElementById("profileForm");
    if (profileForm) {
        profileForm.addEventListener("submit", saveProfile);
    }

    // Booking form submission
    const bookingForm = document.getElementById("bookingForm");
    if (bookingForm) {
        bookingForm.addEventListener("submit", submitBooking);
    }

    // Message input enter key
    const messageInput = document.getElementById("messageInput");
    if (messageInput) {
        messageInput.addEventListener("keypress", (e) => {
            if (e.key === "Enter") {
                sendMessage();
            }
        });
    }
}

// Load initial data
function loadInitialData() {
    loadLecturers();
    loadNotifications();
    loadLibraryMaterials();
}

// Load lecturers list
function loadLecturers() {
    fetch('get_lecturers.php')
        .then(res => res.json())
        .then(lecturers => {
            const grid = document.getElementById('lecturersGrid');
            grid.innerHTML = '';
            
            lecturers.forEach(lecturer => {
                const statusClass = lecturer.consultation_status ? 'status-online' : 'status-offline';
                const lecturerCard = `
                    <div class="lecturer-card" onclick="startChat(${lecturer.id})">
                        <div class="lecturer-avatar">
                            ${lecturer.profile_photo ? 
                                `<img src="${lecturer.profile_photo}" alt="${lecturer.full_name}">` :
                                lecturer.full_name.substring(0, 2).toUpperCase()
                            }
                            <span class="status-dot ${statusClass}"></span>
                        </div>
                        <div class="lecturer-info">
                            <h3>${lecturer.full_name}</h3>
                            <p>${lecturer.specialization || 'Lecturer'}</p>
                            <p class="lecturer-email">${lecturer.email}</p>
                        </div>
                        <div class="lecturer-actions">
                            <button class="chat-btn" onclick="event.stopPropagation(); startChat(${lecturer.id})">💬 Chat</button>
                            <button class="book-btn" onclick="event.stopPropagation(); openBookingForm(${lecturer.id})">📅 Book</button>
                        </div>
                    </div>
                `;
                grid.innerHTML += lecturerCard;
            });
        });
}

// Start chat with lecturer
function startChat(lecturerId) {
    currentLecturerId = lecturerId;
    
    fetch('start_chat.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({lecturer_id: lecturerId})
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            currentConversationId = data.conversation_id;
            loadChatMessages(data.conversation_id);
            document.getElementById('bookBtn').style.display = 'block';
            document.getElementById('chatLecturerInfo').textContent = `Chat with ${data.lecturer_name}`;
            
            // Switch to chats tab
            document.querySelector('[data-tab="chats"]').click();
        }
    });
}

// Load chat messages
function loadChatMessages(conversationId) {
    fetch(`get_messages.php?conversation_id=${conversationId}`)
        .then(res => res.json())
        .then(messages => {
            const container = document.getElementById('messagesContainer');
            container.innerHTML = '';
            
            messages.forEach(msg => {
                displayMessage(msg.message, msg.sender_role);
            });
            
            container.scrollTop = container.scrollHeight;
        });
}

// Display message in chat
function displayMessage(message, senderRole) {
    const container = document.getElementById('messagesContainer');
    const messageDiv = document.createElement('div');
    messageDiv.className = senderRole === 'student' ? 'message from-me' : 'message from-them';
    messageDiv.textContent = message;
    container.appendChild(messageDiv);
    container.scrollTop = container.scrollHeight;
}

// Send message
function sendMessage() {
    const input = document.getElementById('messageInput');
    const message = input.value.trim();
    
    if (message && currentConversationId) {
        // Display message immediately
        displayMessage(message, 'student');
        input.value = '';
        
        // Send via WebSocket
        socket.send(JSON.stringify({
            type: 'chat_message',
            conversation_id: currentConversationId,
            sender_id: <?php echo $user_id; ?>,
            sender_role: 'student',
            message: message
        }));
    }
}

// Load notifications
function loadNotifications() {
    fetch('get_notifications.php')
        .then(res => res.json())
        .then(notifications => {
            const list = document.getElementById('notificationsList');
            const badge = document.getElementById('badge-notifications');
            
            badge.textContent = notifications.length;
            list.innerHTML = '';
            
            notifications.forEach(notif => {
                const notifItem = `
                    <div class="notification-item ${notif.is_read ? '' : 'unread'}">
                        <h4>${notif.title}</h4>
                        <p>${notif.message}</p>
                        <span class="notif-time">${notif.created_at}</span>
                    </div>
                `;
                list.innerHTML += notifItem;
            });
        });
}

// Load library materials
function loadLibraryMaterials() {
    fetch('get_library_materials.php')
        .then(res => res.json())
        .then(materials => {
            const grid = document.getElementById('libraryGrid');
            const badge = document.getElementById('badge-library');
            
            badge.textContent = materials.length;
            grid.innerHTML = '';
            
            materials.forEach(material => {
                const materialCard = `
                    <div class="library-item">
                        <div class="material-thumbnail">
                            ${getFileIcon(material.file_type)}
                        </div>
                        <div class="material-info">
                            <h4>${material.title}</h4>
                            <p>${material.description}</p>
                            <p class="material-meta">Uploaded by ${material.lecturer_name} • ${material.uploaded_at}</p>
                            <a href="${material.file_path}" download class="download-btn">📥 Download</a>
                        </div>
                    </div>
                `;
                grid.innerHTML += materialCard;
            });
        });
}

function getFileIcon(fileType) {
    const icons = {
        'pdf': '📕',
        'doc': '📘',
        'docx': '📘',
        'ppt': '📙',
        'pptx': '📙'
    };
    return icons[fileType] || '📄';
}

// Profile management
function openStudentProfile() {
    document.getElementById('profileModal').classList.add('active');
    document.body.classList.add('modal-open');
}

function closeStudentProfile() {
    document.getElementById('profileModal').classList.remove('active');
    document.body.classList.remove('modal-open');
}

function previewProfilePhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profileAvatarPreview').innerHTML = 
                `<img src="${e.target.result}" alt="Profile Preview">`;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function saveProfile(e) {
    e.preventDefault();
    
    const formData = new FormData(document.getElementById('profileForm'));
    
    fetch('save_profile.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            closeStudentProfile();
            enableDashboard();
            location.reload();
        } else {
            alert('Error saving profile: ' + data.message);
        }
    });
}

// Booking management
function openBookingForm(lecturerId) {
    document.getElementById('bookingLecturerId').value = lecturerId;
    document.getElementById('bookingModal').style.display = 'flex';
    document.body.classList.add('modal-open');
}

function closeBookingModal() {
    document.getElementById('bookingModal').style.display = 'none';
    document.body.classList.remove('modal-open');
}

function submitBooking(e) {
    e.preventDefault();
    
    const bookingData = {
        lecturer_id: document.getElementById('bookingLecturerId').value,
        booking_type: document.getElementById('bookingType').value,
        duration: document.getElementById('bookingDuration').value,
        booking_date: document.getElementById('bookingDate').value,
        booking_time: document.getElementById('bookingTime').value,
        subject: document.getElementById('bookingSubject').value,
        message: document.getElementById('bookingMessage').value
    };
    
    fetch('submit_booking.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(bookingData)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Booking submitted successfully!');
            closeBookingModal();
            showNotification('Booking request sent successfully');
        } else {
            alert('Error submitting booking: ' + data.message);
        }
    });
}

// Utility functions
function showNotification(message) {
    // Create toast notification
    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

function searchLecturers() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const lecturerCards = document.querySelectorAll('.lecturer-card');
    
    lecturerCards.forEach(card => {
        const name = card.querySelector('h3').textContent.toLowerCase();
        const specialization = card.querySelector('p').textContent.toLowerCase();
        const email = card.querySelector('.lecturer-email').textContent.toLowerCase();
        
        if (name.includes(searchTerm) || specialization.includes(searchTerm) || email.includes(searchTerm)) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

function refreshData() {
    loadLecturers();
    loadNotifications();
    loadLibraryMaterials();
    showNotification('Data refreshed successfully!');
}

// Close modals when clicking outside
window.addEventListener('click', (e) => {
    const profileModal = document.getElementById('profileModal');
    const bookingModal = document.getElementById('bookingModal');
    
    if (e.target === profileModal) closeStudentProfile();
    if (e.target === bookingModal) closeBookingModal();
});

// Close with ESC key
window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeStudentProfile();
        closeBookingModal();
    }
});
</script>
</body>
</html>