<?php
/**
 * Ortak üst bölüm. Çağırmadan önce $page_title ve $active_page tanımlanabilir.
 * Sayfalarda kullanılan SVG ikon ve menü çizim fonksiyonları da buradadır.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/menu_illustrations.php';

/** Tek renkli satır içi ikonlar (24x24). */
function icon(string $name, string $class = ''): string
{
    $paths = [
        'bolt'     => '<path d="M13 2 5 13.5h5.5L10 22l9-12h-6z"/>',
        'book'     => '<path d="M3.5 5.5c3-1 6-.8 8.500 1 2.500-1.800 5.500-2 8.500-1v13c-3-1-6-.8-8.500 1-2.500-1.800-5.500-2-8.500-1zM12 6.500v13"/>',
        'window'   => '<path d="M5 21V9a7 7 0 0 1 14 0v12zM12 2v19M5 12h14"/>',
        'leaf'     => '<path d="M5 19C4 10 9 4 20 4c.5 11-5 16.500-13.500 15.500M5 21c1.500-5 4.500-8.500 9-11"/>',
        'users'    => '<circle cx="9" cy="8" r="3.500"/><path d="M2.500 20c.5-4 3-6 6.500-6s6 2 6.500 6M16 5a3.500 3.500 0 0 1 0 6.500M18 14.500c2 .8 3.200 2.600 3.500 5.500"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5.500l3.500 2"/>',
        'calendar' => '<rect x="3.500" y="5" width="17" height="15.500" rx="2"/><path d="M3.500 10h17M8 3v4M16 3v4"/>',
        'cup'      => '<path d="M4 9h13v5a6 6 0 0 1-6 6h-1a6 6 0 0 1-6-6zM17 10.500h1.500a2.500 2.500 0 0 1 0 5H17M8 3c-1 1.300 1 2 0 3.500M12.500 3c-1 1.300 1 2 0 3.500"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'arrow'    => '<path d="M4 12h15M13 6l6 6-6 6"/>',
        'table'    => '<ellipse cx="12" cy="8" rx="9" ry="3.500"/><path d="M12 11.500V20M8 20h8"/>',
        'star'     => '<path d="m12 3.500 2.600 5.400 5.900.800-4.300 4.100 1 5.900-5.200-2.800-5.200 2.800 1-5.900-4.300-4.100 5.900-.800z"/>',
        'check'    => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'mail'     => '<rect x="3" y="5.500" width="18" height="13.500" rx="2"/><path d="m4 7 8 6.500L20 7"/>',
        'note'     => '<path d="M9 18V6l11-2v12"/><circle cx="6.500" cy="18" r="2.500"/><circle cx="17.500" cy="16" r="2.500"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'minus'    => '<path d="M5 12h14"/>',
        'qr'       => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2.500v2.500H14zM20 14v3M17.500 20H20M14 20h.500"/>',
        'expand'   => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
    ];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . ($paths[$name] ?? '') . '</svg>';
}

/**
 * El çizimi görünümlü dalgalı ayırıcı. Aynı tohum aynı dalgayı verir; her bölüm
 * farklı tohum kullanınca ayırıcılar birbirinin kopyası gibi durmaz.
 */
function wave(string $class = 'wave--green', int $seed = 1, float $amp = 1.0): string
{
    $x = 0.0;
    $i = $seed * 7;
    $d = 'M0 12';
    while ($x < 1200) {
        $step = 34 + (($i * 13) % 19);
        $a    = (4 + (($i * 29) % 6)) * $amp;
        $dir  = $i % 2 ? -1 : 1;
        $end  = 12 + (($i * 5) % 3) - 1;
        $d   .= sprintf(' Q%.1f %.1f %.1f %d', $x + $step / 2, 12 + $dir * $a, $x + $step, $end);
        $x   += $step;
        $i++;
    }
    return '<svg class="wave ' . e($class) . '" viewBox="0 0 1200 24" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
         . '<path d="' . $d . '" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" vector-effect="non-scaling-stroke"/></svg>';
}

/** Logo: logo-stamp görseli (posta pulunun kendi kenarlığı var); dosya yoksa yalnızca marka adı görünür. */
function logo_stamp(): string
{
    $img = cafe_image('logo-stamp', ['png', 'webp', 'jpg', 'jpeg']);
    return $img ? '<span class="stamp-logo"><img src="' . e($img) . '" alt="" width="48" height="48"></span>' : '';
}
/**
 * Menü kategori başlığının yanındaki ikon. assets/images/cafe/ikon-<ad>.(gif|webp|mp4|webm|png)
 * konursa o gösterilir; aynı adlı .png, animasyon kapalıyken durağan kare olarak kullanılır.
 */
/** Sıcak tonlu yedek yer tutucu: fincanın yanında bir fare. */
function mouse_art(): string
{
    return '<svg class="wizard__mouse" viewBox="0 0 200 170" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<ellipse cx="92" cy="118" rx="38" ry="34" fill="#E4D5BC"/><circle cx="92" cy="72" r="28" fill="#E4D5BC"/>'
        . '<circle cx="66" cy="46" r="17" fill="#EBCBB8"/><circle cx="118" cy="46" r="17" fill="#EBCBB8"/>'
        . '<circle cx="83" cy="70" r="2.4" fill="currentColor" stroke="none"/><circle cx="102" cy="70" r="2.4" fill="currentColor" stroke="none"/>'
        . '<path d="M88 82q5 5 10 0M93 79v4M74 80l-18-3M74 85l-17 5M110 80l18-3M110 85l17 5M55 130q-34 10-26-18"/>'
        . '<path d="M112 116h40v14a20 20 0 0 1-40 0z" fill="#F6F1E7"/><path d="M152 121h5a8 8 0 0 1 0 16h-8M124 104q-5-7 1-13M140 104q-5-7 1-13"/></svg>';
}

/** Yer adının solundaki animasyon: hangi masa seçilirse seçilsin aynı dosya. */
function place_art(): string
{
    return cafe_media('yer-animasyon', mouse_art()) ?? cafe_media('yer_animasyon', mouse_art()) ?? mouse_art();
}

function spot_art(string $category): string
{
    $slug = ['İmza & Klasik Kahveler' => 'kahve', 'Demleme & Soğuk Kahve' => 'demleme', 'Sıcak & Bitkisel Seçkiler' => 'bitki-cayi', 'Fırından Tatlılar & Eşlikçiler' => 'tatli'][$category] ?? '';
    $kind = $slug === 'tatli' ? 'pastry' : 'coffee';
    $media = $slug !== '' ? cafe_media('ikon-' . $slug, spot_fallback($kind), 'spot') : null;
    return $media !== null ? '<span class="spot spot--custom">' . $media . '</span>' : '<span class="spot">' . spot_fallback($kind) . '</span>';
}

/** Özel ikon yokken: spot-coffee / spot-pastry görseli, o da yoksa el çizimi. */
function spot_fallback(string $kind): string
{
    $img = cafe_image($kind === 'pastry' ? 'spot-pastry' : 'spot-coffee');
    if ($img) {
        return '<img src="' . e($img) . '" alt="" width="72" height="72">';
    }
    $svg = $kind === 'pastry'
        ? '<path d="M8 40c-1-9 6-17 16-19 10-2 20 1 25 9 3 4 3 8 1 10-5-3-9-3-13-2-9-4-19-4-27 2z"/><path d="M22 22c-3 5-3 12-1 17M32 20c-1 6 0 12 3 17M43 26c1 4 3 8 5 11"/><path d="M12 48h44"/>'
        : '<path class="spot-steam" d="M26 20c-3-3 3-5 0-9"/><path class="spot-steam" d="M34 20c-3-3 3-5 0-9"/><path class="spot-steam" d="M42 20c-3-3 3-5 0-9"/><path d="M14 26h34v8a15 15 0 0 1-15 15h-4A15 15 0 0 1 14 34z"/><path d="M48 29h3a6 6 0 0 1 0 12h-4"/><path d="M10 56h46"/>';
    return '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $svg . '</svg>';
}

/** Ürün adına ve kategorisine göre menü kartı illüstrasyonu üretir; harici görsel kullanılmaz. */
function menu_art(array $item): string
{
    $name = mb_strtolower($item['name'], 'UTF-8');
    $has  = static function (string ...$words) use ($name): bool {
        foreach ($words as $w) {
            if (mb_strpos($name, $w) !== false) {
                return true;
            }
        }
        return false;
    };

    $isCoffee = in_array($item['category'], DRINK_CATEGORIES, true);
    $steam = '<g class="steam" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".75"><path d="M106 44c-7-9 7-13 0-23"/><path d="M121 40c-7-9 7-13 0-23"/><path d="M136 44c-7-9 7-13 0-23"/></g>';
    $shadow = '<ellipse cx="121" cy="136" rx="62" ry="7" fill="#241B18" opacity=".13"/>';

    $cup = static function (string $body, string $coffee, string $art) use ($steam, $shadow): string {
        return $shadow . $steam
            . '<ellipse cx="121" cy="129" rx="58" ry="8" fill="' . $body . '"/><ellipse cx="121" cy="127" rx="40" ry="4" fill="#241B18" opacity=".12"/>'
            . '<path d="M161 72c24-6 26 30-6 30" fill="none" stroke="' . $body . '" stroke-width="8"/>'
            . '<path d="M77 62h88c0 38-14 64-44 64s-44-26-44-64z" fill="' . $body . '"/><path d="M141 120c14-9 23-30 24-58h-15c0 28-4 48-9 58z" fill="#241B18" opacity=".07"/>'
            . '<ellipse cx="121" cy="62" rx="44" ry="11" fill="#fff"/><ellipse cx="121" cy="63" rx="39" ry="8.500" fill="' . $coffee . '"/>' . $art;
    };
    $glass = static function (string $layers, string $extra = '') use ($shadow): string {
        return $shadow . '<clipPath id="gl"><path d="M88 30h66l-7 102H95z"/></clipPath>'
            . '<g clip-path="url(#gl)"><rect x="80" y="26" width="82" height="110" fill="#fff" opacity=".45"/>' . $layers
            . '<g fill="#fff" opacity=".5" stroke="#fff" stroke-width="1.500"><rect x="97" y="46" width="21" height="21" rx="4" transform="rotate(-14 107 56)"/><rect x="122" y="50" width="20" height="20" rx="4" transform="rotate(18 132 60)"/><rect x="104" y="71" width="19" height="19" rx="4" transform="rotate(9 113 80)"/></g></g>'
            . '<path d="M88 30h66l-7 102H95z" fill="none" stroke="#fff" stroke-width="3" stroke-linejoin="round"/><path d="M97 40l5 80" stroke="#fff" stroke-width="3" opacity=".6" stroke-linecap="round"/>' . $extra;
    };
    $plate = '<ellipse cx="121" cy="124" rx="80" ry="13" fill="#241B18" opacity=".12"/><ellipse cx="121" cy="118" rx="78" ry="14" fill="#fff"/><ellipse cx="121" cy="117" rx="60" ry="9" fill="#EFE7DB"/>';
    $heart = '<path d="M121 69c-11-4-15-9-9-10 4-.6 7 1 9 2.500 2-1.500 5-3.100 9-2.500 6 1 2 6-9 10z" fill="#F7E8D2"/>';

    if ($has('chemex')) {
        $art = $shadow . '<path d="M90 30h62L131 74l21 46c3 9-2 14-10 14h-42c-8 0-13-5-10-14l21-46z" fill="#fff" opacity=".55" stroke="#fff" stroke-width="3"/><path d="M97 34h48l-20 38h-8z" fill="#F3E7D3"/><path d="M103 42h36l-15 26h-6z" fill="#5A3B2B"/><path d="M103 104h36l9 18c2 6-1 9-7 9h-40c-6 0-9-3-7-9z" fill="#7A4426"/><rect x="108" y="66" width="26" height="17" rx="4" fill="#A8693F"/><path d="M108 74h26" stroke="#5A3B2B" stroke-width="2"/><circle cx="121" cy="75" r="3" fill="#F3E7D3"/>';
    } elseif ($has('türk')) {
        $art = '<rect x="24" y="112" width="192" height="30" rx="6" fill="#8A5C37"/><path d="M30 116q24-10 48 0t48 0 48 0 36 0v10H30z" fill="#E3C48F"/>' . $steam . '<path d="M92 62h58l-6 18c12 14 14 40-4 42h-38c-18-2-16-28-4-42z" fill="#B86F3C"/><path d="M92 62h58l-3 8H95z" fill="#D98F54"/><ellipse cx="121" cy="62" rx="29" ry="6" fill="#8C5A34"/><ellipse cx="121" cy="62" rx="24" ry="4" fill="#4A2C1E"/><path d="M148 68l56-26" stroke="#5A3B2B" stroke-width="8" stroke-linecap="round"/><path d="M98 96q23 8 46 0" stroke="#8C4F26" stroke-width="2" fill="none"/><g fill="#C99A5B"><circle cx="52" cy="122" r="1.500"/><circle cx="176" cy="121" r="1.500"/><circle cx="196" cy="124" r="1.500"/></g>';
    } elseif ($has('v60', 'pour over')) {
        $art = $shadow . '<path d="M82 34h78l-30 42h-18z" fill="#fff"/><path d="M90 38h62l-26 34h-10z" fill="#E4D3BC"/><path d="M97 44h48l-20 25h-8z" fill="#5A3B2B"/><path d="M76 34h90" stroke="#C66B49" stroke-width="5" stroke-linecap="round"/><rect x="98" y="76" width="46" height="6" rx="3" fill="#C66B49"/>'
            . '<path d="M121 82v14" stroke="#5A3B2B" stroke-width="3"/><path d="M96 84h50c0 12 14 20 14 36 0 9-6 13-14 13H96c-8 0-14-4-14-13 0-16 14-24 14-36z" fill="#fff" opacity=".55" stroke="#fff" stroke-width="3"/><path d="M87 112h68c3 9 4 18-9 18H96c-13 0-12-9-9-18z" fill="#6B4430"/>';
    } elseif ($has('cortado', 'macchiato')) {
        $art = $shadow . '<path d="M90 52h62l-6 78H96z" fill="#C99468"/><path d="M90 52h62l-1.500 18H91.500z" fill="#F4E4CE"/><path d="M95 108h52l-2 22H96.500z" fill="#6B4430"/><path d="M93 52v78M103 52v78M114 52v78M128 52v78M139 52v78M149 52v78" stroke="#fff" stroke-width="2" opacity=".35"/><path d="M90 52h62l-6 78H96z" fill="none" stroke="#fff" stroke-width="3"/>' . $heart;
    } elseif ($has('cold brew', 'americano')) {
        $art = $glass('<rect x="80" y="40" width="82" height="96" fill="#3B241A"/><rect x="80" y="40" width="82" height="22" fill="#7A4A30" opacity=".6"/>');
    } elseif ($has('tonik', 'tonic')) {
        $art = $glass('<rect x="80" y="40" width="82" height="96" fill="#F3DCA8"/><rect x="80" y="40" width="82" height="40" fill="#6B3E25"/><rect x="80" y="74" width="82" height="14" fill="#B5733F" opacity=".7"/><g fill="#fff"><circle cx="104" cy="112" r="2.500"/><circle cx="126" cy="104" r="2"/><circle cx="136" cy="118" r="2.500"/><circle cx="115" cy="124" r="2"/></g>', '<circle cx="152" cy="34" r="17" fill="#D9822B"/><circle cx="152" cy="34" r="13" fill="#F2B45A"/><path d="M152 21v26M139 34h26M143 25l18 18M161 25l-18 18" stroke="#D9822B" stroke-width="1.500"/>');
    } elseif ($item['temp_type'] === 'cold' && $has('filtre', 'çay')) {
        $art = $glass('<rect x="80" y="40" width="82" height="96" fill="#A5552F"/><rect x="80" y="40" width="82" height="30" fill="#C97B4C" opacity=".7"/>', '<path d="M148 24c10-10 22-8 26-6-2 8-12 16-24 12" fill="#3E7B56"/>');
    } elseif ($item['temp_type'] === 'cold') {
        $art = $glass('<rect x="80" y="40" width="82" height="96" fill="#F6E7D3"/><path d="M80 40h82v44c-16 14-30-6-46 6s-26 2-36-4z" fill="#8A5636"/><path d="M80 84c12 8 24 14 38 4s28 8 44-6v12c-18 12-30-2-44 8s-26 2-38-4z" fill="#C99468" opacity=".7"/>', '<path d="M136 12l-10 60" stroke="#C66B49" stroke-width="5" stroke-linecap="round"/>');
    } elseif ($isCoffee && $has('espresso', 'doppio', 'aeropress')) {
        $art = '<g transform="translate(24 28) scale(.8)">' . $cup('#4A3A32', '#3B241A', '<ellipse cx="121" cy="63" rx="30" ry="5.500" fill="#B5733F"/><ellipse cx="114" cy="62" rx="14" ry="2.500" fill="#D9A066"/>') . '</g>';
    } elseif ($isCoffee) {
        $rosetta = '<path d="M121 70c-14-2-19-6-17-8 3-2 11 0 17 2 6-2 14-4 17-2 2 2-3 6-17 8zM121 64c-8-2-11-4-9-6 3-1 7 1 9 2 2-1 6-3 9-2 2 2-1 4-9 6z" fill="#F7E8D2"/>';
        $art = $has('latte', 'mocha', 'cappuccino', 'çikolata') ? $cup('#D9A58C', '#A9693F', $rosetta) : $cup('#FBF8F3', '#9A5F3A', $heart);
    } elseif ($has('cheesecake', 'pasta', 'kek', 'pankek')) {
        $art = $plate . '<path d="M66 82l76-30c20 2 34 10 38 22l-108 20z" fill="#7A4427"/><path d="M66 82l6 12 108-20c0 12-2 22-4 32L78 116c-6-10-11-22-12-34z" fill="#F7E3B5"/><path d="M72 94l108-20v7L74 101z" fill="#C98B4A"/><path d="M84 114c3-10 14-8 16-2 3-9 13-8 15-1l-2 1-28 4z" fill="#FFF3D2"/><path d="M96 73c12-6 30-13 45-15M118 76c14-5 30-8 44-9" stroke="#A8683A" stroke-width="3" stroke-linecap="round" fill="none"/>';
    } elseif ($has('kruvasan', 'croissant')) {
        $art = $plate . '<path d="M54 104c-4-18 14-44 44-52 30-8 66 0 82 24 8 12 10 24 4 32-10-6-18-8-26-6-24-12-54-12-76 2-10-4-20-4-28 0z" fill="#D08C45"/><path d="M98 52c-8 16-8 34-2 46M126 49c-4 16-2 32 6 46M154 58c0 14 4 28 10 40M76 66c-6 10-8 24-6 34" fill="none" stroke="#A8632B" stroke-width="4" stroke-linecap="round"/><path d="M84 98c24-14 52-14 74 4-26 6-50 6-74-4z" fill="#8FAE5D"/><g fill="#5E8243"><circle cx="104" cy="62" r="3"/><circle cx="114" cy="72" r="2.500"/><circle cx="139" cy="66" r="3"/><circle cx="146" cy="78" r="2.500"/><circle cx="88" cy="76" r="2.500"/><circle cx="168" cy="80" r="2.500"/></g>';
    } elseif ($has('tiramisu')) {
        $art = $plate . '<rect x="72" y="58" width="98" height="54" rx="5" fill="#F7E8CF"/><path d="M72 76h98v10H72zM72 98h98v9a5 5 0 0 1-5 5H77a5 5 0 0 1-5-5z" fill="#8A5636"/><path d="M72 62a6 6 0 0 1 6-6h86a6 6 0 0 1 6 6v6c-10 5-18-2-28 2s-20 0-30 1-22-3-34 0z" fill="#4A2C1E"/><g fill="#7A4A30"><circle cx="90" cy="61" r="1.500"/><circle cx="112" cy="63" r="1.500"/><circle cx="134" cy="60" r="1.500"/><circle cx="154" cy="63" r="1.500"/></g><ellipse cx="121" cy="54" rx="9" ry="5.500" fill="#2C1A12" transform="rotate(-18 121 54)"/><path d="M114 56c5-3 9-1 14-4" stroke="#7A4A30" stroke-width="1.500" fill="none"/>';
    } elseif ($has('kurabiye', 'cookie')) {
        $cookie = static fn(int $x, int $y): string => '<g transform="translate(' . $x . ' ' . $y . ')"><ellipse cx="0" cy="5" rx="42" ry="17" fill="#A8683A"/><ellipse rx="42" ry="17" fill="#D39A5C"/><g fill="#3B241A"><ellipse cx="-18" cy="-4" rx="7" ry="3.500"/><ellipse cx="6" cy="-8" rx="6" ry="3"/><ellipse cx="20" cy="2" rx="7" ry="3.500"/><ellipse cx="-6" cy="6" rx="7" ry="3.500"/></g><g fill="#fff"><circle cx="-26" cy="3" r="1.500"/><circle cx="14" cy="-3" r="1.500"/><circle cx="-4" cy="-2" r="1.500"/><circle cx="28" cy="-5" r="1.500"/></g></g>';
        $art = $plate . $cookie(117, 103) . $cookie(126, 85) . $cookie(118, 66);
    } elseif ($has('tost', 'avokado', 'bruschetta')) {
        $art = $plate . '<path d="M58 92c-8-22 14-40 42-38 22-12 76-6 82 20 4 16-8 32-30 34-30 6-84 8-94-16z" fill="#9A5F31"/><path d="M66 88c-5-16 12-29 36-27 20-10 66-5 71 15 3 12-7 24-25 26-26 5-74 5-82-14z" fill="#EFD9AE"/><path d="M76 86c-2-12 14-18 32-16 18-8 50-4 54 10 2 10-10 14-24 16-22 4-58 4-62-10z" fill="#8DAA55"/><path d="M96 78c10-12 36-10 42 2 4 10-10 14-22 14s-24-6-20-16z" fill="#fff"/><circle cx="118" cy="81" r="9" fill="#EFA93B"/><circle cx="115" cy="78" r="2.500" fill="#FAD58A"/><g fill="#C0452B"><circle cx="90" cy="84" r="1.800"/><circle cx="148" cy="80" r="1.800"/><circle cx="104" cy="92" r="1.500"/><circle cx="140" cy="90" r="1.500"/><circle cx="130" cy="73" r="1.500"/></g>';
    } elseif ($has('ciabatta', 'sandviç', 'panini')) {
        $art = $plate . '<path d="M54 106c0-6 4-9 10-9h114c6 0 10 3 10 9s-6 11-14 11H68c-8 0-14-5-14-11z" fill="#C68A4B"/><path d="M52 94c12-9 20 4 32-4s22 6 36-3 24 6 38-2 20 4 32 5l-6 9H58z" fill="#6E9450"/><path d="M60 84h122l4 8c-14 5-26-3-40 1s-28 1-42 0-30 4-48-1z" fill="#E39A86"/><path d="M62 79h118l-10 9-16-5-20 6-22-6-20 5z" fill="#F8E7A8"/><path d="M56 80c0-22 26-34 66-34s64 12 64 34z" fill="#D69B5B"/><path d="M88 62l12 10M114 56l12 12M142 58l10 12" stroke="#F0D3A2" stroke-width="4" stroke-linecap="round"/>';
    } elseif ($has('kiş', 'quiche', 'tart', 'börek')) {
        $art = $plate . '<path d="M62 78c34-28 84-28 118 0l-8 30c-34 8-68 8-102 0z" fill="#B5753A"/><path d="M62 78c34-28 84-28 118 0-34 18-84 18-118 0z" fill="#F0C871"/><path d="M62 78c34 18 84 18 118 0l-2 8c-32 16-82 16-114 0z" fill="#D69B5B"/><g fill="#9C7A5B"><path d="M92 72c0-8 18-8 18 0l-5 1v5h-7v-5zM126 66c0-8 18-8 18 0l-5 1v5h-7v-5zM112 82c0-7 16-7 16 0l-5 1v4h-6v-4z"/></g><g fill="#3E7B56"><ellipse cx="118" cy="69" rx="5" ry="2" transform="rotate(30 118 69)"/><ellipse cx="150" cy="78" rx="5" ry="2" transform="rotate(-25 150 78)"/><ellipse cx="86" cy="80" rx="5" ry="2" transform="rotate(-30 86 80)"/></g>';
    } elseif ($has('tatlı', 'tart', 'kurabiye', 'mus')) {
        $art = $plate . '<path d="M80 88h82l-8 26H88z" fill="#C66B49"/><path d="M74 88c-4-16 12-20 18-18 2-16 24-20 32-8 14-8 30 4 26 14 12 2 14 12 8 12z" fill="#F7E3D0"/><circle cx="121" cy="54" r="8" fill="#A93F35"/>';
    } else {
        $art = $plate . '<path d="M62 100c0-34 26-50 60-50s58 16 58 50c0 12-118 12-118 0z" fill="#CF9452"/><path d="M84 72l14 14M108 62l14 16M134 62l12 16M158 76l6 12" stroke="#F0D3A2" stroke-width="5" stroke-linecap="round"/><g fill="#F7E8D2"><circle cx="98" cy="66" r="2"/><circle cx="128" cy="58" r="2"/><circle cx="150" cy="70" r="2"/><circle cx="76" cy="86" r="2"/></g>';
    }

    // Aynı sayfada birden çok bardak olduğundan clipPath kimliği ürüne özel yapılır.
    $art = str_replace(['id="gl"', 'url(#gl)'], ['id="gl' . (int) $item['id'] . '"', 'url(#gl' . (int) $item['id'] . ')'], $art);

    $tone = !$isCoffee ? 'sweet' : ($item['temp_type'] === 'cold' ? 'cold' : ($item['category'] === 'Demleme & Soğuk Kahve' ? 'brew' : 'hot'));
    return '<div class="menu-art menu-art--' . $tone . '"><svg viewBox="0 0 240 150" aria-hidden="true">' . $art . '</svg></div>';
}


$page_title   = $page_title ?? 'Fare\'nin Evi';
$active_page  = $active_page ?? '';
$nav_user     = current_user();
$nav_unread   = $nav_user ? unread_count($nav_user) : 0;
$nav_orders   = $active_page === 'admin' ? [] : orders_payload(array_slice(open_order_ids(), 0, 1));
$qr_on        = $active_page !== 'admin';
$nav_link     = static function (array $pages, string $path, string $label, string $extra = '') use ($active_page): string {
    return '<a href="' . e(base_url($path)) . '"' . (in_array($active_page, $pages, true) ? ' aria-current="page"' : '') . '>' . e($label) . $extra . '</a>';
};
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?></title>
<meta name="description" content="Fare'nin Evi, mokapot kafe ve saklı kahve evi. Masanızdan sipariş verin ya da salon krokisinden köşenizi ayırtın.">
<meta name="theme-color" content="#F6F1E7">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect x='1' y='1' width='30' height='30' rx='3' fill='%23F6F1E7' stroke='%231F1C18' stroke-width='2'/%3E%3Cpath d='M8 13h13v4a6 6 0 0 1-6 6h-1a6 6 0 0 1-6-6zM21 14h1.500a2.500 2.500 0 0 1 0 5H20' fill='none' stroke='%23B84A39' stroke-width='2' stroke-linecap='round'/%3E%3Cpath d='M12 9c-1.500-1.500 1.500-2.500 0-4.500M16 9c-1.500-1.500 1.500-2.500 0-4.500' fill='none' stroke='%23234B3A' stroke-width='1.600' stroke-linecap='round'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600..800;1,9..144,600..800&family=Lora:ital,wght@0,500..700;1,500..700&subset=latin-ext&display=swap">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script>window.jQuery || document.write('<script src="<?= e(base_url('assets/js/jquery-3.7.1.min.js')) ?>"><\/script>');</script>
<style>html.entering-from-door { background: #F6F1E7; }</style>
<script>
/* İlk boyamadan önce: kapıdan gelindiyse krem perde, krokiye normal gelişte hafif belirme. */
(function () {
  var root = document.documentElement, fromDoor = false, off = false;
  try { fromDoor = sessionStorage.getItem('fareDoorTransition') === '1'; sessionStorage.removeItem('fareDoorTransition'); } catch (err) { /* özel mod */ }
  try { off = localStorage.getItem('pinhan.motion') === 'off'; } catch (err) { /* özel mod */ }
  if (off || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
  if (fromDoor) {
    root.classList.add('entering-from-door');
    /* Yedek: sayfa betiği çalışmasa da içerik gizli kalmaz */
    setTimeout(function () { root.classList.add('dream-go'); }, 800);
  } else if (<?= $active_page === 'booking' ? 'true' : 'false' ?>) {
    root.classList.add('kroki-soft');
  }
})();
</script>
</head>
<body class="page-<?= e($active_page ?: 'default') ?><?= $active_page === 'admin' ? ' admin-body' : '' ?><?= isset($body_class) ? ' ' . e($body_class) : '' ?>">
<script>try { if (localStorage.getItem('pinhan.motion') === 'off') { document.body.classList.add('motion-off'); } } catch (err) { /* özel mod */ }</script>
<div id="kroki-dream-veil" aria-hidden="true"></div>
<?php if ($active_page !== 'admin'): ?><div class="storybook-parchment" aria-hidden="true"></div><?php endif; ?>
<a class="skip-link" href="#icerik">İçeriğe geç</a>
<header class="site-header">
  <div class="wrap site-header__in<?= $qr_on ? ' site-header__in--qr' : '' ?>">
    <a class="brand" href="<?= e(base_url('index.php')) ?>" aria-label="Fare'nin Evi, ana sayfa">
      <?= logo_stamp() ?>
      <span class="brand__name">Fare'nin Evi</span>
    </a>
    <?php if ($qr_on): ?><a class="qr-btn" href="<?= e(base_url('qr_checkin.php')) ?>" data-qr-open><?= icon('qr') ?><span>QR Okut</span></a><?php endif; ?>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="siteNav" aria-label="Menüyü aç"><?= icon('menu') ?></button>
    <nav class="site-nav" id="siteNav" aria-label="Ana gezinme">
      <div class="site-links">
        <?= $nav_link(['dine'], 'qr_checkin.php', 'Masadan Sipariş') ?>
        <?= $nav_link(['booking'], 'kroki.php', 'Randevu') ?>
        <?= $nav_link(['menu'], 'menu.php', 'Menü') ?>
        <?php if ($nav_user === null): ?>
          <?= $nav_link(['login', 'register'], 'login.php', 'Giriş') ?>
        <?php else: ?>
          <?php
          /* Yönetici "Yönetici", müşteri yalnız ilk adını görür (tam ad title'da). Ad users tablosundan her istekte taze okunur (current_user). */
          $nav_full  = trim((string) $nav_user['full_name']);
          $nav_first = preg_split('/\s+/u', $nav_full, -1, PREG_SPLIT_NO_EMPTY)[0] ?? 'Hesabım';
          $nav_name  = $nav_user['role'] === 'admin' ? 'Yönetici' : $nav_first;
          $nav_title = $nav_user['role'] === 'admin' ? 'Yönetici' : ($nav_full !== '' ? $nav_full : $nav_first);
          $nav_badge = $nav_unread ? ' <b class="dot" aria-label="' . $nav_unread . ' okunmamış mesaj">' . $nav_unread . '</b>' : '';
          ?>
          <a class="nav-account" href="<?= e(base_url($nav_user['role'] === 'admin' ? 'admin/index.php' : 'musteri_paneli.php')) ?>"<?= in_array($active_page, ['panel', 'admin'], true) ? ' aria-current="page"' : '' ?> title="<?= e($nav_title) ?>"><span class="nav-account__name"><?= e($nav_name) ?></span><?= $nav_badge ?></a>
        <?php endif; ?>
        <?php if ($nav_orders): ?>
          <a class="nav-order" href="<?= e(base_url('siparis_durum.php?order=' . $nav_orders[0]['id'])) ?>"><i></i>Masa <?= e($nav_orders[0]['table_code']) ?> siparişi</a>
        <?php endif; ?>
      </div>
      <div class="site-cta">
        <a class="btn btn--small" href="<?= e(base_url('kroki.php')) ?>">Masa Ayırt</a>
        <button type="button" class="motion-toggle" id="motionToggle" aria-pressed="true">Animasyon: Açık</button>
        <?php if ($nav_user !== null): ?><a class="nav-quiet" href="<?= e(base_url('logout.php')) ?>">Çıkış</a><?php endif; ?>
      </div>
    </nav>
  </div>
  <?= wave('wave--ink site-header__line', 3, .45) ?>
</header>
<?php if ($qr_on): ?>
<dialog class="dialog qr-dialog" id="qrDialog" aria-labelledby="qrTitle">
  <div class="qr-dialog__in">
    <header><h2 id="qrTitle">Masanın QR kodunu okutun</h2><button type="button" class="icon-btn" id="qrClose" aria-label="Kapat">×</button></header>
    <div class="qr-reader" id="qrReader"></div>
    <p class="qr-dialog__note" id="qrCamNote" hidden></p>
    <div class="qr-upload">
      <label class="btn btn--ghost btn--small" for="qrFile">QR Görseli / Fotoğrafı Yükle</label>
      <input type="file" id="qrFile" class="qr-upload__input" accept="image/*" capture="environment">
      <div id="qrFileHost" hidden></div>
    </div>
    <form id="qrForm" class="qr-form" novalidate>
      <label class="field"><span>Kamera yoksa masa kodunu seç / yaz</span>
        <input id="qrCode" list="qrCodes" maxlength="10" autocomplete="off" placeholder="P1, O3, K1…">
      </label>
      <datalist id="qrCodes"><?php foreach (db()->query('SELECT table_code, table_name FROM cafe_tables ORDER BY zone, LENGTH(table_code), table_code') as $qr_t): ?><option value="<?= e($qr_t['table_code']) ?>"><?= e($qr_t['table_name']) ?></option><?php endforeach; ?></datalist>
      <button type="submit" class="btn">QR Okut</button>
    </form>
    <div class="qr-result" id="qrMsg" role="status" aria-live="polite"></div>
  </div>
</dialog>
<?php endif; ?>
<main id="icerik">
