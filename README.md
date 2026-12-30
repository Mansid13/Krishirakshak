# Krishirakshak — VisionForge
Educational crop insurance prototype. PHP 8.1+, MySQL, HTML/CSS/JS. No Composer needed.

## Run locally (Windows / XAMPP)
1. Install XAMPP and start MySQL. Extract this project anywhere, e.g. C:\krishi (not inside htdocs, because storage is private).
2. Import schema.sql in phpMyAdmin or MySQL Workbench. Edit config.php if your MySQL credentials differ.
3. Open a terminal in the project directory. Run `C:\xampp\php\php.exe seed.php` then `C:\xampp\php\php.exe -S localhost:8000 -t public`.
4. Open http://localhost:8000. Demo role selector fills credentials. All four accounts use Demo@12345. Use only synthetic data. Remove demo accounts before any public deployment.
5. Enable PHP pdo_mysql, fileinfo, curl and HTTPS support. Set upload_max_filesize=5M or higher and post_max_size=8M or higher in php.ini.

## Demo workflow
Farmer submits a photo claim → NGO verifies or requests clarification → farmer can add clarification remarks and resubmit → insurer approves/rejects verified claims → government sees aggregate district statistics. Print detail page to PDF. No real insurance or payment processing.

## Integrations
Set GEMINI_API_KEY in your terminal environment before starting PHP (PowerShell: `$env:GEMINI_API_KEY='your-key'`). GEMINI_MODEL is configurable. Clicking AI observations sends the submitted photo to Gemini; use only consented demo images. No fabricated AI output. Historical weather uses Open-Meteo archive, requires GPS and available historical date. Browser GPS requires localhost or HTTPS and permission. Offline drafts use IndexedDB; open the farmer form while signed in before losing connectivity, then manually sync after reconnecting. Offline drafts are local and not encrypted; avoid shared devices. PDF is browser print-to-PDF, not server-generated.

## Scope / limitations
Simplified schema (users, claims, reviews); policies, payouts, satellite imagery, registration and separate farm records are not implemented. Government dashboard is aggregate only. Extra features: searchable register, duplicate-photo hash flag, chronological audit timeline. Clarification is text-only. No live government integration. Local demo only; production requires HTTPS, secure session configuration, rate limiting, retention policies, upload hardening and security review. PHP lint and JS syntax checked; MySQL and external API end-to-end tests require local setup.
