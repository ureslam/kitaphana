-- 1) Әкімші бағанын қосу (admin-books.php оны өзі де қосады, бірақ қолмен де болады)
ALTER TABLE members ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0;

-- 2) Өзіңізді әкімші ету: телефон нөмірін өзіңіздікіне ауыстырыңыз
UPDATE members SET is_admin = 1 WHERE phone = '+7 700 000 00 00';
