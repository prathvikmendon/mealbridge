-- ============================================
-- MealBridge Database Schema
-- Open phpMyAdmin -> SQL tab -> paste this whole file -> Go
-- ============================================

CREATE DATABASE IF NOT EXISTS mealbridge;
USE mealbridge;

-- Stores both donors and orphanages (login + register table)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('donor','orphanage') NOT NULL,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Donations posted by caterers/donors
CREATE TABLE donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    food_item VARCHAR(150) NOT NULL,
    quantity VARCHAR(50) NOT NULL,
    location VARCHAR(100) NOT NULL,
    status ENUM('Available','Requested','Completed') DEFAULT 'Available',
    posted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES users(id)
);

-- When an orphanage requests a donation
CREATE TABLE requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donation_id INT NOT NULL,
    orphanage_id INT NOT NULL,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donation_id) REFERENCES donations(id),
    FOREIGN KEY (orphanage_id) REFERENCES users(id)
);

-- No test users are inserted here on purpose.
-- After you set this up, just use register.html to create a donor
-- account and an orphanage account — that way the password is hashed
-- correctly by PHP's password_hash() instead of a fake value here.
