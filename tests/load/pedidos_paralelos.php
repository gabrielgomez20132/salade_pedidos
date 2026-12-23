<?php

/**
 * Prueba de carga REAL: manda muchos pedidos a la carta al mismo tiempo (en paralelo).
 *
 * Uso (desde la carpeta del proyecto):
 *   php tests/load/pedidos_paralelos.php [URL] [CANTIDAD] [EN_PARALELO] [IDS_DE_PRODUCTOS]
 *   php tests/load/pedidos_paralelos.php http://salad.test 100 20
 *
 * IMPORTANTE
 *  - Usalo solo contra tu PC (salad.test) o un servidor de prueba. NO contra el sistema real:
 *    crea pedidos de verdad (con el nombre "CARGA-TEST n") que despues hay que borrar.
 *  - La carta deja 10 pedidos por minuto por IP. Para esta prueba, en el .env LOCAL agrega
 *      SALADE_ORDER_THROTTLE=100000
 *    y corre  php artisan config:clear  (y sacalo despues).
 */

if (PHP_SAPI !== 'cli') {
    exit("Correr por consola.\n");
}
if (! function_exists('curl_multi_init')) {
    exit("Falta la extension curl de PHP (en Laragon: Menu > PHP > Extensiones > curl).\n");
}

$base = rtrim($argv[1] ?? 'http://salad.test', '/');
$total = max(1, (int) ($argv[2] ?? 100));
$par = max(1, min(100, (int) ($argv[3] ?? 20)));
$pidsArg = $argv[4] ?? '';

if (stripos($base, 'syncodeit') !== false) {
    exit("NO: esa es la direccion del sistema real. Esta prueba crea pedidos de mentira; usala en tu PC o en un servidor de prueba.\n");
}

$dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'salade_carga_'.getmypid();
@mkdir($dir);

/** Ejecuta varias peticiones a la vez y devuelve [indice => [code, redirect, body, seg]]. */
function paralelo(array $reqs): array
{
    $mh = curl_multi_init();
    $hs = [];
    foreach ($reqs as $k => $r) {
        $ch = curl_init($r['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_COOKIEJAR => $r['jar'],
            CURLOPT_COOKIEFILE => $r['jar'],
            CURLOPT_HTTPHEADER => ['Accept: text/html'],
        ]);
        if (isset($r['post'])) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($r['post']));
        }
        curl_multi_add_handle($mh, $ch);
        $hs[$k] = $ch;
    }
    do {
        $st = curl_multi_exec($mh, $running);
        if ($running) {
            curl_multi_select($mh, 1.0);
        }
    } while ($running && $st === CURLM_OK);

    $out = [];
    foreach ($hs as $k => $ch) {
        $out[$k] = [
            'code' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE),
            'redirect' => (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL),
            'body' => (string) curl_multi_getcontent($ch),
            'seg' => (float) curl_getinfo($ch, CURLINFO_TOTAL_TIME),
            'err' => curl_error($ch),
        ];
        curl_multi_remove_handle($mh, $ch);
    }
    curl_multi_close($mh);

    return $out;
}

// 1) la carta responde y de ahi salen los ids de productos
$home = paralelo([0 => ['url' => $base.'/', 'jar' => $dir.'/base.jar']])[0];
if ($home['code'] !== 200) {
    exit("La carta no responde en $base (codigo {$home['code']} {$home['err']}).\n");
}
if ($pidsArg !== '') {
    $pids = array_values(array_filter(array_map('intval', explode(',', $pidsArg))));
} else {
    preg_match_all('/"id":(\d+),"name"/', $home['body'], $m);
    $pids = array_slice(array_values(array_unique(array_map('intval', $m[1]))), 0, 8);
}
if (! $pids) {
    exit("No pude leer los productos de la carta. Pasalos a mano: php tests/load/pedidos_paralelos.php $base $total $par 1,2,3\n");
}

// proximo miercoles (dia habil, sin restriccion de tartas)
$dia = date('Y-m-d', strtotime('next wednesday'));
echo "Carta OK en $base · productos: ".implode(',', $pids)." · dia del pedido: $dia\n";
echo "Mandando $total pedidos, de a $par al mismo tiempo...\n\n";

$ok = 0;
$fallos = [];
$tiempos = [];
$t0 = microtime(true);

for ($off = 0; $off < $total; $off += $par) {
    $n = min($par, $total - $off);

    // cada cliente abre la carta con su propia sesion (token de seguridad propio)
    $gets = [];
    for ($j = 0; $j < $n; $j++) {
        $gets[$j] = ['url' => $base.'/', 'jar' => $dir.'/c'.($off + $j).'.jar'];
    }
    $pages = paralelo($gets);

    // ...y confirma el pedido todos juntos
    $posts = [];
    for ($j = 0; $j < $n; $j++) {
        $i = $off + $j + 1;
        $token = preg_match('/name="_token" value="([^"]+)"/', $pages[$j]['body'], $mt) ? $mt[1] : '';
        $pid = $pids[$i % count($pids)];
        $posts[$j] = [
            'url' => $base.'/pedido',
            'jar' => $dir.'/c'.($off + $j).'.jar',
            'post' => [
                '_token' => $token,
                'customer_name' => "CARGA-TEST $i",
                'phone' => '3834000000',
                'delivery_type' => 'retiro',
                'delivery_date' => $dia,
                'scheduled_time' => '13:00',
                'cart' => json_encode([['pid' => $pid, 'qty' => 1 + ($i % 3)]]),
            ],
        ];
    }
    foreach (paralelo($posts) as $j => $r) {
        $tiempos[] = $r['seg'];
        if ($r['code'] === 302 && str_contains($r['redirect'], '/gracias/')) {
            $ok++;
        } else {
            $fallos[] = ['n' => $off + $j + 1, 'code' => $r['code'], 'redirect' => $r['redirect'], 'err' => $r['err']];
        }
    }
}

$seg = microtime(true) - $t0;
sort($tiempos);
$pct = fn (float $p) => $tiempos[(int) min(count($tiempos) - 1, floor($p * count($tiempos)))];

echo "================ RESULTADO ================\n";
printf("Pedidos aceptados:  %d de %d\n", $ok, $total);
printf("Con problemas:      %d\n", count($fallos));
printf("Tiempo total:       %.1f s  (%.1f pedidos por segundo)\n", $seg, $total / max($seg, 0.001));
printf("Cada pedido tardo:  tipico %.2f s · el 95%% menos de %.2f s · el mas lento %.2f s\n", $pct(0.5), $pct(0.95), end($tiempos));
echo "===========================================\n";

if ($fallos) {
    $porCodigo = [];
    foreach ($fallos as $f) {
        $porCodigo[$f['code']] = ($porCodigo[$f['code']] ?? 0) + 1;
    }
    echo "\nCodigos de los que fallaron: ".json_encode($porCodigo)."\n";
    if (isset($porCodigo[429])) {
        echo "  429 = limite de pedidos por minuto. Agrega SALADE_ORDER_THROTTLE=100000 al .env local y corre: php artisan config:clear\n";
    }
    if (isset($porCodigo[419])) {
        echo "  419 = token de seguridad vencido o sesion perdida.\n";
    }
    if (isset($porCodigo[500])) {
        echo "  500 = error del sistema: mira storage/logs/laravel.log\n";
    }
    foreach (array_slice($fallos, 0, 5) as $f) {
        echo "  pedido {$f['n']}: codigo {$f['code']} {$f['redirect']} {$f['err']}\n";
    }
}

echo "\nPara verificar: en el panel tienen que aparecer $ok pedidos 'CARGA-TEST' (mismo dia: $dia).\n";
echo "Para borrarlos (en la carpeta del proyecto):\n";
echo "  php artisan tinker --execute=\"App\\Models\\Order::where('customer_name','like','CARGA-TEST%')->get()->each->delete();\"\n";

// limpieza de cookies temporales
foreach (glob($dir.'/*.jar') ?: [] as $f) {
    @unlink($f);
}
@rmdir($dir);
exit($fallos ? 1 : 0);
