<?php
// Solo per la prova nel browser: simula servizi nell'HTML e creati da JavaScript.
update_option( 'WPLANG', '' );
file_put_contents( WPMU_PLUGIN_DIR . '/demo.php', <<<'PHP'
<?php
add_filter( 'locale', function ( $l ) { return is_admin() || isset( $_GET['en'] ) ? $l : 'it_IT'; } );
add_action( 'wp_head', function () { echo '<script async src="https://www.googletagmanager.com/gtag/js?id=G-DEMO"></script>'; } );
add_action( 'wp_head', function () { echo '<style>body{background:#fff8ec!important;color:#3b2a1a!important;font-family:Georgia,serif!important}.demo-btn{border-radius:18px 0;padding:10px 20px;color:#fff}.wp-block-search__button,.demo-btn{background:oklch(0.5 0.13 150)!important}</style>'; } );
add_action( 'wp_footer', function () { echo '<p style="text-align:center"><a class="demo-btn btn" href="#">Prenota</a> <a class="demo-btn btn" href="#">Menu</a></p>'; } );
add_action( 'the_content', function ( $c ) { return $c . '<h2>Demo</h2><iframe id="stat" width="400" height="225" src="https://www.youtube.com/embed/aqz-KE-bpKQ"></iframe><div id="dyn"></div>
<script>
var a = document.createElement("iframe"); a.id = "dyn1"; a.src = "https://player.vimeo.com/video/76979871"; document.getElementById("dyn").appendChild(a);
document.getElementById("dyn").insertAdjacentHTML("beforeend", "<iframe id=dyn2 src=\'https://www.google.com/maps?q=Lucca&output=embed\'></iframe>");
var s = document.createElement("script"); s.id = "dyn3"; s.setAttribute("src", "https://static.hotjar.com/c/hotjar-1.js"); document.head.appendChild(s);
document.cookie = "_ga=demo;path=/"; document.cookie = "mio=resta;path=/";
</script>'; } );
PHP
);
