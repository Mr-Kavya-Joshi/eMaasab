-- eMaasab database schema + sample data
-- Import this file in phpMyAdmin (Import tab) or run:  mysql -u root -p < database.sql

CREATE DATABASE IF NOT EXISTS emaasab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE emaasab;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS tutor_chats, lessons, village_examples, dialect_vocab, textbook_chunks,
  career_steps, careers, skills, users, dialects;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE dialects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(10) NOT NULL UNIQUE,
  name VARCHAR(50) NOT NULL,
  native_name VARCHAR(50) NOT NULL,
  region VARCHAR(100) NOT NULL,
  greeting VARCHAR(255) NOT NULL,
  closing VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','volunteer','teacher','admin') NOT NULL DEFAULT 'student',
  village VARCHAR(100) DEFAULT NULL,
  dialect_id INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (dialect_id) REFERENCES dialects(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Textbook content the AI tutor answers from
CREATE TABLE textbook_chunks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(50) NOT NULL,
  class_level VARCHAR(20) NOT NULL,
  chapter VARCHAR(150) NOT NULL,
  keywords VARCHAR(500) NOT NULL,
  content_en TEXT NOT NULL,
  content_hi TEXT NOT NULL
) ENGINE=InnoDB;

-- Dialect vocabulary: dialect word <-> Hindi <-> English
CREATE TABLE dialect_vocab (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dialect_id INT NOT NULL,
  dialect_word VARCHAR(100) NOT NULL,
  hindi VARCHAR(100) NOT NULL,
  english VARCHAR(100) NOT NULL,
  contributed_by INT DEFAULT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (dialect_id) REFERENCES dialects(id) ON DELETE CASCADE,
  FOREIGN KEY (contributed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Village-life examples linked to topics
CREATE TABLE village_examples (
  id INT AUTO_INCREMENT PRIMARY KEY,
  topic_keywords VARCHAR(300) NOT NULL,
  example_text TEXT NOT NULL,
  dialect_id INT DEFAULT NULL,
  contributed_by INT DEFAULT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (dialect_id) REFERENCES dialects(id) ON DELETE SET NULL,
  FOREIGN KEY (contributed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Lessons contributed by local volunteers and teachers
CREATE TABLE lessons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  subject VARCHAR(50) NOT NULL,
  class_level VARCHAR(20) NOT NULL,
  dialect_id INT DEFAULT NULL,
  content TEXT NOT NULL,
  village_example TEXT,
  author_id INT DEFAULT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (dialect_id) REFERENCES dialects(id) ON DELETE SET NULL,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE careers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(100) NOT NULL,
  title_hi VARCHAR(100) NOT NULL,
  category VARCHAR(50) NOT NULL,
  icon VARCHAR(32) NOT NULL,
  summary TEXT NOT NULL,
  education VARCHAR(255) NOT NULL,
  salary_range VARCHAR(100) NOT NULL,
  exams VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE career_steps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  career_id INT NOT NULL,
  step_no INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  detail TEXT NOT NULL,
  FOREIGN KEY (career_id) REFERENCES careers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE skills (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(100) NOT NULL,
  title_hi VARCHAR(100) NOT NULL,
  icon VARCHAR(32) NOT NULL,
  summary TEXT NOT NULL,
  difficulty VARCHAR(20) NOT NULL,
  time_to_learn VARCHAR(50) NOT NULL,
  materials TEXT NOT NULL,
  steps TEXT NOT NULL,
  material_cost INT NOT NULL,
  hours_per_piece DECIMAL(5,2) NOT NULL,
  price_min INT NOT NULL,
  price_max INT NOT NULL,
  pricing_tips TEXT NOT NULL,
  selling_tips TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE tutor_chats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  dialect_id INT DEFAULT NULL,
  question TEXT NOT NULL,
  answer TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- seed data
INSERT INTO dialects (id, code, name, native_name, region, greeting, closing) VALUES
(1, 'bho', 'Bhojpuri', 'भोजपुरी', 'Eastern UP & Western Bihar', 'देखीं, हम रउआ के आसान भाषा में बतावत बानी।', 'बात समझ में आइल? अउरी कुछ पूछे के होखे त पूछीं।'),
(2, 'awa', 'Awadhi', 'अवधी', 'Central Uttar Pradesh', 'सुनौ भैया, हम तुमका सरल बोली मा बतावत हन।', 'बात समझ मा आई? अउर कुछ पूछै का होय तौ पूछौ।'),
(3, 'mwr', 'Marwari', 'मारवाड़ी', 'Western Rajasthan', 'सुणो सा, म्हें थाने सीधी बोली में बताऊं।', 'बात समझ में आई के? और कीं पूछणो होवे तो पूछो सा।'),
(4, 'hin', 'Hindi', 'हिन्दी', 'Standard Hindi Belt', 'आइए, इसे सरल भाषा में समझते हैं।', 'क्या यह समझ आया? कोई और सवाल हो तो पूछें।'),
(5, 'kum', 'Kumaoni', 'कुमाऊँनी', 'Standard Kumaoni', 'हिटौ, यै कैं सितिल भाषा में समझनूं।', 'के बात समझ में आ? और कुछ पुछण हो त पुछौ।');

-- Default admin (email: admin@emaasab.in / password: admin123) and demo users (password: password123)
INSERT INTO users (id, name, email, password_hash, role, village, dialect_id) VALUES
(1, 'eMaasab Admin', 'admin@emaasab.in', '$2y$10$5SQ0dEvsA3upzQgO6/uQL.t.dtA9Jzoh1zi/JeBZ0q0X0gmpXOwHO', 'admin', 'Head Office', 4),
(2, 'Sunita Devi (Teacher)', 'teacher@emaasab.in', '$2y$10$LGyNPquX3VkWVdcL358YO.MmEPA/9Xw1DvgXEBLMF/DVmlQg5hDB2', 'teacher', 'Rampur', 1),
(3, 'Ramesh (Student)', 'student@emaasab.in', '$2y$10$LGyNPquX3VkWVdcL358YO.MmEPA/9Xw1DvgXEBLMF/DVmlQg5hDB2', 'student', 'Rampur', 1);

INSERT INTO dialect_vocab (dialect_id, dialect_word, hindi, english, contributed_by, status) VALUES
-- Bhojpuri
(1,'सुरुज','सूरज','Sun',2,'approved'),
(1,'पतई','पत्ती','Leaf',2,'approved'),
(1,'पानी','पानी','Water',2,'approved'),
(1,'बरखा','बारिश','Rain',2,'approved'),
(1,'बदरी','बादल','Cloud',2,'approved'),
(1,'बिया','बीज','Seed',2,'approved'),
(1,'माटी','मिट्टी','Soil',2,'approved'),
(1,'गाछ','पेड़','Tree',2,'approved'),
(1,'बिरवा','पौधा','Plant',2,'approved'),
(1,'खाना','भोजन','Food',2,'approved'),
(1,'हावा','हवा','Air',2,'approved'),
(1,'रोटी','रोटी','Flatbread (roti)',2,'approved'),
(1,'आधा','आधा','Half',2,'approved'),
(1,'भाफ','भाप','Vapour / steam',2,'approved'),
(1,'जर','जड़','Root',2,'approved'),
(1,'गोबर खाद','खाद','Manure / fertiliser',2,'approved'),
-- Awadhi
(2,'सुरुज','सूरज','Sun',1,'approved'),
(2,'पतई','पत्ती','Leaf',1,'approved'),
(2,'पानी','पानी','Water',1,'approved'),
(2,'बरखा','बारिश','Rain',1,'approved'),
(2,'बदरा','बादल','Cloud',1,'approved'),
(2,'बिया','बीज','Seed',1,'approved'),
(2,'माटी','मिट्टी','Soil',1,'approved'),
(2,'रूख','पेड़','Tree',1,'approved'),
(2,'बिरवा','पौधा','Plant',1,'approved'),
(2,'बयार','हवा','Air',1,'approved'),
(2,'भाफ','भाप','Vapour / steam',1,'approved'),
(2,'जरि','जड़','Root',1,'approved'),
-- Marwari
(3,'सूरज','सूरज','Sun',1,'approved'),
(3,'पत्तो','पत्ती','Leaf',1,'approved'),
(3,'पाणी','पानी','Water',1,'approved'),
(3,'मेह','बारिश','Rain',1,'approved'),
(3,'बादळ','बादल','Cloud',1,'approved'),
(3,'बीज','बीज','Seed',1,'approved'),
(3,'माटी','मिट्टी','Soil',1,'approved'),
(3,'रूंख','पेड़','Tree',1,'approved'),
(3,'पौधो','पौधा','Plant',1,'approved'),
(3,'बायरो','हवा','Air',1,'approved'),
(3,'आधो','आधा','Half',1,'approved'),
(3,'खेत','खेत','Field',1,'approved'),
(3,'सोगरो','रोटी','Millet flatbread (roti)',1,'approved'),
-- Hindi (standard terms, so the glossary still appears)
(4,'सूरज','सूरज','Sun',1,'approved'),
(4,'पत्ती','पत्ती','Leaf',1,'approved'),
(4,'पानी','पानी','Water',1,'approved'),
(4,'बादल','बादल','Cloud',1,'approved'),
(4,'बीज','बीज','Seed',1,'approved'),
(4,'मिट्टी','मिट्टी','Soil',1,'approved'),
(4,'पौधा','पौधा','Plant',1,'approved'),
(4,'हवा','हवा','Air',1,'approved'),
(4,'भिन्न','भिन्न','Fraction',1,'approved'),
(4,'प्रकाश संश्लेषण','प्रकाश संश्लेषण','Photosynthesis',1,'approved'),
(4,'वाष्पीकरण','वाष्पीकरण','Evaporation',1,'approved'),
(4,'अंकुरण','अंकुरण','Germination',1,'approved'),
-- Kumaoni
(5,'सूरज','सूरज','Sun',1,'approved'),
(5,'पात','पत्ती','Leaf',1,'approved'),
(5,'पाणि','पानी','Water',1,'approved'),
(5,'बादल','बादल','Cloud',1,'approved'),
(5,'बीज','बीज','Seed',1,'approved'),
(5,'माट','मिट्टी','Soil',1,'approved'),
(5,'बोट','पौधा','Plant',1,'approved'),
(5,'हाव','हवा','Air',1,'approved'),
(5,'भिन्न','भिन्न','Fraction',1,'approved'),
(5,'प्रकाश संश्लेषण','प्रकाश संश्लेषण','Photosynthesis',1,'approved'),
(5,'वाष्पीकरण','वाष्पीकरण','Evaporation',1,'approved'),
(5,'अंकुरण','अंकुरण','Germination',1,'approved');

INSERT INTO textbook_chunks (subject, class_level, chapter, keywords, content_en, content_hi) VALUES
('Science','Class 7','Nutrition in Plants','photosynthesis,plant,leaf,food,sun,sunlight,chlorophyll,प्रकाश संश्लेषण,पौधा,पत्ती,भोजन,सूरज,पौधे,खाना,पतई,बिरवा',
 'Green plants make their own food by a process called photosynthesis. The leaves contain a green pigment called chlorophyll which captures energy from sunlight. Using this energy, leaves combine carbon dioxide from the air with water absorbed by the roots from the soil to make food (glucose). Oxygen is released into the air as a by-product.',
 'हरे पौधे प्रकाश संश्लेषण नाम की क्रिया से अपना भोजन खुद बनाते हैं। पत्ती में क्लोरोफिल नाम का हरा पदार्थ होता है जो सूरज की रोशनी से ऊर्जा लेता है। इस ऊर्जा से पत्ती हवा की कार्बन डाइऑक्साइड और जड़ द्वारा मिट्टी से खींचे गए पानी को मिलाकर भोजन (ग्लूकोज़) बनाती है। इस क्रिया में ऑक्सीजन निकलकर हवा में मिल जाती है।'),
('Science','Class 6','Water','water cycle,rain,cloud,evaporation,vapour,condensation,बारिश,बादल,पानी,वाष्पीकरण,भाप,जल चक्र,बरखा,मेह',
 'The water cycle is the continuous movement of water. The sun heats water in ponds, rivers and fields, turning it into vapour – this is evaporation. The vapour rises, cools and condenses into tiny droplets that form clouds. When the droplets become heavy, they fall back as rain, filling ponds, wells and rivers again.',
 'जल चक्र पानी का लगातार घूमना है। सूरज तालाब, नदी और खेत के पानी को गर्म करता है और पानी भाप बन जाता है – इसे वाष्पीकरण कहते हैं। भाप ऊपर उठकर ठंडी होती है और छोटी-छोटी बूँदों में बदलकर बादल बनाती है। जब बूँदें भारी हो जाती हैं तो बारिश बनकर वापस गिरती हैं और तालाब, कुएँ और नदियाँ फिर भर जाते हैं।'),
('Mathematics','Class 5','Fractions','fraction,half,quarter,part,divide,numerator,denominator,भिन्न,आधा,चौथाई,हिस्सा,रोटी,अंश,हर',
 'A fraction shows a part of a whole. If one roti is divided into 2 equal parts, each part is one half (1/2). If it is divided into 4 equal parts, each part is one quarter (1/4). The number on top (numerator) tells how many parts we have, and the number below (denominator) tells into how many equal parts the whole was divided.',
 'भिन्न किसी पूरी चीज़ का एक हिस्सा बताती है। अगर एक रोटी को 2 बराबर हिस्सों में बाँटें तो हर हिस्सा आधा (1/2) है। अगर 4 बराबर हिस्सों में बाँटें तो हर हिस्सा एक चौथाई (1/4) है। ऊपर वाली संख्या (अंश) बताती है कि हमारे पास कितने हिस्से हैं और नीचे वाली संख्या (हर) बताती है कि पूरी चीज़ को कितने बराबर हिस्सों में बाँटा गया।'),
('Science','Class 7','Soil','soil,clay,sand,loam,humus,manure,farming,crop,मिट्टी,खाद,फसल,खेत,दोमट,माटी',
 'Soil is the top layer of the earth in which plants grow. Sandy soil has big particles and does not hold water well. Clayey soil has very fine particles and holds a lot of water. Loamy soil is a mixture of sand, clay and humus (decayed plant and animal matter) and is best for growing most crops. Adding manure increases humus and makes soil fertile.',
 'मिट्टी धरती की ऊपरी परत है जिसमें पौधे उगते हैं। बलुई मिट्टी के कण बड़े होते हैं और वह पानी कम रोकती है। चिकनी मिट्टी के कण बहुत बारीक होते हैं और वह बहुत पानी रोकती है। दोमट मिट्टी में रेत, चिकनी मिट्टी और ह्यूमस (सड़ी हुई पत्ती और गोबर) मिला होता है और यह ज़्यादातर फसल के लिए सबसे अच्छी होती है। खाद डालने से मिट्टी उपजाऊ बनती है।'),
('Science','Class 8','Crop Production','seed,germination,sowing,sprout,root,crop,बीज,अंकुरण,बुवाई,जड़,फसल,बिया,अंकुर',
 'Germination is the process by which a seed grows into a new plant. A seed needs water, air and the right temperature to germinate. First the seed absorbs water and swells, then a small root comes out and grows downwards into the soil, and a shoot grows upwards towards the light. Good quality seeds should be sown at the right depth and distance.',
 'अंकुरण वह क्रिया है जिसमें बीज से नया पौधा बनता है। बीज को अंकुरित होने के लिए पानी, हवा और सही तापमान चाहिए। पहले बीज पानी सोखकर फूलता है, फिर एक छोटी जड़ निकलकर मिट्टी में नीचे जाती है और अंकुर ऊपर रोशनी की ओर बढ़ता है। अच्छे बीज को सही गहराई और दूरी पर बोना चाहिए।'),
('Science','Class 6','Air Around Us','air,oxygen,wind,breathe,carbon dioxide,हवा,ऑक्सीजन,साँस,बयार,बायरो',
 'Air is a mixture of gases. It contains mostly nitrogen and oxygen, with small amounts of carbon dioxide, water vapour and dust. We need oxygen to breathe, and plants use carbon dioxide to make food. Moving air is called wind; it helps dry clothes and grain, turns windmills and helps in winnowing grain.',
 'हवा कई गैसों का मिश्रण है। इसमें ज़्यादातर नाइट्रोजन और ऑक्सीजन होती है और थोड़ी कार्बन डाइऑक्साइड, भाप और धूल होती है। हमें साँस लेने के लिए ऑक्सीजन चाहिए और पौधे भोजन बनाने के लिए कार्बन डाइऑक्साइड लेते हैं। चलती हवा को पवन कहते हैं; यह कपड़े और अनाज सुखाने, पवनचक्की चलाने और अनाज ओसाने में मदद करती है।');

INSERT INTO village_examples (topic_keywords, example_text, dialect_id, contributed_by, status) VALUES
('photosynthesis,leaf,plant,food,sun,प्रकाश संश्लेषण,पत्ती,पौधा','Think of the leaf as the kitchen of the plant. Just as your mother cooks roti on the chulha using fire, the leaf "cooks" food using sunlight. That is why a plant kept inside a dark kothri turns yellow and weak.',NULL,2,'approved'),
('water cycle,rain,cloud,evaporation,बारिश,बादल,वाष्पीकरण','When your mother puts wet clothes on the charpai in the sun, the water slowly disappears – the sun turns it into vapour. The same thing happens to the village pond in summer. That vapour goes up and later comes back as monsoon rain on our fields.',NULL,2,'approved'),
('fraction,half,quarter,भिन्न,आधा,चौथाई,रोटी','If 4 brothers share 1 roti equally, each gets 1/4. If 2 of them give their share to the youngest, he now has 3/4 of the roti. When a farmer divides his 1 bigha field into 3 equal parts for wheat, mustard and gram, each crop gets 1/3 of the field.',NULL,2,'approved'),
('soil,manure,humus,मिट्टी,खाद','Farmers put gobar (cow dung) from the cattle shed into a pit for a few months to make khaad. This decayed gobar is humus – mixing it into the field makes the soil soft, dark and fertile, so the wheat grows taller.',NULL,2,'approved'),
('seed,germination,बीज,अंकुरण','Before sowing gram (chana), many families soak the seeds in water overnight. In the morning the seeds have swelled and a tiny white root peeps out – that is germination starting. Moong sprouts we eat are also germinated seeds.',NULL,2,'approved'),
('air,wind,हवा,पवन','During harvest, farmers stand on a raised place and drop the threshed grain from a soop (winnowing basket). The wind blows away the light husk while the heavy grain falls straight down – that is air helping us at work.',NULL,2,'approved');

INSERT INTO lessons (title, subject, class_level, dialect_id, content, village_example, author_id, status) VALUES
('पौधा आपन खाना कइसे बनावेला', 'Science', 'Class 7', 1,
 'हरियर पतई सुरुज के रोशनी से आपन खाना बनावेले। एकरा के प्रकाश संश्लेषण (Photosynthesis) कहल जाला। पतई में क्लोरोफिल होला जवन हरियर रंग देला।',
 'जइसे माई चूल्हा पर रोटी पकावेली, ओइसहीं पतई सुरुज के गरमी से खाना पकावेले।', 2, 'approved'),
('Counting money at the haat', 'Mathematics', 'Class 4', 4,
 'At the weekly haat, if tomatoes cost Rs 30 per kg and you buy half a kg, you pay Rs 15. Practise adding prices of 3-4 vegetables and checking change from a Rs 100 note.',
 'Take Rs 100 to the haat: buy 1 kg potato (Rs 25) and half kg onion (Rs 20). How much change should the shopkeeper return? (Answer: Rs 55)', 2, 'approved');

INSERT INTO careers (id, title, title_hi, category, icon, summary, education, salary_range, exams) VALUES
(1,'School Teacher','शिक्षक','Education','👩‍🏫','Teach children in government or private schools and shape the future of your village.','12th + D.El.Ed (primary) or Graduation + B.Ed','₹25,000 – ₹70,000 / month','CTET, State TET, Super TET'),
(2,'Nurse (GNM / B.Sc Nursing)','नर्स','Health','🩺','Care for patients at PHCs, hospitals and community health centres.','12th with Biology + GNM (3 yrs) or B.Sc Nursing (4 yrs)','₹20,000 – ₹60,000 / month','State nursing entrance, AIIMS Nursing'),
(3,'Agriculture Officer','कृषि अधिकारी','Agriculture','🌾','Help farmers with seeds, soil testing, schemes and modern farming methods.','12th Science + B.Sc Agriculture','₹35,000 – ₹90,000 / month','State PSC (Agriculture), IBPS AFO, ICAR AIEEA'),
(4,'Police Constable','पुलिस कांस्टेबल','Government','👮','Protect people and maintain law and order in your district.','10th / 12th pass + physical fitness','₹21,000 – ₹45,000 / month','State Police Constable Exam, SSC GD'),
(5,'Software Developer','सॉफ्टवेयर डेवलपर','Technology','💻','Build apps and websites; many jobs can be done remotely from your village.','12th + BCA / B.Tech / self-taught with projects','₹25,000 – ₹1,50,000+ / month','JEE / CUET (optional), coding interviews'),
(6,'Bank Clerk / PO','बैंक अधिकारी','Banking','🏦','Manage accounts, loans and financial services at rural and city bank branches.','Graduation in any subject','₹28,000 – ₹80,000 / month','IBPS Clerk, IBPS PO, SBI PO, RRB');

INSERT INTO career_steps (career_id, step_no, title, detail) VALUES
(1,1,'Finish Class 12','Any stream works. Score well in the subjects you want to teach.'),
(1,2,'Do a teacher training course','D.El.Ed (2 yrs) for primary classes, or graduation followed by B.Ed (2 yrs) for higher classes.'),
(1,3,'Clear a Teacher Eligibility Test','Pass CTET or your State TET – it is required for government teaching jobs.'),
(1,4,'Apply for recruitment','Watch for state teacher recruitment notices, KVS/NVS vacancies, and private school openings.'),
(1,5,'Keep learning','Join workshops, use DIKSHA app content, and contribute lessons on eMaasab!'),
(2,1,'Take Biology in Class 11–12','Physics, Chemistry and Biology (PCB) are needed for nursing courses.'),
(2,2,'Prepare for nursing entrance','Many states and AIIMS hold entrance exams for B.Sc Nursing; GNM admission is often merit based.'),
(2,3,'Complete GNM or B.Sc Nursing','Includes hospital training. Government colleges have low fees and stipends.'),
(2,4,'Register with the Nursing Council','Get your State Nursing Council registration to practise legally.'),
(2,5,'Apply for jobs','Government hospitals, PHCs, NHM recruitment, private hospitals and even abroad.'),
(3,1,'Take Science (PCB/PCM/Agriculture) in 11–12','Agriculture stream or PCB is preferred.'),
(3,2,'Join B.Sc Agriculture','Clear ICAR AIEEA or state agriculture university entrance tests.'),
(3,3,'Gain field experience','Do the Rural Agricultural Work Experience (RAWE) programme seriously; visit KVKs.'),
(3,4,'Prepare for officer exams','State PSC Agriculture Officer, IBPS Agriculture Field Officer, NABARD exams.'),
(3,5,'Serve farmers','Work with Krishi Vigyan Kendras, block offices and banks to bring schemes to villages.'),
(4,1,'Pass 10th / 12th','Check your state rules – most need 12th pass.'),
(4,2,'Build physical fitness','Practise running, long jump and high jump daily; meet height & chest standards.'),
(4,3,'Prepare for the written test','Study GK, reasoning, maths, Hindi and local law basics. Solve previous year papers.'),
(4,4,'Clear physical & medical tests','PET/PST and medical check-up after the written exam.'),
(4,5,'Complete training','Training at police academy before posting in a district.'),
(5,1,'Learn maths and basic computers','Get comfortable with logic and using a computer or smartphone.'),
(5,2,'Learn a programming language','Start free with Python or JavaScript on YouTube, freeCodeCamp or SWAYAM/NPTEL.'),
(5,3,'Get a degree or certificate','BCA, B.Sc CS, B.Tech, or recognised online certificates.'),
(5,4,'Build projects','Make small apps (like a mandi price tracker) and put them on GitHub.'),
(5,5,'Apply for internships and jobs','Use LinkedIn, Internshala and campus placements; many roles are remote.'),
(6,1,'Complete graduation','Any subject; keep good marks and practise maths.'),
(6,2,'Learn exam syllabus','Quantitative aptitude, reasoning, English, general & banking awareness, computers.'),
(6,3,'Practise mock tests','Take daily online mock tests; time management is key.'),
(6,4,'Clear prelims, mains & interview','IBPS/SBI PO has interviews; clerk exams have prelims and mains.'),
(6,5,'Join and grow','Regional Rural Banks (RRBs) let you work near home and in your local language.');

INSERT INTO skills (title, title_hi, icon, summary, difficulty, time_to_learn, materials, steps, material_cost, hours_per_piece, price_min, price_max, pricing_tips, selling_tips) VALUES
('Stitching – Cloth Bags','सिलाई – कपड़े के थैले','🧵','Stitch strong reusable cloth bags. Demand is rising because plastic bags are banned in many states.','Beginner','2 – 3 weeks',
 'Sewing machine (or needle & thread)\nCotton / jute cloth (1 metre makes 2–3 bags)\nThread, scissors, measuring tape, chalk\nOptional: block-print designs, buttons',
 'Measure and cut two rectangles of 14 x 16 inches and two handle strips of 3 x 22 inches.\nFold handle strips lengthwise, stitch and turn them inside out.\nPlace the two rectangles face-to-face and stitch three sides with 1/2 inch margin.\nFold the top edge twice and stitch to make a neat hem.\nAttach the handles 3 inches from each side with a box (X) stitch for strength.\nTurn the bag right side out, iron it, and add a tag with your name.',
 40, 0.75, 80, 150,
 'Add cloth + thread cost, then add your labour (₹60–80 per hour) and 20–30% profit.\nPrinted or embroidered bags can sell for 2x the price of plain bags.\nOffer a lower price for bulk orders of 50+ bags to shops.',
 'Sell to local kirana shops, medical stores and vegetable sellers at the haat.\nJoin a Self Help Group (SHG) to sell at government melas and on GeM / Amazon Saheli.\nPost photos on WhatsApp status and village groups.'),
('Toy Making – Clay & Wooden Toys','खिलौना बनाना','🪀','Make traditional clay and wooden toys that are safe, eco-friendly and loved by city buyers.','Intermediate','1 – 2 months',
 'Fine clay (or soft wood like mango / poplar)\nCarving knife, sandpaper\nNatural colours (turmeric, indigo, geru) or non-toxic paint\nBrushes, lacquer or varnish',
 'Knead clay well to remove air bubbles (or choose seasoned, crack-free wood).\nShape the basic form – animal, doll, cart – by hand or with simple tools.\nDry clay toys in shade for 2–3 days, then bake in a kiln or bhatti.\nSmooth surfaces with sandpaper.\nPaint with non-toxic colours and add fine designs.\nCoat with varnish/lacquer so colours last, and pack safely in paper.',
 25, 1.50, 100, 300,
 'Calculate material cost per toy, add labour (₹50–70/hour) and 30–40% profit.\nSets of 3–5 toys in a gift box sell for more than single pieces.\nTell the story of the craft on the tag – buyers pay more for handmade traditional toys.',
 'Sell at district melas, tourist spots, schools and Diwali/Dussehra fairs.\nRegister as an artisan to sell through TRIFED / state emporiums and online marketplaces.\nContact toy shops and playschools in nearby towns.'),
('Candle Making','मोमबत्ती बनाना','🕯️','Make decorative and plain candles – very high demand during Diwali, weddings and festivals.','Beginner','1 week',
 'Paraffin or soy wax\nCotton wicks\nMoulds, old cups or diyas\nColours and fragrance oils\nDouble boiler (two vessels)',
 'Melt wax slowly in a double boiler – never on direct flame.\nAdd colour and fragrance when the wax is fully melted.\nFix the wick at the centre of the mould with a stick.\nPour wax slowly and let it cool for 4–6 hours.\nRemove from the mould and trim the wick to 1/4 inch.\nPack in boxes of 6 or 12 for festivals.',
 15, 0.25, 30, 120,
 'Fragrance and designer moulds increase value the most.\nDiwali season: prepare stock 1–2 months in advance.\nPrice gift sets (4 candles + box) at ₹150–300.',
 'Sell at festival stalls, temples, gift shops and to wedding decorators.\nTake bulk orders from schools and offices before Diwali.\nUse WhatsApp catalogue and Instagram to reach nearby towns.'),
('Bamboo Basket Weaving','बाँस की टोकरी','🧺','Weave baskets, trays and lamp shades from bamboo – a skill with strong demand in eco-friendly home décor.','Intermediate','3 – 4 weeks',
 'Bamboo poles\nSharp knife/dao for splitting strips\nSandpaper\nNatural dyes (optional), varnish',
 'Split bamboo into thin, even strips and soak them in water to make them flexible.\nMake the base by weaving strips over-under in a cross pattern.\nBend the strips upward to start the walls.\nWeave horizontal strips around until the desired height.\nFinish the rim by folding strips and tying them tightly.\nSmooth with sandpaper and apply varnish.',
 30, 2.00, 150, 450,
 'Small baskets for markets, large designer pieces for city shops – price differently.\nHome décor pieces (lamp shades, trays) can earn 3x more than plain baskets.\nInclude transport cost when selling far away.',
 'Sell at haats, to florists and fruit sellers, and to handicraft stores.\nSupply hotels and resorts in tourist areas.\nRegister on the Government e-Marketplace (GeM) and handicraft portals.');