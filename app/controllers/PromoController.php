<?php
class PromoController extends ControllerBase
{
    private function seller()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        if (empty($_SESSION['user_id']) || empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'seller') {
            $this->response->redirect('login-seller')->send(); return false;
        }
        $p=$this->db->fetchOne("SELECT verification_status FROM seller_profiles WHERE user_id=:id",Phalcon\\Db::FETCH_ASSOC,['id'=>(int)$_SESSION['user_id']]);
        if (!$p || $p['verification_status']!=='verified') { $this->response->redirect('seller')->send(); return false; }
        return true;
    }
    private function admin()
    {
        if (empty($_SESSION['user_id']) || ($_SESSION['user_role']??'')!=='admin') { $this->response->redirect('login-user')->send(); return false; }
        $email=$this->db->fetchOne('SELECT email FROM users WHERE id=:id',Phalcon\\Db::FETCH_ASSOC,['id'=>(int)$_SESSION['user_id']]);
        if (!$email || strtolower($email['email'])!==strtolower(trim((string)$this->config->mailer->admin_email))) { $this->response->redirect('login-user')->send(); return false; }
        return true;
    }
    public function sellerAction()
    {
        if (!$this->seller()) return;
        $uid=(int)$_SESSION['user_id']; $error=''; $message='';
        if (empty($_SESSION['csrf_promo'])) $_SESSION['csrf_promo']=bin2hex(random_bytes(32));
        if ($this->request->isPost()) {
            $token=(string)$this->request->getPost('csrf_token');
            $kid=(int)$this->request->getPost('kuliner_id');
            $title=trim((string)$this->request->getPost('title'));
            $type=(string)$this->request->getPost('discount_type');
            $value=(float)$this->request->getPost('discount_value');
            $start=str_replace('T',' ',trim((string)$this->request->getPost('starts_at'))).':00';
            $end=str_replace('T',' ',trim((string)$this->request->getPost('ends_at'))).':00';
            $quota=(int)$this->request->getPost('quota');
            $own=$this->db->fetchOne("SELECT id FROM kuliner WHERE id=:id AND owner_user_id=:uid AND status='approved'",Phalcon\\Db::FETCH_ASSOC,['id'=>$kid,'uid'=>$uid]);
            if (!hash_equals($_SESSION['csrf_promo'],$token)) $error='Sesi form tidak valid. Muat ulang halaman.';
            elseif (!$own) $error='Pilih produk milikmu yang sudah disetujui admin.';
            elseif ($title==='' || !in_array($type,['percent','fixed'],true) || $value<=0 || ($type==='percent' && $value>100) || $quota<1) $error='Data promo tidak valid. Periksa judul, diskon, dan kuota.';
            elseif (!$start || !$end || strtotime($end)<=strtotime($start)) $error='Masa berlaku promo tidak valid.';
            else {
                $this->db->execute("INSERT INTO promo_vouchers (seller_user_id,kuliner_id,title,discount_type,discount_value,starts_at,ends_at,quota,status) VALUES (:uid,:kid,:title,:type,:value,:start,:end,:quota,'pending')",['uid'=>$uid,'kid'=>$kid,'title'=>$title,'type'=>$type,'value'=>$value,'start'=>$start,'end'=>$end,'quota'=>$quota]);
                $message='Promo berhasil diajukan dan menunggu persetujuan admin.';
            }
        }
        $this->view->csrfToken=$_SESSION['csrf_promo'];
        $this->view->products=$this->db->fetchAll("SELECT id,nama FROM kuliner WHERE owner_user_id=:uid AND status='approved' ORDER BY nama",Phalcon\\Db::FETCH_OBJ,['uid'=>$uid]);
        $this->view->promos=$this->db->fetchAll("SELECT p.*,k.nama AS product_name,(SELECT COUNT(*) FROM issued_vouchers v WHERE v.promo_id=p.id) AS issued_count,(SELECT COUNT(*) FROM issued_vouchers v WHERE v.promo_id=p.id AND v.status='redeemed') AS redeemed_count FROM promo_vouchers p JOIN kuliner k ON k.id=p.kuliner_id WHERE p.seller_user_id=:uid ORDER BY p.created_at DESC",Phalcon\\Db::FETCH_OBJ,['uid'=>$uid]);
        $this->view->vouchers=$this->db->fetchAll("SELECT v.code,v.status,v.issued_at,v.expires_at,k.nama AS product_name,u.nama AS customer FROM issued_vouchers v JOIN kuliner k ON k.id=v.kuliner_id JOIN users u ON u.id=v.user_id WHERE v.redeemed_by IS NULL AND k.owner_user_id=:uid ORDER BY v.issued_at DESC LIMIT 100",Phalcon\\Db::FETCH_OBJ,['uid'=>$uid]);
        $this->view->error=$error; $this->view->message=$message; $this->view->title='Promo & Voucher Seller — RasaKuliner';
    }
    public function adminAction()
    {
        if (!$this->admin()) return;
        if (empty($_SESSION['csrf_admin'])) $_SESSION['csrf_admin']=bin2hex(random_bytes(32));
        $error=''; $message='';
        if ($this->request->isPost()) {
            $token=(string)$this->request->getPost('csrf_token'); $id=(int)$this->request->getPost('promo_id');
            $decision=(string)$this->request->getPost('decision'); $note=trim((string)$this->request->getPost('admin_note'));
            if (!hash_equals($_SESSION['csrf_admin'],$token) || $id<1 || !in_array($decision,['approve','reject'],true)) $error='Permintaan tidak valid.';
            else {
                $status=$decision==='approve'?'approved':'rejected';
                $this->db->execute("UPDATE promo_vouchers SET status=:status,admin_note=:note,reviewed_by=:admin,reviewed_at=NOW() WHERE id=:id AND status='pending'",['status'=>$status,'note'=>$note,'admin'=>(int)$_SESSION['user_id'],'id'=>$id]);
                if ((int)$this->db->affectedRows()===1) $message=$decision==='approve'?'Promo disetujui.':'Promo ditolak.';
                else $error='Promo tidak ditemukan atau sudah diproses.';
            }
        }
        $this->view->csrfToken=$_SESSION['csrf_admin'];
        $this->view->promos=$this->db->fetchAll("SELECT p.*,k.nama AS product_name,sp.nama_usaha,u.nama AS seller_name,u.email,(SELECT COUNT(*) FROM issued_vouchers v WHERE v.promo_id=p.id) AS issued_count FROM promo_vouchers p JOIN kuliner k ON k.id=p.kuliner_id JOIN seller_profiles sp ON sp.user_id=p.seller_user_id JOIN users u ON u.id=p.seller_user_id ORDER BY (p.status='pending') DESC,p.created_at DESC",Phalcon\\Db::FETCH_OBJ);
        $this->view->error=$error; $this->view->message=$message; $this->view->title='Verifikasi Promo — RasaKuliner';
    }
    public function redeemAction()
    {
        if (!$this->seller()) return;
        $uid=(int)$_SESSION['user_id']; $error=''; $message='';
        if (empty($_SESSION['csrf_redeem'])) $_SESSION['csrf_redeem']=bin2hex(random_bytes(32));
        if ($this->request->isPost()) {
            $code=strtoupper(trim((string)$this->request->getPost('code')));
            $token=(string)$this->request->getPost('csrf_token');
            if (!hash_equals($_SESSION['csrf_redeem'],$token) || !preg_match('/^[A-Z0-9-]{8,40}$/',$code)) $error='Kode voucher tidak valid.';
            else {
                $v=$this->db->fetchOne("SELECT v.id,v.status,v.expires_at FROM issued_vouchers v JOIN kuliner k ON k.id=v.kuliner_id WHERE v.code=:code AND k.owner_user_id=:uid LIMIT 1",Phalcon\\Db::FETCH_ASSOC,['code'=>$code,'uid'=>$uid]);
                if (!$v) $error='Voucher tidak ditemukan untuk usaha ini.';
                elseif ($v['status']!=='issued') $error='Voucher sudah digunakan atau tidak aktif.';
                elseif (strtotime($v['expires_at'])<time()) { $this->db->execute("UPDATE issued_vouchers SET status='expired' WHERE id=:id AND status='issued'",['id'=>$v['id']]); $error='Voucher sudah kedaluwarsa.'; }
                else {
                    $this->db->execute("UPDATE issued_vouchers SET status='redeemed',redeemed_at=NOW(),redeemed_by=:uid WHERE id=:id AND status='issued' AND expires_at>=NOW()",['uid'=>$uid,'id'=>$v['id']]);
                    $message=(int)$this->db->affectedRows()===1?'Voucher berhasil ditandai sudah digunakan.':'Voucher sudah diproses sebelumnya.';
                }
            }
        }
        $this->view->csrfToken=$_SESSION['csrf_redeem']; $this->view->error=$error; $this->view->message=$message; $this->view->title='Tukar Voucher — RasaKuliner';
        $this->view->pick('promo/redeem');
    }
}
