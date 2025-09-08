# Translation Management Service

A comprehensive web application for managing multilingual content translation projects, built with Laravel and React.

## 🎯 Project Overview

This Translation Management Service enables organizations to efficiently manage translation projects across multiple languages. It provides a modern web interface for creating, organizing, and tracking translation workflows with user authentication and role-based access control.

## ✨ Features Implemented

### Core Features
- **Translation Project Management**: Create, edit, and manage translation projects
- **Multi-Language Support**: Support for multiple locales (English, Spanish, French, German, etc.)
- **User Authentication**: Secure login/registration system with session management
- **Project Dashboard**: Interactive dashboard showing project overview and statistics
- **Language Management**: Add and manage supported languages
- **Responsive Design**: Modern, mobile-friendly interface

### Technical Features
- **Laravel Backend**: RESTful API with Eloquent ORM
- **React Frontend**: Modern SPA with Inertia.js
- **Database Migrations**: Structured database schema with relationships
- **Authentication Middleware**: Protected routes and user authorization
- **Form Validation**: Client and server-side validation
- **Search & Filtering**: Real-time project and language filtering

## 🛠 Technology Stack

- **Backend**: Laravel 11, PHP 8.2+
- **Frontend**: React 18, TypeScript, Inertia.js
- **Styling**: Tailwind CSS, Radix UI Components
- **Database**: MySQL/SQLite
- **Build Tools**: Vite, NPM
- **Authentication**: Laravel Sanctum

## 📋 Prerequisites

- PHP 8.2 or higher
- Composer
- Node.js 18+ and NPM
- MySQL or SQLite database
- Web server (Apache/Nginx) or use Laravel's built-in server

## 🚀 Installation & Setup

### 1. Clone the Repository
```bash
git clone <repository-url>
cd my-project
```

### 2. Install PHP Dependencies
```bash
composer install
```

### 3. Install Node.js Dependencies
```bash
npm install
```

### 4. Environment Configuration
```bash
cp .env.example .env
php artisan key:generate
```

Update your `.env` file with database credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=translation_service
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 5. Database Setup
```bash
# Run migrations
php artisan migrate

# Seed with sample data
php artisan db:seed --class=LanguageSeeder
php artisan db:seed --class=TranslationProjectSeeder
```

### 6. Build Frontend Assets
```bash
npm run build
```

## 🏃‍♂️ Running the Application

### Development Mode

1. **Start the Laravel server**:
```bash
php artisan serve
```
The application will be available at `http://127.0.0.1:8000`

2. **Start the Vite development server** (in a new terminal):
```bash
npm run dev
```
This enables hot module replacement for frontend development.

### Production Mode

1. **Build assets for production**:
```bash
npm run build
```

2. **Configure your web server** to point to the `public` directory

## 👤 Default User Account

A test user account is created during seeding:
- **Email**: `test@example.com`
- **Password**: `password`

## 📱 Usage Guide

### Getting Started
1. Navigate to `http://127.0.0.1:8000`
2. Register a new account or login with the test credentials
3. Access the translation projects dashboard

### Managing Translation Projects
1. **Create Project**: Click "New Project" to create a translation project
2. **Set Languages**: Choose source language and target languages
3. **Project Details**: Add project name, description, and status
4. **View Projects**: Browse all your translation projects on the dashboard

### Language Management
1. Navigate to `/languages` to manage supported languages
2. Filter languages by status (active/inactive)
3. Search languages by name or code

## 📁 Project Structure

```
my-project/
├── app/
│   ├── Http/Controllers/     # Laravel controllers
│   ├── Models/              # Eloquent models
│   └── ...
├── database/
│   ├── migrations/          # Database migrations
│   └── seeders/            # Database seeders
├── resources/
│   ├── js/                 # React components and pages
│   │   ├── pages/          # Inertia.js pages
│   │   ├── components/     # Reusable React components
│   │   └── layouts/        # Page layouts
│   └── css/               # Stylesheets
├── routes/
│   ├── web.php            # Web routes
│   └── api.php            # API routes
└── public/                # Public assets
```

## 🔧 Available Commands

### Laravel Commands
```bash
# Run migrations
php artisan migrate

# Seed database
php artisan db:seed

# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# Run tests
php artisan test
```

### NPM Commands
```bash
# Development server
npm run dev

# Build for production
npm run build

# Run linting
npm run lint
```

## 🚧 Roadmap & Future Features

### Planned Features
- **Translation Key Management**: Individual key-value pair management within projects
- **RESTful API**: Complete API endpoints for external integrations
- **Context Tagging**: Tag translations by context (mobile, desktop, web)
- **Bulk Operations**: Import/export translations in various formats
- **Advanced Search**: Search by content, tags, and metadata
- **Performance Optimization**: Caching and database optimization for large datasets
- **API Documentation**: OpenAPI/Swagger documentation
- **Role Management**: Advanced user roles and permissions

## 🧪 Testing

```bash
# Run PHP tests
php artisan test

# Run with coverage
php artisan test --coverage
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📄 License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## 🆘 Troubleshooting

### Common Issues

**Database Connection Error**
- Verify database credentials in `.env`
- Ensure database server is running
- Check if database exists

**Frontend Assets Not Loading**
- Run `npm run build` to compile assets
- Ensure Vite dev server is running for development
- Clear browser cache

**Permission Errors**
- Ensure `storage` and `bootstrap/cache` directories are writable
- Run `php artisan storage:link` if needed

**Seeder Errors**
- Run migrations before seeders: `php artisan migrate`
- Check if required tables exist

## 📞 Support

For support and questions, please create an issue in the repository or contact the development team.

---

**Built with ❤️ using Laravel and React**