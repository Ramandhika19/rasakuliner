{% extends 'layouts/main.volt' %}
{% block content %}
<main class="container" style="max-width:760px;margin:42px auto;padding:0 18px">
 <div class="section-head"><div><span class="eyebrow">Area Seller</span><h1>Validasi Voucher</h1><p>Pindai QR voucher pengunjung atau ketik kodenya secara manual.</p></div><a class="outline-button" href="{{ url('seller/promo') }}">← Kembali</a></div>
 {% if message %}<div class="review-success">{{ message|e }}</div>{% endif %}{% if error %}<div class="peta-alert">{{ error|e }}</div>{% endif %}
 <section class="review-composer"><div id="voucher-reader" style="max-width:420px;margin:0 auto 22px"></div>
 <form method="post" action="{{ url('seller/voucher/redeem') }}" class="review-form"><input type="hidden" name="csrf_token" value="{{ csrfToken|e }}"><label class="review-comment-field">Kode voucher<input id="voucher-code" name="code" required maxlength="40" placeholder="Contoh: RASA-A1B2C3D4E5"></label><button class="button" type="submit">Validasi &amp; tandai digunakan</button></form></section>
</main>
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
(function(){var input=document.getElementById('voucher-code');var target=document.getElementById('voucher-reader');if(!window.Html5Qrcode||!target)return;var scanner=new Html5Qrcode('voucher-reader');scanner.start({facingMode:'environment'},{fps:10,qrbox:{width:230,height:230}},function(decoded){input.value=decoded;scanner.stop();},function(){}).catch(function(){});})();
</script>
{% endblock %}