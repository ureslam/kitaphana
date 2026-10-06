-- Аккаунттар мен "Менің кітаптарым" бөлімі үшін дерекқорды жаңарту.
-- Мұны бір рет phpMyAdmin-нің "SQL" қойындысында орындаңыз
-- (schema.sql-ды алдын ала орындап қойған соң).

USE kitaphana;

-- 1) Мүшелерге құпия сөз өрісін қосу (тіркелгеннен кейін кіру үшін).
--    Ескерту: бұл ALTER-ді тек БІР РЕТ орындаңыз. Қайта орындасаңыз,
--    "Duplicate column" қатесі шығады — бұл қалыпты, өрiс бұрыннан бар дегені.
ALTER TABLE members
  ADD COLUMN password_hash VARCHAR(255) NOT NULL DEFAULT '' AFTER email;

-- 2) Әр оқырманның әр кітап бойынша жеке оқу мәртебесі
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

-- 3) catalog-pl.html бетінде көрсетілген, бірақ books кестесінде жоқ
--    кітаптарды қосамыз (тек PL бөлімінде 9 кітап тұр, ал дерекқорда 4-еуі
--    ғана бар еді). Осылай "Менің кітаптарым" беті де толық тізім көрсетеді.
INSERT INTO books (category_code, title, author, price, keyword) VALUES
('PL', 'Ақбілек', 'Жүсіпбек Аймауытов', 3500, 'роман'),
('PL', 'Көшпенділер', 'Ілияс Есенберлин', 6000, 'тарихи трилогия'),
('PL', 'Махаббат, қызық мол жылдар', 'Әзілхан Нұршайықов', 4200, 'роман'),
('PL', 'Ұшқан ұя', 'Бауыржан Момышұлы', 3000, 'мемуар'),
('PL', 'Шұғаның белгісі', 'Бейімбет Майлин', 2800, 'повесть');
