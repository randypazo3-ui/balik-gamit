-- Optional demo data for Balik-Gamit. Import AFTER balik_gamit.sql (phpMyAdmin > balik_gamit > Import).
-- Adds one extra user (password: user12345) and a few reports/claims so every screen has something to show.
USE balik_gamit;

INSERT INTO users (full_name, id_number, email, contact, password_hash, role) VALUES
  ('Maria Santos', 'STU-0002', 'maria@balikgamit.test', '09170000003',
   '$2y$10$pU25npxC7WtsJRSoBJUPaO9c33nIj8hhaj3v0a5hCHRTt3yuWiIky', 'user');

SET @demo  = (SELECT id FROM users WHERE email = 'user@balikgamit.test');
SET @maria = (SELECT id FROM users WHERE email = 'maria@balikgamit.test');
SET @admin = (SELECT id FROM users WHERE email = 'admin@balikgamit.test');

INSERT INTO items (user_id, category_id, type, title, description, location, item_date, share_contact, verification, verified_by, verified_at) VALUES
  (@demo,  (SELECT id FROM categories WHERE name='Wallet'), 'lost',  'Black leather wallet',
   'Black leather wallet with a student ID and a blue library card inside.', 'Main library, 2nd floor', CURDATE() - INTERVAL 3 DAY, 1, 'approved', @admin, NOW()),
  (@maria, (SELECT id FROM categories WHERE name='Wallet'), 'found', 'Black wallet found',
   'Found a black leather wallet near the study tables. Kept at the guard house.', 'Main library entrance', CURDATE() - INTERVAL 2 DAY, 0, 'approved', @admin, NOW()),
  (@maria, (SELECT id FROM categories WHERE name='Keys'), 'lost', 'Motorcycle keys',
   'Keys with a red keychain and a small Honda tag.', 'Canteen', CURDATE() - INTERVAL 5 DAY, 0, 'approved', @admin, NOW()),
  (@demo,  (SELECT id FROM categories WHERE name='Electronics'), 'found', 'Blue earbuds case',
   'White earbuds inside a blue silicone case, found on a bench.', 'Gym bleachers', CURDATE() - INTERVAL 1 DAY, 0, 'pending', NULL, NULL),
  (@maria, (SELECT id FROM categories WHERE name='Bag'), 'found', 'Gray backpack',
   'Gray backpack with notebooks inside. Turned in at the registrar.', 'Registrar hallway', CURDATE() - INTERVAL 4 DAY, 0, 'approved', @admin, NOW());

-- A pending claim on the found wallet, so Claim Verification has something to review
INSERT INTO claims (item_id, claimant_id, message)
SELECT id, @demo, 'The wallet has a blue library card and a folded 100-peso bill behind the ID.'
FROM items WHERE title = 'Black wallet found';
