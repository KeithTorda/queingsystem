-- Migration: Add Staff Role
-- Run this SQL to update your existing database

-- Update role enum to include 'staff'
ALTER TABLE admins MODIFY COLUMN role ENUM('admin', 'cashier', 'staff') DEFAULT 'admin';
