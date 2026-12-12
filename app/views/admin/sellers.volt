{% extends 'layouts/main.volt' %}
{% block content %}
<style>
.seller-admin{--sa-green:#174b36;--sa-green-2:#236449;--sa-ink:#183b2c;--sa-muted:#718078;--sa-line:#e4ebe5;--sa-soft:#f5f8f5;max-width:1160px;width:min(100% - 40px,1160px);margin:clamp(22px,4vw,48px) auto 72px;color:var(--sa-ink)}
.seller-admin *{box-sizing:border-box}
.seller-hero{position:relative;overflow:hidden;isolation:isolate;background:linear-gradient(125deg,#123c2d 0%,#1d5d43 68%,#28724f 100%);color:#fff;border-radius:26px;padding:clamp(24px,4vw,42px);box-shadow:0 18px 48px rgba(20,62,46,.16)}
.seller-hero:after{content:"";position:absolute;z-index:-1;width:310px;height:310px;border:1px solid rgba(255,255,255,.12);border-radius:50%;right:-100px;top:-155px;box-shadow:0 0 0 34px rgba(255,255,255,.035),0 0 0 70px rgba(255,255,255,.025)}
.seller-hero .eyebrow{display:inline-flex;align-items:center;gap:8px;color:#f5cc65;font-weight:800;letter-spacing:.13em;text-transform:uppercase;font-size:11px}
.seller-hero h1{font-size:clamp(28px,4vw,43px);line-height:1.08;letter-spacing:-.035em;margin:14px 0 12px;max-width:720px}
.seller-hero p{color:#e0eee5;max-width:700px;line-height:1.75;margin:0;font-size:15px}
.seller-links{display:flex;gap:10px;flex-wrap:wrap;margin-top:25px}
.seller-links a{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:10px 15px;border:1px solid rgba(255,255,255,.32);border-radius:999px;color:#fff;text-decoration:none;font-weight:700;font-size:13px;transition:background .18s,border-color .18s}
.seller-links a:hover{background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.6)}
.seller-alert{padding:14px 17px;border-radius:13px;margin:18px 0;line-height:1.65;background:#eaf8ef;color:#176b36;border:1px solid #ccebd6;overflow-wrap:anywhere}
.seller-alert.error{background:#fff0ed;color:#9b3025;border-color:#f3d0ca}
.seller-summary{display:flex;align-items:center;justify-content:space-between;gap:14px;margin:30px 2px 14px}
.seller-summary h2{font-size:clamp(18px,2.4vw,22px);letter-spacing:-.02em;margin:0;color:#1b3e2e}
.seller-count{flex:none;background:#e8f2eb;color:#20563d;padding:8px 13px;border-radius:999px;font-weight:800;font-size:12px}
.seller-card{background:#fff;border:1px solid var(--sa-line);border-radius:20px;padding:clamp(18px,3vw,28px);margin:15px 0;box-shadow:0 8px 28px rgba(27,55,40,.055);transition:box-shadow .2s,border-color .2s}
.seller-card:hover{border-color:#d4e1d6;box-shadow:0 13px 34px rgba(27,55,40,.09)}
.seller-card-top{display:flex;justify-content:space-between;gap:14px;align-items:flex-start;flex-wrap:wrap;padding-bottom:18px;border-bottom:1px solid #edf1ed}
.seller-card h3{font-size:clamp(18px,2.5vw,22px);letter-spacing:-.02em;margin:0 0 6px;color:#173f30;overflow-wrap:anywhere}
.seller-muted{color:var(--sa-muted);font-size:12px;line-height:1.5}
.seller-status{display:inline-flex;align-items:center;gap:7px;background:#fff5dd;color:#8a5a00;padding:8px 12px;border-radius:999px;font-size:10px;font-weight:850;letter-spacing:.07em;white-space:nowrap}
.seller-status:before{content:"";width:7px;height:7px;background:#d99b24;border-radius:50%}
.seller-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px;margin:19px 0 22px}
.seller-detail{background:var(--sa-soft);border:1px solid #edf1ed;border-radius:13px;padding:13px 15px;min-width:0}
.seller-detail small{display:block;color:#829087;text-transform:uppercase;font-size:10px;font-weight:850;letter-spacing:.09em;margin-bottom:6px}
.seller-detail strong,.seller-detail a{color:#244b39;overflow-wrap:anywhere;word-break:break-word;font-size:14px;line-height:1.55}
.seller-detail a{text-decoration:underline;text-decoration-color:#b4c9b9;text-underline-offset:3px}
.seller-actions{display:grid;grid-template-columns:1fr 1.35fr auto;gap:10px;align-items:stretch;border-top:1px solid #edf0eb;padding-top:19px}
.seller-actions form{margin:0;min-width:0}
.seller-actions form:first-child{display:flex}
.seller-actions form:first-child button{width:100%}
.seller-actions form:nth-child(2){display:grid;grid-template-columns:minmax(130px,1fr) auto;gap:9px;align-items:center}
.seller-actions button,.seller-mail{border:0;border-radius:11px;min-height:44px;padding:11px 15px;font-weight:800;font-size:12px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;text-align:center;transition:transform .16s,filter .16s}
.seller-actions button:hover,.seller-mail:hover{filter:brightness(.96);transform:translateY(-1px)}
.seller-approve{background:#1c6546;color:#fff}.seller-reject{background:#a83a32;color:#fff}.seller-mail{background:#edf3ee;color:#28543d;white-space:nowrap}
.seller-reason{width:100%;min-width:0;min-height:44px;padding:10px 12px;border:1px solid #dce4dc;border-radius:10px;font:inherit;font-size:13px;color:#254634;background:#fff}
.seller-reason:focus,.seller-actions button:focus-visible,.seller-mail:focus-visible,.seller-links a:focus-visible{outline:3px solid rgba(38,126,82,.24);outline-offset:2px}
.seller-empty{background:#fff;border:1px dashed #cbd8ce;border-radius:20px;text-align:center;padding:clamp(32px,6vw,54px) 20px;color:#718078}
.seller-empty-icon{display:grid;place-items:center;margin:0 auto 13px;width:52px;height:52px;border-radius:50%;background:#eaf5ed;color:#28734b;font-size:25px}
.seller-empty strong{display:block;color:#214a36;font-size:18px;margin:10px 0 5px}
.seller-logout{display:inline-flex;align-items:center;min-height:42px;margin:22px 2px;color:#315c45;font-weight:750;font-size:13px;text-decoration:none}
.seller-logout:hover{text-decoration:underline}
@media(max-width:900px){.seller-actions{grid-template-columns:1fr 1fr}.seller-actions form:nth-child(2){grid-column:1/-1;grid-row:2}.seller-mail{grid-column:1;grid-row:1}}
@media(max-width:600px){.seller-admin{width:calc(100% - 24px);margin:18px auto 42px}.seller-hero{padding:24px 20px;border-radius:20px}.seller-hero h1{font-size:30px}.seller-hero p{font-size:14px;line-height:1.65}.seller-links{display:grid;grid-template-columns:1fr;gap:8px}.seller-links a{width:100%;border-radius:12px}.seller-summary{margin-top:24px}.seller-card{padding:17px;border-radius:16px}.seller-card-top{display:grid;grid-template-columns:1fr;gap:10px}.seller-status{justify-self:start}.seller-details{grid-template-columns:1fr;gap:9px;margin:15px 0 18px}.seller-detail{padding:12px 13px}.seller-actions{grid-template-columns:1fr;gap:9px}.seller-actions form:first-child{grid-column:1;grid-row:1}.seller-actions form:nth-child(2){grid-column:1;grid-row:2;grid-template-columns:1fr}.seller-mail{grid-column:1;grid-row:3;width:100%}.seller-actions button,.seller-mail{width:100%;min-height:46px;font-size:13px}.seller-reason{min-height:46px}.seller-count{font-size:11px;padding:7px 10px}}
@media(prefers-reduced-motion:reduce){.seller-card,.seller-links a,.seller-actions button,.seller-mail{transition:none}}
</style>
<main class="seller-admin">
  <section class="seller-hero">
    <span class="eyebrow">Panel Administrator · RasaKuliner</span>
    <h1>Verifikasi Mitra Seller</h1>
    <p>Tinjau identitas dan informasi usaha calon mitra. Saat keputusan disimpan, sistem memperbarui akses Seller dan mengirim pemberitahuan otomatis ke email pendaftar.</p>
    <nav class="seller-links" aria-label="Navigasi administrasi">
      <a href="{{ url('admin/provider') }}">Kelola Provider / Pemilik Usaha <span aria-hidden="true">&nbsp;→</span></a>
      <a href="{{ url('admin/kuliner') }}">Verifikasi Kuliner Mitra <span aria-hidden="true">&nbsp;→</span></a>
      <a href="{{ url('admin/promo') }}">Verifikasi Promo Voucher <span aria-hidden="true">&nbsp;→</span></a>
    </nav>
  </section>
  {% if message %}<div class="seller-alert" role="status">{{ message|e }}</div>{% endif %}
  {% if error %}<div class="seller-alert error" role="alert">{{ error|e }}</div>{% endif %}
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
        <button class="seller-approve" type="submit">✓ Setujui &amp; Kirim Email</button>
      </form>
      <form method="post" action="{{ url('admin/seller') }}" onsubmit="return confirm('Tolak pendaftaran Seller ini? Email penolakan akan dikirim ke pendaftar.')">
        <input type="hidden" name="csrf_token" value="{{ csrfToken|e }}">
        <input type="hidden" name="user_id" value="{{ seller.id }}">
        <input type="hidden" name="decision" value="reject">
        <input class="seller-reason" name="rejection_reason" required placeholder="Tuliskan alasan penolakan" aria-label="Alasan penolakan Seller">
        <button class="seller-reject" type="submit">Tolak &amp; Kirim Email</button>
      </form>
      <a class="seller-mail" href="mailto:{{ seller.email|e }}">✉ Hubungi Seller</a>
    </div>
  </article>
  {% else %}
  <div class="seller-empty"><div class="seller-empty-icon" aria-hidden="true">✓</div><strong>Semua pengajuan sudah ditangani</strong><span>Belum ada pendaftaran Seller yang menunggu verifikasi.</span></div>
  {% endfor %}
  <a class="seller-logout" href="{{ url('logout') }}">← Keluar dari akun admin</a>
</main>
{% endblock %}
