-- Real Estate Listing Platform Database Schema
-- Create database
CREATE DATABASE IF NOT EXISTS real_estate_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE real_estate_db;

-- Users table for authentication
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user', 'agent') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Properties table (main entity)
CREATE TABLE IF NOT EXISTS properties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(12, 2) NOT NULL,
    property_type ENUM('house', 'apartment', 'condo', 'villa', 'townhouse') NOT NULL,
    status ENUM('sale', 'rent', 'sold') NOT NULL,
    bedrooms INT NOT NULL,
    bathrooms DECIMAL(3, 1) NOT NULL,
    area_sqft INT NOT NULL,
    address VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    zip_code VARCHAR(20),
    year_built INT,
    parking_spots INT DEFAULT 0,
    image_path VARCHAR(255),
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_city (city),
    INDEX idx_property_type (property_type),
    INDEX idx_status (status),
    INDEX idx_price (price),
    FULLTEXT idx_search (title, description, address, city)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: admin123)
-- NOTE: Run setup.php after importing to set correct password hashes
-- Password is hashed using password_hash() with default algorithm
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@realestate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('agent1', 'agent1@realestate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent'),
('user1', 'user1@realestate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Purchase/Rental Inquiries table
CREATE TABLE IF NOT EXISTS inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    property_id INT NOT NULL,
    user_id INT NOT NULL,
    inquiry_type ENUM('buy', 'rent', 'contact') NOT NULL,
    message TEXT,
    status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_property (property_id),
    INDEX idx_user (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample properties
INSERT INTO properties (title, description, price, property_type, status, bedrooms, bathrooms, area_sqft, address, city, state, zip_code, year_built, parking_spots, user_id) VALUES
('Luxury Modern Villa', 'Beautiful modern villa with stunning ocean views. Features include a private pool, spacious living areas, and premium finishes throughout.', 1250000.00, 'villa', 'sale', 4, 3.5, 3500, '123 Ocean Drive', 'Miami', 'Florida', '33139', 2020, 2, 1),
('Downtown Apartment', 'Cozy 2-bedroom apartment in the heart of downtown. Walking distance to restaurants, shops, and public transportation.', 450000.00, 'apartment', 'sale', 2, 2.0, 1200, '456 Main Street', 'New York', 'New York', '10001', 2018, 1, 2),
('Family House for Rent', 'Spacious 3-bedroom family home with large backyard. Perfect for families looking for a quiet neighborhood.', 2500.00, 'house', 'rent', 3, 2.5, 2000, '789 Oak Avenue', 'Los Angeles', 'California', '90001', 2015, 2, 2),
('Modern Condo', 'Stylish 1-bedroom condo with modern amenities. Includes gym access and rooftop terrace.', 320000.00, 'condo', 'sale', 1, 1.0, 850, '321 Park Lane', 'Chicago', 'Illinois', '60601', 2021, 1, 1),
('Luxury Townhouse', 'Elegant 4-bedroom townhouse with private garage. Recently renovated with high-end finishes.', 750000.00, 'townhouse', 'sale', 4, 3.0, 2800, '654 Elm Street', 'Boston', 'Massachusetts', '02101', 2019, 2, 2),
('Beachfront Apartment', 'Stunning beachfront 2-bedroom apartment with panoramic ocean views. Includes balcony and modern kitchen.', 1800.00, 'apartment', 'rent', 2, 2.0, 1100, '987 Beach Boulevard', 'San Diego', 'California', '92101', 2022, 1, 1),
('Penthouse Suite with City Views', 'Stunning penthouse apartment with floor-to-ceiling windows offering panoramic city views. Features include a private terrace, high-end appliances, and concierge service. Located in the heart of the financial district.', 2200000.00, 'apartment', 'sale', 3, 3.5, 2800, '1000 Skyline Boulevard', 'New York', 'New York', '10004', 2023, 2, 1),
('Rustic Mountain Cabin', 'Charming 3-bedroom log cabin nestled in the mountains. Perfect for nature lovers seeking peace and tranquility. Features include a stone fireplace, wrap-around deck, and stunning mountain vistas.', 580000.00, 'house', 'sale', 3, 2.0, 1800, '555 Mountain View Road', 'Aspen', 'Colorado', '81611', 2010, 3, 2),
('Luxury Waterfront Condo', 'Elegant waterfront condominium with private boat dock. Modern design with premium finishes, gourmet kitchen, and spacious master suite. Enjoy breathtaking sunsets from your private balcony.', 950000.00, 'condo', 'sale', 2, 2.5, 2100, '789 Harbor Drive', 'Seattle', 'Washington', '98101', 2021, 1, 1),
('Historic Victorian Mansion', 'Magnificent 5-bedroom Victorian mansion with original architectural details. Recently restored with modern amenities while preserving its historic charm. Features include grand staircase, formal dining room, and carriage house.', 1850000.00, 'house', 'sale', 5, 4.5, 4500, '321 Heritage Lane', 'San Francisco', 'California', '94102', 1895, 4, 2),
('Modern Studio Apartment', 'Sleek and modern studio apartment perfect for young professionals. Open floor plan with smart home features, in-unit laundry, and access to rooftop garden. Located in trendy arts district.', 1800.00, 'apartment', 'rent', 0, 1.0, 650, '234 Arts District Avenue', 'Portland', 'Oregon', '97201', 2022, 0, 1),
('Spacious Family Townhouse', 'Beautiful 4-bedroom townhouse in family-friendly neighborhood. Features include finished basement, two-car garage, fenced backyard, and close proximity to top-rated schools. Move-in ready!', 675000.00, 'townhouse', 'sale', 4, 3.0, 2400, '456 Maple Street', 'Denver', 'Colorado', '80202', 2017, 2, 2),
('Beachside Luxury Villa', 'Exclusive beachfront villa with private beach access and infinity pool. Ultra-modern design with smart home technology, wine cellar, and outdoor entertainment area. Perfect for luxury living.', 3200000.00, 'villa', 'sale', 5, 5.0, 5200, '888 Coastal Highway', 'Malibu', 'California', '90265', 2024, 3, 1);
