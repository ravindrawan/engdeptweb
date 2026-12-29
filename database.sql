-- Create Database
CREATE DATABASE IF NOT EXISTS nwp_engineering_portal;
USE nwp_engineering_portal;

-- 1. Users Table (For Hardened Admin Access)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('admin', 'user', 'staff') DEFAULT 'staff',
    totp_secret VARCHAR(64) NULL,
    totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
    backup_codes TEXT NULL,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    last_login_at TIMESTAMP NULL DEFAULT NULL,
    last_login_ip VARCHAR(45) NULL DEFAULT NULL,
    last_totp_slice BIGINT NULL DEFAULT NULL,
    failed_attempts INT NOT NULL DEFAULT 0,
    locked_until TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Security Audit, Brute-Force Lockout & Rate-Limit Tables
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    username VARCHAR(100) NOT NULL DEFAULT '',
    success TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_time (ip_address, attempted_at),
    INDEX idx_user_time (username, attempted_at)
);

CREATE TABLE IF NOT EXISTS security_audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NULL,
    action VARCHAR(80) NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created (created_at)
);

CREATE TABLE IF NOT EXISTS feedback_rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fb_ip_time (ip_address, submitted_at)
);

-- 2. Officers Table
CREATE TABLE IF NOT EXISTS officers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    title VARCHAR(100),
    phone VARCHAR(20),
    category ENUM('executive', 'admin', 'technical', 'div', 'hq') NOT NULL,
    division VARCHAR(50),
    email VARCHAR(100) DEFAULT NULL,
    photo_url VARCHAR(255) DEFAULT NULL
);

-- 3. Downloads Table
CREATE TABLE IF NOT EXISTS downloads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    file_url VARCHAR(255),
    icon_class VARCHAR(50) DEFAULT 'fa-file-alt'
);

-- 4. Achievements Table
CREATE TABLE IF NOT EXISTS achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title_en VARCHAR(255) NOT NULL,
    title_si VARCHAR(255),
    title_ta VARCHAR(255),
    description_en TEXT,
    description_si TEXT,
    description_ta TEXT,
    icon_class VARCHAR(50) DEFAULT 'fa-trophy',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Divisions Table
CREATE TABLE IF NOT EXISTS division_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(50) UNIQUE NOT NULL,
    name_en VARCHAR(100) NOT NULL,
    name_si VARCHAR(100),
    name_ta VARCHAR(100),
    location_en VARCHAR(100),
    location_si VARCHAR(100),
    location_ta VARCHAR(100),
    address_en TEXT,
    address_si TEXT,
    address_ta TEXT,
    phone VARCHAR(50),
    fax VARCHAR(50),
    email VARCHAR(100),
    banner_url VARCHAR(255) DEFAULT NULL,
    logo_url VARCHAR(255) DEFAULT NULL
);


-- Insert Default Admin (Hashed credential; first login forces mandatory 12+ char strong password rotation)
INSERT INTO users (username, password, full_name, role, must_change_password) 
VALUES ('admin', '$2y$12$JUMA8XsSFVpW4g0G23z5vemhT/sUtqTLca/TgTOlsGqMXCoExDLJ6', 'System Administrator', 'admin', 1);

-- Insert Initial Sample Data
INSERT INTO officers (name, title, phone, category, division, email) VALUES 
('T H M D C E Peiris', 'Provincial Director', '037-2233167', 'executive', 'Head Office', 'peirishmd@yahoo.com'),
('E M S B Ekanayake', 'Additional Director', '037-2233166', 'executive', 'Head Office', 'emsbeke@gmail.com');

-- Insert Official Head Office & Divisional Offices Directory
INSERT IGNORE INTO division_info (slug, name_en, name_si, name_ta, location_en, location_si, location_ta, address_en, address_si, address_ta, phone, fax, email) VALUES
('head-office', 'Head Office', 'ප්‍රධාන කාර්යාලය', 'தலைமையகம்', 'Kurunegala', 'කුරුණෑගල', 'குருநாகல்', 'NWP Engineering Department, 2nd Floor, 3rd Block (Mihisara Building), Provincial Council Office Complex, Kurunegala', 'වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, මිහිසර ගොඩනැගිල්ල (3 වන ගොඩනැගිල්ල), 2 වන මහල, පළාත් සභා කාර්යාල සංකීර්ණය, කුරුණෑගල', 'வடமேல் மாகாண பொறியியல் திணைக்களம், 2ஆம் மாடி, 3ஆம் தொகுதி (மிஹிசர கட்டிடம்), மாகாண சபை அலுவலக தொகுதி, குருநாகல்', '037-2222057', '037-2223186', 'info@engdept.nw.gov.lk'),
('kurunegala', 'Kurunegala Division', 'කුරුණෑගල', 'குருநாகல் பிரிவு', 'Kurunegala', 'කුරුණෑගල', 'குருநாகல்', 'Divisional Engineer\'s Office, Kurunegala Division, NWP Engineering Department, Kurunegala', 'ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, කුරුණෑගල අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, කුරුණෑගල', 'பிரதேச பொறியியலாளர் அலுவலகம், குருநாகல் பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், குருநாகல்', '037-2223241', '', 'kurueng1@yahoo.com'),
('kuliyapitiya', 'Kuliyapitiya Division', 'කුලියාපිටිය', 'குளியாப்பிட்டி பிரிவு', 'Kuliyapitiya', 'කුලියාපිටිය', 'குளியாப்பிட்டி', 'Divisional Engineer\'s Office, Kuliyapitiya Division, NWP Engineering Department, Kuliyapitiya', 'ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, කුලියාපිටිය අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, කුලියාපිටිය', 'பிரதேச பொறியியலாளர் அலுவலகம், குளியாப்பிட்டி பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், குளியாப்பிட்டி', '031-2281296', '', 'kulieng1@yahoo.com'),
('wariyapola', 'Wariyapola Division', 'වාරියපොළ', 'வாரியப்பொல பிரிவு', 'Wariyapola', 'වාරියපොළ', 'வாரியப்பொல', 'Divisional Engineer\'s Office, Wariyapola Division, NWP Engineering Department, Wariyapola', 'ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, වාරියපොළ අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, වාරියපොළ', 'பிரதேச பொறியியலாளர் அலுவலகம், வாரியப்பொல பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், வாரியப்பொல', '037-2267229', '', 'warieng1@yahoo.com'),
('ridigama', 'Ridigama Division', 'රිදීගම', 'ரிதிகம பிரிவு', 'Ridigama', 'රිදීගම', 'ரிதிகம', 'Divisional Engineer\'s Office, Ridigama Division, NWP Engineering Department, Ridigama', 'ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, රිදීගම අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, රිදීගම', 'பிரதேச பொறியியலாளர் அலுவலகம், ரிதிகம பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், ரிதிகம', '037-2252033', '', 'ridieng1@yahoo.com'),
('maho', 'Maho Division', 'මහව', 'மாகோ பிரிவு', 'Maho', 'මහව', 'மாகோ', 'Divisional Engineer\'s Office, Maho Division, NWP Engineering Department, Maho', 'ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, මහව අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, මහව', 'பிரதேச பொறியியலாளர் அலுவலகம், மாகோ பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், மாகோ', '037-2275263', '', 'mahoeng1@yahoo.com'),
('wennappuwa', 'Wennappuwa Division', 'වෙන්නප්පුව', 'வென்னப்புவ பிரிவு', 'Wennappuwa', 'වෙන්නප්පුව', 'வென்னப்புவ', 'Divisional Engineer\'s Office, Wennappuwa Division, NWP Engineering Department, Wennappuwa', 'ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, වෙන්නප්පුව අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, වෙන්නප්පුව', 'பிரதேச பொறியியலாளர் அலுவலகம், வென்னப்புவ பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், வென்னப்புவ', '031-2255587', '', 'weneng1@yahoo.com'),
('puttalam', 'Puttalam Division', 'පුත්තලම', 'புத்தளம் பிரிவு', 'Puttalam', 'පුත්තලම', 'புத்தளம்', 'Divisional Engineer\'s Office, Puttalam Division, NWP Engineering Department, Puttalam', 'ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, පුත්තලම අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, පුත්තලම', 'பிரதேச பொறியியலாளர் அலுவலகம், புத்தளம் பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், புத்தளம்', '032-2265471', '', 'puteng1@yahoo.com');
