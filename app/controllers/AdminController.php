<?php
class AdminController extends ControllerBase
{
    private function requireAdmin()
    {
        if (empty($_SESSION['user_id']) || empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            $this->response->redirect('login-user')->send();
            return false;
        }
        $ownerEmail = strtolower(trim((string)$this->config->mailer->admin_email));
        $admin = $this->db->fetchOne('SELECT email FROM users WHERE id=:id LIMIT 1', Phalcon\Db::FETCH_ASSOC, ['id'=>(int)$_SESSION['user_id']]);
        if ($ownerEmail === '' || !$admin || strtolower(trim((string)$admin['email'])) !== $ownerEmail) {
            unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_role']);
            $this->response->redirect('login-user')->send();
            return false;
        }
        return true;
    }

    private function notifySeller($email, $name, $status, $reason)
    {
        $mailer = new SmtpMailer($this->config->mailer);
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        if ($status === 'verified') {
            $subject = 'Pendaftaran Seller RasaKuliner disetujui';
            $message = '<div style="background:#e2ede5;border-radius:12px;padding:18px;margin:20px 0;color:#17402f"><div style="font-size:12px;font-weight:bold;color:#215f46">STATUS PENDAFTARAN</div><div style="font-size:22px;font-weight:bold;margin-top:6px">✓ Seller disetujui</div></div><p style="font-size:14px;line-height:1.7;color:#5b6b62">Selamat, pendaftaran usaha Anda telah disetujui. Akses Seller RasaKuliner sekarang sudah aktif.</p><p style="margin:24px 0"><a href="' . htmlspecialchars(rtrim((string)$this->config->mailer->app_url, '/') . '/login-user', ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;padding:14px 22px;background:#17402f;color:#fff;text-decoration:none;border-radius:9px;font-weight:bold">MASUK KE RASAKULINER →</a></p>';
        } else {
            $subject = 'Pembaruan pendaftaran Seller RasaKuliner';
            $safeReason = htmlspecialchars($reason, ENT_QUOTES, 'UTF-8');
            $message = '<div style="background:#fdf0cd;border-radius:12px;padding:18px;margin:20px 0;color:#80520b"><div style="font-size:12px;font-weight:bold">STATUS PENDAFTARAN</div><div style="font-size:22px;font-weight:bold;margin-top:6px">Pendaftaran belum disetujui</div></div><p style="font-size:14px;line-height:1.7;color:#5b6b62">Halo ' . $safeName . ', mohon maaf pendaftaran Seller Anda belum dapat kami setujui saat ini.</p>';
            if ($safeReason !== '') $message .= '<div style="background:#f5f6f0;border-left:4px solid #c8321f;padding:15px 18px;margin:18px 0"><b style="color:#17402f">Catatan dari admin</b><p style="margin:7px 0 0;line-height:1.7">' . nl2br($safeReason) . '</p></div>';
            $message .= '<p style="font-size:14px;line-height:1.7;color:#5b6b62">Silakan perbaiki data usaha sesuai catatan di atas sebelum mengajukan kembali.</p>';
        }
        $mailer->send($email, $subject, '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Hasil verifikasi Seller - RasaKuliner</title></head><body style="margin:0;padding:32px 12px;background:#f5f6f0;font-family:Arial,Helvetica,sans-serif;color:#1b2a22"><div style="max-width:620px;margin:0 auto;background:#fff;border:1px solid #dde3d8;border-radius:20px;overflow:hidden"><div style="background:#17402f;padding:28px 34px;color:#fff"><div style="font-size:13px;letter-spacing:2px;color:#f0a81d;font-weight:bold">✿ RASAKULINER</div><div style="font-size:12px;color:#d4e3d9;margin-top:7px">Ruang untuk mengenal kekayaan rasa Nusantara</div></div><div style="padding:34px"><div style="font-size:12px;letter-spacing:1.5px;color:#b87800;font-weight:bold;text-transform:uppercase">PEMBARUAN PENDAFTARAN</div><h1 style="font-size:27px;line-height:1.25;margin:10px 0 12px;color:#17402f">Hasil verifikasi Seller</h1><p style="font-size:15px;line-height:1.75;color:#5b6b62;margin:0 0 24px">Admin telah menyelesaikan pemeriksaan pendaftaranmu.</p>' . $message . '<div style="border-top:1px solid #dde3d8;margin-top:28px;padding-top:18px;color:#758279;font-size:12px;line-height:1.6">Email otomatis dari RasaKuliner. Mohon tidak membalas email ini.<br>Merawat rasa, menjaga cerita.</div></div></div></body></html>');
    }

    public function sellersAction()
    {
        if (!$this->requireAdmin()) return;
        $message = '';
        $error = '';
        if ($this->request->isPost()) {
            $token = (string)$this->request->getPost('csrf_token');
            if (empty($_SESSION['csrf_admin']) || !hash_equals($_SESSION['csrf_admin'], $token)) {
                $error = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
            } else {
                $uid = (int)$this->request->getPost('user_id');
                $decision = (string)$this->request->getPost('decision');
                $reason = trim((string)$this->request->getPost('rejection_reason'));
                if ($uid < 1 || !in_array($decision, ['approve', 'reject'], true)) {
                    $error = 'Data keputusan tidak valid.';
                } elseif ($decision === 'reject' && $reason === '') {
                    $error = 'Alasan penolakan wajib diisi.';
                } else {
                    $profile = $this->db->fetchOne(
                        "SELECT u.id,u.nama,u.email,sp.verification_status FROM users u JOIN seller_profiles sp ON sp.user_id=u.id WHERE u.id=:id LIMIT 1",
                        Phalcon\Db::FETCH_ASSOC, ['id'=>$uid]
                    );
                    if (!$profile || $profile['verification_status'] !== 'pending') {
                        $error = 'Pendaftaran tidak ditemukan atau sudah diproses.';
                    } else {
                        $newStatus = $decision === 'approve' ? 'verified' : 'rejected';
                        $this->db->begin();
                        try {
                            $this->db->execute(
                                'UPDATE seller_profiles SET verification_status=:status,verified_by=:admin,verified_at=NOW(),rejection_reason=:reason WHERE user_id=:uid AND verification_status=\'pending\'',
                                ['status'=>$newStatus,'admin'=>(int)$_SESSION['user_id'],'reason'=>$decision === 'reject' ? $reason : null,'uid'=>$uid]
                            );
                            if ($decision === 'approve') {
                                $role = $this->db->fetchOne("SELECT id FROM roles WHERE slug='seller' LIMIT 1", Phalcon\Db::FETCH_ASSOC);
                                if (!$role) throw new Exception('Role seller tidak ditemukan di database.');
                                $this->db->execute('INSERT IGNORE INTO user_roles (user_id,role_id,assigned_by) VALUES (:uid,:rid,:admin)', ['uid'=>$uid,'rid'=>$role['id'],'admin'=>(int)$_SESSION['user_id']]);
                            } else {
                                $this->db->execute("DELETE ur FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=:uid AND r.slug='seller'", ['uid'=>$uid]);
                            }
                            $this->db->commit();
                            try {
                                $this->notifySeller($profile['email'], $profile['nama'], $newStatus, $reason);
                                $message = $decision === 'approve'
                                    ? 'Seller berhasil disetujui. Server Gmail menerima email pemberitahuan untuk dikirim ke ' . $profile['email'] . '. Jika belum terlihat, periksa folder Spam/Promosi.'
                                    : 'Pendaftaran ditolak. Server Gmail menerima email pemberitahuan untuk dikirim ke ' . $profile['email'] . '. Jika belum terlihat, periksa folder Spam/Promosi.';
                            } catch (\Throwable $mailError) {
                                error_log('RasaKuliner seller decision email failed: ' . get_class($mailError) . ': ' . $mailError->getMessage());
                                $message = 'Status Seller berhasil diperbarui, tetapi email gagal dikirim. Detail penyebab tercatat di log error PHP (RasaKuliner seller decision email failed). Periksa SMTP host, port, username, Google App Password, dan alamat Gmail pengirim.';
                            }
                        } catch (\Throwable $e) {
                            $this->db->rollback();
                            $error = 'Gagal memproses pendaftaran. Periksa struktur database.';
                        }
                    }
                }
            }
        }

        if (empty($_SESSION['csrf_admin'])) $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
        $this->view->csrfToken = $_SESSION['csrf_admin'];
        $this->view->pendingSellers = $this->db->fetchAll(
            "SELECT u.id,u.nama,u.email,sp.nama_usaha,sp.jenis_usaha,sp.nomor_telepon,sp.alamat,sp.created_at FROM users u JOIN seller_profiles sp ON sp.user_id=u.id WHERE sp.verification_status='pending' ORDER BY sp.created_at ASC",
            Phalcon\Db::FETCH_OBJ
        );
        $this->view->message = $message;
        $this->view->error = $error;
        $this->view->title = 'Verifikasi Seller — RasaKuliner';
    }

    public function foodsAction()
    {
        if (!$this->requireAdmin()) return;
        $message = '';
        $error = '';
        if (empty($_SESSION['csrf_admin'])) $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
        if ($this->request->isPost()) {
            $token = (string)$this->request->getPost('csrf_token');
            $id = (int)$this->request->getPost('kuliner_id');
            $decision = (string)$this->request->getPost('decision');
            $reason = trim((string)$this->request->getPost('rejection_reason'));
            if (!hash_equals($_SESSION['csrf_admin'], $token) || $id < 1 || !in_array($decision, ['approve','reject'], true)) {
                $error = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
            } elseif ($decision === 'reject' && $reason === '') {
                $error = 'Alasan penolakan wajib diisi.';
            } else {
                $food = $this->db->fetchOne(
                    "SELECT k.*,sp.nama_usaha,sp.verification_status FROM kuliner k
                     JOIN seller_profiles sp ON sp.user_id=k.owner_user_id
                     WHERE k.id=:id AND k.owner_user_id IS NOT NULL AND k.status='pending' LIMIT 1",
                    Phalcon\Db::FETCH_OBJ, ['id'=>$id]
                );
                if (!$food || $food->verification_status !== 'verified') {
                    $error = 'Pengajuan tidak ditemukan atau akun Seller belum terverifikasi.';
                } elseif ($decision === 'approve' && (trim((string)$food->lokasi_alamat) === '' || $food->latitude === null || $food->longitude === null)) {
                    $error = 'Pengajuan belum memiliki alamat dan koordinat usaha yang lengkap.';
                } else {
                    $this->db->begin();
                    try {
                        $newStatus = $decision === 'approve' ? 'approved' : 'rejected';
                        $this->db->execute(
                            "UPDATE kuliner SET status=:status,reviewed_by=:admin,reviewed_at=NOW(),rejection_reason=:reason
                             WHERE id=:id AND status='pending' AND owner_user_id IS NOT NULL",
                            ['status'=>$newStatus,'admin'=>(int)$_SESSION['user_id'],'reason'=>$decision === 'reject' ? $reason : null,'id'=>$id]
                        );
                        if ((int)$this->db->affectedRows() !== 1) throw new Exception('Pengajuan sudah diproses.');
                        $this->db->commit();
                        $message = $decision === 'approve'
                            ? 'Kuliner disetujui dan akan tampil pada katalog serta peta berdasarkan koordinat di data kuliner.'
                            : 'Pengajuan kuliner ditolak.';
                    } catch (\Throwable $e) {
                        $this->db->rollback();
                        $error = 'Gagal memproses pengajuan kuliner. Periksa data dan struktur database.';
                    }
                }
            }
        }
        $this->view->csrfToken = $_SESSION['csrf_admin'];
        $this->view->pendingFoods = $this->db->fetchAll(
            "SELECT k.id,k.nama,k.daerah,k.kategori,k.lokasi_alamat,k.latitude,k.longitude,k.submitted_at,
                    sp.nama_usaha,u.nama AS pemilik,u.email
             FROM kuliner k JOIN seller_profiles sp ON sp.user_id=k.owner_user_id
             JOIN users u ON u.id=k.owner_user_id
             WHERE k.owner_user_id IS NOT NULL AND k.status='pending'
               AND sp.verification_status='verified'
             ORDER BY k.submitted_at ASC,k.id ASC",
            Phalcon\Db::FETCH_OBJ
        );
        $this->view->message = $message;
        $this->view->error = $error;
        $this->view->title = 'Verifikasi Kuliner Mitra — RasaKuliner';
    }

    public function emailApproveAction($token)
    {
        return $this->handleEmailDecision($token, 'approve');
    }

    public function emailRejectAction($token)
    {
        return $this->handleEmailDecision($token, 'reject');
    }

    // Kompatibilitas dengan tautan lama yang memakai satu action.
    public function emailDecisionAction($token)
    {
        $decision = strtolower((string)$this->dispatcher->getParam('decision'));
        if (!in_array($decision, ['approve', 'reject'], true)) {
            $path = isset($_GET['_url']) ? (string)$_GET['_url'] : '';
            $decision = strpos($path, '/email/reject/') !== false ? 'reject' : 'approve';
        }
        return $this->handleEmailDecision($token, $decision);
    }

    private function handleEmailDecision($token, $decision)
    {
        // Set nilai default agar template tidak mengakses variabel yang belum tersedia.
        $this->view->action = null;
        $this->view->decision = $decision;
        $this->view->token = (string)$token;
        $this->view->decisionError = '';
        $this->view->message = '';
        $this->view->error = '';
        $decision = strtolower((string)$decision);
        $token = (string)$token;
        if (!in_array($decision, ['approve', 'reject'], true) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            $this->view->decisionError = 'Tautan konfirmasi tidak valid.';
            $this->view->pick('admin/email-decision');
            return;
        }

        $ownerEmail = strtolower(trim((string)$this->config->mailer->admin_email));
        if ($ownerEmail === '') {
            $this->view->decisionError = 'Email admin belum dikonfigurasi.';
            $this->view->pick('admin/email-decision');
            return;
        }

        $action = $this->db->fetchOne(
            "SELECT a.id AS action_id,a.user_id,u.nama,u.email,sp.nama_usaha,sp.verification_status
             FROM seller_email_actions a
             JOIN users u ON u.id=a.user_id
             JOIN seller_profiles sp ON sp.user_id=a.user_id
             WHERE a.token_hash=:hash AND a.used_at IS NULL AND a.expires_at>NOW()
             LIMIT 1",
            Phalcon\Db::FETCH_ASSOC,
            ['hash'=>hash('sha256',$token)]
        );

        if (!$action || $action['verification_status'] !== 'pending') {
            $this->view->action = null;
            $this->view->decisionError = 'Tautan sudah digunakan, kedaluwarsa, atau pendaftaran sudah diproses.';
            $this->view->pick('admin/email-decision');
            return;
        }

        $message = '';
        $error = '';
        if ($this->request->isPost()) {
            $reason = trim((string)$this->request->getPost('rejection_reason'));
            if ($decision === 'reject' && $reason === '') {
                $error = 'Alasan penolakan wajib diisi.';
            } else {
                $admin = $this->db->fetchOne('SELECT id FROM users WHERE LOWER(email)=:email LIMIT 1', Phalcon\Db::FETCH_ASSOC, ['email'=>$ownerEmail]);
                $adminId = $admin ? (int)$admin['id'] : null;
                $newStatus = $decision === 'approve' ? 'verified' : 'rejected';
                $this->db->begin();
                try {
                    $this->db->execute(
                        "UPDATE seller_profiles SET verification_status=:status,verified_by=:admin,verified_at=NOW(),rejection_reason=:reason WHERE user_id=:uid AND verification_status='pending'",
                        ['status'=>$newStatus,'admin'=>$adminId,'reason'=>$decision === 'reject' ? $reason : null,'uid'=>(int)$action['user_id']]
                    );
                    $changed = $this->db->affectedRows();
                    if ($changed !== 1) throw new Exception('Pendaftaran sudah diproses oleh admin lain.');
                    if ($decision === 'approve') {
                        $role = $this->db->fetchOne("SELECT id FROM roles WHERE slug='seller' LIMIT 1", Phalcon\Db::FETCH_ASSOC);
                        if (!$role) throw new Exception('Role seller tidak ditemukan.');
                        $this->db->execute(
                            'INSERT IGNORE INTO user_roles (user_id,role_id,assigned_by) VALUES (:uid,:rid,:admin)',
                            ['uid'=>(int)$action['user_id'],'rid'=>(int)$role['id'],'admin'=>$adminId]
                        );
                    } else {
                        $this->db->execute("DELETE ur FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=:uid AND r.slug='seller'", ['uid'=>(int)$action['user_id']]);
                    }
                    $this->db->execute('UPDATE seller_email_actions SET used_at=NOW() WHERE id=:id AND used_at IS NULL', ['id'=>(int)$action['action_id']]);
                    $this->db->commit();
                    try {
                        $this->notifySeller($action['email'], $action['nama'], $newStatus, $reason);
                        $message = $decision === 'approve'
                            ? 'Seller berhasil diterima dan akses Seller sudah aktif. Server Gmail menerima email keputusan untuk dikirim ke ' . $action['email'] . '. Jika belum terlihat, periksa folder Spam/Promosi.'
                            : 'Pendaftaran Seller ditolak. Server Gmail menerima email keputusan untuk dikirim ke ' . $action['email'] . '. Jika belum terlihat, periksa folder Spam/Promosi.';
                    } catch (\Throwable $mailError) {
                        error_log('RasaKuliner email decision notification failed: ' . get_class($mailError) . ': ' . $mailError->getMessage());
                        $message = 'Status Seller berhasil diperbarui, tetapi email keputusan gagal dikirim. Periksa log error PHP untuk detail SMTP.';
                    }
                    $action = null;
                } catch (\Throwable $e) {
                    $this->db->rollback();
                    $error = 'Gagal menyimpan keputusan: ' . $e->getMessage();
                }
            }
        }

        $this->view->action = $action;
        $this->view->decision = $decision;
        $this->view->token = $token;
        $this->view->message = $message;
        $this->view->error = $error;
        $this->view->title = 'Konfirmasi Seller — RasaKuliner';
        $this->view->pick('admin/email-decision');
    }


    public function providersAction()
    {
        if (!$this->requireAdmin()) return;
        $this->view->providers = $this->db->fetchAll(
            "SELECT u.id AS user_id,u.nama,u.email,sp.nama_usaha,sp.jenis_usaha,sp.nomor_telepon,sp.alamat,sp.verification_status,
                    COUNT(k.id) AS total_produk,
                    SUM(CASE WHEN k.status='pending' THEN 1 ELSE 0 END) AS produk_pending,
                    SUM(CASE WHEN k.status='approved' THEN 1 ELSE 0 END) AS produk_aktif
             FROM seller_profiles sp JOIN users u ON u.id=sp.user_id
             LEFT JOIN kuliner k ON k.owner_user_id=u.id
             GROUP BY u.id,u.nama,u.email,sp.nama_usaha,sp.jenis_usaha,sp.nomor_telepon,sp.alamat,sp.verification_status
             ORDER BY sp.created_at DESC",
            Phalcon\Db::FETCH_OBJ
        );
        $this->view->title = 'Provider / Pemilik Usaha — RasaKuliner';
    }

    public function providerProductsAction()
    {
        if (!$this->requireAdmin()) return;

        $params = $this->dispatcher->getParams();
        $uid = isset($params['id']) ? (int)$params['id'] : (int)$this->dispatcher->getParam('id');
        $message = '';
        $error = '';
        $provider = null;
        $foods = [];
        $reviews = [];
        $promos = [];

        try {
            $provider = $this->db->fetchOne(
                "SELECT u.id AS user_id,u.nama,u.email,sp.nama_usaha,sp.jenis_usaha,sp.nomor_telepon,sp.alamat,sp.verification_status
                 FROM users u INNER JOIN seller_profiles sp ON sp.user_id=u.id
                 WHERE u.id=:id LIMIT 1",
                Phalcon\Db::FETCH_OBJ, ['id'=>$uid]
            );
            if (!$provider) {
                $this->flashSession->error('Provider tidak ditemukan. ID provider: ' . $uid);
                return $this->response->redirect('admin/provider');
            }

            if (empty($_SESSION['csrf_provider'])) $_SESSION['csrf_provider'] = bin2hex(random_bytes(32));

            if ($this->request->isPost()) {
                $token = (string)$this->request->getPost('csrf_token');
                $promoId = (int)$this->request->getPost('promo_id');
                $decision = (string)$this->request->getPost('decision');
                $note = trim((string)$this->request->getPost('admin_note'));
                if (!hash_equals($_SESSION['csrf_provider'], $token) || $promoId < 1 || !in_array($decision, ['approve','reject'], true)) {
                    $error = 'Permintaan verifikasi promo tidak valid. Muat ulang halaman.';
                } else {
                    $status = $decision === 'approve' ? 'approved' : 'rejected';
                    $this->db->execute(
                        "UPDATE promo_vouchers SET status=:status,admin_note=:note,reviewed_by=:admin,reviewed_at=NOW()
                         WHERE id=:id AND seller_user_id=:uid AND status='pending'",
                        ['status'=>$status,'note'=>$note,'admin'=>(int)$_SESSION['user_id'],'id'=>$promoId,'uid'=>$uid]
                    );
                    if ((int)$this->db->affectedRows() === 1) {
                        $message = $decision === 'approve' ? 'Promo berhasil disetujui.' : 'Promo berhasil ditolak.';
                    } else {
                        $error = 'Promo tidak ditemukan, bukan milik provider ini, atau sudah diproses.';
                    }
                }
            }

            // Ambil daftar produk secara terpisah dari rating agar satu query gagal tidak mengosongkan seluruh halaman.
            $foods = $this->db->fetchAll(
                "SELECT k.id,k.nama,k.daerah,k.kategori,k.deskripsi,k.status,k.submitted_at,k.updated_at
                 FROM kuliner k
                 WHERE k.owner_user_id=:uid
                 ORDER BY k.updated_at DESC,k.id DESC",
                Phalcon\Db::FETCH_OBJ, ['uid'=>$uid]
            );

            try {
                $reviews = $this->db->fetchAll(
                    "SELECT r.id,r.kuliner_id,r.nama_pengunjung,r.rating,r.komentar,r.created_at,k.nama AS product_name
                     FROM reviews r INNER JOIN kuliner k ON k.id=r.kuliner_id
                     WHERE k.owner_user_id=:uid
                     ORDER BY r.created_at DESC,r.id DESC LIMIT 200",
                    Phalcon\Db::FETCH_OBJ, ['uid'=>$uid]
                );
                $ratings = $this->db->fetchAll(
                    "SELECT k.id,COUNT(r.id) AS review_total,ROUND(AVG(r.rating),1) AS review_average
                     FROM kuliner k LEFT JOIN reviews r ON r.kuliner_id=k.id
                     WHERE k.owner_user_id=:uid GROUP BY k.id",
                    Phalcon\Db::FETCH_OBJ, ['uid'=>$uid]
                );
                $ratingMap = [];
                foreach ($ratings as $rating) $ratingMap[(int)$rating->id] = $rating;
                foreach ($foods as $food) {
                    $food->review_total = isset($ratingMap[(int)$food->id]) ? (int)$ratingMap[(int)$food->id]->review_total : 0;
                    $food->review_average = isset($ratingMap[(int)$food->id]) ? $ratingMap[(int)$food->id]->review_average : null;
                }
            } catch (\Throwable $reviewError) {
                error_log('RasaKuliner provider reviews query failed: '.$reviewError->getMessage());
                foreach ($foods as $food) { $food->review_total = 0; $food->review_average = null; }
                $error = 'Produk berhasil dimuat, tetapi data rating/ulasan gagal dibaca. Periksa log error PHP.';
            }

            try {
                $promos = $this->db->fetchAll(
                    "SELECT p.*,k.nama AS product_name,
                            (SELECT COUNT(*) FROM issued_vouchers v WHERE v.promo_id=p.id) AS issued_count,
                            (SELECT COUNT(*) FROM issued_vouchers v WHERE v.promo_id=p.id AND v.status='redeemed') AS redeemed_count
                     FROM promo_vouchers p INNER JOIN kuliner k ON k.id=p.kuliner_id
                     WHERE p.seller_user_id=:uid
                     ORDER BY CASE WHEN p.status='pending' THEN 0 ELSE 1 END,p.created_at DESC",
                    Phalcon\Db::FETCH_OBJ, ['uid'=>$uid]
                );
            } catch (\Throwable $promoError) {
                error_log('RasaKuliner provider promo query failed: '.$promoError->getMessage());
                $error = 'Produk berhasil dimuat, tetapi data promo belum tersedia. Pastikan SQL migration promo voucher sudah diimpor.';
            }
        } catch (\Throwable $providerError) {
            error_log('RasaKuliner provider detail failed (user '.$uid.'): '.$providerError->getMessage());
            $error = 'Gagal memuat detail provider. Periksa tabel/kolom database dan file log PHP. ID provider: '.$uid;
        }

        $this->view->provider = $provider;
        $this->view->foods = $foods;
        $this->view->reviews = $reviews;
        $this->view->promos = $promos;
        $this->view->csrfToken = isset($_SESSION['csrf_provider']) ? $_SESSION['csrf_provider'] : '';
        $this->view->message = $message;
        $this->view->error = $error;
        $this->view->title = 'Detail Provider — RasaKuliner';
        $this->view->pick('admin/provider-products');
    }

    public function editFoodAction()
    {
        if (!$this->requireAdmin()) return;
        $id = (int)$this->dispatcher->getParam('id');
        $food = $this->db->fetchOne(
            "SELECT k.*,u.nama AS pemilik,u.email,sp.nama_usaha FROM kuliner k
             LEFT JOIN users u ON u.id=k.owner_user_id
             LEFT JOIN seller_profiles sp ON sp.user_id=k.owner_user_id WHERE k.id=:id LIMIT 1",
            Phalcon\Db::FETCH_OBJ, ['id'=>$id]
        );
        if (!$food) return $this->response->redirect('admin/provider');
        $error = ''; $message = '';
        if (empty($_SESSION['csrf_admin'])) $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
        if ($this->request->isPost()) {
            $token = (string)$this->request->getPost('csrf_token');
            $status = (string)$this->request->getPost('status');
            $data = [
                'nama'=>trim((string)$this->request->getPost('nama')),
                'daerah'=>trim((string)$this->request->getPost('daerah')),
                'kategori'=>trim((string)$this->request->getPost('kategori')),
                'deskripsi'=>trim((string)$this->request->getPost('deskripsi')),
                'lokasi_alamat'=>trim((string)$this->request->getPost('lokasi_alamat')),
                'latitude'=>trim((string)$this->request->getPost('latitude')),
                'longitude'=>trim((string)$this->request->getPost('longitude'))
            ];
            if (!hash_equals($_SESSION['csrf_admin'], $token)) $error = 'Sesi form tidak valid. Muat ulang halaman.';
            elseif ($data['nama']==='' || $data['daerah']==='' || $data['kategori']==='' || $data['deskripsi']==='') $error = 'Nama, daerah, kategori, dan deskripsi wajib diisi.';
            elseif (!in_array($status, ['pending','approved','rejected'], true)) $error = 'Status produk tidak valid.';
            elseif (($data['latitude']==='') !== ($data['longitude']==='')) $error = 'Latitude dan longitude harus diisi berpasangan.';
            elseif ($data['latitude']!=='' && (!is_numeric($data['latitude']) || !is_numeric($data['longitude']) || abs((float)$data['latitude'])>90 || abs((float)$data['longitude'])>180)) $error = 'Koordinat tidak valid.';
            else {
                $data['latitude'] = $data['latitude']==='' ? null : $data['latitude'];
                $data['longitude'] = $data['longitude']==='' ? null : $data['longitude'];
                if ($status==='approved' && ($data['lokasi_alamat']==='' || $data['latitude']===null || $data['longitude']===null)) $error = 'Produk hanya bisa diaktifkan jika alamat dan koordinat sudah lengkap.';
                else {
                    $this->db->execute(
                        "UPDATE kuliner SET nama=:nama,daerah=:daerah,kategori=:kategori,deskripsi=:deskripsi,lokasi_alamat=:lokasi_alamat,
                         latitude=:latitude,longitude=:longitude,status=:status_set,reviewed_by=CASE WHEN :status_review='pending' THEN NULL ELSE :admin END,
                         reviewed_at=CASE WHEN :status_time='pending' THEN NULL ELSE NOW() END,
                         rejection_reason=CASE WHEN :status_reject='rejected' THEN rejection_reason ELSE NULL END
                         WHERE id=:id",
                        $data + ['status_set'=>$status,'status_review'=>$status,'status_time'=>$status,'status_reject'=>$status,'admin'=>(int)$_SESSION['user_id'],'id'=>$id]
                    );
                    $food = $this->db->fetchOne("SELECT k.*,u.nama AS pemilik,u.email,sp.nama_usaha FROM kuliner k LEFT JOIN users u ON u.id=k.owner_user_id LEFT JOIN seller_profiles sp ON sp.user_id=k.owner_user_id WHERE k.id=:id",Phalcon\Db::FETCH_OBJ,['id'=>$id]);
                    $message = 'Perubahan produk berhasil disimpan.';
                }
            }
        }
        $this->view->food = $food; $this->view->error = $error; $this->view->message = $message;
        $this->view->csrfToken = $_SESSION['csrf_admin'];
        $this->view->title = 'Edit Produk — RasaKuliner';
        $this->view->pick('admin/edit-food');
    }

}
