-- =====================================================================
--  Cinema Ticket Booking System - demo data
--  Import AFTER schema.sql:   mysql -u root cinema < seed.sql
--  Showtimes are generated relative to CURDATE(), so they are always in
--  the future whenever you import this file.
-- =====================================================================
USE cinema;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE payment_event;
TRUNCATE TABLE notification;
TRUNCATE TABLE ticket;
TRUNCATE TABLE payment;
TRUNCATE TABLE booking_seat;
TRUNCATE TABLE booking;
TRUNCATE TABLE coupon;
TRUNCATE TABLE showtime;
TRUNCATE TABLE movie_genre;
TRUNCATE TABLE movie;
TRUNCATE TABLE seat;
TRUNCATE TABLE hall;
TRUNCATE TABLE `user`;
TRUNCATE TABLE branch;
TRUNCATE TABLE cinema;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO cinema (cinema_id, name) VALUES (1, 'Cairo Cinema Group');

INSERT INTO branch (branch_id, cinema_id, name, city, address, phone, active) VALUES
  (1, 1, 'Downtown', 'Cairo', '12 Talaat Harb Street, Cairo', '0223456789', 1),
  (2, 1, 'Pyramids', 'Giza', 'Mall of Egypt, 6th of October, Giza', '0238765432', 1);

INSERT INTO hall (hall_id, branch_id, name) VALUES
  (1, 1, 'Hall 1'), (2, 1, 'Hall 2'), (3, 2, 'Hall 1'), (4, 2, 'Hall 2');

-- Seat layout: rows A-E, 10 seats per row, aisle after seat 5,
-- rows A and B are VIP. Seat E9 of hall 1 is blocked (broken).
INSERT INTO seat (hall_id, row_label, seat_number, type, aisle_after, blocked) VALUES
  (1, 'A', 1, 'VIP', 0, 0),
  (1, 'A', 2, 'VIP', 0, 0),
  (1, 'A', 3, 'VIP', 0, 0),
  (1, 'A', 4, 'VIP', 0, 0),
  (1, 'A', 5, 'VIP', 1, 0),
  (1, 'A', 6, 'VIP', 0, 0),
  (1, 'A', 7, 'VIP', 0, 0),
  (1, 'A', 8, 'VIP', 0, 0),
  (1, 'A', 9, 'VIP', 0, 0),
  (1, 'A', 10, 'VIP', 0, 0),
  (1, 'B', 1, 'VIP', 0, 0),
  (1, 'B', 2, 'VIP', 0, 0),
  (1, 'B', 3, 'VIP', 0, 0),
  (1, 'B', 4, 'VIP', 0, 0),
  (1, 'B', 5, 'VIP', 1, 0),
  (1, 'B', 6, 'VIP', 0, 0),
  (1, 'B', 7, 'VIP', 0, 0),
  (1, 'B', 8, 'VIP', 0, 0),
  (1, 'B', 9, 'VIP', 0, 0),
  (1, 'B', 10, 'VIP', 0, 0),
  (1, 'C', 1, 'Standard', 0, 0),
  (1, 'C', 2, 'Standard', 0, 0),
  (1, 'C', 3, 'Standard', 0, 0),
  (1, 'C', 4, 'Standard', 0, 0),
  (1, 'C', 5, 'Standard', 1, 0),
  (1, 'C', 6, 'Standard', 0, 0),
  (1, 'C', 7, 'Standard', 0, 0),
  (1, 'C', 8, 'Standard', 0, 0),
  (1, 'C', 9, 'Standard', 0, 0),
  (1, 'C', 10, 'Standard', 0, 0),
  (1, 'D', 1, 'Standard', 0, 0),
  (1, 'D', 2, 'Standard', 0, 0),
  (1, 'D', 3, 'Standard', 0, 0),
  (1, 'D', 4, 'Standard', 0, 0),
  (1, 'D', 5, 'Standard', 1, 0),
  (1, 'D', 6, 'Standard', 0, 0),
  (1, 'D', 7, 'Standard', 0, 0),
  (1, 'D', 8, 'Standard', 0, 0),
  (1, 'D', 9, 'Standard', 0, 0),
  (1, 'D', 10, 'Standard', 0, 0),
  (1, 'E', 1, 'Standard', 0, 0),
  (1, 'E', 2, 'Standard', 0, 0),
  (1, 'E', 3, 'Standard', 0, 0),
  (1, 'E', 4, 'Standard', 0, 0),
  (1, 'E', 5, 'Standard', 1, 0),
  (1, 'E', 6, 'Standard', 0, 0),
  (1, 'E', 7, 'Standard', 0, 0),
  (1, 'E', 8, 'Standard', 0, 0),
  (1, 'E', 9, 'Standard', 0, 1),
  (1, 'E', 10, 'Standard', 0, 0),
  (2, 'A', 1, 'VIP', 0, 0),
  (2, 'A', 2, 'VIP', 0, 0),
  (2, 'A', 3, 'VIP', 0, 0),
  (2, 'A', 4, 'VIP', 0, 0),
  (2, 'A', 5, 'VIP', 1, 0),
  (2, 'A', 6, 'VIP', 0, 0),
  (2, 'A', 7, 'VIP', 0, 0),
  (2, 'A', 8, 'VIP', 0, 0),
  (2, 'A', 9, 'VIP', 0, 0),
  (2, 'A', 10, 'VIP', 0, 0),
  (2, 'B', 1, 'VIP', 0, 0),
  (2, 'B', 2, 'VIP', 0, 0),
  (2, 'B', 3, 'VIP', 0, 0),
  (2, 'B', 4, 'VIP', 0, 0),
  (2, 'B', 5, 'VIP', 1, 0),
  (2, 'B', 6, 'VIP', 0, 0),
  (2, 'B', 7, 'VIP', 0, 0),
  (2, 'B', 8, 'VIP', 0, 0),
  (2, 'B', 9, 'VIP', 0, 0),
  (2, 'B', 10, 'VIP', 0, 0),
  (2, 'C', 1, 'Standard', 0, 0),
  (2, 'C', 2, 'Standard', 0, 0),
  (2, 'C', 3, 'Standard', 0, 0),
  (2, 'C', 4, 'Standard', 0, 0),
  (2, 'C', 5, 'Standard', 1, 0),
  (2, 'C', 6, 'Standard', 0, 0),
  (2, 'C', 7, 'Standard', 0, 0),
  (2, 'C', 8, 'Standard', 0, 0),
  (2, 'C', 9, 'Standard', 0, 0),
  (2, 'C', 10, 'Standard', 0, 0),
  (2, 'D', 1, 'Standard', 0, 0),
  (2, 'D', 2, 'Standard', 0, 0),
  (2, 'D', 3, 'Standard', 0, 0),
  (2, 'D', 4, 'Standard', 0, 0),
  (2, 'D', 5, 'Standard', 1, 0),
  (2, 'D', 6, 'Standard', 0, 0),
  (2, 'D', 7, 'Standard', 0, 0),
  (2, 'D', 8, 'Standard', 0, 0),
  (2, 'D', 9, 'Standard', 0, 0),
  (2, 'D', 10, 'Standard', 0, 0),
  (2, 'E', 1, 'Standard', 0, 0),
  (2, 'E', 2, 'Standard', 0, 0),
  (2, 'E', 3, 'Standard', 0, 0),
  (2, 'E', 4, 'Standard', 0, 0),
  (2, 'E', 5, 'Standard', 1, 0),
  (2, 'E', 6, 'Standard', 0, 0),
  (2, 'E', 7, 'Standard', 0, 0),
  (2, 'E', 8, 'Standard', 0, 0),
  (2, 'E', 9, 'Standard', 0, 0),
  (2, 'E', 10, 'Standard', 0, 0),
  (3, 'A', 1, 'VIP', 0, 0),
  (3, 'A', 2, 'VIP', 0, 0),
  (3, 'A', 3, 'VIP', 0, 0),
  (3, 'A', 4, 'VIP', 0, 0),
  (3, 'A', 5, 'VIP', 1, 0),
  (3, 'A', 6, 'VIP', 0, 0),
  (3, 'A', 7, 'VIP', 0, 0),
  (3, 'A', 8, 'VIP', 0, 0),
  (3, 'A', 9, 'VIP', 0, 0),
  (3, 'A', 10, 'VIP', 0, 0),
  (3, 'B', 1, 'VIP', 0, 0),
  (3, 'B', 2, 'VIP', 0, 0),
  (3, 'B', 3, 'VIP', 0, 0),
  (3, 'B', 4, 'VIP', 0, 0),
  (3, 'B', 5, 'VIP', 1, 0),
  (3, 'B', 6, 'VIP', 0, 0),
  (3, 'B', 7, 'VIP', 0, 0),
  (3, 'B', 8, 'VIP', 0, 0),
  (3, 'B', 9, 'VIP', 0, 0),
  (3, 'B', 10, 'VIP', 0, 0),
  (3, 'C', 1, 'Standard', 0, 0),
  (3, 'C', 2, 'Standard', 0, 0),
  (3, 'C', 3, 'Standard', 0, 0),
  (3, 'C', 4, 'Standard', 0, 0),
  (3, 'C', 5, 'Standard', 1, 0),
  (3, 'C', 6, 'Standard', 0, 0),
  (3, 'C', 7, 'Standard', 0, 0),
  (3, 'C', 8, 'Standard', 0, 0),
  (3, 'C', 9, 'Standard', 0, 0),
  (3, 'C', 10, 'Standard', 0, 0),
  (3, 'D', 1, 'Standard', 0, 0),
  (3, 'D', 2, 'Standard', 0, 0),
  (3, 'D', 3, 'Standard', 0, 0),
  (3, 'D', 4, 'Standard', 0, 0),
  (3, 'D', 5, 'Standard', 1, 0),
  (3, 'D', 6, 'Standard', 0, 0),
  (3, 'D', 7, 'Standard', 0, 0),
  (3, 'D', 8, 'Standard', 0, 0),
  (3, 'D', 9, 'Standard', 0, 0),
  (3, 'D', 10, 'Standard', 0, 0),
  (3, 'E', 1, 'Standard', 0, 0),
  (3, 'E', 2, 'Standard', 0, 0),
  (3, 'E', 3, 'Standard', 0, 0),
  (3, 'E', 4, 'Standard', 0, 0),
  (3, 'E', 5, 'Standard', 1, 0),
  (3, 'E', 6, 'Standard', 0, 0),
  (3, 'E', 7, 'Standard', 0, 0),
  (3, 'E', 8, 'Standard', 0, 0),
  (3, 'E', 9, 'Standard', 0, 0),
  (3, 'E', 10, 'Standard', 0, 0),
  (4, 'A', 1, 'VIP', 0, 0),
  (4, 'A', 2, 'VIP', 0, 0),
  (4, 'A', 3, 'VIP', 0, 0),
  (4, 'A', 4, 'VIP', 0, 0),
  (4, 'A', 5, 'VIP', 1, 0),
  (4, 'A', 6, 'VIP', 0, 0),
  (4, 'A', 7, 'VIP', 0, 0),
  (4, 'A', 8, 'VIP', 0, 0),
  (4, 'A', 9, 'VIP', 0, 0),
  (4, 'A', 10, 'VIP', 0, 0),
  (4, 'B', 1, 'VIP', 0, 0),
  (4, 'B', 2, 'VIP', 0, 0),
  (4, 'B', 3, 'VIP', 0, 0),
  (4, 'B', 4, 'VIP', 0, 0),
  (4, 'B', 5, 'VIP', 1, 0),
  (4, 'B', 6, 'VIP', 0, 0),
  (4, 'B', 7, 'VIP', 0, 0),
  (4, 'B', 8, 'VIP', 0, 0),
  (4, 'B', 9, 'VIP', 0, 0),
  (4, 'B', 10, 'VIP', 0, 0),
  (4, 'C', 1, 'Standard', 0, 0),
  (4, 'C', 2, 'Standard', 0, 0),
  (4, 'C', 3, 'Standard', 0, 0),
  (4, 'C', 4, 'Standard', 0, 0),
  (4, 'C', 5, 'Standard', 1, 0),
  (4, 'C', 6, 'Standard', 0, 0),
  (4, 'C', 7, 'Standard', 0, 0),
  (4, 'C', 8, 'Standard', 0, 0),
  (4, 'C', 9, 'Standard', 0, 0),
  (4, 'C', 10, 'Standard', 0, 0),
  (4, 'D', 1, 'Standard', 0, 0),
  (4, 'D', 2, 'Standard', 0, 0),
  (4, 'D', 3, 'Standard', 0, 0),
  (4, 'D', 4, 'Standard', 0, 0),
  (4, 'D', 5, 'Standard', 1, 0),
  (4, 'D', 6, 'Standard', 0, 0),
  (4, 'D', 7, 'Standard', 0, 0),
  (4, 'D', 8, 'Standard', 0, 0),
  (4, 'D', 9, 'Standard', 0, 0),
  (4, 'D', 10, 'Standard', 0, 0),
  (4, 'E', 1, 'Standard', 0, 0),
  (4, 'E', 2, 'Standard', 0, 0),
  (4, 'E', 3, 'Standard', 0, 0),
  (4, 'E', 4, 'Standard', 0, 0),
  (4, 'E', 5, 'Standard', 1, 0),
  (4, 'E', 6, 'Standard', 0, 0),
  (4, 'E', 7, 'Standard', 0, 0),
  (4, 'E', 8, 'Standard', 0, 0),
  (4, 'E', 9, 'Standard', 0, 0),
  (4, 'E', 10, 'Standard', 0, 0);

INSERT INTO movie (movie_id, title, description, duration, language, age_rating, poster_url, trailer_url, release_date, status) VALUES
  (1, 'Dune: Part Two', 'Paul Atreides unites with the Fremen to take revenge on the conspirators who destroyed his family, while trying to prevent a terrible future only he can foresee.', 166, 'English', 'PG-13', 'assets/img/posters/poster1.svg', 'https://www.youtube.com/results?search_query=Dune%3A+Part+Two', '2026-11-14', 'NowShowing'),
  (2, 'The Batman', 'A masked vigilante stalks the corrupt streets of Gotham and uncovers a conspiracy that reaches the highest offices of the city.', 176, 'English', 'PG-13', 'assets/img/posters/poster2.svg', 'https://www.youtube.com/results?search_query=The+Batman', '2026-10-02', 'NowShowing'),
  (3, 'Wadi Al-Molook', 'A young Egyptian archaeologist returns to Luxor and finds a family secret buried under the temple where she grew up.', 118, 'Arabic', 'PG', 'assets/img/posters/poster3.svg', 'https://www.youtube.com/results?search_query=Wadi+Al-Molook', '2026-11-27', 'NowShowing'),
  (4, 'Interstellar', 'A team of explorers travels through a wormhole in space in an attempt to ensure humanity''s survival.', 169, 'English', 'PG-13', 'assets/img/posters/poster4.svg', 'https://www.youtube.com/results?search_query=Interstellar', '2027-01-15', 'ComingSoon'),
  (5, 'Spirited Away', 'A ten-year-old girl wanders into a world of spirits and must find the courage to free her parents.', 125, 'Japanese', 'PG', 'assets/img/posters/poster5.svg', 'https://www.youtube.com/results?search_query=Spirited+Away', '2027-01-08', 'ComingSoon'),
  (6, 'Kira & El Gin', 'Cairo 1919: a group of friends joins the national resistance and pays the price for their choices.', 150, 'Arabic', '+12', 'assets/img/posters/poster6.svg', 'https://www.youtube.com/results?search_query=Kira+%26+El+Gin', '2027-01-22', 'ComingSoon');

INSERT INTO movie_genre (movie_id, genre) VALUES
  (1, 'Sci-Fi'), (1, 'Adventure'), (1, 'Drama'), (2, 'Action'), (2, 'Crime'), (2, 'Drama'), (3, 'Drama'), (3, 'Mystery'), (4, 'Sci-Fi'), (4, 'Drama'), (5, 'Animation'), (5, 'Fantasy'), (6, 'Historical'), (6, 'Drama');

INSERT INTO coupon (code, discount_percent, expiry_date, usage_limit, used_count) VALUES
  ('CINEMA10', 10, DATE_ADD(CURDATE(), INTERVAL 90 DAY), 100, 0),
  ('STUDENT25', 25, DATE_ADD(CURDATE(), INTERVAL 90 DAY), 50, 0);

-- Accounts (change the passwords before any real use):
--   admin@cinema.test     / Admin@123      (Administrator)
--   manager@cinema.test   / Manager@123    (Cinema Manager, Downtown)
--   counter@cinema.test   / Counter@123    (Box office employee, Downtown)
--   inspector@cinema.test / Inspector@123  (Ticket inspector, Downtown)
--   customer@cinema.test  / Customer@123   (Customer)
INSERT INTO `user` (name, email, phone, password_hash, role, staff_role, branch_id, active) VALUES
  ('System Administrator', 'admin@cinema.test', '01000000001', '$2y$10$cba1fW7u.HR5Hb8y/u.hQO6qsvzgT5qoLKlyXaoUTe3GOQIgIDcQu', 'Admin', NULL, NULL, 1),
  ('Mona Adel (Cinema Manager)', 'manager@cinema.test', '01000000002', '$2y$10$Val.aUNb7niqhzM2aO.uAe/ePf8Ku7HOUIK4hrqILVZ1f/QB5h9Ki', 'Employee', 'Manager', 1, 1),
  ('Karim Saleh (Box Office)', 'counter@cinema.test', '01000000003', '$2y$10$VgEhFaCJoZcKlAtGYCnwiezsmdoWLq8i4LydBI8W1ouFcY82A6Sx6', 'Employee', 'Counter', 1, 1),
  ('Hassan Fathy (Ticket Inspector)', 'inspector@cinema.test', '01000000004', '$2y$10$5CFUqR42AXXgAiznMfOFBec1MZX4ij5tU5YdNXnIthZ/S0dYaIdf6', 'Employee', 'Inspector', 1, 1),
  ('Omar Khaled', 'customer@cinema.test', '01000000005', '$2y$10$CATxO2f3X3nl7N8gNK3xFOG/tvZk5CofqIUdy02MFzUk/Sj9hpssK', 'Customer', NULL, NULL, 1);

-- Showtimes for the next 7 days: three slots a day in every hall.
-- The modulo picks exactly one now-showing movie per hall/slot, so no two
-- shows overlap and the 20-minute cleaning gap is respected.
INSERT INTO showtime (movie_id, hall_id, start_time, base_price, status)
SELECT m.movie_id, h.hall_id,
       TIMESTAMP(CURDATE() + INTERVAL d.off DAY, t.slot) AS start_time,
       t.price, 'Scheduled'
  FROM movie m
  JOIN (SELECT 1 AS off UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7) d
  JOIN (SELECT MAKETIME(14, 0, 0) AS slot, 120.00 AS price, 1 AS seq
        UNION ALL SELECT MAKETIME(17, 30, 0), 140.00, 2
        UNION ALL SELECT MAKETIME(21, 0, 0), 160.00, 3) t
  JOIN hall h ON h.hall_id IN (SELECT h2.hall_id FROM hall h2 JOIN branch b2 ON b2.branch_id = h2.branch_id WHERE b2.active = 1)
 WHERE m.status = 'NowShowing'
   AND MOD(m.movie_id + h.hall_id + d.off + t.seq, 3) = 0
 ORDER BY d.off, h.hall_id, t.seq;

-- Also schedule the coming-soon movies from day 5 onwards (pre-sales).
INSERT INTO showtime (movie_id, hall_id, start_time, base_price, status)
SELECT m.movie_id, h.hall_id,
       TIMESTAMP(CURDATE() + INTERVAL d.off DAY, MAKETIME(23, 0, 0)), 150.00, 'Scheduled'
  FROM movie m
  JOIN (SELECT 5 AS off UNION ALL SELECT 6 UNION ALL SELECT 7) d
  JOIN hall h ON h.hall_id = 1 + MOD(m.movie_id + d.off, 4)
 WHERE m.status = 'ComingSoon';

SELECT 'Seed data loaded.' AS message,
       (SELECT COUNT(*) FROM movie) AS movies,
       (SELECT COUNT(*) FROM showtime) AS showtimes,
       (SELECT COUNT(*) FROM seat) AS seats;
