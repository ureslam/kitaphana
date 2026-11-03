-- Санат атауларындағы "????" таңбаларын түзету.
-- phpMyAdmin → kitaphana → SQL бөлімінде орындаңыз.
SET NAMES utf8mb4;
UPDATE categories SET title = 'Қазақ классикасы'   WHERE code = 'PL';
UPDATE categories SET title = 'Әлем әдебиеті'      WHERE code = 'PZ';
UPDATE categories SET title = 'Тарих және мәдениет' WHERE code = 'D';
UPDATE categories SET title = 'Ғылым және техника' WHERE code = 'Q';
UPDATE categories SET title = 'Балалар әлемі'      WHERE code = 'J';
UPDATE categories SET title = 'Өнер және музыка'   WHERE code = 'N';
