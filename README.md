# 🍽️ MealMate

**A Campus Food Reservation System**

MealMate is a web-based food reservation system designed to make food ordering and reservation easier for students and food providers within a campus.

Students can browse available meals, check prices and stock, and reserve food ahead of time. Food providers can manage incoming reservations and update their reservation statuses.

The system uses Laravel and MySQL to store and manage user accounts, food listings, and reservations.

---

## ✨ Features

### 👨‍🎓 Student
- Create an account and log in.
- Browse available food listings.
- View meal descriptions, prices, and available stock.
- Reserve meals by selecting a date, time, and quantity.
- Add optional reservation notes.
- View personal reservation history.
- Cancel pending reservations.

### 🏪 Food Provider
- Log in using a provider account.
- View food listings associated with their account.
- View incoming student reservations.
- Manage reservation statuses.
- Monitor meal stock availability.

### 🛡️ Administrator
- Access the administrative dashboard.
- View and manage registered users.
- Manage user account status.
- View reservation records.

---

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Backend programming |
| Laravel | Web application framework |
| MySQL | Database management |
| HTML | Web page structure |
| CSS | User interface styling |
| JavaScript | Frontend interactions |
| Blade | Laravel templating engine |
| Composer | PHP dependency management |
| NPM | Frontend package management |

---

## 📋 Requirements

Before installing MealMate, make sure you have:

- PHP
- Composer
- Node.js and NPM
- MySQL or XAMPP
- Git

---

## 🚀 Installation Guide

### 1. Clone the repository

```bash
git clone https://github.com/Newbie-boy-69/MealMate.git
```

### 2. Enter the project directory

```bash
cd MealMate
```

### 3. Install PHP dependencies

```bash
composer install
```

### 4. Install frontend dependencies

```bash
npm install
```

### 5. Configure environment variables

Create your environment file:

```bash
cp .env.example .env
```

On Windows PowerShell, you can use:

```powershell
Copy-Item .env.example .env
```

### 6. Generate the application key

```bash
php artisan key:generate
```

### 7. Configure the database

Create a MySQL database named:

```text
mealmate_db
```

Update the following values in your `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mealmate_db
DB_USERNAME=root
DB_PASSWORD=
```

Adjust the username and password according to your local MySQL configuration.

### 8. Run database migrations

```bash
php artisan migrate
```

### 9. Build frontend assets

```bash
npm run build
```

### 10. Start the development server

```bash
php artisan serve
```

Open the application in your browser:

```text
http://127.0.0.1:8000
```

---

## 🗄️ Database Structure

MealMate currently uses the following main database tables:

| Table | Description |
|---|---|
| users | Stores student, provider, and administrator accounts |
| meals | Stores food listings, prices, stock, and provider ownership |
| reservations | Stores student reservations and their statuses |

The application uses Laravel Eloquent relationships to connect users, meals, and reservations.

---

## 📌 Project Status

**Currently under development.**

MealMate is being developed incrementally, with a focus on database integration, reservation management, and improving the experience for students and food providers.

Features and documentation may change as development continues.

---

## 👨‍💻 Developer

**Developed by:** Newbie-boy-69

**Project:** MealMate

**Repository:** https://github.com/Newbie-boy-69/MealMate

---

## 📄 License

This project is currently intended for educational and development purposes. No separate project license has been specified yet.