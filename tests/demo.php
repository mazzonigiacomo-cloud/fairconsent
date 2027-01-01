<?php
// Solo per la prova nel browser: simula servizi nell'HTML e creati da JavaScript.
update_option( 'WPLANG', '' );
update_option( 'fairconsent_settings', array( 'hosts' => array( 'stile.example' => 'marketing' ) ) );
update_option( 'wp_page_for_privacy_policy', wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Privacy' ) ) );
file_put_contents( WPMU_PLUGIN_DIR . '/demo.php', <<<'PHP'
<?php
add_filter( 'locale', function ( $l ) { return isset( $_GET['en'] ) ? $l : 'it_IT'; } );
add_action( 'wp_head', function () { echo '<script async src="https://www.googletagmanager.com/gtag/js?id=G-DEMO"></script><script async src="https://www.clarity.ms/tag/demo"></script><link id="stile" rel="stylesheet" href="https://stile.example/a.css">'; } );
// Con ?aggiorna nel pannello: finge una versione più nuova.
add_filter( 'site_transient_update_plugins', function ( $t ) { return isset( $_GET['aggiorna'] ) ? (object) array( 'response' => array( 'fairconsent/fairconsent.php' => (object) array( 'slug' => 'fairconsent', 'new_version' => '9.0.0', 'package' => '', 'url' => '' ) ) ) : $t; } );
// AdSense compare solo nella prova degli annunci, dopo che l'amministratore lo ha acceso.
add_action( 'init', function () { if ( isset( $_GET['annunci'] ) && current_user_can( 'manage_options' ) ) { update_option( 'demo_annunci', 1 ); } } );
add_action( 'wp_head', function () { if ( get_option( 'demo_annunci' ) ) { echo '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js" data-ad-client="ca-pub-1234567890123456"></script>'; } } );
add_action( 'wp_head', function () { echo '<style>body{background:#fff8ec!important;color:#3b2a1a!important;font-family:Georgia,serif!important}.demo-btn{border-radius:18px 0;padding:10px 20px;color:#fff}.wp-block-search__button,.demo-btn{background:oklch(0.5 0.13 150)!important}</style>'; } );
add_action( 'wp_footer', function () { echo '<p style="text-align:center"><a class="demo-btn btn" href="#">Prenota</a> <a class="demo-btn btn" href="#">Menu</a></p>'; } );
add_action( 'the_content', function ( $c ) { return $c . '<h2>Moduli</h2>
<form id="f-contatti" class="prova"><div style="display:flex;flex-wrap:wrap"><p style="width:100%"><input type="email" required></p><p><textarea></textarea></p><p><button type="submit">Invia</button></p></div></form>
<form id="f-novalidate" class="prova" novalidate><input type="tel"><button>Invia</button></form>
<form id="f-newsletter" class="prova"><div style="display:flex"><input type="email"><button type="submit">Iscriviti</button></div></form>
<form id="f-pronto" class="prova"><textarea></textarea><input type="checkbox" id="ok"><label for="ok">Accetto il trattamento dei <b>dati personali</b></label><button>Invia</button></form>
<div class="x-group">Rispettiamo la privacy<form id="f-altro" class="prova"><textarea></textarea><input type="checkbox"> Voglio essere richiamato<button>Invia</button></form></div>
<form id="f-dati"><fieldset><legend>Preventivo</legend><label>Nome e cognome * <input name="nome"></label><label for="d-tel">Telefono (facoltativo)</label><input id="d-tel" name="input_text" type="tel"><input type="url" name="sito"><label>Budget indicativo: <select name="budget"><option>Mille</option></select></label>
<div class="campo-group"><label>Servizi richiesti</label><label><input type="checkbox" name="s[]"> Sito</label><label><input type="checkbox" name="s[]"> SEO</label></div>
<div aria-hidden="true"><label>Trappola<input name="esca" tabindex="-1"></label></div><textarea name="g-recaptcha-response"></textarea><input type="hidden" name="segreto" value="x"><input name="x1">
<label><input type="checkbox" name="p"> Ho letto la privacy policy</label><button>Invia</button></fieldset></form>
<form id="f-segnaposto"><textarea></textarea><input name="s1" placeholder="Inserisci il tuo nome"><input name="s2" placeholder="Inserisci la tua email"><input name="s3" placeholder="Inserisci il tuo numero di telefono"><input name="s4" placeholder="Inserisci il tuo messaggio..."><input name="s5" placeholder="Inserisci la tua città *"><input name="s6" placeholder="Enter your name"><input type="checkbox" aria-label="Privacy"><button>Invia</button></form>
<form id="f-cerca" class="prova" role="search"><input type="search"><button>Cerca</button></form>
<form id="f-accesso" class="prova"><input type="email"><input type="password"><button>Entra</button></form>
<script>window.inviati = []; document.addEventListener("submit", function (e) { if (e.target.matches(".prova")) { e.preventDefault(); inviati.push(e.target.id); } });</script>
<h2>Demo</h2><iframe id="stat" width="400" height="225" src="https://www.youtube.com/embed/aqz-KE-bpKQ"></iframe><div id="dyn"></div>
<script>
var a = document.createElement("iframe"); a.id = "dyn1"; a.src = "https://player.vimeo.com/video/76979871"; document.getElementById("dyn").appendChild(a);
document.getElementById("dyn").insertAdjacentHTML("beforeend", "<iframe id=dyn2 src=\'https://www.google.com/maps?q=Lucca&output=embed\'></iframe>");
var s = document.createElement("script"); s.id = "dyn3"; s.setAttribute("src", "https://static.hotjar.com/c/hotjar-1.js"); document.head.appendChild(s);
var u = document.createElement("script"); u.src = "https://ignoto.example/a.js"; document.head.appendChild(u);
document.getElementById("dyn").insertAdjacentHTML("beforeend", "<link rel=stylesheet href=\'https://stile.example/testo.css\'><link rel=\'stylesheet\' href=https://testo.example/a.css>");
["https://ignoto.example/b.js?u=https://stile.example/", "https://stile.example:8443/c.js"].forEach(function (x) { var y = document.createElement("script"); y.src = x; document.head.appendChild(y); });
window.esiti = [];
var x = new XMLHttpRequest(); x.open("GET", "https://cambio.example/latest"); x.onload = function () { esiti.push("xhr ok"); }; x.onerror = function () { esiti.push("xhr errore"); }; x.send();
fetch("https://posizione.example/json").then(function () { esiti.push("fetch ok"); }, function () { esiti.push("fetch errore"); });
if (!document.cookie.includes("mio=")) document.cookie = "_ga=demo;path=/"; document.cookie = "mio=resta;path=/";
</script>'; } );
PHP
);
