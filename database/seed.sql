USE pangankoe_web;

INSERT INTO recipes
  (title, description, instructions, servings, prep_minutes, cook_minutes, estimated_cost_idr, is_premium, is_published)
VALUES
  ('Bubur Ayam Jahe', 'Bubur hangat dengan ayam suwir dan jahe.', JSON_ARRAY('Bilas 60 g beras, lalu masak dengan 450 ml air menggunakan api kecil selama 25–30 menit. Aduk sesekali sampai beras menjadi bubur.', 'Rebus 60 g ayam sampai matang, sekitar 12–15 menit. Angkat, tiriskan, lalu suwir kecil-kecil.', 'Masukkan 3 g jahe yang sudah dimemarkan dan ayam suwir ke dalam bubur. Masak 3 menit lagi, lalu sajikan dengan 3 g daun bawang iris.'), 1, 10, 30, 8000, FALSE, TRUE),
  ('Oatmeal Pisang', 'Sarapan sederhana dari oat dan pisang.', JSON_ARRAY('Masukkan 50 g oat dan 200 ml air ke panci. Masak dengan api kecil 5–7 menit sambil diaduk sampai teksturnya lembut.', 'Kupas dan iris 1 buah pisang. Tuang oatmeal ke mangkuk dan tata irisan pisang di atasnya.'), 1, 5, 8, 4000, FALSE, TRUE),
  ('Nasi Merah Tahu Brokoli', 'Nasi merah dengan tahu dan sayuran.', JSON_ARRAY('Bilas 70 g beras merah, lalu masak dengan air sesuai petunjuk kemasan sampai empuk.', 'Potong 80 g tahu menjadi dadu. Potong kecil 60 g brokoli dan iris tipis 40 g wortel.', 'Tumis 2 g bawang putih cincang hingga harum. Masukkan tahu, wortel, dan sedikit air; masak 4 menit. Tambahkan brokoli dan masak 3–4 menit sampai sayuran matang tetapi tidak hancur.', 'Sajikan tumisan bersama nasi merah.'), 1, 10, 25, 9000, FALSE, TRUE),
  ('Tempe Buncis Tumis', 'Tempe dan buncis ditumis dengan bawang putih.', JSON_ARRAY('Bilas 60 g beras dan masak dengan air sesuai petunjuk kemasan sampai matang.', 'Potong 70 g tempe menjadi dadu kecil dan iris 60 g buncis sepanjang 2–3 cm. Cincang 2 g bawang putih.', 'Tumis bawang putih sampai harum. Masukkan tempe dan masak 4 menit sambil dibalik. Tambahkan buncis dan 2 sendok makan air, lalu masak 5–7 menit sampai buncis empuk.', 'Sajikan tumisan tempe dan buncis bersama nasi.'), 1, 10, 20, 7000, FALSE, TRUE),
  ('Sup Ayam Sayuran', 'Sup ayam dengan kentang dan wortel.', JSON_ARRAY('Potong 70 g ayam menjadi bagian kecil. Rebus dengan 400 ml air selama sekitar 10 menit dan buang buih yang muncul.', 'Potong dadu 50 g kentang dan 50 g wortel. Masukkan ke panci bersama 2 g bawang putih cincang.', 'Masak dengan api kecil 12–15 menit sampai ayam matang dan kentang empuk. Tambahkan air bila kuah terlalu sedikit, lalu koreksi rasa.', 'Sajikan sup selagi hangat.'), 1, 10, 30, 10000, FALSE, TRUE),
  ('Ikan Kembung Pepes', 'Ikan kembung berbumbu yang dikukus.', JSON_ARRAY('Bilas 90 g ikan kembung dan keringkan. Lumuri kedua sisi dengan 2 g kunyit yang dihaluskan; diamkan 10 menit.', 'Letakkan ikan di atas daun pisang, tambahkan 10 g bawang merah iris, lalu bungkus rapat dan sematkan lidi.', 'Kukus selama 20–25 menit sampai ikan matang dan mudah terlepas dari tulangnya. Buka bungkus dengan hati-hati karena uap panas.', 'Sajikan pepes dengan 70 g nasi dan 40 g bayam yang sudah direbus.'), 1, 15, 25, 12000, FALSE, TRUE),
  ('Telur Orak-arik Bayam', 'Telur dan bayam dimasak praktis.', JSON_ARRAY('Bilas 60 g beras dan masak dengan air sesuai petunjuk kemasan sampai matang.', 'Kocok 1 butir telur. Potong 40 g tomat kecil-kecil dan siapkan 40 g bayam yang sudah dicuci.', 'Masak telur di wajan anti lengket sambil diaduk perlahan. Saat telur mulai setengah matang, masukkan tomat dan bayam; masak 2–3 menit sampai telur matang dan bayam layu.', 'Sajikan telur bersama nasi.'), 1, 5, 10, 7000, FALSE, TRUE),
  ('Ubi Kukus Tempe', 'Ubi dan tempe sebagai menu sederhana.', JSON_ARRAY('Kupas dan potong 100 g ubi menjadi beberapa bagian dengan ukuran serupa. Kukus 15–20 menit sampai mudah ditusuk garpu.', 'Potong 60 g tempe menjadi irisan. Panggang di wajan anti lengket 3–4 menit per sisi sampai panas dan kecokelatan.', 'Potong 40 g tomat menjadi irisan. Sajikan ubi dan tempe bersama tomat segar.'), 1, 5, 20, 6000, FALSE, TRUE),
  ('Pepes Tahu Jamur', 'Tahu dan jamur kukus dengan rempah.', JSON_ARRAY('Hancurkan 100 g tahu dengan garpu. Cincang 50 g jamur dan campurkan dengan tahu serta 2 g kunyit.', 'Letakkan campuran di atas daun pisang, lipat hingga tertutup rapat, lalu sematkan lidi.', 'Kukus selama 15–20 menit sampai jamur matang dan bumbu meresap. Buka bungkus dengan hati-hati karena uap panas.'), 1, 12, 20, 6000, FALSE, TRUE),
  ('Nasi Ayam Sayuran', 'Nasi dengan ayam dan sayur tumis.', JSON_ARRAY('Bilas 70 g beras dan masak dengan air sesuai petunjuk kemasan sampai matang.', 'Potong 80 g ayam menjadi dadu kecil. Masak di wajan sampai tidak ada bagian merah muda dan bagian dalam matang sempurna.', 'Iris 40 g wortel dan 40 g kol. Masukkan ke wajan bersama ayam dan 2 sendok makan air; masak 5–7 menit sampai sayuran empuk.', 'Sajikan ayam dan sayuran di atas nasi.'), 1, 10, 25, 10000, FALSE, TRUE),
  ('Yogurt Pisang', 'Yogurt tawar dengan pisang segar.', JSON_ARRAY('Cuci, kupas, lalu iris 1 buah pisang.', 'Tuang 100 g yogurt tawar ke mangkuk. Tambahkan irisan pisang dan sajikan segera dalam keadaan dingin.'), 1, 5, 0, 6000, FALSE, TRUE),
  ('Sayur Lodeh Tahu', 'Sayuran dan tahu dalam kuah santan ringan.', JSON_ARRAY('Potong dadu 50 g tahu dan 40 g wortel. Kupas lalu potong 60 g labu siam ukuran kecil.', 'Didihkan 150 ml air. Masukkan wortel dan labu siam, lalu masak 5–7 menit sampai hampir empuk.', 'Masukkan tahu dan 50 ml santan. Masak dengan api kecil 5 menit sambil diaduk perlahan agar santan tidak pecah.', 'Sajikan hangat. Jika kuah terlalu kental, tambahkan sedikit air.'), 1, 10, 20, 8000, FALSE, TRUE)
ON DUPLICATE KEY UPDATE instructions = VALUES(instructions);

INSERT IGNORE INTO recipe_nutrition
  (recipe_id, calories_kcal, protein_g, carbohydrates_g, fat_g, sugar_g, fiber_g, sodium_mg, calcium_mg, source_name)
SELECT id, 330, 22, 42, 7, 2, 2, 390, 35, 'Perkiraan internal; belum diverifikasi TKPI'
FROM recipes WHERE title = 'Bubur Ayam Jahe'
UNION ALL SELECT id, 280, 8, 54, 4, 13, 6, 65, 24, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Oatmeal Pisang'
UNION ALL SELECT id, 420, 20, 62, 10, 7, 8, 310, 165, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Nasi Merah Tahu Brokoli'
UNION ALL SELECT id, 390, 18, 60, 9, 8, 7, 360, 95, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Tempe Buncis Tumis'
UNION ALL SELECT id, 350, 25, 40, 8, 5, 5, 420, 55, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Sup Ayam Sayuran'
UNION ALL SELECT id, 430, 30, 48, 12, 4, 5, 440, 90, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Ikan Kembung Pepes'
UNION ALL SELECT id, 310, 17, 38, 10, 5, 4, 330, 120, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Telur Orak-arik Bayam'
UNION ALL SELECT id, 340, 16, 55, 7, 9, 8, 250, 85, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Ubi Kukus Tempe'
UNION ALL SELECT id, 280, 18, 24, 11, 5, 5, 300, 180, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Pepes Tahu Jamur'
UNION ALL SELECT id, 500, 30, 66, 10, 7, 6, 460, 75, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Nasi Ayam Sayuran'
UNION ALL SELECT id, 210, 9, 34, 5, 19, 3, 80, 190, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Yogurt Pisang'
UNION ALL SELECT id, 330, 13, 45, 12, 8, 7, 390, 130, 'Perkiraan internal; belum diverifikasi TKPI' FROM recipes WHERE title = 'Sayur Lodeh Tahu';

INSERT IGNORE INTO ingredients (name, normalized_name, default_unit) VALUES
  ('Beras', 'beras', 'g'),
  ('Beras merah', 'beras merah', 'g'),
  ('Ayam', 'ayam', 'g'),
  ('Jahe', 'jahe', 'g'),
  ('Daun bawang', 'daun bawang', 'g'),
  ('Oat', 'oat', 'g'),
  ('Pisang', 'pisang', 'buah'),
  ('Tahu', 'tahu', 'g'),
  ('Brokoli', 'brokoli', 'g'),
  ('Wortel', 'wortel', 'g'),
  ('Bawang putih', 'bawang putih', 'g'),
  ('Tempe', 'tempe', 'g'),
  ('Buncis', 'buncis', 'g'),
  ('Kentang', 'kentang', 'g'),
  ('Ikan kembung', 'ikan kembung', 'g'),
  ('Kunyit', 'kunyit', 'g'),
  ('Telur', 'telur', 'butir'),
  ('Bayam', 'bayam', 'g'),
  ('Tomat', 'tomat', 'g'),
  ('Ubi', 'ubi', 'g'),
  ('Jamur', 'jamur', 'g'),
  ('Kol', 'kol', 'g'),
  ('Yogurt tawar', 'yogurt tawar', 'g'),
  ('Labu siam', 'labu siam', 'g'),
  ('Santan', 'santan', 'ml'),
  ('Bawang merah', 'bawang merah', 'g'),
  ('Garam', 'garam', 'g'),
  ('Daun pisang', 'daun pisang', 'lembar');

INSERT IGNORE INTO recipe_ingredients (recipe_id, ingredient_id, quantity, unit)
SELECT r.id, i.id, 60, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'beras' WHERE r.title = 'Bubur Ayam Jahe'
UNION ALL SELECT r.id, i.id, 60, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'ayam' WHERE r.title = 'Bubur Ayam Jahe'
UNION ALL SELECT r.id, i.id, 3, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'jahe' WHERE r.title = 'Bubur Ayam Jahe'
UNION ALL SELECT r.id, i.id, 3, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'daun bawang' WHERE r.title = 'Bubur Ayam Jahe'
UNION ALL SELECT r.id, i.id, 50, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'oat' WHERE r.title = 'Oatmeal Pisang'
UNION ALL SELECT r.id, i.id, 1, 'buah' FROM recipes r JOIN ingredients i ON i.normalized_name = 'pisang' WHERE r.title = 'Oatmeal Pisang'
UNION ALL SELECT r.id, i.id, 70, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'beras merah' WHERE r.title = 'Nasi Merah Tahu Brokoli'
UNION ALL SELECT r.id, i.id, 80, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'tahu' WHERE r.title = 'Nasi Merah Tahu Brokoli'
UNION ALL SELECT r.id, i.id, 60, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'brokoli' WHERE r.title = 'Nasi Merah Tahu Brokoli'
UNION ALL SELECT r.id, i.id, 40, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'wortel' WHERE r.title = 'Nasi Merah Tahu Brokoli'
UNION ALL SELECT r.id, i.id, 2, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'bawang putih' WHERE r.title = 'Nasi Merah Tahu Brokoli'
UNION ALL SELECT r.id, i.id, 60, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'beras' WHERE r.title = 'Tempe Buncis Tumis'
UNION ALL SELECT r.id, i.id, 70, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'tempe' WHERE r.title = 'Tempe Buncis Tumis'
UNION ALL SELECT r.id, i.id, 60, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'buncis' WHERE r.title = 'Tempe Buncis Tumis'
UNION ALL SELECT r.id, i.id, 2, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'bawang putih' WHERE r.title = 'Tempe Buncis Tumis'
UNION ALL SELECT r.id, i.id, 70, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'ayam' WHERE r.title = 'Sup Ayam Sayuran'
UNION ALL SELECT r.id, i.id, 50, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'kentang' WHERE r.title = 'Sup Ayam Sayuran'
UNION ALL SELECT r.id, i.id, 50, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'wortel' WHERE r.title = 'Sup Ayam Sayuran'
UNION ALL SELECT r.id, i.id, 2, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'bawang putih' WHERE r.title = 'Sup Ayam Sayuran'
UNION ALL SELECT r.id, i.id, 70, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'beras' WHERE r.title = 'Ikan Kembung Pepes'
UNION ALL SELECT r.id, i.id, 90, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'ikan kembung' WHERE r.title = 'Ikan Kembung Pepes'
UNION ALL SELECT r.id, i.id, 2, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'kunyit' WHERE r.title = 'Ikan Kembung Pepes'
UNION ALL SELECT r.id, i.id, 40, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'bayam' WHERE r.title = 'Ikan Kembung Pepes'
UNION ALL SELECT r.id, i.id, 10, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'bawang merah' WHERE r.title = 'Ikan Kembung Pepes'
UNION ALL SELECT r.id, i.id, 1, 'lembar' FROM recipes r JOIN ingredients i ON i.normalized_name = 'daun pisang' WHERE r.title = 'Ikan Kembung Pepes'
UNION ALL SELECT r.id, i.id, 1, 'butir' FROM recipes r JOIN ingredients i ON i.normalized_name = 'telur' WHERE r.title = 'Telur Orak-arik Bayam'
UNION ALL SELECT r.id, i.id, 40, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'bayam' WHERE r.title = 'Telur Orak-arik Bayam'
UNION ALL SELECT r.id, i.id, 40, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'tomat' WHERE r.title = 'Telur Orak-arik Bayam'
UNION ALL SELECT r.id, i.id, 60, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'beras' WHERE r.title = 'Telur Orak-arik Bayam'
UNION ALL SELECT r.id, i.id, 100, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'ubi' WHERE r.title = 'Ubi Kukus Tempe'
UNION ALL SELECT r.id, i.id, 60, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'tempe' WHERE r.title = 'Ubi Kukus Tempe'
UNION ALL SELECT r.id, i.id, 40, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'tomat' WHERE r.title = 'Ubi Kukus Tempe'
UNION ALL SELECT r.id, i.id, 100, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'tahu' WHERE r.title = 'Pepes Tahu Jamur'
UNION ALL SELECT r.id, i.id, 50, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'jamur' WHERE r.title = 'Pepes Tahu Jamur'
UNION ALL SELECT r.id, i.id, 2, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'kunyit' WHERE r.title = 'Pepes Tahu Jamur'
UNION ALL SELECT r.id, i.id, 1, 'lembar' FROM recipes r JOIN ingredients i ON i.normalized_name = 'daun pisang' WHERE r.title = 'Pepes Tahu Jamur'
UNION ALL SELECT r.id, i.id, 70, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'beras' WHERE r.title = 'Nasi Ayam Sayuran'
UNION ALL SELECT r.id, i.id, 80, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'ayam' WHERE r.title = 'Nasi Ayam Sayuran'
UNION ALL SELECT r.id, i.id, 40, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'wortel' WHERE r.title = 'Nasi Ayam Sayuran'
UNION ALL SELECT r.id, i.id, 40, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'kol' WHERE r.title = 'Nasi Ayam Sayuran'
UNION ALL SELECT r.id, i.id, 100, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'yogurt tawar' WHERE r.title = 'Yogurt Pisang'
UNION ALL SELECT r.id, i.id, 1, 'buah' FROM recipes r JOIN ingredients i ON i.normalized_name = 'pisang' WHERE r.title = 'Yogurt Pisang'
UNION ALL SELECT r.id, i.id, 50, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'tahu' WHERE r.title = 'Sayur Lodeh Tahu'
UNION ALL SELECT r.id, i.id, 40, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'wortel' WHERE r.title = 'Sayur Lodeh Tahu'
UNION ALL SELECT r.id, i.id, 60, 'g' FROM recipes r JOIN ingredients i ON i.normalized_name = 'labu siam' WHERE r.title = 'Sayur Lodeh Tahu'
UNION ALL SELECT r.id, i.id, 50, 'ml' FROM recipes r JOIN ingredients i ON i.normalized_name = 'santan' WHERE r.title = 'Sayur Lodeh Tahu';

INSERT IGNORE INTO recipe_tags (recipe_id, tag)
SELECT id, 'halal' FROM recipes WHERE title IN (
  'Bubur Ayam Jahe', 'Oatmeal Pisang', 'Nasi Merah Tahu Brokoli', 'Tempe Buncis Tumis',
  'Sup Ayam Sayuran', 'Ikan Kembung Pepes', 'Telur Orak-arik Bayam', 'Ubi Kukus Tempe',
  'Pepes Tahu Jamur', 'Nasi Ayam Sayuran', 'Yogurt Pisang', 'Sayur Lodeh Tahu'
)
UNION ALL SELECT id, 'vegetarian' FROM recipes WHERE title IN (
  'Oatmeal Pisang', 'Nasi Merah Tahu Brokoli', 'Tempe Buncis Tumis', 'Telur Orak-arik Bayam',
  'Ubi Kukus Tempe', 'Pepes Tahu Jamur', 'Yogurt Pisang', 'Sayur Lodeh Tahu'
)
UNION ALL SELECT id, 'vegan' FROM recipes WHERE title IN (
  'Oatmeal Pisang', 'Nasi Merah Tahu Brokoli', 'Tempe Buncis Tumis',
  'Ubi Kukus Tempe', 'Pepes Tahu Jamur', 'Sayur Lodeh Tahu'
)
UNION ALL SELECT id, 'low_sodium' FROM recipes WHERE title IN (
  'Oatmeal Pisang', 'Nasi Merah Tahu Brokoli', 'Ubi Kukus Tempe', 'Pepes Tahu Jamur'
)
UNION ALL SELECT id, 'low_sugar' FROM recipes WHERE title IN (
  'Oatmeal Pisang', 'Nasi Merah Tahu Brokoli', 'Tempe Buncis Tumis', 'Sup Ayam Sayuran',
  'Ikan Kembung Pepes', 'Telur Orak-arik Bayam', 'Pepes Tahu Jamur'
)
UNION ALL SELECT id, 'low_calorie' FROM recipes WHERE title IN (
  'Oatmeal Pisang', 'Nasi Merah Tahu Brokoli', 'Sup Ayam Sayuran',
  'Telur Orak-arik Bayam', 'Pepes Tahu Jamur'
);
