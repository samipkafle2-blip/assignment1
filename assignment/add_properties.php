<?php
/**
 * Script to add 7 more properties to the database
 * Run this file directly from browser or command line
 */

require_once 'config/db.php';

$properties = [
    [
        'title' => 'Penthouse Suite with City Views',
        'description' => 'Stunning penthouse apartment with floor-to-ceiling windows offering panoramic city views. Features include a private terrace, high-end appliances, and concierge service. Located in the heart of the financial district.',
        'price' => 2200000.00,
        'property_type' => 'apartment',
        'status' => 'sale',
        'bedrooms' => 3,
        'bathrooms' => 3.5,
        'area_sqft' => 2800,
        'address' => '1000 Skyline Boulevard',
        'city' => 'New York',
        'state' => 'New York',
        'zip_code' => '10004',
        'year_built' => 2023,
        'parking_spots' => 2,
        'user_id' => 1
    ],
    [
        'title' => 'Rustic Mountain Cabin',
        'description' => 'Charming 3-bedroom log cabin nestled in the mountains. Perfect for nature lovers seeking peace and tranquility. Features include a stone fireplace, wrap-around deck, and stunning mountain vistas.',
        'price' => 580000.00,
        'property_type' => 'house',
        'status' => 'sale',
        'bedrooms' => 3,
        'bathrooms' => 2.0,
        'area_sqft' => 1800,
        'address' => '555 Mountain View Road',
        'city' => 'Aspen',
        'state' => 'Colorado',
        'zip_code' => '81611',
        'year_built' => 2010,
        'parking_spots' => 3,
        'user_id' => 2
    ],
    [
        'title' => 'Luxury Waterfront Condo',
        'description' => 'Elegant waterfront condominium with private boat dock. Modern design with premium finishes, gourmet kitchen, and spacious master suite. Enjoy breathtaking sunsets from your private balcony.',
        'price' => 950000.00,
        'property_type' => 'condo',
        'status' => 'sale',
        'bedrooms' => 2,
        'bathrooms' => 2.5,
        'area_sqft' => 2100,
        'address' => '789 Harbor Drive',
        'city' => 'Seattle',
        'state' => 'Washington',
        'zip_code' => '98101',
        'year_built' => 2021,
        'parking_spots' => 1,
        'user_id' => 1
    ],
    [
        'title' => 'Historic Victorian Mansion',
        'description' => 'Magnificent 5-bedroom Victorian mansion with original architectural details. Recently restored with modern amenities while preserving its historic charm. Features include grand staircase, formal dining room, and carriage house.',
        'price' => 1850000.00,
        'property_type' => 'house',
        'status' => 'sale',
        'bedrooms' => 5,
        'bathrooms' => 4.5,
        'area_sqft' => 4500,
        'address' => '321 Heritage Lane',
        'city' => 'San Francisco',
        'state' => 'California',
        'zip_code' => '94102',
        'year_built' => 1895,
        'parking_spots' => 4,
        'user_id' => 2
    ],
    [
        'title' => 'Modern Studio Apartment',
        'description' => 'Sleek and modern studio apartment perfect for young professionals. Open floor plan with smart home features, in-unit laundry, and access to rooftop garden. Located in trendy arts district.',
        'price' => 1800.00,
        'property_type' => 'apartment',
        'status' => 'rent',
        'bedrooms' => 0,
        'bathrooms' => 1.0,
        'area_sqft' => 650,
        'address' => '234 Arts District Avenue',
        'city' => 'Portland',
        'state' => 'Oregon',
        'zip_code' => '97201',
        'year_built' => 2022,
        'parking_spots' => 0,
        'user_id' => 1
    ],
    [
        'title' => 'Spacious Family Townhouse',
        'description' => 'Beautiful 4-bedroom townhouse in family-friendly neighborhood. Features include finished basement, two-car garage, fenced backyard, and close proximity to top-rated schools. Move-in ready!',
        'price' => 675000.00,
        'property_type' => 'townhouse',
        'status' => 'sale',
        'bedrooms' => 4,
        'bathrooms' => 3.0,
        'area_sqft' => 2400,
        'address' => '456 Maple Street',
        'city' => 'Denver',
        'state' => 'Colorado',
        'zip_code' => '80202',
        'year_built' => 2017,
        'parking_spots' => 2,
        'user_id' => 2
    ],
    [
        'title' => 'Beachside Luxury Villa',
        'description' => 'Exclusive beachfront villa with private beach access and infinity pool. Ultra-modern design with smart home technology, wine cellar, and outdoor entertainment area. Perfect for luxury living.',
        'price' => 3200000.00,
        'property_type' => 'villa',
        'status' => 'sale',
        'bedrooms' => 5,
        'bathrooms' => 5.0,
        'area_sqft' => 5200,
        'address' => '888 Coastal Highway',
        'city' => 'Malibu',
        'state' => 'California',
        'zip_code' => '90265',
        'year_built' => 2024,
        'parking_spots' => 3,
        'user_id' => 1
    ]
];

try {
    $stmt = $conn->prepare("
        INSERT INTO properties 
        (title, description, price, property_type, status, bedrooms, bathrooms, area_sqft, 
         address, city, state, zip_code, year_built, parking_spots, user_id) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $added = 0;
    foreach ($properties as $property) {
        try {
            $stmt->execute([
                $property['title'],
                $property['description'],
                $property['price'],
                $property['property_type'],
                $property['status'],
                $property['bedrooms'],
                $property['bathrooms'],
                $property['area_sqft'],
                $property['address'],
                $property['city'],
                $property['state'],
                $property['zip_code'],
                $property['year_built'],
                $property['parking_spots'],
                $property['user_id']
            ]);
            $added++;
        } catch (PDOException $e) {
            // Skip if property already exists (duplicate title)
            if (strpos($e->getMessage(), 'Duplicate') === false) {
                echo "Error adding property '{$property['title']}': " . $e->getMessage() . "<br>";
            }
        }
    }
    
    echo "<h2>Success!</h2>";
    echo "<p>Added {$added} new properties to the database.</p>";
    echo "<p><a href='public/index.php'>View Properties</a></p>";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
}
?>
