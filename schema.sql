-- Jalankan sekali di database kosong (psql -d evaluasi_mbg -f schema.sql).
-- Session TIDAK memakai database (cookie bertanda tangan), jadi tidak ada tabel php_sessions.

CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(10)  NOT NULL CHECK (role IN ('siswa', 'guru', 'admin')),
    nama          VARCHAR(100) NOT NULL,
    kelas         VARCHAR(10),
    aktif         BOOLEAN      NOT NULL DEFAULT TRUE,
    dibuat        TIMESTAMP    NOT NULL DEFAULT NOW()
);

CREATE TABLE questions (
    id      SERIAL PRIMARY KEY,
    role    VARCHAR(10)  NOT NULL CHECK (role IN ('siswa', 'guru')),
    urutan  INT          NOT NULL DEFAULT 1,
    teks    VARCHAR(300) NOT NULL,
    tipe    VARCHAR(10)  NOT NULL CHECK (tipe IN ('rating', 'teks')),
    label   VARCHAR(30),
    berlaku DATE         NOT NULL DEFAULT CURRENT_DATE,
    aktif   BOOLEAN      NOT NULL DEFAULT TRUE
);
CREATE INDEX ON questions (role, berlaku);

CREATE TABLE evaluations (
    id      SERIAL PRIMARY KEY,
    user_id INT       NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tanggal DATE      NOT NULL,
    masukan TEXT,
    dibuat  TIMESTAMP NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, tanggal)
);
CREATE INDEX ON evaluations (tanggal);

CREATE TABLE answers (
    id            SERIAL PRIMARY KEY,
    evaluation_id INT NOT NULL REFERENCES evaluations(id) ON DELETE CASCADE,
    question_id   INT NOT NULL REFERENCES questions(id),
    nilai         SMALLINT CHECK (nilai BETWEEN 1 AND 5),
    jawaban       TEXT
);
CREATE INDEX ON answers (evaluation_id);
CREATE INDEX ON answers (question_id);

CREATE TABLE login_attempts (
    id       SERIAL PRIMARY KEY,
    ip       VARCHAR(45) NOT NULL,
    username VARCHAR(50) NOT NULL,
    waktu    TIMESTAMP   NOT NULL DEFAULT NOW()
);
CREATE INDEX ON login_attempts (ip, waktu);
CREATE INDEX ON login_attempts (username, waktu);

-- Pertanyaan awal (bisa diubah admin di menu Soal)
INSERT INTO questions (role, urutan, teks, tipe, label) VALUES
 ('siswa', 1, 'Bagaimana rasa makanan MBG hari ini?',          'rating', 'Rasa'),
 ('siswa', 2, 'Bagaimana kebersihan penyajian makanan?',        'rating', 'Kebersihan'),
 ('siswa', 3, 'Bagaimana porsi makanan yang kamu terima?',      'rating', 'Porsi'),
 ('guru',  1, 'Apakah distribusi makanan tepat waktu?',          'teks',   NULL),
 ('guru',  2, 'Apakah jumlah makanan sesuai jumlah siswa?',      'teks',   NULL),
 ('guru',  3, 'Apa kendala yang ditemui hari ini?',              'teks',   NULL);

-- Index tambahan (aman dijalankan ulang)
CREATE INDEX IF NOT EXISTS answers_eval_q_idx ON answers (evaluation_id, question_id);
CREATE INDEX IF NOT EXISTS evaluations_dibuat_idx ON evaluations (dibuat DESC);
CREATE INDEX IF NOT EXISTS users_role_aktif_idx ON users (role, aktif);
DROP TABLE IF EXISTS php_sessions;   -- sisa versi lama
