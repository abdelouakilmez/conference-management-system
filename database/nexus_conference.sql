-- =====================================================================
--  NEXUS Conference Management System — MySQL database
--  Import this file in phpMyAdmin (Import tab) or with:
--      mysql -u root -p < database/nexus_conference.sql
--  Compatible with MySQL 8.0+ and MariaDB 10.4+ (XAMPP).
--
--  No organizer account is created here on purpose (no default password).
--  After importing, open  http://localhost/nexus/setup.php  once to create
--  the first organizer account with a password of your choice.
-- =====================================================================

-- The file is UTF-8 (it contains characters such as "·")
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS nexus_conference
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE nexus_conference;

-- Drop in reverse dependency order so the script can be re-imported.
DROP TABLE IF EXISTS inscription_sessions;
DROP TABLE IF EXISTS inscriptions;
DROP TABLE IF EXISTS programme;
DROP TABLE IF EXISTS intervenants;
DROP TABLE IF EXISTS messages_contact;
DROP TABLE IF EXISTS organisateurs;
DROP TABLE IF EXISTS conference_info;

-- ---------------------------------------------------------------------
-- conference_info : one single row (id = 1) with the general information
-- Text lists (objectives, audience, topics) are stored one item per line.
-- NULL dates / coordinates / capacity mean "To Be Announced" / "not set".
-- ---------------------------------------------------------------------
CREATE TABLE conference_info (
    id              TINYINT UNSIGNED NOT NULL DEFAULT 1,
    title           VARCHAR(150)  NOT NULL,
    theme           VARCHAR(255)  NOT NULL,
    description     TEXT          NOT NULL,
    context         TEXT          NULL,
    objectives      TEXT          NULL,
    target_audience TEXT          NULL,
    topics          TEXT          NULL,
    start_date      DATETIME      NULL,
    end_date        DATE          NULL,
    venue_name      VARCHAR(150)  NOT NULL DEFAULT 'To Be Announced',
    address         VARCHAR(255)  NOT NULL DEFAULT 'To Be Announced',
    latitude        DECIMAL(9,6)  NULL,
    longitude       DECIMAL(9,6)  NULL,
    capacity        INT UNSIGNED  NULL,
    contact_email   VARCHAR(150)  NULL,
    contact_phone   VARCHAR(30)   NULL,
    facebook_url    VARCHAR(255)  NULL,
    instagram_url   VARCHAR(255)  NULL,
    linkedin_url    VARCHAR(255)  NULL,
    x_url           VARCHAR(255)  NULL,
    updated_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT chk_conference_single_row CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- organisateurs : members of the organizing team shown on the website.
-- A member may also have an organizer-area account (email + password_hash).
-- Members without a password simply cannot log in.
-- ---------------------------------------------------------------------
CREATE TABLE organisateurs (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name     VARCHAR(120) NOT NULL,
    role          VARCHAR(120) NOT NULL,
    institution   VARCHAR(150) NOT NULL DEFAULT 'To Be Announced',
    photo         VARCHAR(255) NULL,
    display_order SMALLINT     NOT NULL DEFAULT 0,
    email         VARCHAR(150) NULL,
    password_hash VARCHAR(255) NULL,
    last_login    DATETIME     NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_organisateurs_email (email),
    KEY idx_organisateurs_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- intervenants : speakers
-- ---------------------------------------------------------------------
CREATE TABLE intervenants (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name     VARCHAR(120) NOT NULL,
    affiliation   VARCHAR(150) NULL,
    talk_topic    VARCHAR(200) NOT NULL,
    bio           TEXT         NOT NULL,
    photo         VARCHAR(255) NULL,
    display_order SMALLINT     NOT NULL DEFAULT 0,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_intervenants_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- programme : sessions. day_number = 1 for the first conference day, etc.
-- The calendar date of each day is computed from conference_info.start_date.
-- If a speaker is deleted, the session stays and speaker_id becomes NULL.
-- ---------------------------------------------------------------------
CREATE TABLE programme (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    day_number   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    start_time   TIME         NOT NULL,
    end_time     TIME         NOT NULL,
    title        VARCHAR(200) NOT NULL,
    description  TEXT         NULL,
    session_type ENUM('keynote','talk','workshop','panel','break','other') NOT NULL DEFAULT 'talk',
    room         VARCHAR(100) NOT NULL DEFAULT 'To Be Announced',
    speaker_id   INT UNSIGNED NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_programme_day_time (day_number, start_time),
    CONSTRAINT fk_programme_speaker FOREIGN KEY (speaker_id)
        REFERENCES intervenants (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_programme_times CHECK (end_time > start_time),
    CONSTRAINT chk_programme_day CHECK (day_number BETWEEN 1 AND 14)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- inscriptions : registrations
-- status 'waitlist' is used by the bonus automatic waiting list.
-- Remaining places = capacity - (confirmed + pending).
-- ---------------------------------------------------------------------
CREATE TABLE inscriptions (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    last_name        VARCHAR(80)  NOT NULL,
    first_name       VARCHAR(80)  NOT NULL,
    email            VARCHAR(150) NOT NULL,
    phone            VARCHAR(30)  NOT NULL,
    organization     VARCHAR(150) NOT NULL,
    category         ENUM('student','professional','academic') NOT NULL,
    certificate_path VARCHAR(255) NULL,
    status           ENUM('pending','confirmed','rejected','waitlist') NOT NULL DEFAULT 'pending',
    terms_accepted   TINYINT(1)   NOT NULL DEFAULT 0,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inscriptions_email (email),
    KEY idx_inscriptions_status (status),
    KEY idx_inscriptions_category (category),
    KEY idx_inscriptions_created (created_at),
    CONSTRAINT chk_inscriptions_terms CHECK (terms_accepted = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- inscription_sessions : desired sessions of each registration (N..N)
-- ---------------------------------------------------------------------
CREATE TABLE inscription_sessions (
    inscription_id INT UNSIGNED NOT NULL,
    programme_id   INT UNSIGNED NOT NULL,
    PRIMARY KEY (inscription_id, programme_id),
    KEY idx_inscription_sessions_programme (programme_id),
    CONSTRAINT fk_is_inscription FOREIGN KEY (inscription_id)
        REFERENCES inscriptions (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_is_programme FOREIGN KEY (programme_id)
        REFERENCES programme (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- messages_contact : messages sent with the contact form
-- ---------------------------------------------------------------------
CREATE TABLE messages_contact (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(120) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    subject    VARCHAR(200) NOT NULL,
    message    TEXT         NOT NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_messages_read (is_read, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  Initial data
--  Venue, contact details, team roles, gallery and a 3-day program provided
--  by the team. The speakers are sample profiles (fictional people) so the
--  site can be demonstrated: replace them in the dashboard when the real
--  speakers are confirmed. Everything can be edited in the dashboard.
-- =====================================================================

INSERT INTO conference_info
    (id, title, theme, description, context, objectives, target_audience, topics,
     start_date, end_date, venue_name, address, latitude, longitude, capacity,
     contact_email, contact_phone, facebook_url, instagram_url, linkedin_url)
VALUES (
    1,
    'NEXUS Conference',
    'Science · Technology · Innovation',
    'NEXUS brings together students, researchers and professionals to share knowledge, exchange ideas and discover new technologies.',
    'Technology is changing the way we learn, work and communicate. NEXUS provides a place where participants can discover recent developments, exchange experiences and discuss challenges in the world of science and technology.',
    'Share scientific knowledge and new research.\nEncourage innovation and creative thinking.\nConnect students, researchers and professionals.\nSupport learning and cooperation between participants.',
    'University students\nTeachers and academic researchers\nTechnology professionals\nPeople interested in science and innovation',
    'Artificial Intelligence\nCybersecurity\nSoftware Engineering\nData Science\nCloud Computing and DevOps\nInternet of Things and Smart Cities\nNew Technologies and Innovation',
    '2026-12-10 08:00:00', '2026-12-12',
    'University Constantine 2 – Abdelhamid Mehri',
    'Nouvelle Ville Ali Mendjeli, Constantine 25000, Algeria',
    36.247882, 6.569765,
    200,
    'conference@nexus.dz',
    '+213553189213',
    'https://www.facebook.com/universiteconstantine2/',
    'https://www.instagram.com/universite_abdelhamid_mehri_2/',
    'https://www.linkedin.com/company/university-abdelhamid-mehri-constantine-2'
);

-- Organizing team (roles from the original team page). Accounts are created with setup.php.
INSERT INTO organisateurs (full_name, role, institution, photo, display_order) VALUES
    ('Abdallah Larouk', 'Conference Chair', 'Faculty of NTIC, University Constantine 2 – Abdelhamid Mehri', 'assets/images/team/image.jpg', 1),
    ('Ahmed Moatez Achour BouAkkaz', 'Program Coordinator', 'Faculty of NTIC, University Constantine 2 – Abdelhamid Mehri', 'assets/images/team/ahmed.jpg', 2),
    ('Aymen Abdelouakil Mezouri', 'Technical Coordinator', 'Faculty of NTIC, University Constantine 2 – Abdelhamid Mehri', 'assets/images/team/aymen.jpg', 3);

-- Speakers: sample profiles (fictional people). Edit them in the dashboard.
INSERT INTO intervenants (id, full_name, affiliation, talk_topic, bio, display_order) VALUES
    (1, 'Prof. Nadia Bensalem', 'Professor of Artificial Intelligence', 'Trustworthy AI for real-world applications', 'Nadia Bensalem teaches machine learning and leads research on explainable and reliable AI systems. Her work focuses on bringing AI models from the research lab to healthcare, education and industry.', 1),
    (2, 'Dr. Karim Haddad', 'Cybersecurity researcher', 'Cybersecurity in the age of AI: threats and defences', 'Karim Haddad works on network security, intrusion detection and the security of AI-based systems. He trains students and companies in ethical hacking and incident response.', 2),
    (3, 'Dr. Sarah Meziani', 'Data scientist and lecturer', 'From raw data to insights with Python', 'Sarah Meziani specialises in data analysis, visualisation and machine learning with Python. She has supervised many student projects using open data.', 3),
    (4, 'Eng. Yacine Boudiaf', 'Software engineer, cloud and DevOps', 'Building and deploying modern web applications', 'Yacine Boudiaf designs scalable web platforms and automates their deployment with containers and CI/CD pipelines. He enjoys sharing good software engineering practices with students.', 4),
    (5, 'Prof. Leila Cherif', 'Professor of Embedded Systems and IoT', 'Internet of Things and smart cities', 'Leila Cherif researches connected sensors, embedded systems and smart-city services such as energy monitoring and intelligent transport.', 5),
    (6, 'Dr. Mehdi Saadi', 'Researcher in natural language processing', 'Large language models in education and research', 'Mehdi Saadi studies natural language processing, including Arabic language technologies, and the responsible use of large language models in universities.', 6);

-- Three-day program.
INSERT INTO programme (id, day_number, start_time, end_time, title, description, session_type, room, speaker_id) VALUES
    (1, 1, '09:00:00', '09:30:00', 'Opening Ceremony', 'Welcome speech by the organizing committee and presentation of the conference.', 'other', 'Main Auditorium', NULL),
    (2, 1, '09:30:00', '10:30:00', 'Opening Keynote: Trustworthy AI for Real-World Applications', 'How to build AI systems that are reliable, explainable and useful outside the lab.', 'keynote', 'Main Auditorium', 1),
    (3, 1, '10:30:00', '11:00:00', 'Coffee Break', NULL, 'break', 'Main Hall', NULL),
    (4, 1, '11:00:00', '12:30:00', 'Research Track: Artificial Intelligence and Machine Learning', 'Short presentations of research papers on machine learning, computer vision and language models.', 'talk', 'Room A', 6),
    (5, 1, '14:00:00', '16:00:00', 'Workshop: Data Science with Python', 'Hands-on session: cleaning, analysing and visualising a real open dataset. Bring your laptop.', 'workshop', 'Computer Lab 1', 3),
    (6, 2, '09:30:00', '10:30:00', 'Keynote: Cybersecurity in the Age of AI', 'New attacks made possible by AI, and how defenders can use AI to protect systems.', 'keynote', 'Main Auditorium', 2),
    (7, 2, '11:00:00', '12:30:00', 'Research Track: Cybersecurity and Privacy', 'Research talks on network security, cryptography and personal data protection.', 'talk', 'Room A', 2),
    (8, 2, '14:00:00', '15:30:00', 'Panel: New Technologies and Innovation in Algeria', 'Researchers and engineers discuss start-ups, digital transformation and opportunities for students.', 'panel', 'Main Auditorium', 5),
    (9, 3, '15:30:00', '16:30:00', 'Awards and Closing Ceremony', 'Best paper, best poster and hackathon awards, followed by the closing speech.', 'other', 'Main Auditorium', NULL),
    (10, 1, '12:30:00', '14:00:00', 'Lunch Break', NULL, 'break', 'University Restaurant', NULL),
    (11, 1, '16:15:00', '17:30:00', 'Poster Session: Student Research Projects', 'Students present their research and graduation projects on posters.', 'other', 'Exhibition Hall', NULL),
    (12, 2, '10:30:00', '11:00:00', 'Coffee Break', NULL, 'break', 'Main Hall', NULL),
    (13, 2, '12:30:00', '14:00:00', 'Lunch Break', NULL, 'break', 'University Restaurant', NULL),
    (14, 2, '15:45:00', '17:30:00', 'Workshop: Deploying a Web Application to the Cloud', 'Containers, continuous integration and deployment of a PHP/MySQL application.', 'workshop', 'Computer Lab 1', 4),
    (15, 3, '09:30:00', '10:30:00', 'Keynote: Internet of Things and Smart Cities', 'Sensors, data and services that make cities more efficient and sustainable.', 'keynote', 'Main Auditorium', 5),
    (16, 3, '10:30:00', '11:00:00', 'Coffee Break', NULL, 'break', 'Main Hall', NULL),
    (17, 3, '11:00:00', '12:30:00', 'Research Track: Software Engineering and Web Technologies', 'Talks on software quality, testing, web development and agile methods.', 'talk', 'Room B', 4),
    (18, 3, '12:30:00', '14:00:00', 'Lunch Break', NULL, 'break', 'University Restaurant', NULL),
    (19, 3, '14:00:00', '15:30:00', 'Hackathon Final: Student Project Pitches', 'Hackathon teams present their prototypes to the jury.', 'other', 'Main Auditorium', NULL);
