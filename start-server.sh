#!/bin/bash
# Start PHP development server with custom configuration

echo "🚀 Starting Library Management System..."
echo "📁 Custom PHP configuration loaded (15MB upload limit)"
echo "🌐 Server running at: http://localhost:8000"
echo ""
echo "Press Ctrl+C to stop the server"
echo ""

php -c php-custom.ini -S localhost:8000

