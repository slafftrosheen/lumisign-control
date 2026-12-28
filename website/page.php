<?php
const LG_PWM_OK = ['solid', 'breathe', 'reveal', 'strobe', 'aurora', 'staticpulse', 'candle', 'heartbeat', 'lightning'];   // firmware: pwm_recommended
function lg_inquiry(): string {
    $model = $_GET['lg_model'] ?? '';
    $qty = $_GET['lg_qty'] ?? '';
    if (!is_string($model) || !is_string($qty) || !preg_match('/^[1-9][0-9]{0,5}$/D', $qty)) return '';
    $models = ['compact' => 'Led Node Rev E', 'remote' => 'R10 A2', 'pair' => 'Led Node Rev E + R10 A2', 'mini' => 'Led Node Mini M1B Rev B2 + R2', 'm1' => 'Led Node Mini M1B Rev B2', 'r2' => 'R2'];
    if (!isset($models[$model])) return '';
    return 'LumiSign Control · ' . $models[$model] . ' × ' . $qty . "\n";
}

function page_lumisign_control(): string {
    $c = page_data('lumisign-control'); $h = $c['head'] ?? []; $sy = $c['system'] ?? []; $n = $c['node'] ?? []; $lb = $c['lab'] ?? []; $sh = $c['show'] ?? []; $su = $c['setup'] ?? []; $lo = $c['local'] ?? []; $ct = $c['cta'] ?? [];
    $GLOBALS['NAV_CUR'] = '/lumisign-control/';
    $st = ''; foreach ($c['stats']['items'] ?? [] as $x) $st .= '<li><b>' . e($x['value'] ?? '') . '</b><span>' . e(tr($x['label'] ?? [])) . '</span></li>';
    $flow = ''; foreach (array_values($sy['items'] ?? []) as $i => $x) $flow .= '<li class="lg-step" style="--i:' . $i . '"><div class="lt lg-illustration" aria-hidden="true" data-lg-art="step" data-lottie="/assets/lottie/lg_' . (['sign','compact','browser','network'][$i] ?? 'sign') . '.json">' . icon($x['icon'] ?? 'spark', 'ic ic-l') . '</div><span class="lg-step-n" aria-hidden="true">' . sprintf('%02d', $i + 1) . '</span><h3 class="h4">' . e(tr($x['title'] ?? [])) . '</h3><p>' . inline(tr($x['text'] ?? [])) . '</p></li>';
    $specs = ''; foreach ($n['specs'] ?? [] as $x) $specs .= '<div><dt>' . e(tr($x['label'] ?? [])) . '</dt><dd>' . e(tr($x['value'] ?? [])) . '</dd></div>';
    $cards = fn(array $items) => implode('', array_map(fn($x) => '<li class="lg-card">' . icon($x['icon'] ?? 'spark', 'ic ic-l ic-draw') . '<h3 class="h4">' . e(tr($x['title'] ?? [])) . '</h3><p>' . inline(tr($x['text'] ?? [])) . '</p></li>', $items));
    $steps = ''; foreach (array_values($su['items'] ?? []) as $i => $x) $steps .= '<li><span class="lg-num" aria-hidden="true">' . ($i + 1) . '</span><div><h3 class="h4">' . e(tr($x['title'] ?? [])) . '</h3><p>' . inline(tr($x['text'] ?? [])) . '</p></div></li>';
    // effect lab: names from the admin, behaviour from the firmware
    $fx = []; $chips = '';
    foreach (array_values($lb['effects'] ?? []) as $i => $x) {
        $id = (string)($x['id'] ?? ''); if ($id === '') continue;
        $fx[] = ['id' => $id, 'n' => tr($x['name'] ?? []), 't' => tr($x['text'] ?? []), 'pwm' => in_array($id, LG_PWM_OK, true)];
        $chips .= '<button type="button" class="lg-fx" data-fx="' . e($id) . '" aria-pressed="' . ($id === 'gradient' ? 'true' : 'false') . '">' . e(tr($x['name'] ?? [])) . (in_array($id, LG_PWM_OK, true) ? '<i class="lg-pwm" aria-hidden="true"></i>' : '') . '</button>';
    }
    $pn = array_map('trim', explode(',', tr($lb['palette_names'] ?? []))); $pe = array_map('trim', explode(',', tr($lb['palette_names'] ?? [], 'en')));
    $pals = ''; for ($i = 0; $i < 14; $i++) $pals .= '<button type="button" class="lg-pal lg-pal-' . $i . '" data-pal="' . $i . '" aria-pressed="' . ($i === 6 ? 'true' : 'false') . '"><span class="lg-sw" aria-hidden="true"></span>' . e(($pn[$i] ?? '') ?: (($pe[$i] ?? '') ?: '#' . $i)) . '</button>';
    $cfg = json_encode(['fx' => $fx, 'yes' => tr($lb['l_pwm_yes'] ?? []), 'no' => tr($lb['l_pwm_no'] ?? []), 'strips' => tr($lb['l_strips'] ?? []), 'dimmers' => tr($lb['l_dimmers'] ?? [])], JSON_UNESCAPED_UNICODE);
    $rail = static fn($key,$buttons) => '<fieldset class="lg-rail"><legend>' . e(tr($lb[$key] ?? [])) . '</legend>'
        . '<button type="button" data-shift="-1" aria-label="← ' . e(tr($lb[$key] ?? [])) . '">‹</button><div tabindex="0" role="group" aria-label="' . e(tr($lb[$key] ?? [])) . '">' . $buttons . '</div>'
        . '<button type="button" data-shift="1" aria-label="' . e(tr($lb[$key] ?? [])) . ' →">›</button></fieldset>';
    $lab = '<div class="lg-lab"><div class="lg-lab-title"><strong>' . e(tr($lb['kicker'] ?? [])) . '</strong><span data-lg-name></span>'
        . '<label class="lg-speed">' . e(tr($lb['l_speed'] ?? [])) . '<input type="range" min="0" max="100" value="50" data-lg-speed></label></div>'
        . $rail('l_effect',$chips) . $rail('l_palette',$pals)
        . '<p class="lg-explain"><span data-lg-desc></span> <span data-lg-pwm></span></p></div>';
    $mini = fn($key) => e(tr($c['mini'][$key] ?? []));
    $p = $c['products'] ?? [];
    $label = fn($key) => e(tr($p[$key] ?? []));
    $hero = '/assets/lumisign-control/';
    $viewer = static function(string $model, string $alt, string $suffix = '') use ($label, $hero): string {
        $id = $model === 'Compact' ? 'RevE' : $model;
        $name = ['RevE' => 'Led Node Rev E', 'M1B' => 'Led Node Mini M1B Rev B2', 'R10' => 'R10 A2'][$id] ?? $id;
        $paths = [
            'resetView' => 'M4 10a8 8 0 1 1 1.5 7M4 4v6h6',
            'enlarge' => 'M4 9V4h5M15 4h5v5M4 15v5h5M15 20h5v-5',
            'closeView' => 'M5 5l14 14M5 19 19 5',
        ];
        $tool = static fn(string $k) => '<button type="button" class="lg-tool" data-tool="' . $k . '" aria-label="' . $label($k) . '" title="' . $label($k) . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $paths[$k] . '"/></svg></button>';
        return '<div class="lg-device" id="' . strtolower($model) . '-3d' . $suffix . '" data-model="' . $id . '"><div class="lg-studio" role="group" aria-label="' . $name . ' 3D">'
            . '<div class="lg-turntable"><img loading="lazy" width="1760" height="1760" src="' . $hero . $model . '.webp?v=rf27b1" alt="' . e($alt) . '">'
            . '<canvas class="lg-orbit" tabindex="0" aria-label="' . $name . ' · ' . $label('rotate') . '"></canvas></div>'
            . '<div class="lg-tools"><span>3D &nbsp; / &nbsp; ' . $name . '</span>' . $tool('resetView') . $tool('enlarge') . $tool('closeView') . '</div>'
            . '<div class="lg-tray"><span class="lg-drag"><span aria-hidden="true">↔</span> ' . $label('drag') . '</span>'
            . '<button type="button" data-tool="split" aria-pressed="false" data-open="' . $label('openCase') . '" data-close="' . $label('closeCase') . '">'
            . '<svg viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linejoin="round" aria-hidden="true"><path d="M2 7l10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5"/></svg><span>' . $label('openCase') . '</span></button>'
            . '<input type="range" min="0" max="100" value="0" aria-label="' . $label('gap') . '"></div></div></div>';
    };
    $store = fn($key) => e(tr($c['storefront'][$key] ?? []));
    $keys = $ports = $pins = '';
    // R10 uses the printed PWM key names in the same order as Led Node P1–P5.
    $outputs = ['A1','A2','A3','A4','A5','P1','P2','P3','P4','P5'];
    $remoteKeys = ['A1','A2','A3','A4','A5','R','G','B','WW','CW'];
    foreach ($outputs as $i => $port) {
        if ($i % 5 === 0) $keys .= '<span>' . ($i ? 'PWM' : 'RGB') . '</span>';
        $keys .= '<button type="button" data-channel="' . $i . '" aria-label="' . $remoteKeys[$i] . ' · ' . $store($port) . '" aria-pressed="' . ($i === 5 ? 'true' : 'false') . '">' . $remoteKeys[$i] . '</button>';
    }
    foreach ([5,6,7,8,9,0,1,2,3,4] as $i) {
        $port = $outputs[$i];
        $name = $store($port);
        $route = $i < 5 ? $port : $remoteKeys[$i] . ' → ' . $port;
        $pins .= '<button type="button" data-pin="' . $i . '" title="' . $name . '" aria-label="' . $store('toggle') . ' · ' . $port . ' · ' . $name . '">' . $port . '</button>';
        if ($i % 5 === 0) $ports .= '<div class="lg-bank"><strong>' . ($i ? 'PWM · ' . $store('dims') : 'RGB · ' . $store('pixels')) . '</strong>';
        $ports .= '<div class="lg-port"><button type="button" data-pick="' . $i . '"><b>' . $route . '</b><span>' . $name . '</span></button>'
            . '<button type="button" role="switch" aria-label="' . $port . ' · ' . $name . '" data-switch="' . $i . '"><i></i></button></div>';
        if ($i%5 === 4) $ports .= '</div>';
    }
    $panel = '<div class="lg-patch lg-compact-only"><div class="lg-actions">'
        . '<button type="button" data-map-ports aria-pressed="false">' . $store('map') . '</button>'
        . '<button type="button" data-all-lights>' . $store('on') . '</button><button type="button" data-faces>' . $store('reset') . '</button></div>'
        . '<div class="lg-banks">' . $ports . '</div><p>' . $store('hint') . '</p>'
        . '<div class="lg-display"><div class="lg-port"><button type="button" data-screen-power role="switch" aria-checked="false" aria-label="piDisplay · ' . $store('screen') . '"><i></i></button></div>'
        . '<div><strong>piDisplay</strong> · ' . $store('screen') . '<small>' . $store('source') . '</small></div>'
        . '<div class="lg-adtools"><span data-ad-index>01 / 03</span><button type="button" data-play-ads data-play="' . $store('play') . '" data-pause="' . $store('pause') . '">' . $store('play') . '</button>'
        . '<button type="button" data-next-ad>' . $store('next') . ' →</button></div></div></div>';
    $strings = [];
    foreach (['level','colour','sat','effects','trim','mute','unmute'] as $key) $strings[$key] = tr($p[$key] ?? []);
    $strings['edge'] = tr($c['mini']['edge'] ?? []);
    $strings['letters'] = tr($p['letters'] ?? []);
    $demo = '<div id="lab" tabindex="-1"><div id="try-r10" class="lg-workbench" data-lg-lab data-cfg="' . e($cfg) . '"><div class="lg-toolbar"><div class="lg-family" role="group" aria-label="' . $label('model') . '">'
        . '<button type="button" data-family="compact" aria-pressed="true">Led Node <span>+ R10</span></button>'
        . '<button type="button" data-family="mini" aria-pressed="false">Led Node Mini <span>+ R2</span></button></div>'
        . '<div class="lg-personal">'
        . '<label><span>' . $label('lettering') . '</span><input type="text" data-lettering value="The Brand" maxlength="12" autocomplete="off" spellcheck="false"></label>'
        . '<div class="lg-compact-only" role="group" aria-label="' . $label('studioScene') . '">'
        . implode('',array_map(fn($k) => '<button type="button" data-scene="' . $k . '" aria-pressed="false"><i aria-hidden="true"></i>' . $label($k) . '</button>', ['sunsetFx','iceFx','discoFx'])) . '</div>'
        . '<button type="button" data-png><span aria-hidden="true">↓</span> ' . $label('savePNG') . '</button></div></div>'
        . '<div class="lg-performance" data-panel="outputs" data-remote="' . e(json_encode($strings)) . '">'
        . '<div class="lg-switcher" role="group" aria-label="LumiSign Control"><button type="button" class="lg-compact-only" data-pane="outputs" aria-pressed="true">' . $store('outputsTab') . '</button><button type="button" data-pane="effects" aria-pressed="false">' . $store('effectsTab') . '</button><button type="button" data-pane="remote" aria-pressed="false">' . $store('remoteTab') . '</button></div>'
        . '<div class="lg-sign"><div class="lg-front"><canvas data-lg-stage width="1983" height="793" role="img" aria-label="The Brand · ' . $label('sign') . '"></canvas><div class="lg-pins" hidden>' . $pins . '<button type="button" data-pin-screen aria-label="piDisplay">piDisplay</button></div></div>'
        . '<button type="button" class="lg-enlarge" aria-label="' . $store('expandSign') . '" title="' . $store('expandSign') . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18" aria-hidden="true"><path d="M3 9V3h6m6 0h6v6M3 15v6h6m6 0h6v-6"/></svg></button><div class="lg-monitor"><span>' . $label('sign') . '</span><input data-front-level type="range" min="0" max="1000" aria-label="' . $label('level') . '"><output aria-live="polite"></output></div></div>' . $panel
        . '<div class="lg-desk lg-compact-only"><canvas class="lg-repeat" width="900" height="360" aria-hidden="true"></canvas><div class="lg-keys">' . $keys . '</div>' . $lab . '<div class="lg-dials">'
        . '<label><span>' . $label('level') . '</span><input type="range" min="0" max="1000" step="1" data-level></label>'
        . '<button type="button" data-mute>' . $label('mute') . '</button>'
        . '<label><span data-mode>' . $label('effects') . '</span><input type="range" data-adjust></label>'
        . '<button type="button" data-push>' . $label('colour') . '</button></div>'
        . '<div class="lg-release"><span>' . $label('hold') . '</span><button type="button" data-reset-sign>' . $label('resetSign') . '</button></div></div>'
        . '<div class="lg-desk lg-mini-only lg-r2-panel"><div class="lg-r2-keys">'
        . '<button type="button" data-r2-key="0">A1 · ' . $mini('edge') . '<b></b></button>'
        . '<button type="button" data-r2-key="1">P1 · ' . $label('letters') . '<b></b></button></div>'
        . '<label>' . $label('level') . '<input type="range" min="0" max="100" step="2" data-r2-level></label>'
        . '<button type="button" data-r2-push data-next="' . $mini('next') . '">' . $mini('next') . '</button>'
        . '<div class="lg-release"><button type="button" data-r2-off>' . $mini('off') . '</button><button type="button" data-r2-reset>' . $label('resetSign') . '</button></div></div>'
        . $viewer('R10','LumiSign Control R10 · A1–A5 / R G B WW CW') . $viewer('R2','LumiSign Control R2 · A1 / P1')
        . '</div><dialog class="lg-zoom" aria-label="' . $store('expandSign') . '"><button type="button" aria-label="' . $label('closeView') . '">×</button></dialog></div><p class="small lg-note lg-compact-only">' . inline(tr($lb['note'] ?? [])) . '</p><p class="small lg-note lg-mini-only">' . $mini('note') . '</p></div>';
    $views = ['pair' => 'LumiSign-Control', 'boards' => 'Boards', 'exploded' => 'Exploded'];
    $images = $switches = '';
    foreach ($views as $key => $asset) {
        $active = $key === 'pair';
        if ($active) {
            $images .= '<div class="lg-pair" data-lg-image="pair"><div class="lt lg-traces" data-lottie="/assets/lottie/lg_filaments.json" data-lg-art="filaments" aria-hidden="true"></div><img src="' . $hero . 'Compact.webp" alt="LumiSign Control Led Node Rev E" fetchpriority="high"><img src="' . $hero . 'R10.webp?v=rf27b1" alt="LumiSign Control R10 A2" fetchpriority="high"></div>';
        } else {
            $images .= '<img data-lg-image="' . $key . '" src="' . $hero . $asset . '.webp?v=rf27b1" alt="LumiSign Control Led Node + R10 · ' . $label($key) . '"' . ' hidden loading="lazy">';
        }
        $switches .= '<button type="button" aria-pressed="' . ($active ? 'true' : 'false') . '" data-lg-view="' . $key . '">' . $label($key) . '</button>';
    }
    $body = '<section class="lg-hero" data-lg-hero><div class="wrap lg-hero-in">' . crumbs([[ui('nav.research'), '/signage-research/'], ['LumiSign Control™', null]])
        . '<div class="lg-intro"><div class="lg-copy"><p class="k k-lit">' . e(tr($h['kicker'] ?? [])) . '</p><div class="lg-mark"><h1 class="lg-h1">' . e(tr($h['title'] ?? []) ?: 'LumiSign Control') . '</h1></div>'
        . '<p class="lg-tag">' . e(tr($h['tagline'] ?? [])) . '</p><p class="lead">' . inline(tr($h['lead'] ?? [])) . '</p>'
        . '<div class="hero-act"><a class="btn btn-light" href="#volume">' . e(tr($h['button'] ?? [])) . ' ' . icon('arrow', 'ic ic-s') . '</a><a class="btn btn-ghost-light" data-try-compact href="#lab">' . e(tr($h['button2'] ?? [])) . ' · R10</a><a class="lg-m-jump" href="#mini">Led Node Mini + R2 ↓</a></div></div>'
        . '<div class="lg-deck"><div class="lg-photos"><a class="lg-jump" href="#compact-3d"><svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M14 2 25 8v12l-11 6-11-6V8zM3 8l11 6 11-6M14 14v12M8 5l11 6"/></svg>' . $label('view3d') . '</a>' . $images . '</div><div class="lg-controls"><span>' . $label('status') . '</span><div role="group" aria-label="' . $label('status') . '">' . $switches . '</div></div></div></div></div>' . motion_btn('mo-hero') . '</section>'
        . ($st ? '<section class="stats"><div class="wrap"><ul>' . $st . '</ul></div></section>' : '')
        . '<section class="sec" id="system"><div class="wrap">' . sec_h($sy) . '<ol class="lg-flow" data-lg-flow>' . $flow . '</ol></div></section>'
        . '<section class="sec sec-dark" id="node"><div class="wrap split lg-node">' . $viewer('Compact',tr($n['figure'] ?? [])) . '<div><p class="k k-lit">' . e(tr($n['kicker'] ?? [])) . '</p><h2 class="h2">' . e(tr($n['title'] ?? [])) . '</h2><p>' . inline(tr($n['text'] ?? [])) . '</p>'
        . '<dl class="lg-specs">' . $specs . '</dl><p class="small lg-onote">' . inline(tr($n['note'] ?? [])) . '</p><a class="lg-guide" href="#setup">' . $label('guide') . ' ' . icon('arrow', 'ic ic-s') . '</a></div></div></section>'
        . '<section id="r10" class="sec sec-alt"><div class="wrap lg-handset"><div class="lg-r-head"><div><p class="k">' . $label('kicker') . '</p><h2 class="h2 lg-compact-only">' . $label('remote') . '</h2><h2 class="h2 lg-mini-only">R2</h2></div><div><h3 class="h3 lg-compact-only">' . $label('title') . '</h3><p class="lead lg-mini-only">' . $mini('gesture') . '</p><p class="lead lg-compact-only">' . $store('intro') . '</p></div></div>'
        . $demo . '<div class="lg-r-foot"><div class="lg-mini-only"><p>' . $mini('r2') . '</p><p class="lg-hardware">Led Node Mini M1B Rev B2 · A1 + P1</p></div><div class="lg-compact-only"><p>' . $label('text') . '</p><p>' . $label('gesture') . '</p><p class="lg-hardware">' . $label('details') . '</p></div><a class="btn" href="#volume">' . e(tr($h['button'] ?? [])) . ' ' . icon('arrow','ic ic-s') . '</a></div></div></section>'
        . '<section class="sec lg-mini" id="mini" aria-labelledby="mini-title"><div class="wrap"><p class="k k-lit">' . $mini('tag') . '</p><h2 class="h2" id="mini-title">' . $mini('title') . '</h2>'
        . '<div class="lg-m-row"><article><div><h3>M1B <small>Rev B2</small></h3><b>A1 + P1</b><span class="lg-size">45.6 × 81 × 21.5 mm</span><p>' . $mini('m1') . '</p></div>' . $viewer('M1B','LumiSign Control Led Node Mini M1B Rev B2') . '</article>'
        . '<article><div><h3>R2</h3><b>2″ TFT / USB-C</b><p>' . $mini('r2') . '</p></div>' . $viewer('R2','LumiSign Control R2','-inspect') . '</article></div>'
        . '<div class="lg-m-foot"><p>' . $mini('limit') . '</p><a class="lg-guide" data-try-mini href="#lab">' . $mini('docs') . ' ' . icon('arrow','ic ic-s') . '</a>'
        . '<a class="btn btn-light" data-mini-pilot href="#volume">' . $mini('ask') . ' ' . icon('arrow','ic ic-s') . '</a></div></div></section>'
        . '<section class="sec" id="show"><div class="wrap">' . sec_h($sh) . '<ul class="lg-cards">' . $cards($sh['items'] ?? []) . '</ul></div></section>'
        . '<section class="sec sec-alt" id="setup"><div class="wrap split split-top"><div>' . sec_h($su) . '</div><ol class="lg-setup">' . $steps . '</ol></div></section>'
        . '<section class="sec" id="local"><div class="wrap">' . sec_h($lo) . '<ul class="lg-cards lg-cards-4">' . $cards($lo['items'] ?? []) . '</ul></div></section>'
        . '<section class="band band-dark" id="volume"><div class="wrap lg-volume"><div><p class="k k-lit">LumiSign Control / B2B</p><h2 class="h2">' . e(tr($ct['title'] ?? [])) . '</h2><p>' . e(tr($ct['text'] ?? [])) . '</p>'
        . '<a class="lg-guide" href="#setup">' . e(tr($ct['docs'] ?? [])) . ' ' . icon('arrow', 'ic ic-s') . '</a></div>'
        . '<form class="lg-request" method="get" action="' . e(url('/contact/')) . '#quote"><input type="hidden" name="profile" value="research">'
        . '<label>' . $label('model') . '<select name="lg_model"><option value="pair">' . $label('both') . '</option><option value="compact">Led Node Rev E</option><option value="remote">R10 A2</option><option value="mini">Led Node Mini M1B Rev B2 + R2</option><option value="m1">Led Node Mini M1B Rev B2</option><option value="r2">R2</option></select></label>'
        . '<label>' . $label('units') . '<input type="number" min="1" max="999999" step="1" required name="lg_qty" value="10" inputmode="numeric"></label>'
        . '<div class="lg-presets">' . implode('',array_map(fn($q) => '<button type="button" data-lg-qty="' . $q . '" aria-pressed="' . ($q === 10 ? 'true' : 'false') . '">' . $q . '</button>', [1,10,100,1000])) . '</div>'
        . '<button type="submit" class="btn btn-light">' . e(tr($ct['button'] ?? [])) . ' ' . icon('arrow','ic ic-s') . '</button></form></div></section>';
    $v = fn($f) => @filemtime(ROOT . '/assets/' . $f) ?: 'lsstudio2';
    $css = is_file(ROOT . '/assets/css/lumisign-control.min.css') ? 'lumisign-control.min.css' : 'lumisign-control.css'; $js = is_file(ROOT . '/assets/js/lumisign-control.min.js') ? 'lumisign-control.min.js' : 'lumisign-control.js';
    return layout(tr($c['seo']['title'] ?? []) ?: 'LumiSign Control', tr($c['seo']['description'] ?? []), '/lumisign-control/', $body,
        ['css' => '<link rel="stylesheet" href="/assets/css/' . $css . '?v=' . $v('css/' . $css) . '">', 'js' => '<script src="/assets/js/' . $js . '?v=' . $v('js/' . $js) . '" defer></script>', 'body' => 'pg-lumisign-control']);
}
