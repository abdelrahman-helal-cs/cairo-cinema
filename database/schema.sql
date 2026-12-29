-- =====================================================================
--  Cinema Ticket Booking System - database schema
--  MySQL 5.7+ / MariaDB 10.2+ (XAMPP).  Charset utf8mb4, engine InnoDB.
--
--  The tables follow the ERD of the Software Engineering project document:
--  CINEMA, BRANCH, HALL, SEAT, MOVIE, MOVIE_GENRE, SHOWTIME, USER, COUPON,
--  BOOKING, BOOKING_SEAT, PAYMENT, TICKET.
--  Small additions required by the written requirements are marked "(added)".
-- =====================================================================

CREATE DATABASE IF NOT EXISTS cinema CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinema;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payment_event;
DROP TABLE IF EXISTS notification;
DROP TABLE IF EXISTS ticket;
DROP TABLE IF EXISTS payment;
DROP TABLE IF EXISTS booking_seat;
DROP TABLE IF EXISTS booking;
DROP TABLE IF EXISTS coupon;
DROP TABLE IF EXISTS showtime;
DROP TABLE IF EXISTS movie_genre;
DROP TABLE IF EXISTS movie;
DROP TABLE IF EXISTS seat;
DROP TABLE IF EXISTS hall;
DROP TABLE IF EXISTS `user`;
DROP TABLE IF EXISTS branch;
DROP TABLE IF EXISTS cinema;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
CREATE TABLE cinema (
    cinema_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(120) NOT NULL,
    PRIMARY KEY (cinema_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE branch (
    branch_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cinema_id  INT UNSIGNED NOT NULL,
    name       VARCHAR(120) NOT NULL,
    city       VARCHAR(80)  NOT NULL,
    address    VARCHAR(200) NOT NULL,
    phone      VARCHAR(30)  NOT NULL,
    active     TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (branch_id),
    KEY idx_branch_cinema (cinema_id),
    CONSTRAINT fk_branch_cinema FOREIGN KEY (cinema_id) REFERENCES cinema (cinema_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE hall (
    hall_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    branch_id  INT UNSIGNED NOT NULL,
    name       VARCHAR(60)  NOT NULL,
    PRIMARY KEY (hall_id),
    UNIQUE KEY uq_hall_name (branch_id, name),
    CONSTRAINT fk_hall_branch FOREIGN KEY (branch_id) REFERENCES branch (branch_id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE seat (
    seat_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    hall_id     INT UNSIGNED NOT NULL,
    row_label   VARCHAR(3)   NOT NULL,
    seat_number INT          NOT NULL,
    type        ENUM('Standard','VIP') NOT NULL DEFAULT 'Standard',
    aisle_after TINYINT(1)   NOT NULL DEFAULT 0,
    blocked     TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (seat_id),
    UNIQUE KEY uq_seat_position (hall_id, row_label, seat_number),
    CONSTRAINT fk_seat_hall FOREIGN KEY (hall_id) REFERENCES hall (hall_id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE movie (
    movie_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title        VARCHAR(150) NOT NULL,
    description  TEXT         NOT NULL,
    duration     INT          NOT NULL,               -- minutes
    language     VARCHAR(40)  NOT NULL,
    age_rating   VARCHAR(10)  NOT NULL,               -- e.g. PG-13, +12
    poster_url   VARCHAR(255) DEFAULT NULL,
    trailer_url  VARCHAR(255) DEFAULT NULL,
    release_date DATE         DEFAULT NULL,
    status       ENUM('NowShowing','ComingSoon') NOT NULL DEFAULT 'NowShowing', -- (added) requirement 2
    PRIMARY KEY (movie_id),
    KEY idx_movie_status (status)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE movie_genre (
    movie_id INT UNSIGNED NOT NULL,
    genre    VARCHAR(40)  NOT NULL,
    PRIMARY KEY (movie_id, genre),
    CONSTRAINT fk_genre_movie FOREIGN KEY (movie_id) REFERENCES movie (movie_id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE showtime (
    showtime_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    movie_id    INT UNSIGNED NOT NULL,
    hall_id     INT UNSIGNED NOT NULL,
    start_time  DATETIME     NOT NULL,
    base_price  DECIMAL(8,2) NOT NULL,
    status      ENUM('Scheduled','Cancelled','Finished') NOT NULL DEFAULT 'Scheduled',
    PRIMARY KEY (showtime_id),
    KEY idx_showtime_hall (hall_id, start_time),
    KEY idx_showtime_movie (movie_id, start_time),
    CONSTRAINT fk_showtime_movie FOREIGN KEY (movie_id) REFERENCES movie (movie_id),
    CONSTRAINT fk_showtime_hall  FOREIGN KEY (hall_id)  REFERENCES hall (hall_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- All user types share this table and are told apart by role / staff_role.
CREATE TABLE `user` (
    user_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    branch_id      INT UNSIGNED DEFAULT NULL,          -- staff belong to one branch (ERD: BRANCH employs USER)
    name           VARCHAR(120) NOT NULL,
    email          VARCHAR(150) NOT NULL,
    phone          VARCHAR(30)  NOT NULL DEFAULT '',
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('Customer','Employee','Admin') NOT NULL DEFAULT 'Customer',
    staff_role     ENUM('Counter','Inspector','Manager') DEFAULT NULL,
    failed_attempts INT NOT NULL DEFAULT 0,
    locked_until   DATETIME DEFAULT NULL,
    active         TINYINT(1) NOT NULL DEFAULT 1,       -- (added) staff accounts can be disabled
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_user_email (email),
    KEY idx_user_branch (branch_id),
    CONSTRAINT fk_user_branch FOREIGN KEY (branch_id) REFERENCES branch (branch_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE coupon (
    coupon_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code             VARCHAR(30) NOT NULL,
    discount_percent INT NOT NULL,
    expiry_date      DATE NOT NULL,
    usage_limit      INT NOT NULL,
    used_count       INT NOT NULL DEFAULT 0,
    PRIMARY KEY (coupon_id),
    UNIQUE KEY uq_coupon_code (code)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE booking (
    booking_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference         VARCHAR(20) NOT NULL,
    customer_id       INT UNSIGNED DEFAULT NULL,
    employee_id       INT UNSIGNED DEFAULT NULL,      -- counter sale by an employee
    showtime_id       INT UNSIGNED NOT NULL,
    coupon_id         INT UNSIGNED DEFAULT NULL,
    status            ENUM('PendingPayment','PaymentProcessing','Confirmed','Completed','Expired','Cancelled','RefundPending','Refunded') NOT NULL DEFAULT 'PendingPayment',
    total_amount      DECIMAL(10,2) NOT NULL DEFAULT 0,
    hold_expires_at   DATETIME DEFAULT NULL,
    full_refund_allowed TINYINT(1) NOT NULL DEFAULT 0,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME DEFAULT NULL,
    PRIMARY KEY (booking_id),
    UNIQUE KEY uq_booking_reference (reference),
    KEY idx_booking_showtime (showtime_id),
    KEY idx_booking_customer (customer_id),
    KEY idx_booking_status (status),
    CONSTRAINT fk_booking_customer FOREIGN KEY (customer_id) REFERENCES `user` (user_id),
    CONSTRAINT fk_booking_employee FOREIGN KEY (employee_id) REFERENCES `user` (user_id),
    CONSTRAINT fk_booking_showtime FOREIGN KEY (showtime_id) REFERENCES showtime (showtime_id),
    CONSTRAINT fk_booking_coupon   FOREIGN KEY (coupon_id)   REFERENCES coupon (coupon_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- One row per seat in a booking. active_key enforces the design rule:
-- at most one Locked or Sold row per (showtime, seat).
CREATE TABLE booking_seat (
    booking_seat_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id      INT UNSIGNED NOT NULL,
    showtime_id     INT UNSIGNED NOT NULL,
    seat_id         INT UNSIGNED NOT NULL,
    price           DECIMAL(8,2) NOT NULL,
    status          ENUM('Locked','Sold','Released') NOT NULL DEFAULT 'Locked',
    active_key      VARCHAR(40) GENERATED ALWAYS AS (
                        CASE WHEN status IN ('Locked','Sold')
                             THEN CONCAT(showtime_id, '-', seat_id)
                             ELSE NULL END) STORED,
    PRIMARY KEY (booking_seat_id),
    UNIQUE KEY uq_active_seat (active_key),
    KEY idx_bs_booking (booking_id),
    KEY idx_bs_showtime (showtime_id),
    KEY idx_bs_seat (seat_id),
    CONSTRAINT fk_bs_booking  FOREIGN KEY (booking_id)  REFERENCES booking (booking_id) ON DELETE CASCADE,
    CONSTRAINT fk_bs_showtime FOREIGN KEY (showtime_id) REFERENCES showtime (showtime_id),
    CONSTRAINT fk_bs_seat     FOREIGN KEY (seat_id)     REFERENCES seat (seat_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE payment (
    payment_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id    INT UNSIGNED NOT NULL,
    amount        DECIMAL(10,2) NOT NULL,
    method        ENUM('Online','Cash') NOT NULL DEFAULT 'Online',
    status        ENUM('Pending','Success','Failed','RefundPending','Refunded') NOT NULL DEFAULT 'Pending',
    gateway_ref   VARCHAR(80) DEFAULT NULL,
    refund_amount DECIMAL(10,2) DEFAULT NULL,          -- (added) requirement 13
    refunded_at   DATETIME DEFAULT NULL,               -- (added)
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME DEFAULT NULL,
    PRIMARY KEY (payment_id),
    UNIQUE KEY uq_payment_gateway_ref (gateway_ref),
    KEY idx_payment_booking (booking_id),
    CONSTRAINT fk_payment_booking FOREIGN KEY (booking_id) REFERENCES booking (booking_id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Every gateway callback is stored once, so repeated callbacks are processed once.
CREATE TABLE payment_event (
    event_id    VARCHAR(80) NOT NULL,
    gateway_ref VARCHAR(80) NOT NULL,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE ticket (
    ticket_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_seat_id INT UNSIGNED NOT NULL,
    qr_token        VARCHAR(64) NOT NULL,
    status          ENUM('Valid','Used','Cancelled','Expired') NOT NULL DEFAULT 'Valid',
    used_at         DATETIME DEFAULT NULL,
    issued_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ticket_id),
    UNIQUE KEY uq_ticket_seat (booking_seat_id),
    UNIQUE KEY uq_ticket_token (qr_token),
    CONSTRAINT fk_ticket_booking_seat FOREIGN KEY (booking_seat_id) REFERENCES booking_seat (booking_seat_id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Every e-mail / notification the system would send is stored here.
CREATE TABLE notification (
    notification_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED DEFAULT NULL,
    booking_id      INT UNSIGNED DEFAULT NULL,
    channel         VARCHAR(20) NOT NULL DEFAULT 'email',
    subject         VARCHAR(200) NOT NULL,
    body            TEXT NOT NULL,
    sent_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (notification_id),
    KEY idx_notification_user (user_id),
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES `user` (user_id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
