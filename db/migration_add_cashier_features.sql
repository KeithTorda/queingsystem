-- Migration: Add Cashier Role and Queue Enhancement Features
-- Run this SQL to update your existing database

-- Add role column to admins table (if not exists)
ALTER TABLE admins ADD COLUMN IF NOT EXISTS role ENUM('admin', 'cashier') DEFAULT 'admin';

-- Add new columns to queues table
ALTER TABLE queues ADD COLUMN IF NOT EXISTS copies_requested INT DEFAULT NULL;
ALTER TABLE queues ADD COLUMN IF NOT EXISTS receipt_number VARCHAR(50) DEFAULT NULL;
ALTER TABLE queues ADD COLUMN IF NOT EXISTS order_number VARCHAR(50) DEFAULT NULL;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_receipt_number ON queues(receipt_number);
CREATE INDEX IF NOT EXISTS idx_order_number ON queues(order_number);
CREATE INDEX IF NOT EXISTS idx_role ON admins(role);

-- Note: If your MySQL version doesn't support IF NOT EXISTS in ALTER TABLE,
-- you may need to check manually or use a different approach:
-- 
-- For MySQL < 5.7, use this instead:
-- 
-- ALTER TABLE admins ADD COLUMN role ENUM('admin', 'cashier') DEFAULT 'admin';
-- ALTER TABLE queues ADD COLUMN copies_requested INT DEFAULT NULL;
-- ALTER TABLE queues ADD COLUMN receipt_number VARCHAR(50) DEFAULT NULL;
-- ALTER TABLE queues ADD COLUMN order_number VARCHAR(50) DEFAULT NULL;
