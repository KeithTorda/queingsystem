# Queuing System

A real-time, role-based queuing management system designed for efficient client flow, payment processing, and document issuance.

## 🚀 Features

- **Real-Time Updates**: Powered by Pusher for instantaneous synchronization between Admin, Cashier, and Monitor displays.
- **Role-Based Access Control (RBAC)**:
  - **Admin**: Manage the entire queue, services, and user accounts.
  - **Cashier**: Dedicated dashboard for payment processing, receipt entry, and order generation.
- **Comprehensive Workflow**: Tracks clients from arrival (verification) to payment and final completion/printing.
- **Smart Monitor Display**: Shows "Now Serving" and completion notifications with audio alerts.
- **User Management**: Simple interface for admins to create and manage system users.

## 🛠️ Tech Stack

- **Backend**: PHP (PDO for database interactions)
- **Frontend**: HTML5, Vanilla CSS, JavaScript
- **Real-Time**: Pusher API
- **Database**: MySQL/MariaDB

## 📋 Installation & Setup

1. **Clone the repository**:
   ```bash
   git clone https://github.com/KeithTorda/queingsystem.git
   cd queingsystem
   ```

2. **Configure Database**:
   - Create a MySQL database (e.g., `queue_system`).
   - Import the schema from `db/schema.sql`.
   - Rename `db/db.php.example` to `db/db.php`.
   - Update `db/db.php` with your local or live database credentials.

3. **Configure Pusher**:
   - Rename `db/pusher_config.php.example` to `db/pusher_config.php`.
   - Update `db/pusher_config.php` with your Pusher App ID, Key, Secret, and Cluster.

4. **Web Server**:
   - Ensure you are running PHP 7.4 or higher.
   - Set the root directory of your web server (e.g., XAMPP `htdocs`) to the project folder.

## 🔄 Workflow

1. **Verification**: Admin verifies the client and moves them to the verification state.
2. **Payment**: Admin moves the client to "Payment" (prompts for number of copies).
3. **Cashier Processing**:
   - Cashier sees the client in their dashboard.
   - Cashier enters the receipt number.
   - Cashier generates an official order number.
4. **Completion**: Admin verifies the order number, completes any printing/signing, and marks the queue as "Completed".
5. **Notification**: The Monitor display automatically calls the client and shows a success message.

## 👤 User Roles

- **Admin Dashboard**: Accessible via `admin.php`.
- **Cashier Dashboard**: Accessible via `cashier.php`.
- **Monitor Display**: Accessible via `monitor.php`.

## 🔒 Security

- Sensitive configuration files (`db.php`, `pusher_config.php`) are excluded from Git via `.gitignore`.
- Password hashing is implemented using PHP's `password_hash()` (bcrypt).
- API endpoints are protected by role-based session checks.