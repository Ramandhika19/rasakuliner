{% extends 'layouts/main.volt' %}
{% block content %}
<main class="container" style="max-width:1120px;margin:38px auto;padding:0 18px">
 {% if error %}<div class="peta-alert" style="margin-bottom:16px">{{ error|e }}</div>{% endif %}
 {% if provider %}
 <div class="section-head">
  <div><span class="eyebrow">Panel Administrator · Detail Provider</span><h1>{{ provider.nama_usaha|e }}</h1><p>Pemilik: {{ provider.nama|e }} · {{ provider.email|e }}</p><p>{{ provider.jenis_usaha|default('Jenis usaha belum diisi')|e }} · {{ provider.alamat|default('Alamat belum diisi')|e }}</p></div>
  <a class="outline-button" href="{{ url('admin/provider') }}">← Semua Provider</a>
 </div>
 {% if message %}<div class="review-success">{{ message|e }}</div>{% endif %}
 <nav style="display:flex;gap:10px;flex-wrap:wrap;margin:18px 0">
  <a class="outline-button" href="#produk-provider">Produk</a><a class="outline-button" href="#promo-provider">Promo Voucher</a><a class="outline-button" href="#ulasan-provider">Rating &amp; Ulasan</a>
  <a class="outline-button" href="{{ url('admin/kuliner') }}">Pengajuan Produk Baru</a><a class="outline-button" href="{{ url('admin/seller') }}">Verifikasi Seller</a>
 </nav>

 <section class="section" id="produk-provider">
  <div class="section-head"><div><span class="eyebrow">Katalog Provider</span><h2>Semua produk kuliner</h2><p>Admin dapat memeriksa status dan ringkasan rating. Gunakan Edit / Kelola untuk memperbarui data produk bila diperlukan.</p></div></div>
  {% for food in foods %}
  <article class="review-card" style="margin:12px 0;padding:18px">
   <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:center">
    <div><h3 style="margin:0 0 5px">{{ food.nama|e }}</h3><p style="margin:0">{{ food.daerah|e }} · {{ food.kategori|e }}</p><small>Status: <b>{{ food.status|capitalize }}</b> · Rating: <b>{{ food.review_average|default('Belum ada') }}</b> / 5 · {{ food.review_total }} ulasan</small></div>
    <a class="button" href="{{ url('admin/kuliner/edit/' ~ food.id) }}">Edit / Kelola Produk →</a>
   </div>
   {% if food.deskripsi %}<p>{{ food.deskripsi|e }}</p>{% endif %}
  </article>
  {% else %}<p class="muted">Provider ini belum mengirimkan produk.</p>{% endfor %}
 </section>

 <section class="section" id="promo-provider">
  <div class="section-head"><div><span class="eyebrow">Pemeriksaan Promosi</span><h2>Promo &amp; voucher provider</h2><p>Setujui atau tolak pengajuan promo. Keputusan hanya berlaku untuk promo milik provider ini.</p></div></div>
  {% for promo in promos %}
  <article class="review-card" style="margin:12px 0;padding:18px">
   <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap"><h3 style="margin:0">{{ promo.title|e }}</h3><span class="status-pill {{ promo.status }}">{{ promo.status|capitalize }}</span></div>
   <p><b>Produk:</b> {{ promo.product_name|e }}</p>
   <p><b>Diskon:</b> {% if promo.discount_type=='percent' %}{{ promo.discount_value }}%{% else %}Rp {{ promo.discount_value }}{% endif %} · <b>Kuota:</b> {{ promo.quota }}</p>
   <p><b>Periode:</b> {{ promo.starts_at|e }} sampai {{ promo.ends_at|e }}</p>
   <p><b>Voucher diterbitkan:</b> {{ promo.issued_count }} · <b>Digunakan:</b> {{ promo.redeemed_count }}</p>
   {% if promo.admin_note %}<p><b>Catatan admin:</b> {{ promo.admin_note|e }}</p>{% endif %}
   {% if promo.status=='pending' %}
   <form method="post" action="{{ url('admin/provider/' ~ provider.user_id) }}" class="review-form" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">
    <input type="hidden" name="csrf_token" value="{{ csrfToken|e }}"><input type="hidden" name="promo_id" value="{{ promo.id }}">
    <input name="admin_note" placeholder="Catatan admin (opsional)" style="flex:1;min-width:220px">
    <button class="button" type="submit" name="decision" value="approve">Setujui Promo</button>
    <button class="outline-button" type="submit" name="decision" value="reject">Tolak Promo</button>
   </form>
   {% endif %}
  </article>
  {% else %}<p class="muted">Provider ini belum memiliki pengajuan promo voucher.</p>{% endfor %}
 </section>

 <section class="section" id="ulasan-provider">
  <div class="section-head"><div><span class="eyebrow">Masukan Pengunjung</span><h2>Rating &amp; ulasan produk</h2><p>Riwayat ulasan terbaru dari semua produk provider ini (maksimal 200 ulasan).</p></div></div>
  {% for review in reviews %}
  <article class="review-card" style="margin:10px 0;padding:16px">
   <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap"><b>{{ review.product_name|e }}</b><span class="review-stars">{{ review.rating }} / 5 ★</span></div>
   <p><b>{{ review.nama_pengunjung|default('Pengunjung')|e }}</b></p><p>{{ review.komentar|e }}</p><small>{{ review.created_at|e }}</small>
  </article>
  {% else %}<p class="muted">Belum ada rating atau ulasan untuk produk provider ini.</p>{% endfor %}
 </section>
 {% else %}<section class="review-card" style="padding:24px;margin:20px 0"><h2>Detail provider belum dapat dimuat</h2><p>Periksa pesan error di atas dan log PHP.</p><a class="button" href="{{ url('admin/provider') }}">Kembali ke daftar provider</a></section>{% endif %}
</main>
{% endblock %}
