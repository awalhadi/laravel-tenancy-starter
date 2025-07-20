# Project Setup Instructions

## ✅ Server Requirements

- **PHP Server & CLI version**: `>= 8.2`

---

## 🚀 Installation Steps

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   ```

2. **Copy the environment file**
   ```bash
   cp .env.example .env
   ```

3. **Configure your `.env` file**  
   Update all necessary values such as database, mail, and app settings.

4. **Install Composer dependencies**
   ```bash
   composer install
   ```

5. **Generate application key**
   ```bash
   php artisan key:generate
   ```

6. **Run migrations**
   ```bash
   php artisan migrate
   ```

7. **Seed the database**
   ```bash
   php artisan db:seed
   ```

8. **Create a personal access client for Passport**
   ```bash
   php artisan passport:keys
   php artisan passport:client --personal
   ```

9. **Create symbolic link for storage**
   ```bash
   php artisan storage:link
   ```

10. **Clear cache and optimize**
   ```bash
   php artisan optimize:clear
   ```

---

## 👨‍💻 Author

- [Md Zahid Hassan Shaikot](https://github.com/zahidhassanshaikot)

---

## 🙏 With 💙 from
**Team [ITClan BD](https://itclanbd.com)**
