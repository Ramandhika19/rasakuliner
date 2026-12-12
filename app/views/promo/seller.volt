{% extends 'layouts/main.volt' %}
{% block content %}
<main class="container" style="max-width:1100px;margin:42px auto;padding:0 18px">
 <div class="section-head"><div><span class="eyebrow">Area Seller</span><h1>Promo &amp; Voucher</h1><p>Buat promo untuk produk yang sudah tayang. Promo akan aktif setelah disetujui admin.</p></div><a class="outline-button" href="{{ url('seller') }}">← Dashboard</a></div>
 {% if message %}<div class="review-success">{{ message|e }}</div>{% endif %}{% if error %}<div class="peta-alert">{{ error|e }}</div>{% endif %}
 <section class="review-composer"><h2>Ajukan promo baru</h2>
 <form method="post" action="{{ url('seller/promo') }}" class="review-form">
  <input type="hidden" name="csrf_token" value="{{ csrfToken|e }}">
  <label class="review-comment-field">Produk kuliner<select name="kuliner_id" required><option value="">Pilih produk yang sudah disetujui</option>{% for p in products %}<option value="{{ p.id }}">{{ p.nama|e }}</option>{% endfor %}</select></label>
  <label class="review-comment-field">Judul promo<input name="title" maxlength="160" required placeholder="Contoh: Voucher Spesial Pengunjung"></label>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px">
   <label class="review-comment-field">Jenis diskon<select name="discount_type"><option value="percent">Persentase (%)</option><option value="fixed">Potongan harga (Rp)</option></select></label>
   <label class="review-comment-field">Nilai diskon<input type="number" name="discount_value" min="1" step="1" required></label>
   <label class="review-comment-field">Kuota voucher<input type="number" name="quota" min="1" max="100000" required></label>
   <label class="review-comment-field">Mulai promo<input type="datetime-local" name="starts_at" required></label>
   <label class="review-comment-field">Akhir promo<input type="datetime-local" name="ends_at" required></label>
  </div>
  <button class="button" type="submit">Kirim untuk persetujuan →</button>
 </form></section>
 <section class="section"><div class="section-head"><div><h2>Daftar promo saya</h2><p>Lihat status persetujuan dan jumlah voucher.</p></div></div>
 <div class="seller-table-wrap"><table class="seller-table"><thead><tr><th>Promo / Produk</th><th>Diskon</th><th>Periode</th><th>Kuota</th><th>Status</th></tr></thead><tbody>
 {% for p in promos %}<tr><td><b>{{ p.title|e }}</b><small>{{ p.product_name|e }}</small></td><td>{% if p.discount_type=='percent' %}{{ p.discount_value }}%{% else %}Rp {{ number_format(p.discount_value, 0, ',', '.') }}{% endif %}</td><td>{{ p.starts_at|e }}<small>s/d {{ p.ends_at|e }}</small></td><td>{{ p.issued_count }}/{{ p.quota }}<small>{{ p.redeemed_count }} digunakan</small></td><td><span class="status-pill {{ p.status }}">{{ p.status|capitalize }}</span>{% if p.admin_note %}<small>{{ p.admin_note|e }}</small>{% endif %}</td></tr>
 {% else %}<tr><td colspan="5">Belum ada promo.</td></tr>{% endfor %}
 </tbody></table></div></section>
 <section class="section"><div class="section-head"><div><h2>Validasi voucher pengunjung</h2><p>Pindai QR atau masukkan kode voucher untuk menandai satu kali penggunaan.</p></div><a class="button" href="{{ url('seller/voucher/redeem') }}">Buka pemindai / validasi</a></div></section>
</main>
{% endblock %}