# Resale Doc Pro (ADI SmartSource)

Resale Doc Pro (formerly ADI SmartSource) is a web-based application designed to streamline the management of resale documents for Homeowners Associations (HOAs), Management Companies, and Real Estate transactions. It facilitates the ordering, processing, and delivery of resale certificates, lender forms, and association documents.

## Features

- **User Management**: Support for multiple user roles including System Admins, Client Admins, Managers, Assistants, Lenders, and Public Users.
- **Order Processing**: Comprehensive system for creating, tracking, and fulfilling orders for resale documents.
- **Payment Processing**: Integrated with Authorize.Net and Payeezy for handling payments.
- **Document Management**: Tools for uploading, managing, and distributing association documents.
- **Inspections**: Module for scheduling and managing property inspections.
- **Reporting**: Generation of management reports and financial summaries.
- **Automated Lender Forms**: Support for filling out standardized lender forms (e.g., HUD).

## Requirements

- **PHP**: >= 5.6
- **Database**: MySQL
- **Extensions**:
  - `ext-curl`
  - `mysqli`
- **Composer**: For managing PHP dependencies.

## Installation

1.  **Clone the repository**:
    ```bash
    git clone <repository-url>
    cd <repository-directory>
    ```

2.  **Install Dependencies**:
    Run composer to install the required PHP packages (mainly Authorize.Net SDK).
    ```bash
    composer install
    ```

3.  **Database Setup**:
    -   Ensure you have a MySQL database running.
    -   Import the database schema (schema file not included in root, check with administrator).
    -   Configure the database connection in `includes/db.php`. Update the `ConnectDB` function with your database credentials:
        ```php
        // includes/db.php
        $hostname = 'localhost';
        $username = 'YOUR_DB_USER';
        $password = 'YOUR_DB_PASSWORD';
        $dbid     = 'adi';
        ```

4.  **Configuration**:
    -   Update `Config.php` with your Authorize.Net credentials if processing payments:
        ```php
        $config = array (
            'api_login_id'    => 'YOUR_LOGIN_ID',
            'transaction_key' => 'YOUR_TRANSACTION_KEY',
            'environment'     => 'sandbox', // or 'production'
        );
        ```

## Usage

-   **Entry Point**: Point your web server to the `software` directory (or root if mapped directly). The main entry point is `index.php`, which redirects to `adiLogin.php`.
-   **Login**: Users can log in via `adiLogin.php`.
-   **Registration**: New users can register via `adiRegister.php`.

## Project Structure

-   `adi*.php`: Core application logic files (Controllers/Views).
-   `adiLogin.php`: User login page.
-   `adiMain.php`: Main dashboard after login.
-   `adiOrderList.php`: Order management interface.
-   `adiBilling.php`: Billing and payment interface.
-   `Config.php`: Configuration for external services (Authorize.Net).
-   `adiInclude.php`: Core loader file that includes all necessary modules.
-   `includes/`: Directory containing modularized logic (`db.php`, `config.php`, `business_logic.php`, etc.).
-   `composer.json`: PHP dependency definition.

## Legacy & Maintenance

This project contains legacy code and files marked as `OLD` or `Disabled`. When making changes:
-   Check for `OLD` prefixes or suffixes to avoid editing deprecated files.
-   Ensure compatibility with PHP 5.6+.
-   Verify changes in `adiMain.php` and `adiLogin.php` as they are central to the user experience.

## Support

For technical support, please contact the support team at `support@resaledocpro.com`.
