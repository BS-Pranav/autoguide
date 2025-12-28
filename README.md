# AUTOGUIDE

This is a simple car buying and selling website project built with HTML, CSS, JavaScript, and PHP with a MySQL database.

## Features
- Carousel with car images on homepage.
- Interactive buying and selling forms.
- User login and signup system.
- Users can sell second hand cars by entering car details and uploading images.
- Dummy data provided for first hand and second hand cars.
- Search bar and navigation bar with login/signup options.
- Second hand cars data is stored and fetched from database.

## Setup Instructions
1. Import the attached SQL file to create the database and tables.
2. Place the project in your server's document root.
3. Update `db.php` with your MySQL credentials.
4. Make sure the `uploads/` directory is writable.
5. Access the project via your web browser.

## Database Schema

```sql
CREATE DATABASE autoguide;
USE autoguide;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL
);

CREATE TABLE second_hand_cars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    make VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT NOT NULL,
    type VARCHAR(50),
    transmission VARCHAR(50),
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255),
    user_id INT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);