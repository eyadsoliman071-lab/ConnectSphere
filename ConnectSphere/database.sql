CREATE DATABASE IF NOT EXISTS connectsphere CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE connectsphere;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS reactions;
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS group_members;
DROP TABLE IF EXISTS groups_table;
DROP TABLE IF EXISTS friendships;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  bio VARCHAR(500) NULL,
  profile_photo VARCHAR(255) NULL,
  joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_username CHECK (username REGEXP '^[A-Za-z0-9_]{3,30}$')
) ENGINE=InnoDB;

CREATE TABLE friendships (
  friendship_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_id INT UNSIGNED NOT NULL,
  addressee_id INT UNSIGNED NOT NULL,
  status ENUM('Pending','Accepted','Declined') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  responded_at TIMESTAMP NULL,
  CONSTRAINT uq_friend_pair UNIQUE (requester_id, addressee_id),
  CONSTRAINT chk_not_self CHECK (requester_id <> addressee_id),
  CONSTRAINT fk_friend_requester FOREIGN KEY (requester_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_friend_addressee FOREIGN KEY (addressee_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE groups_table (
  group_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(500) NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_group_creator FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE group_members (
  group_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  role ENUM('Admin','Member') NOT NULL DEFAULT 'Member',
  joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (group_id, user_id),
  CONSTRAINT fk_gm_group FOREIGN KEY (group_id) REFERENCES groups_table(group_id) ON DELETE CASCADE,
  CONSTRAINT fk_gm_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE posts (
  post_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  group_id INT UNSIGNED NULL,
  body TEXT NULL,
  image_path VARCHAR(255) NULL,
  visibility ENUM('Public','Friends Only') NOT NULL DEFAULT 'Public',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_post_content CHECK (body IS NOT NULL OR image_path IS NOT NULL),
  CONSTRAINT fk_post_author FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_post_group FOREIGN KEY (group_id) REFERENCES groups_table(group_id) ON DELETE CASCADE,
  INDEX idx_posts_created (created_at),
  INDEX idx_posts_author (user_id, created_at),
  INDEX idx_posts_group (group_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE comments (
  comment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body VARCHAR(2000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_comment_post FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
  CONSTRAINT fk_comment_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_comments_post (post_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE reactions (
  reaction_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  reaction_type ENUM('Like','Love','Insightful') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_user_post_reaction UNIQUE (user_id, post_id),
  CONSTRAINT fk_reaction_post FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
  CONSTRAINT fk_reaction_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Demo accounts. Password for all demo accounts: password
INSERT INTO users (full_name, username, email, password_hash, bio) VALUES
('Maya Hassan','maya_h','maya@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Coffee, books, and good conversations.'),
('Omar Ali','omar_a','omar@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Computer science student.'),
('Nour Samir','nour_s','nour@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Learning something new every day.'),
('Adam Mostafa','adam_m','adam@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Photography and travel.');

INSERT INTO friendships (requester_id, addressee_id, status, responded_at) VALUES
(1,2,'Accepted',NOW()),(1,3,'Pending',NULL),(2,4,'Accepted',NOW());

INSERT INTO posts (user_id, body, visibility) VALUES
(1,'Welcome to ConnectSphere! This is my first post.','Public'),
(2,'Working on my database project today.','Friends Only'),
(3,'What are you learning this week?','Public'),
(4,'A little reminder to keep creating.','Public');

INSERT INTO comments (post_id,user_id,body) VALUES
(1,2,'Welcome! Great to have you here.'),
(1,3,'Looking forward to connecting!'),
(3,1,'Practicing SQL joins and normalization.');

INSERT INTO reactions (post_id,user_id,reaction_type) VALUES
(1,2,'Like'),(1,3,'Love'),(3,1,'Insightful');

INSERT INTO groups_table (name,description,created_by) VALUES
('Database Learners','Share SQL tips, ERD designs, and database questions.',1),
('AI & Technology','News and discussions about AI and software.',2);

INSERT INTO group_members (group_id,user_id,role) VALUES
(1,1,'Admin'),(1,2,'Member'),(1,3,'Member'),(2,2,'Admin'),(2,4,'Member');

INSERT INTO posts (user_id,group_id,body,visibility) VALUES
(2,1,'What is your favorite way to practice JOIN queries?','Public'),
(4,2,'Welcome to our AI & Technology group!','Public');
