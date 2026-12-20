CREATE TABLE IF NOT EXISTS article (
  id INT NOT NULL AUTO_INCREMENT,
  judul VARCHAR(255) NOT NULL,
  isi TEXT NOT NULL,
  gambar VARCHAR(255) NOT NULL DEFAULT '',
  tanggal DATETIME NOT NULL,
  username VARCHAR(50) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_article_tanggal (tanggal),
  KEY idx_article_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;