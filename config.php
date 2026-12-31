<?php

return ['dsn'=>getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=krishirakshak;charset=utf8mb4','user'=>getenv('DB_USER') ?: 'root','password'=>getenv('DB_PASSWORD') ?: '', 'gemini_key'=>getenv('GEMINI_API_KEY') ?: '', 'gemini_model'=>getenv('GEMINI_MODEL') ?: 'gemini-2.5-flash'];
