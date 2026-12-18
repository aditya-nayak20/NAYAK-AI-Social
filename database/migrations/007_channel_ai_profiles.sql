USE nayak_ai_social;
CREATE TABLE IF NOT EXISTS channel_ai_profiles (
 channel_id BIGINT UNSIGNED PRIMARY KEY,
 niche VARCHAR(150) NOT NULL DEFAULT 'General',
 language ENUM('Hindi','English','Rajasthani') NOT NULL DEFAULT 'Hindi',
 video_format ENUM('shorts','long') NOT NULL DEFAULT 'shorts',
 voice_language ENUM('hi','en') NOT NULL DEFAULT 'hi',
 scene_seconds TINYINT UNSIGNED NOT NULL DEFAULT 5,
 content_instructions VARCHAR(1000) NOT NULL DEFAULT '',
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_channel_ai_profile FOREIGN KEY(channel_id) REFERENCES channels(id) ON DELETE CASCADE
);
