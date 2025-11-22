-- database.sql
CREATE DATABASE IF NOT EXISTS news_site CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE news_site;

-- authors
CREATE TABLE authors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(150) NOT NULL UNIQUE,
  bio TEXT,
  avatar VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- articles
CREATE TABLE articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  kicker VARCHAR(100),
  excerpt TEXT,
  content LONGTEXT,
  image VARCHAR(255),
  author_id INT,
  published_at DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES authors(id) ON DELETE SET NULL
);

-- tags (simple)
CREATE TABLE tags (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
);

-- article <-> tag link
CREATE TABLE article_tag (
  article_id INT NOT NULL,
  tag_id INT NOT NULL,
  PRIMARY KEY(article_id, tag_id),
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
);

-- simple users table for admin (optional)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) DEFAULT 'editor',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed sample authors, tags, articles
INSERT INTO authors (name, slug, bio) VALUES
('Sofia Martinez','sofia-martinez','Senior fellow in political economy'),
('Dr. Amit Rao','amit-rao','Climate scientist and analyst');

INSERT INTO tags (name) VALUES ('Economy'), ('Global'), ('Climate'), ('Policy');

INSERT INTO articles (title, slug, kicker, excerpt, content, image, author_id, published_at)
VALUES
('Why Globalization Needs Rethinking','why-globalization-needs-rethinking','Opinion',
 'The global economy is at an inflection point. Policymakers must balance integration and resilience.',
 '<p>The era of unquestioned globalization is over. In this essay we examine...</p><h2>Supply chains and resilience</h2><p>Detailed discussion...</p>',
 'https://picsum.photos/1200/700?random=1', 1, '2025-08-15 09:00:00'),
('Climate Policy That Actually Works','climate-policy-that-works','Analysis',
 'How to move beyond slogans to measurable emissions reductions.',
 '<p>Detailed analysis here...</p>',
 'https://picsum.photos/1200/700?random=2', 2, '2025-08-10 09:00:00');

-- link tags
INSERT INTO article_tag (article_id, tag_id) VALUES (1,1),(1,2),(2,3),(2,4);

-- create admin user (password: admin123) - use password_hash in PHP to create
INSERT INTO users (username, password_hash, role) VALUES ('admin', '$2y$10$replace_with_real_hash','admin');
