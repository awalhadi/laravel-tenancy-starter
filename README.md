# 🍕 QuickBites - Multi-Tenant Restaurant Management System

A modern, scalable Laravel-based multi-tenant restaurant management system with comprehensive API endpoints, role-based access control, and advanced tenant management capabilities.

## 📋 Table of Contents

- [📋 Prerequisites](#-prerequisites)
- [🔧 Installation](#-installation)
- [⚙️ Configuration](#️-configuration)
- [🤝 Contributing](#-contributing)

---


## 📋 Prerequisites

### System Requirements

- **PHP**: `>= 8.2` (Recommended: 8.3+)
- **PostgreSQL**: `>= 13.0` (Recommended: 15.x)
- **Composer**: `>= 2.0`


---

## 🔧 Installation

### 1. Environment Setup

```bash
# Clone the repository
git clone git@gitlab.com:itclanbd-developers/zahid-hassan-shaikat/quickbites.git
cd quickbites

# Copy environment file
cp .env.example .env
```

##### 2. Database Setup and environment setup

##### 3. Application Setup

```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install

# Generate application key
php artisan key:generate

# Configure database in .env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=quickbites_db
DB_USERNAME=quickbites_user
DB_PASSWORD=your_password

# Run migrations
php artisan migrate

# Seed the database
php artisan db:seed

# Setup Passport OAuth
php artisan passport:keys
php artisan passport:client --personal

# Create storage link
php artisan storage:link

# Clear and optimize
php artisan optimize:clear
php artisan optimize
```

### 4. Development Server

```bash
# Start all development services
composer run dev

# Or run individually:
# Laravel server
php artisan serve

# Queue worker
php artisan queue:work

# Vite dev server
npm run dev
```

---

## ⚙️ Configuration

### Environment Variables

Create a `.env` file with the following configuration:

```env
# Application
APP_NAME="QuickBites"
APP_ENV=local
APP_KEY=base64:your-generated-key
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database (PostgreSQL)
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=quickbites_db
DB_USERNAME=quickbites_user
DB_PASSWORD=your_password

# Redis (Optional)
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Mail
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@quickbites.com"
MAIL_FROM_NAME="${APP_NAME}"

# Queue
QUEUE_CONNECTION=database

```

---



### Key Features

- **Multi-Tenancy**: Isolated tenant databases using `stancl/tenancy`
- **API-First**: RESTful API with Laravel Passport OAuth
- **Role-Based Access**: Spatie Laravel Permission integration
- **Activity Logging**: Comprehensive audit trails
- **File Management**: Secure file upload and storage
- **Email System**: Template-based email notifications

---

## 🔐 Authentication & Authorization

### OAuth 2.0 with Laravel Passport

```bash
# Generate OAuth keys
php artisan passport:keys

# Create personal access client
php artisan passport:client --personal
```

### Access tenant DB

- ##### Access tenant DB from central
```php
tenancy()->initialize($user->tenant);

tenancy()->end();
```

- ##### Access central database  from tenant DB
```php

$data = tenancy()->central(function(){
            return $this->apiKeyService->getPaginateData();
        });
```


## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

---

## 👨‍💻 Developer

- **Md Zahid Hassan Shaikot** - [GitHub](https://github.com/zahidhassanshaikot)
- **Md A Awal Hadi** - [GitHub](https://github.com/awalhadi)

---

## 🙏 Acknowledgments

**Team [ITClan BD](https://itclanbd.com)** - Building amazing software with 💙
