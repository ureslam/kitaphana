-- «Ұлпан» романының авторын түзету (phpMyAdmin → Import). Қайта орындаса да зиян жоқ.
USE kitaphana;
UPDATE books SET author = 'Ғабит Мүсірепов', keyword = 'роман' WHERE title = 'Ұлпан';
