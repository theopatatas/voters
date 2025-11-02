-- Create table to store individual voter ballots
CREATE TABLE IF NOT EXISTS voter_ballots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id INT NOT NULL,
    school_id VARCHAR(50),
    candidate_id INT NOT NULL,
    position VARCHAR(100),
    vote_date DATE,
    vote_time TIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_voter (voter_id),
    INDEX idx_school (school_id),
    INDEX idx_candidate (candidate_id)
);

