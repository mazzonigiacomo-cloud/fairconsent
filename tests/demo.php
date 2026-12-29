<?php
// Solo per la prova nel browser: simula servizi nell'HTML e creati da JavaScript.
update_option( 'WPLANG', '' );
update_option( 'fairconsent_settings', array( 'hosts' => array( 'stile.example' => 'marketing' ) ) );
file_put_contents( WPMU_PLUGIN_DIR . '/demo.php', <<<'PHP'
<?php
add_filter( 'locale', function ( $l ) { return is_admin() || isset( $_GET['en'] ) ? $l : 'it_IT'; } );
add_action( 'wp_head', function () { echo '<script async src="https://www.googletagmanager.com/gtag/js?id=G-DEMO"></script><link id="stile" rel="stylesheet" href="https://stile.example/a.css">'; } );
add_action( 'wp_head', function () { echo '<style>body{background:#fff8ec!important;color:#3b2a1a!important;font-family:Georgia,serif!important}.demo-btn{border-radius:18px 0;padding:10px 20px;color:#fff}.wp-block-search__button,.demo-btn{background:oklch(0.5 0.13 150)!important}</style>'; } );
add_action( 'wp_footer', function () { echo '<p style="text-align:center"><a class="demo-btn btn" href="#">Prenota</a> <a class="demo-btn btn" href="#">Menu</a></p>'; } );
add_action( 'the_content', function ( $c ) { return $c . '<h2>Demo</h2><iframe id="stat" width="400" height="225" src="https://www.youtube.com/embed/aqz-KE-bpKQ"></iframe><div id="dyn"></div>
<script>
var a = document.createElement("iframe"); a.id = "dyn1"; a.src = "https://player.vimeo.com/video/76979871"; document.getElementById("dyn").appendChild(a);
document.getElementById("dyn").insertAdjacentHTML("beforeend", "<iframe id=dyn2 src=\'https://www.google.com/maps?q=Lucca&output=embed\'></iframe>");
var s = document.createElement("script"); s.id = "dyn3"; s.setAttribute("src", "https://static.hotjar.com/c/hotjar-1.js"); document.head.appendChild(s);
var u = document.createElement("script"); u.src = "https://ignoto.example/a.js"; document.head.appendChild(u);
document.getElementById("dyn").insertAdjacentHTML("beforeend", "<link rel=stylesheet href=\'https://stile.example/testo.css\'><link rel=\'stylesheet\' href=https://testo.example/a.css>");
["https://ignoto.example/b.js?u=https://stile.example/", "https://stile.example:8443/c.js"].forEach(function (x) { var y = document.createElement("script"); y.src = x; document.head.appendChild(y); });
if (!document.cookie.includes("mio=")) document.cookie = "_ga=demo;path=/"; document.cookie = "mio=resta;path=/";
</script>'; } );
PHP
);
