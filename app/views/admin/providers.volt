{% extends 'layouts/main.volt' %}
{% block content %}
<main class="auth-page"><section class="auth-card" style="max-width:1100px;width:100%">
<span class="eyebrow">Panel Administrator</span><h1>Provider / Pemilik Usaha</h1>
<p class="auth-intro">Pilih pemilik resto atau warung untuk melihat dan mengelola semua produk yang terhubung dengan akun tersebut.</p>
<nav style="display:flex;gap:10px;flex-wrap:wrap;margin:18px 0"><a class="button" href="{{ url('admin/provider') }}">Provider</a><a class="outline-button" href="{{ url('admin/kuliner') }}">Produk baru menunggu persetujuan</a><a class="outline-button" href="{{ url('admin/seller') }}">Persetujuan Seller</a></nav>
{% for provider in providers %}
<article style="border:1px solid #e5e8df;border-radius:14px;padding:20px;margin:14px 0">
<div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:center">
<div><h2 style="margin:0 0 6px">{{ provider.nama_usaha|e }}</h2><p style="margin:0;color:#66736a">{{ provider.nama|e }} · {{ provider.email|e }}</p><small>{{ provider.jenis_usaha|default('Jenis usaha belum diisi')|e }} · {{ provider.alamat|default('Alamat belum diisi')|e }}</small></div>
<a class="button" href="{{ url('admin/provider/' ~ provider.user_id) }}">Lihat produk →</a>
</div>
<div style="display:flex;gap:22px;flex-wrap:wrap;margin-top:15px"><span>Produk: <b>{{ provider.total_produk|default(0) }}</b></span><span>Aktif: <b>{{ provider.produk_aktif|default(0) }}</b></span><span>Menunggu: <b>{{ provider.produk_pending|default(0) }}</b></span><span>Status Seller: <b>{{ provider.verification_status|capitalize }}</b></span></div>
</article>
{% else %}<p>Belum ada provider yang terdaftar.</p>{% endfor %}
<p class="auth-foot"><a href="{{ url('logout') }}">Keluar dari akun admin</a></p>
</section></main>
{% endblock %}