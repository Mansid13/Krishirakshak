# Krishirakshak AI — VisionForge

## Project Overview

Krishirakshak AI is an AI-assisted crop insurance and damage assessment platform designed to connect farmers, NGOs, insurance officers and government authorities through a centralized digital system.

The platform aims to reduce manual paperwork, improve transparency, simplify crop damage reporting and streamline insurance claim processing.

This project is an educational prototype developed by Team VisionForge.

## Features

- Four role-based dashboards
- Crop insurance applications and policy management
- Simulated premium payments
- Crop damage reporting with photographic evidence
- GPS-based location evidence
- AI-powered crop damage assessment
- AI assistant for insurance-related questions
- Historical weather evidence
- NGO damage verification
- Automated compensation limit calculation
- Insurance claim approval and rejection
- Simulated compensation settlements
- Grievance management
- Government regional analytics
- Insurance rate configuration
- Notification inbox
- Duplicate photograph detection
- Claim progress timeline
- English, Hindi and Marathi language support
- Offline claim drafts and synchronization
- Browser-based PDF printing

## Technology Stack

| Component | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP 8.1+ |
| Database | MySQL |
| Artificial Intelligence | Groq API |
| Weather Integration | Open-Meteo |
| Offline Storage | IndexedDB |
| Offline Support | Service Worker |
| Version Control | Git and GitHub |
| Development Environment | VS Code |
| Local PHP Environment | XAMPP |

No Composer installation is required.

## System Workflow

1. Government configures crop insurance rates.
2. Farmer applies for an insurance policy.
3. Insurance officer issues the policy.
4. Farmer pays the simulated premium.
5. Insurance policy becomes active.
6. Farmer reports crop damage.
7. Farmer links the claim to an eligible active policy.
8. AI and weather evidence support damage assessment.
9. NGO reviews the evidence and verifies the damage percentage.
10. Insurance officer approves or rejects the verified claim.
11. Approved compensation is recorded through a simulated settlement.
12. Farmer tracks the claim and payment status.
13. Government monitors regional claim activity.

AI provides advisory observations only. Final verification and insurance decisions require human review.

## Installation Guide — Windows

### 1. Prerequisites

Install the following software:

- Git
- Visual Studio Code
- XAMPP or PHP 8.1+
- MySQL Server
- MySQL Workbench or phpMyAdmin

Ensure that the following PHP extensions are enabled:

- pdo_mysql
- fileinfo
- curl
- OpenSSL / HTTPS support

Recommended PHP upload settings in php.ini:

```ini
upload_max_filesize=5M
post_max_size=8M
```

Use only one MySQL server on port 3306 to avoid port conflicts.

### 2. Clone the Repository

Open a terminal and execute:

```bash
git clone https://github.com/Mansid13/Krishirakshak.git
cd Krishirakshak
```

Open the cloned project in Visual Studio Code.

### 3. Configure the Database

Start your MySQL server.

Open MySQL Workbench or phpMyAdmin and execute the following SQL files in order:

1. schema.sql
2. migration_v2.sql
3. migration_v3.sql

The schema file automatically creates the krishirakshak database.

The migration files add insurance management, settlements, grievances and notification functionality.

For an existing installation, back up the database and storage before applying upgrades.

### 4. Configure Local Credentials

Copy the startup script template:

```powershell
Copy-Item start-local.example.ps1 start-local.ps1
```

Open start-local.ps1 and replace the placeholders with your own MySQL password and Groq API key.

The configuration uses the following environment variables:

- DB_USER
- DB_PASSWORD
- DB_DSN
- GROQ_API_KEY

The default database name is krishirakshak.

The default MySQL port is 3306.

If PHP is installed somewhere other than C:\xampp\php\php.exe, update the PHP executable path accordingly.

Never commit actual credentials or API keys to GitHub.

### 5. Create Demo Accounts

For the first installation, configure the database credentials in your current PowerShell terminal:

```powershell
$env:DB_USER = "root"
$env:DB_PASSWORD = "YOUR_MYSQL_PASSWORD"
$env:DB_DSN = "mysql:host=127.0.0.1;port=3306;dbname=krishirakshak;charset=utf8mb4"
```

Then execute:

```powershell
& "C:\xampp\php\php.exe" seed.php
```

This creates the four demonstration accounts.

Passwords are hashed before being stored in MySQL.

### 6. Start the Website

Run the local startup script:

```powershell
powershell -ExecutionPolicy Bypass -File .\start-local.ps1
```

Open the following address in your browser:

```text
http://localhost:8000
```

Keep the terminal running while using the website.

To stop the server, press Ctrl+C.

## Demo Accounts

| Role | Email | Password |
|---|---|---|
| Farmer | farmer@example.test | Demo@12345 |
| NGO Reviewer | ngo@example.test | Demo@12345 |
| Insurance Officer | insurer@example.test | Demo@12345 |
| Government Analyst | government@example.test | Demo@12345 |

These accounts are intended exclusively for local demonstration and testing.

Remove demo accounts before any public deployment.

## User Roles

### Farmer / Field Agent

- Apply for insurance policies.
- Pay simulated premiums.
- Submit crop damage claims.
- Upload photographs and location evidence.
- Link claims to active insurance policies.
- Track claim and compensation status.
- Respond to correction requests.
- Submit grievances.
- Access the AI assistant.

### NGO Reviewer

- Review submitted claims.
- Examine photographic and weather evidence.
- Generate AI-assisted observations.
- Verify crop damage percentages.
- Request corrections when necessary.

### Insurance Officer

- Issue insurance policies.
- Review verified claims.
- Approve or reject compensation requests.
- Record simulated compensation payments.
- Manage insurance-related records.

### Government Analyst

- Configure crop insurance coverage rates.
- Monitor regional claim statistics.
- Monitor compensation activity.
- Identify delayed cases through available notifications.

## Database Structure

The application uses eight MySQL tables.

| Table | Purpose |
|---|---|
| users | User accounts and roles |
| claims | Crop damage reports |
| reviews | Verification decisions and remarks |
| rates | Crop and district insurance rates |
| policies | Insurance policy records |
| settlements | Compensation and payment records |
| grievances | Complaints and resolutions |
| notification_reads | Notification read status |

## Insurance Calculations

Insurance coverage:

```text
Coverage = Insured area × Coverage rate per hectare
```

Insurance premium:

```text
Premium = Coverage × Premium percentage / 100
```

Maximum compensation:

```text
Affected-area compensation =
Total coverage × (Damaged area / Insured area)
× Verified damage percentage / 100
```

The maximum payable amount is limited by both the affected-area compensation and the remaining policy coverage.

All insurance rates, premium payments and compensation settlements are for educational demonstration.

## AI Integration

The application uses Groq for its AI assistant and image-based damage assessment.

Configure GROQ_API_KEY locally before starting the PHP server.

AI-generated observations are advisory and must not replace human verification.

The AI assistant provides general guidance and does not directly access personal claim records.

Use only synthetic or consented demonstration images.

Internet connectivity and access to the configured Groq models are required.

## Weather Integration

Historical weather evidence is retrieved using Open-Meteo.

Weather retrieval requires valid GPS coordinates, internet connectivity and an available historical date.

Weather information supports verification but does not independently establish crop damage.

## Offline Functionality

Offline claim drafts use IndexedDB and browser-side functionality.

The farmer must sign in and open the claim form before losing connectivity. Saved drafts can be synchronized after reconnecting.

Offline drafts are stored locally and are not encrypted.

End-to-end offline synchronization testing has been deferred.

## Project Structure

```text
Krishirakshak/
├── public/
│   ├── assets/
│   ├── index.html
│   ├── style.css
│   ├── app.js
│   ├── api.php
│   ├── extras.js
│   ├── extras.php
│   ├── insurance.php
│   └── sw.js
├── storage/
├── config.php
├── schema.sql
├── migration_v2.sql
├── migration_v3.sql
├── seed.php
├── start-local.example.ps1
├── start-local.ps1
├── .gitignore
└── README.md
```

The storage directory and private startup script are excluded from GitHub and are created or configured locally.

## Team Collaboration

Each team member should use their own GitHub account and local development environment.

### Get the Latest Code

```bash
git switch main
git pull origin main
```

### Create a Development Branch

```bash
git switch -c feature/your-feature-name
```

### Commit Changes

```bash
git add .
git commit -m "Describe your changes"
```

Review staged files before committing to ensure credentials and private data are excluded.

### Push Changes

```bash
git push -u origin feature/your-feature-name
```

Create a pull request on GitHub and request a review before merging into main.

Avoid directly modifying the main branch.

Database structure changes must be shared through SQL migration files.

Each developer maintains their own local MySQL database. GitHub shares source code and SQL files, not live database records.

## Troubleshooting

### Database Not Connected

- Ensure MySQL Server is running.
- Verify the database name, username and password.
- Confirm that MySQL is using the configured port.
- Start PHP using the configured local startup script.
- Ensure pdo_mysql is enabled.

### AI Not Working

- Verify the Groq API key.
- Ensure PHP cURL is enabled.
- Check internet connectivity.
- Confirm that the configured AI model is available.

### Image Upload Failed

- Ensure the storage directory exists and is writable.
- Check PHP upload size settings.
- Use a supported image format within the application size limit.

### Port 8000 Already in Use

Stop the previous PHP server before starting another instance.

## Testing Status

The core insurance workflow, dashboards, AI integration, weather evidence, grievances, notifications and multilingual functionality have been reported as tested locally.

Offline synchronization testing remains pending.

A fresh installation on another team member's laptop should be tested before considering the setup fully verified.

## Limitations

- Premium and compensation payments are simulated.
- No real banking or payment gateway integration.
- No official government or insurance company integration.
- Insurance rates are demonstration values.
- AI assessments are not authoritative damage certifications.
- Language translation covers common interface labels; some text may remain untranslated.
- Offline synchronization requires further testing.
- Notifications are in-app only, without SMS or email delivery.
- No production security certification.

Production deployment would require HTTPS, stronger authentication, secure session configuration, upload hardening, rate limiting, data protection controls and a comprehensive security review.

## Security Guidelines

- Never commit API keys or database passwords.
- Keep start-local.ps1 private.
- Keep uploaded crop photographs and database backups outside the public web directory.
- Use synthetic data for demonstrations.
- Review code and staged files before pushing changes.
- Do not publicly deploy the demonstration accounts.

## Developed By

Team VisionForge

Krishirakshak AI — Educational Crop Insurance Prototype

Evidence first. Human decisions always.