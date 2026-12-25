# eMaasab

Learning platform for rural students: an AI tutor that answers textbook doubts in the student's dialect
(with Hindi + English terms and village-life examples), a career explorer, community-contributed lessons /
dialect vocabulary / examples (reviewed by teachers), and a skills section with pricing & selling guidance.

**Stack:** PHP 8 (no framework, no Composer) + MySQL/MariaDB + plain HTML/CSS/JS.

## Setup (Windows / Mac with XAMPP – easiest)

1. Install **XAMPP** from https://www.apachefriends.org and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this whole `emaasab` folder into `C:\xampp\htdocs\` (Mac: `/Applications/XAMPP/htdocs/`).
3. **Create the database:** open http://localhost/phpmyadmin → **Import** tab → choose `database.sql` → **Go**.
   This creates the `emaasab` database, all tables and the sample content.
4. Open http://localhost/emaasab/ in your browser.

`config.php` already uses XAMPP's default MySQL login (`root`, empty password). If your MySQL has a password,
edit `DB_USER` / `DB_PASS` in `config.php`.

## Setup (Linux / command line)

```bash
sudo apt install php-cli php-mysql php-curl php-mbstring mariadb-server
sudo mysql < database.sql
sudo mysql -e "CREATE USER 'emaasab'@'localhost' IDENTIFIED BY 'emaasab'; GRANT ALL ON emaasab.* TO 'emaasab'@'localhost';"
DB_USER=emaasab DB_PASS=emaasab php -S localhost:8080
```

Then open http://localhost:8080.

## Demo accounts

| Role    | Email               | Password    |
|---------|---------------------|-------------|
| Student | student@emaasab.in  | password123 |
| Teacher | teacher@emaasab.in  | password123 |
| Admin   | admin@emaasab.in    | admin123    |

Change or delete these before going live.

## AI tutor modes

- **Offline (default):** finds the best-matching passage in `textbook_chunks`, rewrites it with the dialect's
  words from `dialect_vocab`, shows a dialect / Hindi / English glossary and a matching village example.
- **Gemini AI (optional):** put a free key from https://aistudio.google.com/app/apikey into `GEMINI_API_KEY`
  in `config.php`. The tutor then sends the same textbook passage, glossary and example to Gemini so it can
  write a natural answer in the dialect. If the API fails it falls back to offline mode automatically.

## Languages (whole site)

Use the language menu in the top bar to switch the **entire site** – menus, pages, forms, messages, careers,
skills, chapters, examples and tutor answers – between English, हिन्दी, भोजपुरी, अवधी and मारवाड़ी.
The choice is remembered in a cookie. After login, a user with no saved choice sees the site in the dialect
they picked when registering.

- Interface text: `lang/en.php`, `lang/hi.php`, `lang/bho.php`, `lang/awa.php`, `lang/mwr.php`
- Database content (careers, steps, skills, chapters, examples, sample lessons): `lang/content/<code>.php`,
  keyed like `career.1.title`, `step.1.2.detail`, `skill.3.steps`, `chapter.4`, `example.2`, `lesson.2.title`.
- A missing dialect string falls back to Hindi, then English. Lessons written by the community are shown in
  the language they were written in.

**Already imported an older `database.sql`?** Either re-import it, or run this once in phpMyAdmin → SQL:

```sql
ALTER TABLE dialects ADD code VARCHAR(10) NOT NULL DEFAULT '' AFTER id;
UPDATE dialects SET code = CASE id WHEN 1 THEN 'bho' WHEN 2 THEN 'awa' WHEN 3 THEN 'mwr' ELSE 'hi' END;
ALTER TABLE dialects ADD UNIQUE (code);
```

## Typing in English letters

Students can type their doubt in English letters (romanised Hindi or dialect), e.g. `paudha khana kaise banawela`
or `barkha kaise hola`. `includes/roman.php` turns each word into a loose sound key, so `paudha` / `podha` / `पौधा`
all match, and finds the Devanagari words the tutor already knows: dialect words, textbook keywords and textbook text.
The answer is still written in the dialect in Devanagari. A "Read in English letters" section shows the same answer
transliterated into English letters. In Gemini mode the model is also told that the question may be in Roman script.

## Roles

- **Student:** use everything; can suggest dialect words and village examples.
- **Volunteer:** can also write lessons. Contributions wait for review.
- **Teacher / Admin:** contributions go live immediately and they can approve/reject others on the **Review** page.

## Adding more textbook content

Insert rows into `textbook_chunks` (subject, class, chapter, comma-separated keywords in Hindi + English,
English text and Hindi text). The tutor uses them immediately.

## Files

```
index.php              landing page (public)
login.php register.php logout.php
dashboard.php          home after login
tutor.php api/tutor.php  AI tutor UI + JSON endpoint
careers.php career.php career explorer
skills.php skill.php   skills + pricing calculator
lessons.php            community lessons
contribute.php review.php
includes/              db, auth, i18n, layout, tutor logic (ai.php)
lang/                  interface translations; lang/content/ = database content translations
database.sql           schema + sample data
config.php             DB + Gemini settings
```
