USE krishirakshak;
CREATE TABLE IF NOT EXISTS notification_reads(user_id INT NOT NULL,event_key VARCHAR(100) NOT NULL,read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(user_id,event_key),FOREIGN KEY(user_id) REFERENCES users(id));
