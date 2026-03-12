-- Simple Migration SQL (for MySQL versions that don't support IF NOT EXISTS in ALTER TABLE)
-- Run this SQL to update your existing database

-- Add role column to admins table
ALTER TABLE admins ADD COLUMN role ENUM('admin', 'cashier') DEFAULT 'admin';

-- Add new columns to queues table
ALTER TABLE queues ADD COLUMN copies_requested INT DEFAULT NULL;
ALTER TABLE queues ADD COLUMN receipt_number VARCHAR(50) DEFAULT NULL;
ALTER TABLE queues ADD COLUMN order_number VARCHAR(50) DEFAULT NULL;

-- Create indexes for better performance (if they don't exist)
CREATE INDEX idx_receipt_number ON queues(receipt_number);
CREATE INDEX idx_order_number ON queues(order_number);
CREATE INDEX idx_role ON admins(role);
