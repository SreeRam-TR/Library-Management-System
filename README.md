# Library Management System

A complete web-based Library Management System built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

### User Features
- 📝 User Registration and Login
- 👤 Profile Management with Photo Upload
- 📚 Browse and Search Books
- 🔍 Advanced Filtering (by category, author, publisher)
- 📖 Read Books Online (PDF Viewer)
- 📋 Borrow Books
- 📊 View Borrowing History
- ⏰ Track Due Dates
- 💰 View Fines for Overdue Books

### Admin Features
- 📊 Comprehensive Dashboard with Statistics
- 📚 Complete Book Management (Add, Edit, Delete)
- 📤 Upload Book Covers and PDF Files
- 👥 User Management
- 📋 Borrow Records Management
- ✅ Mark Books as Returned
- 💵 Calculate Fines Automatically
- ⚠️ Track Overdue Books

## Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Architecture**: MVC-inspired structure

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (optional)

### Setup Instructions

1. **Clone or Download the Project**
   ```bash
   git clone <repository-url>
   cd LMS
   ```

2. **Create Database**
   - Open phpMyAdmin or MySQL command line
   - Run the SQL script from `database/schema.sql`
   ```bash
   mysql -u root -p < database/schema.sql
   ```

3. **Configure Environment**
   - Copy `.env.example` to `.env`
   ```bash
   cp .env.example .env
   ```
   - Edit `.env` and add your MySQL credentials:
   ```
   DB_HOST=localhost
   DB_PORT=3306
   DB_NAME=library_management
   DB_USER=your_mysql_username
   DB_PASSWORD=your_mysql_password
   ```

4. **Set Permissions**
   ```bash
   chmod 755 uploads/
   chmod 755 uploads/profile_photos/
   chmod 755 uploads/books/covers/
   chmod 755 uploads/books/pdfs/
   ```

5. **Configure Web Server**
   
   **For Apache:**
   - Ensure `mod_rewrite` is enabled
   - Point document root to the project directory
   
   **For PHP Built-in Server (Development):**
   ```bash
   php -S localhost:8000
   ```

6. **Access the Application**
   - Open browser and navigate to: `http://localhost:8000` (or your configured URL)

## Default Credentials

### Admin Account
- **Email**: admin@library.com
- **Password**: admin123

### Sample Books
The database comes pre-loaded with 10 sample books across various categories.

## Project Structure

```
LMS/
├── admin/              # Admin panel pages
├── assets/             # CSS, JS, and images
│   ├── css/
│   ├── js/
│   └── images/
├── config/             # Configuration files
│   ├── database.php
│   ├── env.php
│   └── session.php
├── database/           # Database schema
│   └── schema.sql
├── includes/           # Reusable components
│   ├── helpers.php
│   ├── user_header.php
│   ├── user_footer.php
│   ├── admin_header.php
│   └── admin_footer.php
├── uploads/            # User uploads
│   ├── profile_photos/
│   └── books/
│       ├── covers/
│       └── pdfs/
├── user/               # User panel pages
├── index.php           # Landing page
├── login.php           # Login page
├── signup.php          # Registration page
├── logout.php          # Logout handler
├── .env.example        # Environment template
└── README.md           # This file
```

## Database Schema

### Tables
1. **users** - User accounts (both users and admins)
   - `profile_photo` (MEDIUMBLOB) - Binary image data
   - `profile_photo_type` (VARCHAR) - MIME type (e.g., image/jpeg)

2. **books** - Book catalog
   - `cover_image` (MEDIUMBLOB) - Binary image data
   - `cover_image_type` (VARCHAR) - MIME type
   - `pdf_file` (MEDIUMBLOB) - Binary PDF data
   - `pdf_file_type` (VARCHAR) - MIME type

3. **borrow_records** - Borrowing history and active borrows

### Views
1. **active_borrows** - Current active borrows with details
2. **book_statistics** - Book availability statistics

### Image Serving
- Images and PDFs are served via `get-image.php` script
- URLs format: `/get-image.php?type=profile&id=1`
- Supports caching headers for performance
- Automatic default image generation for missing images

## Features in Detail

### Book Borrowing System
- 14-day borrowing period
- Automatic overdue detection
- Fine calculation ($5 per day overdue)
- Availability tracking

### Search and Filter
- Full-text search across title, author, and publisher
- Category-based filtering
- Author-based filtering
- Real-time results

### File Management
- Profile photo uploads (max 2MB) - **Stored as BLOB in MySQL**
- Book cover uploads (max 2MB) - **Stored as BLOB in MySQL**
- PDF book uploads (max 10MB) - **Stored as MEDIUMBLOB in MySQL**
- Images and PDFs stored directly in database (no file system storage)
- Automatic MIME type detection and storage

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention using PDO prepared statements
- XSS protection through input sanitization
- Session management with timeout
- Role-based access control (User/Admin)

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)

## License

This project is open-source and available for educational purposes.

## Support

For issues or questions, please create an issue in the repository.

