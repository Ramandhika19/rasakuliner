{% extends 'layouts/main.volt' %}
{% block content %}
<style>
.seller-admin{max-width:1120px;width:calc(100% - 32px);margin:42px auto 64px;color:#193b2e}
.seller-hero{background:linear-gradient(135deg,#123f30,#1d5a43);color:#fff;border-radius:24px;padding:32px;box-shadow:0 16px 38px rgba(20,62,46,.14)}
.seller-hero .eyebrow{color:#f5c34d;font-weight:800;letter-spacing:.12em;text-transform:uppercase;font-size:11px}
.seller-hero h1{font-size:clamp(28px,4vw,40px);line-height:1.12;margin:12px 0}
.seller-hero p{color:#dce9e1;max-width:680px;line-height:1.7;margin:0}
.seller-links{display:flex;gap:10px;flex-wrap:wrap;margin-top:22px}
.seller-links a{display:inline-flex;align-items:center;padding:10px 15px;border:1px solid rgba(255,255,255,.35);border-radius:999px;color:#fff;text-decoration:none;font-weight:700;font-size:13px}
.seller-summary{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:24px 2px 14px}
.seller-summary h2{font-size:20px;margin:0}.seller-count{background:#e8f2eb;color:#20563d;padding:8px 13px;border-radius:999px;font-weight:800;font-size:13px}
.seller-alert{padding:14px 17px;border-radius:12px;margin:16px 0;line-height:1.6;background:#eaf8ef;color:#176b36;border:1px solid #ccebd6}
.seller-alert.error{background:#fff0ed;color:#9b3025;border-color:#f3d0ca}
.seller-card{background:#fff;border:1px solid #e4eae4;border-radius:18px;padding:24px;margin:16px 0;box-shadow:0 8px 24px rgba(27,55,40,.055)}
.seller-card-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap}
.seller-card h3{font-size:21px;margin:0 0 6px;color:#173f30}
.seller-muted{color:#738078;font-size:13px}.seller-status{background:#fff4d8;color:#8a5a00;padding:7px 11px;border-radius:999px;font-size:11px;font-weight:800;letter-spacing:.05em}
.seller-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:20px 0}
.seller-detail{background:#f7f9f6;border:1px solid #edf0eb;border-radius:12px;padding:13px 15px;min-width:0}
.seller-detail small{display:block;color:#829087;text-transform:uppercase;font-size:10px;font-weight:800;letter-spacing:.09em;margin-bottom:5px}
.seller-detail strong,.seller-detail a{color:#244b39;overflow-wrap:anywhere;font-size:14px}
.seller-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;border-top:1px solid #edf0eb;padding-top:18px}
.seller-actions form{margin:0}.seller-actions button,.seller-mail{border:0;border-radius:10px;padding:12px 17px;font-weight:800;font-size:13px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}
.seller-approve{background:#1c6546;color:#fff}.seller-reject{background:#a83a32;color:#fff}.seller-mail{background:#edf3ee;color:#28543d}
.seller-reason{min-width:220px;max-width:100%;padding:12px 13px;border:1px solid #dce4dc;border-radius:10px;font:inherit}
.seller-empty{background:#fff;border:1px dashed #cbd8ce;border-radius:18px;text-align:center;padding:42px 20px;color:#718078}
.seller-empty strong{display:block;color:#214a36;font-size:18px;margin:10px 0 5px}
.seller-logout{display:inline-block;margin:24px 2px;color:#315c45;font-weight:700}
@media(max-width:640px){.seller-admin{width:calc(100% - 22px);margin:20px auto 40px}.seller-hero{padding:24px 20px;border-radius:18px}.seller-card{padding:18px}.seller-details{grid-template-columns:1fr}.seller-actions form{width:100%}.seller-actions button{width:100%}.seller-reason{width:100%;box-sizing:border-box}}
</style>
<main class="seller-admin">
  <section class="seller-hero">
    <span class="eyebrow">Panel Administrator · RasaKuliner</span>
    <h1>Verifikasi Mitra Seller</h1>
    <p>Tinjau identitas dan informasi usaha calon mitra. Saat keputusan disimpan, sistem akan memperbarui akses Seller dan otomatis mengirim pemberitahuan ke alamat email pendaftar.</p>
    <nav class="seller-links">
      <a href="{{ url('admin/provider') }}">Kelola Provider / Pemilik Usaha →</a>
      <a href="{{ url('admin/kuliner') }}">Verifikasi Kuliner Mitra →</a>
    </nav>
  </section>
  {% if message %}<div class="seller-alert">{{ message|e }}</div>{% endif %}
  {% if error %}<div class="seller-alert error">{{ error|e }}</div>{% endif %}
  <div class="seller-summary">
    <h2>Pengajuan menunggu</h2>
    <span class="seller-count">{{ pendingSellers|length }} menunggu</span>
  </div>
  {% for seller in pendingSellers %}
  <article class="seller-card">
    <div class="seller-card-top">
      <div><h3>{{ seller.nama_usaha|e }}</h3><span class="seller-muted">Diajukan {{ seller.created_at|e }}</span></div>
      <span class="seller-status">MENUNGGU VERIFIKASI</span>
    </div>
    <div class="seller-details">
      <div class="seller-detail"><small>Nama pemilik</small><strong>{{ seller.nama|e }}</strong></div>
      <div class="seller-detail"><small>Email Seller</small><strong><a href="mailto:{{ seller.email|e }}">{{ seller.email|e }}</a></strong></div>
      <div class="seller-detail"><small>Jenis usaha</small><strong>{{ seller.jenis_usaha|default('Belum diisi')|e }}</strong></div>
      <div class="seller-detail"><small>Nomor telepon</small><strong>{{ seller.nomor_telepon|default('—')|e }}</strong></div>
      <div class="seller-detail" style="grid-column:1/-1"><small>Alamat usaha</small><strong>{{ seller.alamat|default('—')|e }}</strong></div>
    </div>
    <div class="seller-actions">
      <form method="post" action="{{ url('admin/seller') }}" onsubmit="return confirm('Setujui {{ seller.nama_usaha|e }}? Sistem akan mengaktifkan akses Seller dan mengirim email konfirmasi.')">
        <input type="hidden" name="csrf_token" value="{{ csrfToken|e }}">
        <input type="hidden" name="user_id" value="{{ seller.id }}">
        <input type="hidden" name="decision" value="approve">
        <button class="seller-approve" type="submit">✓ Setujui & Kirim Email</button>
      </form>
      <form method="post" action="{{ url('admin/seller') }}" onsubmit="return confirm('Tolak pendaftaran Seller ini? Email penolakan akan dikirim ke pendaftar.')">
        <input type="hidden" name="csrf_token" value="{{ csrfToken|e }}">
        <input type="hidden" name="user_id" value="{{ seller.id }}">
        <input type="hidden" name="decision" value="reject">
        <input class="seller-reason" name="rejection_reason" required placeholder="Tuliskan alasan penolakan">
        <button class="seller-reject" type="submit">Tolak & Kirim Email</button>
      </form>
      <a class="seller-mail" href="mailto:{{ seller.email|e }}">✉ Hubungi Seller</a>
    </div>
  </article>
  {% else %}
  <div class="seller-empty"><div style="font-size:30px">✓</div><strong>Semua pengajuan sudah ditangani</strong><span>Belum ada pendaftaran Seller yang menunggu verifikasi.</span></div>
  {% endfor %}
  <a class="seller-logout" href="{{ url('logout') }}">← Keluar dari akun admin</a>
</main>
{% endblock %}
