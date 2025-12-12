-- Quick fix: Run this query in phpMyAdmin or MySQL command line to add the missing columns

-- Add id_type column
ALTER TABLE users ADD COLUMN id_type VARCHAR(10) DEFAULT NULL AFTER nis;

-- Add id_number column  
ALTER TABLE users ADD COLUMN id_number VARCHAR(50) DEFAULT NULL AFTER id_type;
