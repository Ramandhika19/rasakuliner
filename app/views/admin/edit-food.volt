{% extends 'layouts/main.volt' %}
{% block content %}
<main class="auth-page"><section class="auth-card" style="max-width:900px;width:100%">
<a href="{{ url('admin/provider/' ~ food.owner_user_id) }}">← Kembali ke produk provider</a><span class="eyebrow">Administrator · Kelola produk</span><h1>Edit produk kuliner</h1>
<p class="auth-intro">Pemilik: {{ food.pemilik|default('Data lama')|e }} · {{ food.nama_usaha|default('Tanpa profil usaha')|e }}</p>
{% if message %}<div class="form-alert" style="background:#eaf8ef;color:#176b36">{{ message|e }}</div>{% endif %}
{% if error %}<div class="form-alert">{{ error|e }}</div>{% endif %}
<form method="post" class="seller-form seller-form-card">
<input type="hidden" name="csrf_token" value="{{ csrfToken|e }}">
<label>Nama produk<input name="nama" required value="{{ food.nama|e }}"></label>
<label>Daerah<input name="daerah" required value="{{ food.daerah|e }}"></label>
<label>Kategori<input name="kategori" required value="{{ food.kategori|e }}"></label>
<label class="full">Alamat usaha<input name="lokasi_alamat" value="{{ food.lokasi_alamat|default('')|e }}"></label>
<label>Latitude<input name="latitude" value="{{ food.latitude|default('')|e }}"></label>
<label>Longitude<input name="longitude" value="{{ food.longitude|default('')|e }}"></label>
<label class="full">Deskripsi<textarea name="deskripsi" rows="6" required>{{ food.deskripsi|e }}</textarea></label>
<label class="full">Status produk<select name="status"><option value="pending" {% if food.status == 'pending' %}selected{% endif %}>Menunggu review</option><option value="approved" {% if food.status == 'approved' %}selected{% endif %}>Aktif / Disetujui</option><option value="rejected" {% if food.status == 'rejected' %}selected{% endif %}>Ditolak</option></select></label>
<p class="form-hint full">Produk hanya dapat diaktifkan jika alamat dan koordinatnya sudah lengkap. Setelah aktif, produk masuk ke katalog publik dan titiknya dapat ditampilkan di peta.</p>
<button class="button" type="submit">Simpan perubahan →</button>
</form>
</section></main>
{% endblock %}