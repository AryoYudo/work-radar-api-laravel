CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    user_uuid UUID DEFAULT uuid_generate_v4() UNIQUE,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(62) NOT NULL,
    location_house VARCHAR(62),
    location_office VARCHAR(62),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE tasks (
    id SERIAL PRIMARY KEY,
    task_uuid UUID DEFAULT uuid_generate_v4() UNIQUE,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    priority VARCHAR(20) CHECK (priority IN ('low','medium','high')),
    is_recurring BOOLEAN DEFAULT FALSE,
    is_done BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
);

CREATE TABLE task_schedule (
    id SERIAL PRIMARY KEY,
    task_id INT NOT NULL,
    task_date DATE NOT NULL,
    is_done BOOLEAN DEFAULT FALSE,

    CONSTRAINT fk_task
        FOREIGN KEY (task_id)
        REFERENCES tasks(id)
        ON DELETE CASCADE
);

CREATE TABLE task_recurrence (
    id SERIAL PRIMARY KEY,
    task_id INT NOT NULL,
    day_of_week INT NOT NULL CHECK (day_of_week BETWEEN 0 AND 6),
    -- 0 = Minggu, 1 = Senin, ... 6 = Sabtu

    CONSTRAINT fk_task_recurrence
        FOREIGN KEY (task_id)
        REFERENCES tasks(id)
        ON DELETE CASCADE
);
