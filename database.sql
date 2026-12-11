-- Terraa Hotels B2B Partner Portal — MySQL / MariaDB Schema & Seed
-- Character set: utf8mb4 / utf8mb4_unicode_ci
-- Compatible with MySQL 8.0+ and MariaDB 10.4+ (Hostinger shared hosting)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------
-- 1. Admin users & password resets
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('owner','editor','sales') NOT NULL DEFAULT 'editor',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  failed_logins TINYINT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_resets_user (admin_user_id),
  FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2. Destinations
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS destinations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  sort_order INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. Hotels
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hotels (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(150) NOT NULL UNIQUE,
  destination_id INT NOT NULL,
  short_desc VARCHAR(160) NOT NULL,
  tags VARCHAR(255) NULL,
  cover_photo VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  coming_soon TINYINT(1) NOT NULL DEFAULT 0,
  -- link behaviour
  link_mode ENUM('internal','external') NOT NULL DEFAULT 'internal',
  external_url VARCHAR(500) NULL,
  open_new_tab TINYINT(1) NOT NULL DEFAULT 1,
  external_button_text VARCHAR(60) NULL,
  link_status ENUM('unchecked','ok','broken') NOT NULL DEFAULT 'unchecked',
  link_checked_at DATETIME NULL,
  -- internal detail page content
  headline VARCHAR(255) NULL,
  description TEXT NULL,
  airport VARCHAR(160) NULL,
  rail VARCHAR(160) NULL,
  road_from_delhi VARCHAR(160) NULL,
  map_url VARCHAR(500) NULL,
  seo_title VARCHAR(160) NULL,
  seo_description VARCHAR(170) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_hotels_status_order (status, sort_order),
  INDEX idx_hotels_dest (destination_id),
  FOREIGN KEY (destination_id) REFERENCES destinations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hotel_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hotel_id INT NOT NULL,
  file VARCHAR(255) NOT NULL,
  alt VARCHAR(160) NULL,
  category ENUM('cover','rooms','dining','grounds','nearby') DEFAULT 'rooms',
  sort_order INT DEFAULT 0,
  INDEX idx_photos_hotel (hotel_id, sort_order),
  FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hotel_rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hotel_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  size VARCHAR(40) NULL,
  occupancy VARCHAR(80) NULL,
  beds VARCHAR(80) NULL,
  room_count VARCHAR(20) NULL,
  sort_order INT DEFAULT 0,
  INDEX idx_rooms_hotel (hotel_id, sort_order),
  FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hotel_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hotel_id INT NOT NULL,
  type ENUM('amenity','policy') NOT NULL,
  label VARCHAR(120) NOT NULL,
  value VARCHAR(255) NULL,
  sort_order INT DEFAULT 0,
  INDEX idx_items_hotel_type (hotel_id, type, sort_order),
  FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hotel_downloads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hotel_id INT NOT NULL,
  title VARCHAR(120) NOT NULL,
  file VARCHAR(255) NOT NULL,
  mime VARCHAR(80) NOT NULL,
  size_bytes INT NOT NULL,
  sort_order INT DEFAULT 0,
  INDEX idx_downloads_hotel (hotel_id, sort_order),
  FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4. Partner enquiries
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS enquiries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hotel_id INT NULL,
  name VARCHAR(120) NOT NULL,
  company VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  partner_type ENUM('travel_agent','tour_operator','corporate','wedding_planner') NOT NULL,
  check_in DATE NULL,
  check_out DATE NULL,
  rooms_guests VARCHAR(120) NULL,
  message TEXT NULL,
  status ENUM('new','rates_sent','confirmed','closed') NOT NULL DEFAULT 'new',
  internal_note TEXT NULL,
  email_sent TINYINT(1) NOT NULL DEFAULT 0,
  ip VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_enquiries_status (status),
  INDEX idx_enquiries_created (created_at),
  INDEX idx_enquiries_ip_created (ip, created_at),
  FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 5. Settings
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
  skey VARCHAR(80) PRIMARY KEY,
  svalue TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ===========================================================================
-- SEED DATA
-- ===========================================================================

-- Destinations (5)
INSERT INTO destinations (id, name, slug, sort_order) VALUES
  (1, 'Manali', 'manali', 1),
  (2, 'Tirthan Valley', 'tirthan-valley', 2),
  (3, 'Kasol', 'kasol', 3),
  (4, 'Dharamshala', 'dharamshala', 4),
  (5, 'Dalhousie', 'dalhousie', 5)
ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order);

-- Hotels (8) — all published except Raja's Palace (draft)
INSERT INTO hotels (
  id, name, slug, destination_id, short_desc, tags, cover_photo, sort_order,
  status, coming_soon, link_mode, external_url, open_new_tab, external_button_text,
  link_status, headline, description, airport, rail, road_from_delhi, seo_title, seo_description
) VALUES
(
  1, 'Tree Valley', 'tree-valley', 1,
  'Wood-and-stone retreat among apple orchards, minutes from Old Manali.',
  'Family rooms, Groups', NULL, 1,
  'published', 0, 'external', 'https://terraahotels.com/hotels/tree-valley', 1, NULL,
  'unchecked',
  NULL, NULL, NULL, NULL, NULL,
  'Tree Valley, Manali — Terraa Hotels Partner Portal',
  'Wood-and-stone retreat among apple orchards, minutes from Old Manali.'
),
(
  2, 'The Mangalam', 'the-mangalam', 2,
  'Riverside stay near the Great Himalayan National Park.',
  'Riverside, Trekking', NULL, 2,
  'published', 0, 'internal', NULL, 1, NULL,
  'unchecked',
  'A riverside base for the Great Himalayan National Park, built for slow days and trekking groups.',
  'Set beside the Tirthan River with direct access to forest trails and valley excursions, The Mangalam is suited to FIT leisure travellers, small trekking groups and family itineraries across Himachal Pradesh.\n\nWarm timber-accented rooms overlook the river or cedar slopes, complemented by all-day dining serving Himachali and North Indian menus, evening bonfire spaces and dedicated support for group meal plans and transfers.',
  'Bhuntar Airport (KUU) — approx. 50 km / 1.5 hrs drive',
  'Joginder Nagar / Chandigarh Railway Station (for broad-gauge connections)',
  'Approx. 490 km / 10–11 hrs via NH 154 and Aut Tunnel',
  'The Mangalam, Tirthan Valley — Terraa Hotels Partner Portal',
  'Riverside stay in Tirthan Valley near the Great Himalayan National Park. View room types, amenities and partner policies.'
),
(
  3, 'Mountain Nest', 'mountain-nest', 1,
  'Valley-view rooms and terraces facing the snow line.',
  'Valley view, Couples', NULL, 3,
  'published', 0, 'internal', NULL, 1, NULL,
  'unchecked',
  'Elevated valley-view rooms and sunlit terraces overlooking the Pir Panjal snow line.',
  'Positioned on a quiet hillside above Manali, Mountain Nest pairs panoramic valley views with convenient access to local sightseeing routes and Solang Valley excursions.\n\nDesigned for couples, honeymoon itineraries and small families, the hotel offers balcony rooms, in-house dining and dedicated partner coordination for seasonal allocations.',
  'Bhuntar Airport (KUU) — approx. 52 km / 1.5 hrs drive',
  'Chandigarh Railway Station — approx. 270 km',
  'Approx. 510 km / 11 hrs via Chandigarh–Manali Highway',
  'Mountain Nest, Manali — Terraa Hotels Partner Portal',
  'Valley-view rooms and terraces facing the snow line in Manali. Request B2B partner rates.'
),
(
  4, 'Royal Nest', 'royal-nest', 1,
  'Classic mountain hotel close to Mall Road.',
  'Central, Groups', NULL, 4,
  'published', 0, 'external', 'https://terraahotels.com/hotels/royal-nest', 1, NULL,
  'unchecked',
  NULL, NULL, NULL, NULL, NULL,
  'Royal Nest, Manali — Terraa Hotels Partner Portal',
  'Classic mountain hotel close to Mall Road in Manali.'
),
(
  5, 'Rudraksh Riverside Camping', 'rudraksh-riverside-camping', 3,
  'Tents and cottages on the Parvati river.',
  'Camping, Youth groups', NULL, 5,
  'published', 0, 'internal', NULL, 1, NULL,
  'unchecked',
  'Riverside Swiss tents and wooden cottages set directly along the Parvati River in Kasol.',
  'Rudraksh Riverside Camping caters to adventure itineraries, college and youth groups, and nature-focused FIT travellers exploring Kasol, Tosh and Kheerganga.\n\nGuests enjoy riverside lawns, bonfire evenings, group dining areas and reliable hot-water and power-backup facilities throughout the season.',
  'Bhuntar Airport (KUU) — approx. 31 km / 1 hr drive',
  'Chandigarh Railway Station — approx. 280 km',
  'Approx. 500 km / 11 hrs via Bhuntar and Parvati Valley road',
  'Rudraksh Riverside Camping, Kasol — Terraa Hotels Partner Portal',
  'Tents and cottages on the Parvati river in Kasol. Ideal for youth groups and adventure itineraries.'
),
(
  6, 'Raja\'s Palace', 'rajas-palace', 4,
  'Heritage-style stay with Dhauladhar views.',
  'Heritage, Weddings', NULL, 6,
  'draft', 0, 'internal', NULL, 1, NULL,
  'unchecked',
  'A heritage-inspired hillside residence framed by the Dhauladhar range.',
  'Raja\'s Palace combines classical Himachal architecture with manicured lawns and spacious suites suited to destination weddings, intimate corporate retreats and leisure groups visiting Dharamshala and McLeod Ganj.',
  'Kangra Airport (DHM) — approx. 15 km / 35 mins drive',
  'Pathankot Railway Station — approx. 85 km / 2.5 hrs drive',
  'Approx. 475 km / 9.5–10 hrs via NH 503',
  'Raja\'s Palace, Dharamshala — Terraa Hotels Partner Portal',
  'Heritage-style stay in Dharamshala with Dhauladhar views, ideal for weddings and retreats.'
),
(
  7, 'Mist Wood', 'mist-wood', 5,
  'Quiet hillside hotel among deodar forest.',
  'Forest, Couples', NULL, 7,
  'published', 0, 'internal', NULL, 1, NULL,
  'unchecked',
  'A quiet hillside sanctuary tucked inside mature deodar cedar forests in Dalhousie.',
  'Mist Wood offers peaceful forest-facing rooms, walking trails and easy access to Khajjiar and Bakrota Hills. Well suited for couples, senior-friendly leisure circuits and slow-travel itineraries.',
  'Kangra Airport (DHM) — approx. 110 km / 3.5 hrs drive',
  'Pathankot Railway Station — approx. 80 km / 2.5 hrs drive',
  'Approx. 560 km / 11 hrs via Pathankot',
  'Mist Wood, Dalhousie — Terraa Hotels Partner Portal',
  'Quiet hillside hotel among deodar forest in Dalhousie. Request B2B partner rates.'
),
(
  8, 'The Jade Mountain', 'the-jade-mountain', 5,
  'Panoramic rooms above the Chamba valley.',
  'Views, Family rooms', NULL, 8,
  'published', 0, 'internal', NULL, 1, NULL,
  'unchecked',
  'Panoramic hillside rooms perched above the sweeping Chamba valley.',
  'The Jade Mountain features wide valley views, interconnecting family rooms and group-friendly dining spaces — an ideal anchor property for Dalhousie–Khajjiar–Chamba multi-night itineraries.',
  'Kangra Airport (DHM) — approx. 115 km / 3.5 hrs drive',
  'Pathankot Railway Station — approx. 82 km / 2.5 hrs drive',
  'Approx. 565 km / 11 hrs via Pathankot',
  'The Jade Mountain, Dalhousie — Terraa Hotels Partner Portal',
  'Panoramic rooms above the Chamba valley in Dalhousie. View partner details and enquire.'
)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Starter room types for The Mangalam (internal detail page example)
INSERT INTO hotel_rooms (hotel_id, name, size, occupancy, beds, room_count, sort_order) VALUES
  (2, 'Deluxe Room', '280 sq ft', '2 adults + 1 child', 'King / Twin', '8', 1),
  (2, 'River View Room', '320 sq ft', '2 adults + 1 child', 'King', '6', 2),
  (2, 'Family Suite', '480 sq ft', '4 adults', 'King + Twin', '4', 3);

-- Starter amenities for The Mangalam
INSERT INTO hotel_items (hotel_id, type, label, value, sort_order) VALUES
  (2, 'amenity', 'Restaurant', NULL, 1),
  (2, 'amenity', 'Free Wi-Fi', NULL, 2),
  (2, 'amenity', 'Parking', NULL, 3),
  (2, 'amenity', 'Bonfire area', NULL, 4),
  (2, 'amenity', 'Room service', NULL, 5),
  (2, 'amenity', 'Trek & guide desk', NULL, 6),
  (2, 'amenity', 'Power backup', NULL, 7),
  (2, 'amenity', 'Hot water 24/7', NULL, 8),
  (2, 'amenity', 'Group dining', NULL, 9);

-- Starter policies for The Mangalam
INSERT INTO hotel_items (hotel_id, type, label, value, sort_order) VALUES
  (2, 'policy', 'CHECK-IN / OUT', '12:00 PM / 11:00 AM', 1),
  (2, 'policy', 'GROUP SIZE', 'FIT & group blocks up to 18 rooms', 2),
  (2, 'policy', 'CHILD POLICY', 'Under 5 complimentary; 5–12 yrs extra bed on request', 3),
  (2, 'policy', 'MEAL PLANS', 'EP / CP / MAP / AP available for partners', 4),
  (2, 'policy', 'PAYMENT TERMS', 'Advance on confirmation; balance prior to check-in', 5),
  (2, 'policy', 'CANCELLATION', 'Shared in seasonal B2B rate contract', 6);

-- Default settings (no hard-coded secrets; SMTP password is set in Admin -> Settings)
INSERT INTO settings (skey, svalue) VALUES
  ('portal_name', 'Terraa Hotels'),
  ('main_site_url', 'https://terraahotels.com'),
  ('sales_email', 'sales@terraahotels.com'),
  ('sales_whatsapp', '+919800000000'),
  ('hero_headline', 'Our hotels, <em>for our partners.</em>'),
  ('hero_text', 'Eight stays across five Himachal destinations. Browse fact sheets, room types and group policies, then send us your enquiry for partner rates.'),
  ('logo', '/assets/img/logo.png'),
  ('hero_image', '/assets/img/hero.jpg'),
  ('smtp_host', ''),
  ('smtp_port', '587'),
  ('smtp_secure', 'tls'),
  ('smtp_user', ''),
  ('smtp_pass', ''),
  ('mail_from_name', 'Terraa Hotels Partner Desk'),
  ('mail_from_email', 'sales@terraahotels.com'),
  ('notify_emails', 'sales@terraahotels.com'),
  ('send_partner_copy', '1'),
  ('show_whatsapp', '1'),
  ('whatsapp_template', 'Hello Terraa Hotels team, I am {name} from {company}. I just submitted a partner enquiry for {hotel} ({dates}) and would like to discuss B2B rates.'),
  ('external_url_pattern', 'https://terraahotels.com/hotels/{slug}'),
  ('external_button_text', 'View on main website ↗'),
  ('external_new_tab', '1'),
  ('nightly_link_check', '1'),
  ('seo_home_title', 'Terraa Hotels — B2B Partner Portal'),
  ('seo_home_description', 'Explore Terraa Hotels properties across Himachal Pradesh. Access B2B fact sheets, room types, group policies and request partner rates.'),
  ('noindex', '0')
ON DUPLICATE KEY UPDATE skey = skey;
