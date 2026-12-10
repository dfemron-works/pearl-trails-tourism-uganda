<?php
require_once 'db.php';

$statements = [
    "CREATE TABLE IF NOT EXISTS users (
        user_id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(120) NOT NULL,
        email VARCHAR(120) UNIQUE NOT NULL,
        phone VARCHAR(30),
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('admin','tourist') DEFAULT 'tourist',
        account_status VARCHAR(30) DEFAULT 'Active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS tour_packages (
        package_id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        destination VARCHAR(120) NOT NULL,
        duration_days INT NOT NULL,
        max_capacity INT DEFAULT 10,
        price_usd DECIMAL(10,2) NOT NULL,
        discount_percent INT DEFAULT 0,
        description TEXT NOT NULL,
        image_url VARCHAR(255)
    )",
    "CREATE TABLE IF NOT EXISTS bookings (
        booking_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        package_id INT NOT NULL,
        travel_date DATE NOT NULL,
        num_guests INT NOT NULL,
        total_cost DECIMAL(10,2) NOT NULL,
        status VARCHAR(30) DEFAULT 'Pending',
        status_reason VARCHAR(255),
        booking_time_weather VARCHAR(180),
        trip_date_expected_weather VARCHAR(180),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS payments (
        payment_id INT AUTO_INCREMENT PRIMARY KEY,
        booking_id INT NOT NULL,
        amount_paid DECIMAL(10,2) NOT NULL,
        payment_method VARCHAR(80) NOT NULL,
        transaction_ref VARCHAR(120),
        proof_file VARCHAR(255),
        payment_status VARCHAR(30) DEFAULT 'Pending',
        paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS uganda_holidays (
        holiday_id INT AUTO_INCREMENT PRIMARY KEY,
        holiday_date DATE NOT NULL,
        holiday_name VARCHAR(120) NOT NULL,
        is_active TINYINT(1) DEFAULT 1
    )",
    "CREATE TABLE IF NOT EXISTS tour_waypoints (
        waypoint_id INT AUTO_INCREMENT PRIMARY KEY,
        place_name VARCHAR(150) NOT NULL,
        category VARCHAR(50) NOT NULL,
        district_or_park VARCHAR(100) NOT NULL,
        latitude DECIMAL(10,6) NOT NULL,
        longitude DECIMAL(10,6) NOT NULL,
        notes TEXT
    )",
    "CREATE TABLE IF NOT EXISTS company_vehicles (
        vehicle_id INT AUTO_INCREMENT PRIMARY KEY,
        plate_number VARCHAR(30) NOT NULL,
        model_type VARCHAR(100) NOT NULL,
        capacity INT DEFAULT 7,
        rate_per_km_usd DECIMAL(6,2) DEFAULT 1.50,
        asset_value_usd DECIMAL(12,2) DEFAULT 45000.00,
        operational_status VARCHAR(30) DEFAULT 'Available'
    )",
    "CREATE TABLE IF NOT EXISTS company_staff (
        staff_id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(120) NOT NULL,
        position VARCHAR(100) NOT NULL,
        phone VARCHAR(30),
        monthly_salary_usd DECIMAL(10,2) DEFAULT 500.00,
        employment_status VARCHAR(30) DEFAULT 'Active'
    )",
    "CREATE TABLE IF NOT EXISTS office_equipment (
        equipment_id INT AUTO_INCREMENT PRIMARY KEY,
        item_name VARCHAR(120) NOT NULL,
        category VARCHAR(60) NOT NULL,
        quantity INT DEFAULT 1,
        asset_value_usd DECIMAL(10,2) DEFAULT 0.00,
        condition_status VARCHAR(40) DEFAULT 'Good'
    )",
    "CREATE TABLE IF NOT EXISTS financial_ledger (
        ledger_id INT AUTO_INCREMENT PRIMARY KEY,
        entry_date DATE NOT NULL,
        account_type VARCHAR(50) NOT NULL,
        description VARCHAR(255) NOT NULL,
        amount_usd DECIMAL(12,2) NOT NULL
    )",
    "CREATE TABLE IF NOT EXISTS climate_records (
        record_id INT AUTO_INCREMENT PRIMARY KEY,
        region_name VARCHAR(100) NOT NULL,
        period_label VARCHAR(100) NOT NULL,
        record_type VARCHAR(40) NOT NULL,
        weather_rating VARCHAR(40) NOT NULL,
        avg_temp_c DECIMAL(5,1) NOT NULL,
        rainfall_mm DECIMAL(6,1) NOT NULL,
        summary_notes VARCHAR(255) NOT NULL
    )",
    "CREATE TABLE IF NOT EXISTS reviews (
        review_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        package_id INT NOT NULL,
        rating INT DEFAULT 5,
        comment TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS system_logs (
        log_id INT AUTO_INCREMENT PRIMARY KEY,
        event_type VARCHAR(50) NOT NULL,
        user_id INT NULL,
        page_visited VARCHAR(120),
        ip_address VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "INSERT IGNORE INTO users (user_id, full_name, email, phone, password_hash, role) VALUES
        (1, 'Pearl Trails Admin', 'admin@pearltrails.ug', '+256772845910', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
        (2, 'Demo Tourist', 'tourist@pearltrails.ug', '+256752845910', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tourist')",
    "INSERT IGNORE INTO tour_packages (package_id, title, destination, duration_days, max_capacity, price_usd, discount_percent, description) VALUES
        (1, 'Bwindi Ultimate Gorilla Trekking', 'Bwindi Impenetrable NP', 3, 8, 1250.00, 15, 'Guided mountain gorilla tracking permit, 4x4 Land Cruiser transport, and luxury forest lodge accommodation.'),
        (2, 'Murchison Falls Big Five & Nile Cruise', 'Murchison Falls NP', 4, 12, 890.00, 10, 'Game drives across the northern savannah, Victoria Nile boat safari to the base of the falls, and top-of-the-falls hike.'),
        (3, 'Queen Elizabeth Tree-Climbing Lions & Kazinga', 'Queen Elizabeth NP', 3, 10, 780.00, 12, 'Ishasha sector lion tracking, Kazinga Channel wildlife launch cruise, and crater lakes tour.'),
        (4, 'Source of the Nile Jinja White-Water Adventure', 'Jinja, Eastern Uganda', 2, 16, 320.00, 20, 'Grade-5 white-water rafting, boat trip to the Source of the Nile, and quad biking.')",
    "INSERT IGNORE INTO uganda_holidays (holiday_id, holiday_date, holiday_name, is_active) VALUES
        (1, '2026-12-25', 'Christmas Day', 1),
        (2, '2026-12-26', 'Boxing Day', 1),
        (3, '2027-01-01', 'New Year Day', 1),
        (4, '2027-01-26', 'NRM Liberation Day', 1),
        (5, '2027-03-08', 'International Womens Day', 1)",
    "INSERT IGNORE INTO tour_waypoints (waypoint_id, place_name, category, district_or_park, latitude, longitude, notes) VALUES
        (1, 'Pearl Trails Head Office (Nagojje)', 'Landing Site', 'Mukono District', 0.432100, 32.879400, 'Headquarters along Kampala-Jinja Highway'),
        (2, 'Buhoma Lodge', 'Hotel / Lodge', 'Bwindi Impenetrable NP', -0.985400, 29.615200, 'Eco-luxury forest lodge near gorilla briefing point'),
        (3, 'Paraa Safari Lodge', 'Hotel / Lodge', 'Murchison Falls NP', 2.288900, 31.571400, 'Overlooking the Victoria Nile'),
        (4, 'Kazinga Channel Boat Pier', 'Tour Site', 'Queen Elizabeth NP', -0.207200, 29.903100, 'Launch point for wildlife boat safaris'),
        (5, 'Entebbe International Airport', 'Landing Site', 'Wakiso District', 0.042400, 32.443500, 'Primary international arrival & pickup hub')",
    "INSERT IGNORE INTO company_vehicles (vehicle_id, plate_number, model_type, capacity, rate_per_km_usd, asset_value_usd, operational_status) VALUES
        (1, 'UBF 412K', '4x4 Pop-Up Roof Land Cruiser', 7, 1.50, 52000.00, 'Available'),
        (2, 'UBG 889T', 'Extended VIP Land Cruiser', 8, 2.00, 68000.00, 'Available'),
        (3, 'UBE 204M', 'Standard Safari Van', 9, 1.20, 28000.00, 'Available')",
    
    "CREATE TABLE IF NOT EXISTS gallery (
        gallery_id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        caption TEXT,
        image_path VARCHAR(255) NOT NULL,
        category VARCHAR(80) DEFAULT 'Wildlife Safari',
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
];

foreach ($statements as $sql) {
    $pdo->exec($sql);
}

echo "<h2 style='font-family:sans-serif; color:green;'>âœ… Success! All 13 tables and initial Uganda safari records have been created on Railway!</h2>";
echo "<p style='font-family:sans-serif;'><a href='index.php'>ðŸ‘‰ Click here to open your live Pearl Trails Homepage</a></p>";

