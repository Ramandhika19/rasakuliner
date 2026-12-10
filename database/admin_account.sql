-- Admin account for RasaKuliner
-- Run this once in phpMyAdmin against the rasakuliner database.
-- Password: 123 (stored as a bcrypt hash).
-- roles.id = 3 is the admin role in the supplied database dump.

START TRANSACTION;

INSERT INTO users (nama, email, password_hash, status, email_verified_at)
VALUES (
    'Admin RasaKuliner',
    'rasanasional3d4@gmail.com',
    '$2y$12$Iqf36kg24lrm2jHaTnJ0.ejP.YTX6iGMPpXTTPfo0xh3JiJcsMNqm',
    'active',
    NOW()
)
ON DUPLICATE KEY UPDATE
    nama = VALUES(nama),
    password_hash = VALUES(password_hash),
    status = 'active',
    email_verified_at = COALESCE(email_verified_at, NOW());

-- Remove any old role assignment for this admin account, then assign admin.
DELETE ur
FROM user_roles ur
INNER JOIN users u ON u.id = ur.user_id
WHERE u.email = 'rasanasional3d4@gmail.com';

INSERT INTO user_roles (user_id, role_id, assigned_by)
SELECT id, 3, NULL
FROM users
WHERE email = 'rasanasional3d4@gmail.com'
LIMIT 1;

COMMIT;
