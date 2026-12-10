{% extends 'layouts/main.volt' %}
{% block content %}
<main class="auth-page"><section class="auth-card" style="max-width:1050px;width:100%">
<a href="{{ url('admin/provider') }}">← Semua Provider</a><span class="eyebrow">Detail Provider</span>
<h1>{{ provider.nama_usaha|e }}</h1><p class="auth-intro">Pemilik: {{ provider.nama|e }} · {{ provider.email|e }}<br>{{ provider.alamat|default('Alamat belum diisi')|e }}</p>
<div style="display:flex;gap:10px;flex-wrap:wrap;margin:18px 0"><a class="outline-button" href="{{ url('admin/kuliner') }}">Lihat semua pengajuan produk baru →</a><a class="outline-button" href="{{ url('admin/seller') }}">Verifikasi Seller</a></div>
{% for food in foods %}
<article style="border:1px solid #e5e8df;border-radius:14px;padding:18px;margin:14px 0;display:flex;justify-content:space-between;gap:14px;align-items:center;flex-wrap:wrap">
<div><h2 style="margin:0 0 5px">{{ food.nama|e }}</h2><p style="margin:0;color:#66736a">{{ food.daerah|e }} · {{ food.kategori|e }}</p><small>Status: <b>{{ food.status|capitalize }}</b> · Diperbarui: {{ food.updated_at|e }}</small></div>
<a class="button" href="{{ url('admin/kuliner/edit/' ~ food.id) }}">Edit / Kelola →</a>
</article>
{% else %}<p>Provider ini belum mengirimkan produk.</p>{% endfor %}
</section></main>
{% endblock %}