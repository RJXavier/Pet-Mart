-- PetSmart demo content (works for MySQL and SQLite).
-- Product/pet images reuse the artwork bundled in user/images; replace them
-- from the admin panel with your own photos.

INSERT INTO categories (id, name, slug, tagline, image, sort_order) VALUES
(1, 'Food',        'food',        'Up to 50% off',  'user/images/Pro1.png', 1),
(2, 'Treats',      'treats',      'Massive sale',   'user/images/Pro2.png', 2),
(3, 'Accessories', 'accessories', 'Up to 45% off',  'user/images/Pro3.png', 3),
(4, 'Toys',        'toys',        'Up to 25% off',  'user/images/Pro4.png', 4),
(5, 'Furnishings', 'furnishings', 'New arrivals!',  'user/images/Pro5.png', 5);

INSERT INTO products (category_id, name, description, price, compare_price, stock, image, is_active, is_featured, created_at, updated_at) VALUES
(1, 'Chopped Beef Dinner (375g can)', 'Wet dog food made with real beef. Complete and balanced nutrition for adult dogs, with a texture picky eaters love.', 220.00, 440.00, 120, 'user/images/Pro1.png', 1, 1, '2022-05-05 10:00:00', '2022-05-05 10:00:00'),
(1, 'Adult Dry Dog Food (3kg)', 'Crunchy kibble with chicken, rice and vegetables. Supports healthy digestion, teeth and a shiny coat.', 2400.00, 3600.00, 40, 'user/images/Pro1.png', 1, 0, '2022-05-05 10:00:00', '2022-05-05 10:00:00'),
(1, 'Grain-Free Cat Food (2kg)', 'High-protein recipe with ocean fish for indoor and outdoor cats of all ages.', 1850.00, 2600.00, 25, 'user/images/Pro1.png', 1, 0, '2022-05-05 10:00:00', '2022-05-05 10:00:00'),
(2, 'Chicken Jerky Treats (200g)', 'Slow-dried chicken breast strips. A single-ingredient reward for training and good behaviour.', 450.00, 650.00, 60, 'user/images/Pro2.png', 1, 1, '2022-05-06 10:00:00', '2022-05-06 10:00:00'),
(2, 'Dental Chew Sticks (10 pack)', 'Daily chews that help reduce plaque and tartar build-up and freshen breath.', 520.00, NULL, 80, 'user/images/Pro2.png', 1, 0, '2022-05-06 10:00:00', '2022-05-06 10:00:00'),
(2, 'Salmon Bites for Cats (100g)', 'Soft, bite-sized salmon treats packed with omega-3 for a healthy coat.', 380.00, 480.00, 50, 'user/images/Pro2.png', 1, 0, '2022-05-06 10:00:00', '2022-05-06 10:00:00'),
(3, 'Red Leather Dog Collar', 'Hand-stitched genuine leather collar with a polished buckle and ID tag. Adjustable for medium dogs.', 1650.00, 3000.00, 15, 'user/images/Pro3.png', 1, 1, '2022-05-07 10:00:00', '2022-05-07 10:00:00'),
(3, 'Reflective Nylon Leash (1.5m)', 'Durable leash with reflective stitching for safer evening walks and a padded handle.', 750.00, 1200.00, 30, 'user/images/Pro3.png', 1, 0, '2022-05-07 10:00:00', '2022-05-07 10:00:00'),
(3, 'Stainless Steel Bowl Set', 'Two rust-resistant bowls on a non-slip base. Dishwasher safe.', 900.00, NULL, 45, 'user/images/Pro3.png', 1, 0, '2022-05-07 10:00:00', '2022-05-07 10:00:00'),
(4, 'Squeaky Plush Bone', 'Soft plush toy with a squeaker inside - perfect for fetch and cuddles.', 350.00, 450.00, 70, 'user/images/Pro4.png', 1, 1, '2022-05-08 10:00:00', '2022-05-08 10:00:00'),
(4, 'Cotton Rope Tug Toy', 'Braided cotton rope for tug-of-war and healthy chewing.', 420.00, NULL, 65, 'user/images/Pro4.png', 1, 0, '2022-05-08 10:00:00', '2022-05-08 10:00:00'),
(4, 'Interactive Feather Wand', 'Telescopic wand with a feather lure to keep indoor cats active and entertained.', 300.00, 400.00, 55, 'user/images/Pro4.png', 1, 0, '2022-05-08 10:00:00', '2022-05-08 10:00:00'),
(5, 'Cedar Wood Dog House', 'Weather-resistant cedar kennel with a raised floor and pitched roof. Fits medium to large dogs.', 12500.00, NULL, 6, 'user/images/Pro5.png', 1, 1, '2022-05-09 10:00:00', '2022-05-09 10:00:00'),
(5, 'Orthopedic Pet Bed (Medium)', 'Memory-foam bed with a removable, washable cover. Great for senior pets.', 3900.00, 4500.00, 12, 'user/images/Pro5.png', 1, 0, '2022-05-09 10:00:00', '2022-05-09 10:00:00'),
(5, 'Cozy Cat Cave', 'Felted wool hideaway that keeps cats warm and gives them a quiet place to nap.', 2600.00, NULL, 10, 'user/images/Pro5.png', 1, 0, '2022-05-09 10:00:00', '2022-05-09 10:00:00');

INSERT INTO pets (name, species, breed, age_months, gender, size, vaccinated, description, adoption_fee, image, status, created_at, updated_at) VALUES
('Goldie', 'dog', 'Golden Retriever', 3, 'female', 'medium', 1, 'A 3 month old Retriever puppy who loves people, belly rubs and chasing tennis balls. Great with children.', 5000.00, 'user/images/dog1.png', 'available', '2022-05-10 10:00:00', '2022-05-10 10:00:00'),
('Duke', 'dog', 'Labrador Retriever', 24, 'male', 'large', 1, 'A 2 year old adult Labrador with a big heart. Calm indoors, loves long walks and swimming, and gets along well with other dogs.', 8000.00, 'user/images/dog2.png', 'available', '2022-05-10 10:00:00', '2022-05-10 10:00:00'),
('Rocky', 'dog', 'Pug', 18, 'male', 'small', 1, 'Pugs may be small but they are as tough as they come - Rocky is a loyal, snoring sweetheart who will happily guard your home and your sofa.', 6500.00, 'user/images/dog3.png', 'available', '2022-05-10 10:00:00', '2022-05-10 10:00:00');

INSERT INTO reviews (user_id, author_name, avatar, rating, body, is_approved, created_at) VALUES
(NULL, 'David Bigglesby', 'user/images/Rev1.png', 5, 'Had an absolute blast with PetSmart. Perhaps the best pet hub in the market. Now I''m a regular customer.', 1, '2022-05-12 10:00:00');
