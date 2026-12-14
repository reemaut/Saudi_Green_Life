# Saudi Green Life

A student-developed environmental awareness website focused on sustainable living in Saudi Arabia. Users can create accounts, complete an environmental survey, view personalized recommendations, and submit ratings and feedback. The project also includes an embedded AI chatbot.

> Academic group project (IS1337). This repository is shared as a learning and portfolio project; it is not presented as a production-ready public service.

## Features

- User registration and sign-in with password hashing and PHP sessions
- Environmental awareness survey stored in MySQL
- Personalized sustainability recommendations
- Feedback and rating system (1–5 stars)
- Dashboard with user information and project data
- Embedded Chatbase chatbot (requires the configured external chatbot service)
- Informational pages about sustainable living and the project team

## Built with

- PHP
- MySQL
- HTML5 and CSS3
- JavaScript
- XAMPP for local development

## Run locally with XAMPP

1. Install XAMPP with Apache, PHP, and MySQL/MariaDB.
2. Copy this repository folder into `C:\xampp\htdocs\Saudi-Green-Life` (Windows) or the equivalent `htdocs` directory.
3. Start Apache and MySQL from the XAMPP Control Panel.
4. Open phpMyAdmin and import `database.sql`. This creates the `green_ksa` database and its tables.
5. Review `db.php`. The default connection values are intended for a local XAMPP setup only. For another environment, set `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` as environment variables.
6. Open `http://localhost/Saudi-Green-Life/index.html`.

## Database notes

- `users` stores account and profile information.
- `surveys` stores each user's survey responses.
- `ratings` stores feedback ratings and comments.
- The SQL file is for a fresh database. If you already have an older database, back it up and apply a reviewed migration rather than assuming re-importing the file will update existing tables.

## Security and privacy

- Never commit real user records, passwords, API keys, or private configuration.
- Use a dedicated least-privilege database account for any hosted deployment; do not use the local XAMPP `root` account in production.
- Configure HTTPS, secure session settings, backups, and privacy notices before making the site publicly usable.
- Review all third-party embeds and media licenses before public distribution.

## Team contributions

This is a group project. Add the agreed team member names and describe each person's contribution here before publishing.

## License

No open-source license is included yet. Unless the team chooses and adds a license, reuse and redistribution permissions are not automatically granted.
