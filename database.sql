-- OneSign PostgreSQL schema and PL/pgSQL routines
-- Politeknik Negeri Jakarta - Jurusan TIK

-- 1. Tabel users
CREATE TABLE IF NOT EXISTS users (
    id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('pemohon', 'penandatangan', 'admin')),
    identifier_number VARCHAR(30) NULL,
    department VARCHAR(100) DEFAULT 'Teknik Informatika dan Komputer',
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 1b. Tabel document_classifications
CREATE TABLE IF NOT EXISTS document_classifications (
    id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    badge_label VARCHAR(50) NOT NULL DEFAULT 'Khusus Sivitas',
    description TEXT NULL,
    verification_level VARCHAR(100) NOT NULL DEFAULT 'Level Verifikasi: Standar',
    tier_code VARCHAR(20) NOT NULL DEFAULT 'TIER-1',
    tier_level INT NOT NULL DEFAULT 1,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 1c. Tabel document_categories
CREATE TABLE IF NOT EXISTS document_categories (
    id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    description TEXT NULL,
    default_classification VARCHAR(20) NOT NULL DEFAULT 'internal' CHECK (default_classification IN ('publik', 'internal', 'rahasia')),
    icon_name VARCHAR(50) NOT NULL DEFAULT 'description',
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabel documents
CREATE TABLE IF NOT EXISTS documents (
    id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    requester_id INT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    title VARCHAR(200) NOT NULL,
    notes TEXT NULL,
    category VARCHAR(100) NOT NULL,
    confidentiality VARCHAR(20) NOT NULL DEFAULT 'internal' CHECK (confidentiality IN ('publik', 'internal', 'rahasia')),
    original_filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    signed_file_path VARCHAR(255) NULL,
    signed_file_hash CHAR(64) NULL,
    file_size INT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'menunggu' CHECK (status IN ('menunggu', 'disetujui', 'ditolak')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Tabel document_signers
CREATE TABLE IF NOT EXISTS document_signers (
    id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    document_id INT NOT NULL REFERENCES documents(id) ON DELETE CASCADE,
    signer_id INT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    page_number INT NOT NULL DEFAULT 1,
    pos_x DOUBLE PRECISION NOT NULL DEFAULT 0,
    pos_y DOUBLE PRECISION NOT NULL DEFAULT 0,
    box_width DOUBLE PRECISION NOT NULL DEFAULT 170,
    box_height DOUBLE PRECISION NOT NULL DEFAULT 80,
    signature_type VARCHAR(20) NULL CHECK (signature_type IN ('canvas', 'paraf')),
    signature_image_path VARCHAR(255) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'menunggu' CHECK (status IN ('menunggu', 'disetujui', 'ditolak')),
    rejection_note TEXT NULL,
    signed_at TIMESTAMP NULL,
    verify_token VARCHAR(64) NULL,
    signer_ip VARCHAR(45) NULL
);

-- 4. Tabel audit_logs
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id INT NULL REFERENCES users(id) ON DELETE SET NULL,
    document_id INT NULL REFERENCES documents(id) ON DELETE SET NULL,
    action VARCHAR(50) NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) NOT NULL,
    created_at TIMESTAMP(3) DEFAULT CURRENT_TIMESTAMP(3)
);

-- Indeks untuk query dashboard, keunikan pengguna, verifikasi token, dan audit log
CREATE UNIQUE INDEX IF NOT EXISTS uq_users_email_lower ON users (LOWER(email));
CREATE UNIQUE INDEX IF NOT EXISTS uq_users_identifier_number ON users (identifier_number) WHERE identifier_number IS NOT NULL AND identifier_number <> '';
CREATE INDEX IF NOT EXISTS idx_doc_requester ON documents(requester_id);
CREATE INDEX IF NOT EXISTS idx_doc_status ON documents(status);
CREATE INDEX IF NOT EXISTS idx_doc_created ON documents(created_at);
CREATE INDEX IF NOT EXISTS idx_signer_status ON document_signers(signer_id, status);
CREATE INDEX IF NOT EXISTS idx_audit_created ON audit_logs(created_at);
CREATE INDEX IF NOT EXISTS idx_verify_token ON document_signers(verify_token);

-- Trigger function pengganti ON UPDATE CURRENT_TIMESTAMP MySQL
CREATE OR REPLACE FUNCTION fn_set_updated_at()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at := CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_categories_updated_at ON document_categories;
CREATE TRIGGER trg_categories_updated_at
BEFORE UPDATE ON document_categories
FOR EACH ROW
EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_documents_updated_at ON documents;
CREATE TRIGGER trg_documents_updated_at
BEFORE UPDATE ON documents
FOR EACH ROW
EXECUTE FUNCTION fn_set_updated_at();

-- Procedure penulisan audit log agar pemanggil PHP memakai kontrak seragam
CREATE OR REPLACE PROCEDURE sp_write_audit_log(
    p_user_id     INT DEFAULT NULL,
    p_document_id INT DEFAULT NULL,
    p_action      VARCHAR DEFAULT 'INFO',
    p_details     TEXT DEFAULT NULL,
    p_ip_address  VARCHAR DEFAULT '127.0.0.1',
    p_user_agent  VARCHAR DEFAULT 'Unknown'
)
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO audit_logs (user_id, document_id, action, details, ip_address, user_agent)
    VALUES (
        p_user_id,
        p_document_id,
        COALESCE(NULLIF(TRIM(p_action), ''), 'INFO'),
        p_details,
        COALESCE(NULLIF(TRIM(p_ip_address), ''), '127.0.0.1'),
        LEFT(COALESCE(p_user_agent, 'Unknown'), 255)
    );
END;
$$;

-- Procedure penolakan dokumen secara atomik dengan row lock dan exception terstruktur
CREATE OR REPLACE PROCEDURE sp_reject_document(
    p_doc_id         INT,
    p_signer_id      INT,
    p_rejection_note TEXT
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_entry_id    document_signers.id%TYPE;
    v_sign_status document_signers.status%TYPE;
BEGIN
    IF TRIM(COALESCE(p_rejection_note, '')) = '' THEN
        RAISE EXCEPTION 'Alasan penolakan dokumen wajib dicantumkan.' USING ERRCODE = 'P0001';
    END IF;

    SELECT ds.id, ds.status
    INTO v_entry_id, v_sign_status
    FROM documents d
    JOIN document_signers ds ON d.id = ds.document_id
    WHERE d.id = p_doc_id AND ds.signer_id = p_signer_id
    LIMIT 1
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Dokumen tidak ditemukan atau Anda tidak memiliki hak penandatanganan.' USING ERRCODE = 'P0002';
    END IF;

    IF v_sign_status <> 'menunggu' THEN
        RAISE EXCEPTION 'Dokumen ini sudah pernah diproses sebelumnya dan statusnya terkunci.' USING ERRCODE = 'P0003';
    END IF;

    UPDATE document_signers
    SET status = 'ditolak',
        rejection_note = TRIM(p_rejection_note),
        signed_at = CURRENT_TIMESTAMP
    WHERE id = v_entry_id AND status = 'menunggu';

    UPDATE documents
    SET status = 'ditolak'
    WHERE id = p_doc_id;
END;
$$;

-- Function ringkasan metrik dokumen untuk seluruh dashboard peran
CREATE OR REPLACE FUNCTION fn_dashboard_stats(
    p_role    VARCHAR,
    p_user_id INT DEFAULT NULL
)
RETURNS TABLE (
    total_docs    BIGINT,
    pending_docs  BIGINT,
    approved_docs BIGINT,
    rejected_docs BIGINT
)
LANGUAGE plpgsql
AS $$
BEGIN
    IF p_role = 'pemohon' THEN
        RETURN QUERY
        SELECT
            COUNT(*)::BIGINT,
            COUNT(*) FILTER (WHERE status = 'menunggu')::BIGINT,
            COUNT(*) FILTER (WHERE status = 'disetujui')::BIGINT,
            COUNT(*) FILTER (WHERE status = 'ditolak')::BIGINT
        FROM documents
        WHERE requester_id = p_user_id;
    ELSIF p_role = 'penandatangan' THEN
        RETURN QUERY
        SELECT
            COUNT(*)::BIGINT,
            COUNT(*) FILTER (WHERE status = 'menunggu')::BIGINT,
            COUNT(*) FILTER (WHERE status = 'disetujui')::BIGINT,
            COUNT(*) FILTER (WHERE status = 'ditolak')::BIGINT
        FROM document_signers
        WHERE signer_id = p_user_id;
    ELSE
        RETURN QUERY
        SELECT
            COUNT(*)::BIGINT,
            COUNT(*) FILTER (WHERE status = 'menunggu')::BIGINT,
            COUNT(*) FILTER (WHERE status = 'disetujui')::BIGINT,
            COUNT(*) FILTER (WHERE status = 'ditolak')::BIGINT
        FROM documents;
    END IF;
END;
$$;

-- Seed Data Pengguna (kata sandi awal: password123)
INSERT INTO users (full_name, email, password_hash, role, identifier_number, department, is_active)
VALUES
('Bambang Warsuta, S.Kom., M.T.I.', 'bambang.warsuta@tik.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'penandatangan', '198411292020121002', 'Teknik Informatika dan Komputer', 1),
('Dr. Anita Hidayati, S.Kom., M.Kom.', 'anita.hidayati@tik.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'penandatangan', '197908032003122003', 'Teknik Informatika dan Komputer', 1),
('Asep Taufik Muharram, S.Kom, M.Kom.', 'asep.muharram@tik.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'penandatangan', '198410282019031005', 'Teknik Informatika dan Komputer', 1),
('Iwan Sonjaya, S.T., M.T.', 'iwan.sonjaya@tik.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'penandatangan', '197605302008121002', 'Teknik Informatika dan Komputer', 1),
('Risna Sari, S.Kom., M.T.I.', 'risna.sari@tik.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'penandatangan', '198502272015042001', 'Teknik Informatika dan Komputer', 1),
('Bagus Wijaya Cahya Utama', 'bagus.wijaya.cahya.utama.tik25@stu.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'pemohon', '2507411054', 'Teknik Informatika dan Komputer', 1),
('Dhafin Azka Permana', 'dhafin.azka.permana.tik25@stu.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'pemohon', '2507411084', 'Teknik Informatika dan Komputer', 1),
('Karolina Mirna Safuf', 'karolina.mirna.safuf.tik25@stu.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'pemohon', '2507411062', 'Teknik Informatika dan Komputer', 1),
('Rahmat Maulana', 'rahmat.maulana.tik25@stu.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'pemohon', '2507411057', 'Teknik Informatika dan Komputer', 1),
('Shafwan Kaisar Atmaja', 'shafwan.kaisar.atmaja.tik25@stu.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'pemohon', '2507411078', 'Teknik Informatika dan Komputer', 1),
('Rini Maharani, A.Md.', 'rini.maharani@tik.pnj.ac.id', '$2y$10$7RFM5CbuvKDHLydvKv/yeOAEuSHlZWwKarpiCUo/D8/J40hskRIgO', 'admin', '199208102018032001', 'Tata Usaha TIK', 1)
ON CONFLICT (email) DO UPDATE SET
    full_name = EXCLUDED.full_name,
    role = EXCLUDED.role,
    identifier_number = EXCLUDED.identifier_number,
    department = EXCLUDED.department;

-- Seed Data Klasifikasi Dokumen
INSERT INTO document_classifications (name, code, badge_label, description, verification_level, tier_code, tier_level, is_active)
VALUES
('Publik Terbuka', 'publik', 'Bebas Akses', 'Dokumen pengumuman, SK umum, atau brosur yang dapat diverifikasi publik tanpa otentikasi login portal akademis.', 'Level Verifikasi: QR Code Terbuka', 'TIER-0', 0, 1),
('Internal Kampus', 'internal', 'Khusus Sivitas', 'Hanya dapat diunduh dan dilihat oleh akun mahasiswa, dosen, atau tenaga kependidikan aktif institusi via SSO.', 'Level Verifikasi: SSO Edu-ID Required', 'TIER-1', 1, 1),
('Rahasia Terbatas', 'rahasia', 'Restricted', 'Transkrip nilai, data pribadi, atau evaluasi akademik yang memerlukan otorisasi peran berwenang dan izin akses temporer.', 'Level Verifikasi: Dual-Factor Auth + Watermark', 'TIER-2', 2, 1)
ON CONFLICT (code) DO UPDATE SET
    name = EXCLUDED.name,
    badge_label = EXCLUDED.badge_label,
    description = EXCLUDED.description,
    verification_level = EXCLUDED.verification_level,
    tier_code = EXCLUDED.tier_code,
    tier_level = EXCLUDED.tier_level;

-- Seed Data Kategori Dokumen
INSERT INTO document_categories (name, code, description, default_classification, icon_name, is_active)
VALUES
('Tugas Akhir / Skripsi', 'SK-THESIS-FINAL', 'Naskah final kelulusan sarjana & pascasarjana berserta lembar pengesahan dewan penguji', 'internal', 'school', 1),
('Surat Rekomendasi Magang & MBKM', 'SR-MBKM-DIR', 'Rekomendasi resmi magang mandiri & industri kementerian bertandatangan dekanat', 'publik', 'assignment_turned_in', 1),
('Lembar Pengesahan Laporan', 'LP-LAP-PRAK', 'Pengesahan laporan praktikum laboratorium dan proyek akhir semester mahasiswa', 'internal', 'verified', 1),
('Nota Dinas Dekanat', 'ND-DEK-TIK', 'Surat dinas internal kedinasan antar pimpinan departemen dan program studi', 'rahasia', 'gavel', 1),
('Berita Acara Sidang', 'BA-SID-KOMP', 'Berita acara resmi pelaksanaan sidang proposal dan sidang komprehensif kelulusan akhir', 'rahasia', 'fact_check', 1),
('Administrasi Akademik Lainnya', 'ADM-AKAD-GEN', 'Dokumen pengajuan berkas administrasi umum dan pengantar perkuliahan', 'internal', 'description', 1)
ON CONFLICT (code) DO UPDATE SET
    name = EXCLUDED.name,
    description = EXCLUDED.description,
    default_classification = EXCLUDED.default_classification,
    icon_name = EXCLUDED.icon_name;
