{% extends 'layouts/main.volt' %}
{% block content %}
<main class="container" style="max-width:1100px;margin:42px auto;padding:0 18px">
 <div class="section-head"><div><span class="eyebrow">Panel Administrator</span><h1>Verifikasi Promo Voucher</h1><p>Admin hanya meninjau dan menyetujui atau menolak promo dari Seller.</p></div><a class="outline-button" href="{{ url('admin/seller') }}">← Panel Admin</a></div>
 {% if message %}<div class="review-success">{{ message|e }}</div>{% endif %}{% if error %}<div class="peta-alert">{{ error|e }}</div>{% endif %}
 {% for p in promos %}
 <article class="review-card" style="margin:16px 0;padding:22px">
  <div><strong>{{ p.title|e }}</strong><span class="tag">{{ p.status|capitalize }}</span></div>
  <p><b>Seller:</b> {{ p.nama_usaha|e }} · {{ p.seller_name|e }} ({{ p.email|e }})</p>
  <p><b>Produk:</b> {{ p.product_name|e }}</p>
  <p><b>Diskon:</b> {% if p.discount_type=='percent' %}{{ p.discount_value }}%{% else %}Rp {{ number_format(p.discount_value, 0, ',', '.') }}{% endif %} · <b>Kuota:</b> {{ p.quota }} · <b>Sudah diterbitkan:</b> {{ p.issued_count }}</p>
  <p><b>Periode:</b> {{ p.starts_at|e }} sampai {{ p.ends_at|e }}</p>
  {% if p.admin_note %}<p><b>Catatan:</b> {{ p.admin_note|e }}</p>{% endif %}
  {% if p.status=='pending' %}
  <form method="post" action="{{ url('admin/promo') }}" class="review-form" style="display:flex;gap:10px;flex-wrap:wrap">
   <input type="hidden" name="csrf_token" value="{{ csrfToken|e }}"><input type="hidden" name="promo_id" value="{{ p.id }}">
   <input name="admin_note" placeholder="Catatan (wajib jika ingin memberi arahan)" style="flex:1;min-width:220px">
   <button class="button" name="decision" value="approve">Setujui</button><button class="outline-button" name="decision" value="reject">Tolak</button>
  </form>
  {% endif %}
 </article>
 {% else %}<p class="muted">Belum ada pengajuan promo.</p>{% endfor %}
</main>
{% endblock %}