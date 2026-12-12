<?php
class ReviewController extends ControllerBase
{
    public function createAction()
    {
        $id=(int)$this->dispatcher->getParam('id');
        if (empty($_SESSION['user_id']) || empty($_SESSION['user_role']) || $_SESSION['user_role']!=='user') return $this->response->redirect('login-user')->send();
        $food=$this->db->fetchOne("SELECT id FROM kuliner WHERE id=:id AND status='approved' LIMIT 1",Phalcon\Db::FETCH_ASSOC,['id'=>$id]);
        if (!$food) return $this->response->redirect('kuliner')->send();
        if (!$this->request->isPost()) return $this->response->redirect('kuliner/detail/'.$id)->send();
        $rating=(int)$this->request->getPost('rating'); $comment=trim((string)$this->request->getPost('komentar'));
        if ($rating<1 || $rating>5 || $comment==='') { $_SESSION['review_error']='Pilih rating 1–5 dan tulis ulasan terlebih dahulu.'; return $this->response->redirect('kuliner/detail/'.$id.'#ulasan')->send(); }
        $uid=(int)$_SESSION['user_id'];
        $existing=$this->db->fetchOne('SELECT id FROM reviews WHERE kuliner_id=:kid AND user_id=:uid ORDER BY created_at DESC,id DESC LIMIT 1',Phalcon\Db::FETCH_ASSOC,['kid'=>$id,'uid'=>$uid]);
        $voucherCode=null;
        if ($existing) {
            $this->db->execute('UPDATE reviews SET rating=:rating,komentar=:komentar,nama_pengunjung=:nama WHERE id=:id',['rating'=>$rating,'komentar'=>$comment,'nama'=>$_SESSION['user_name'],'id'=>$existing['id']]);
            $_SESSION['review_success']='Ulasan kamu berhasil diperbarui. Voucher hanya diberikan pada rating pertama untuk mencegah klaim berulang.';
        } else {
            $this->db->begin();
            try {
                $this->db->execute('INSERT INTO reviews (kuliner_id,user_id,nama_pengunjung,rating,komentar) VALUES (:kid,:uid,:nama,:rating,:komentar)',['kid'=>$id,'uid'=>$uid,'nama'=>$_SESSION['user_name'],'rating'=>$rating,'komentar'=>$comment]);
                $reviewId=(int)$this->db->lastInsertId();
                $promo=$this->db->fetchOne("SELECT p.* FROM promo_vouchers p WHERE p.kuliner_id=:kid AND p.status='approved' AND p.starts_at<=NOW() AND p.ends_at>=NOW() AND p.quota>(SELECT COUNT(*) FROM issued_vouchers v WHERE v.promo_id=p.id) AND NOT EXISTS (SELECT 1 FROM issued_vouchers v2 WHERE v2.promo_id=p.id AND v2.user_id=:uid) ORDER BY p.created_at ASC LIMIT 1 FOR UPDATE",Phalcon\Db::FETCH_ASSOC,['kid'=>$id,'uid'=>$uid]);
                if ($promo) {
                    $code='RASA-'.strtoupper(bin2hex(random_bytes(5)));
                    $this->db->execute("INSERT INTO issued_vouchers (promo_id,kuliner_id,user_id,review_id,code,expires_at) VALUES (:pid,:kid,:uid,:rid,:code,:expires)",['pid'=>$promo['id'],'kid'=>$id,'uid'=>$uid,'rid'=>$reviewId,'code'=>$code,'expires'=>$promo['ends_at']]);
                    $voucherCode=$code;
                }
                $this->db->commit();
                $_SESSION['review_success']=$voucherCode ? 'Rating berhasil dikirim! Voucher kamu: '.$voucherCode : 'Ulasan kuliner kamu berhasil disimpan. Terima kasih sudah berbagi pengalaman!';
            } catch (\Throwable $e) {
                $this->db->rollback();
                $_SESSION['review_error']='Ulasan belum berhasil disimpan. Silakan coba kembali.';
                error_log('RasaKuliner review/voucher error: '.$e->getMessage());
            }
        }
        return $this->response->redirect('kuliner/detail/'.$id.'#ulasan')->send();
    }
}
