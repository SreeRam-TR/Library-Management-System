<?php
require_once __DIR__ . '/config/session.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isAdmin() ? '/admin/dashboard.php' : '/user/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/landing.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-container">
                <a href="/" class="navbar-brand">
                    <span>📚</span>
                    <span>Library Management System</span>
                </a>
                <ul class="navbar-nav">
                    <li><a href="#about" class="nav-link">About</a></li>
                    <li><a href="#features" class="nav-link">Features</a></li>
                    <li><a href="#contact" class="nav-link">Contact</a></li>
                    <li><a href="/login.php" class="btn btn-outline btn-sm">Login</a></li>
                    <li><a href="/signup.php" class="btn btn-primary btn-sm">Sign Up</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Welcome to Our Digital Library</h1>
                <p class="hero-subtitle">Discover, borrow, and read thousands of books from anywhere, anytime</p>
                <div class="hero-buttons">
                    <a href="/signup.php" class="btn btn-primary btn-lg">Get Started</a>
                    <a href="#about" class="btn btn-outline btn-lg">Learn More</a>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="section">
        <div class="container">
            <div class="section-header">
                <h2>About Our Library</h2>
                <p>Your gateway to knowledge and learning</p>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <p>The Library Management System is a comprehensive digital platform designed to streamline library operations and enhance the reading experience. Our system provides an intuitive interface for both library administrators and users, making book management and borrowing seamless and efficient.</p>
                            <p>Whether you're a student, researcher, or book enthusiast, our platform offers easy access to a vast collection of books across various genres and subjects. Browse our catalog, read PDFs online, and manage your borrowed books all in one place.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="section bg-light">
        <div class="container">
            <div class="section-header">
                <h2>Key Features</h2>
                <p>Everything you need for a modern library experience</p>
            </div>
            <div class="row">
                <div class="col-4">
                    <div class="feature-card">
                        <div class="feature-icon">📖</div>
                        <h3>Extensive Catalog</h3>
                        <p>Browse through thousands of books across multiple categories and genres</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="feature-card">
                        <div class="feature-icon">🔍</div>
                        <h3>Smart Search</h3>
                        <p>Find books quickly with our advanced search and filter options</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="feature-card">
                        <div class="feature-icon">📱</div>
                        <h3>Read Online</h3>
                        <p>Access PDF versions of books directly from your browser</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="feature-card">
                        <div class="feature-icon">👤</div>
                        <h3>User Profiles</h3>
                        <p>Manage your account, track borrowed books, and view history</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="feature-card">
                        <div class="feature-icon">⏰</div>
                        <h3>Due Date Tracking</h3>
                        <p>Never miss a return date with our automated reminder system</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="feature-card">
                        <div class="feature-icon">🛡️</div>
                        <h3>Secure & Reliable</h3>
                        <p>Your data is protected with industry-standard security measures</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="section">
        <div class="container">
            <div class="section-header">
                <h2>Contact Us</h2>
                <p>Get in touch with our library team</p>
            </div>
            <div class="row">
                <div class="col-4">
                    <div class="contact-card">
                        <h4>📧 Email</h4>
                        <p>sreeramtrsd@example.com</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="contact-card">
                        <h4>📞 Phone</h4>
                        <p>+1 (555) 123-4567</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="contact-card">
                        <h4>📍 Address</h4>
                        <p>CEG - Anna University</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2026 Library Management System. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>

