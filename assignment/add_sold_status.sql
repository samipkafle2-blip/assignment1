-- Add 'sold' status to properties table
-- Run this if you already imported database.sql before the sold status was added

USE real_estate_db;

-- Modify the status enum to include 'sold'
ALTER TABLE properties MODIFY COLUMN status ENUM('sale', 'rent', 'sold') NOT NULL;
