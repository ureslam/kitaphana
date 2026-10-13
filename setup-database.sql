-- ============================================================
--  SHANYRAQ — дерекқорды ТОЛЫҚ орнату (бір файл, бір рет орындалады).
--  phpMyAdmin → "Import" қойындысы → осы файлды таңдаңыз → "Go".
--  Алдын ала дерекқор жасаудың қажеті жоқ: файлдың өзі жасайды.
--  Қайта орындаса да зиян жоқ: кітаптар қайталанбайды.
-- ============================================================

CREATE DATABASE IF NOT EXISTS kitaphana CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kitaphana;

-- Бөлімдер (категориялар) кестесі
CREATE TABLE IF NOT EXISTS categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(10) NOT NULL UNIQUE,
  title       VARCHAR(150) NOT NULL,
  description TEXT NULL,
  item_count  VARCHAR(50) DEFAULT '0 басылым'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Кітаптар кестесі
CREATE TABLE IF NOT EXISTS books (
  id          INT AUTO_INCREMENT PRIMARY KEY, 
  category_code VARCHAR(10) NOT NULL,
  title       VARCHAR(200) NOT NULL,
  author      VARCHAR(150) NOT NULL,
  price       INT NOT NULL DEFAULT 0,
  keyword     VARCHAR(100) NULL,
  status      ENUM('available', 'borrowed') DEFAULT 'available',
  UNIQUE KEY uniq_category_title (category_code, title),
  FOREIGN KEY (category_code) REFERENCES categories(code) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Кітапхана мүшелері
CREATE TABLE IF NOT EXISTS members (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(150) NOT NULL,
  phone         VARCHAR(30) NOT NULL UNIQUE,
  email         VARCHAR(150) NULL,
  password_hash VARCHAR(255) NOT NULL DEFAULT '',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Іс-шараларға жазылу
CREATE TABLE IF NOT EXISTS event_registrations (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  event_code  VARCHAR(50) NOT NULL,
  full_name   VARCHAR(150) NOT NULL,
  phone       VARCHAR(30) NOT NULL,
  email       VARCHAR(150) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Оқырмандар жариялайтын кітап сату хабарландырулары
CREATE TABLE IF NOT EXISTS marketplace_listings (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(200) NOT NULL,
  author        VARCHAR(150) NOT NULL,
  book_condition VARCHAR(50) NOT NULL,
  price         INT NOT NULL,
  description   TEXT NULL,
  seller_name   VARCHAR(150) NOT NULL,
  seller_phone  VARCHAR(30) NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status        ENUM('active', 'sold', 'hidden') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- Бөлімдерді толтыру
INSERT INTO categories (code, title, description, item_count) VALUES
('PL', 'Қазақ классикасы', 'Абай, Әуезов, Есенберлин — ұлттық әдебиеттің алтын қоры.', '3 200 басылым'),
('PZ', 'Әлем әдебиеті', 'Аударма романдар мен қазіргі заман прозасы.', '6 800 басылым'),
('D', 'Тарих және мәдениет', 'Дала тарихынан әлемдік өркениеттерге дейін.', '2 100 басылым'),
('Q', 'Ғылым және техника', 'Жаратылыстану, математика, IT бойынша басылымдар.', '1 950 басылым'),
('J', 'Балалар әлемі', 'Ертегілер, суретті кітаптар, оқуды үйрететін басылымдар.', '4 400 басылым'),
('N', 'Өнер және музыка', 'Кескіндеме, сәулет, музыка тарихы туралы альбомдар.', '980 басылым')
ON DUPLICATE KEY UPDATE title=VALUES(title);

-- Кітаптарды толтыру
INSERT IGNORE INTO books (category_code, title, author, price, keyword) VALUES
-- Қазақ классикасы (PL)
('PL', 'Абай жолы', 'Мұхтар Әуезов', 4500, 'эпопея'),
('PL', 'Қан мен тер', 'Әбдіжәміл Нұрпейісов', 3800, 'роман'),
('PL', 'Ұлпан', 'Ілияс Есенберлин', 3200, 'тарихи роман'),
('PL', 'Өлеңдер жинағы', 'Абай Құнанбаев', 2500, 'поэзия'),

-- Әлем әдебиеті (PZ)
('PZ', 'Соғыс және бейбітшілік', 'Лев Толстой', 5200, 'роман-эпопея'),
('PZ', 'Қылмыс пен жаза', 'Федор Достоевский', 3900, 'психологиялық роман'),
('PZ', '1984', 'Джордж Оруэлл', 3400, 'антиутопия'),
('PZ', 'Гарри Поттер және философ тасы', 'Дж. К. Роулинг', 4800, 'фэнтези'),

-- Тарих және мәдениет (D)
('D', 'Көшпенділер', 'Ілияс Есенберлин', 3600, 'тарихи трилогия'),
('D', 'Қазақстан тарихы', 'Мәмбет Қойгелдиев', 2900, 'ғылыми-көпшілік'),
('D', 'Ұлы дала әлемі', 'жинақ', 3100, 'мәдениеттану'),
('D', 'Түркі халықтарының тарихы', 'жинақ', 3300, 'тарих'),

-- Ғылым және техника (Q)
('Q', 'Уақыттың қысқаша тарихы', 'Стивен Хокинг', 4200, 'космология'),
('Q', 'Sapiens: Адамзаттың қысқаша тарихы', 'Юваль Ной Харари', 4600, 'ғылыми-көпшілік'),
('Q', 'Таңдаулы ген', 'Ричард Докинз', 3900, 'биология'),
('Q', 'Өмір 3.0', 'Макс Тегмарк', 4100, 'жасанды интеллект'),

-- Балалар әлемі (J)
('J', 'Кішкентай ханзада', 'Антуан де Сент-Экзюпери', 2800, 'ертегі-философия'),
('J', 'Алтын кілт', 'Алексей Толстой', 2200, 'ертегі'),
('J', 'Алиса ғажайыптар елінде', 'Льюис Кэрролл', 2600, 'фэнтези'),
('J', 'Ертегілер жинағы', 'Ы. Алтынсарин', 1900, 'ертегі'),

-- Өнер және музыка (N)
('N', 'Өнер тарихы', 'Эрнст Гомбрих', 5400, 'өнертану'),
('N', 'Қазақ халық әндері', 'Ахмет Жұбанов', 3300, 'музыкатану'),
('N', 'Әлем сәулет ескерткіштері', 'жинақ', 4700, 'сәулет'),
('N', 'Классикалық музыка әлемі', 'жинақ', 3600, 'музыка');

-- Әр оқырманның әр кітап бойынша оқу мәртебесі
CREATE TABLE IF NOT EXISTS reading_status (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  member_id  INT NOT NULL,
  book_id    INT NOT NULL,
  status     ENUM('оқып жатыр','оқыған жоқ') NOT NULL DEFAULT 'оқыған жоқ',
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_member_book (member_id, book_id),
  FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
  FOREIGN KEY (book_id)   REFERENCES books(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Қазақ классикасы бөліміне қосымша кітаптар
INSERT IGNORE INTO books (category_code, title, author, price, keyword) VALUES
('PL', 'Ақбілек', 'Жүсіпбек Аймауытов', 3500, 'роман'),
('PL', 'Көшпенділер', 'Ілияс Есенберлин', 6000, 'тарихи трилогия'),
('PL', 'Махаббат, қызық мол жылдар', 'Әзілхан Нұршайықов', 4200, 'роман'),
('PL', 'Ұшқан ұя', 'Бауыржан Момышұлы', 3000, 'мемуар'),
('PL', 'Шұғаның белгісі', 'Бейімбет Майлин', 2800, 'повесть');

-- Онлайн оқуға болатын кітаптар (мәтіндері texts/ папкасында)
INSERT IGNORE INTO books (id, category_code, title, author, price, keyword) VALUES
(101, 'PL', 'Қазақ мақал-мәтелдері', 'халық ауыз әдебиеті', 0, 'мақал-мәтел'),
(102, 'J',  'Эзоп мысалдары',        'Эзоп',                 0, 'мысал'),
(103, 'PL', 'Абай: өмірі мен мұрасы', 'SHANYRAQ редакциясы',  0, 'өмірбаян');
