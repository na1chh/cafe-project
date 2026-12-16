<?php
/**
 * Farenin Evi salon krokisi: 1200 x 750 birimlik SVG plan.
 *
 * KENDİ KROKİNİZİ KULLANMAK İÇİN
 *  1) floorplan_background() fonksiyonunun içini kendi çiziminizle değiştirin.
 *     Hazır bir görseliniz varsa gövdesi tek satır olabilir:
 *       return '<image href="' . e(base_url('assets/kroki.svg')) . '" width="1200" height="750"/>';
 *  2) Masaların yerini cafe_tables tablosundaki pos_x / pos_y ile ayarlayın.
 *     Masalar, sandalyeler, ışık ve tıklama davranışı arka plandan bağımsızdır.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/* =====================================================================
 * 1) ARKA PLAN (değiştirilebilir bölüm)
 * =================================================================== */

function floorplan_background(): string
{
    $hedge = '';
    for ($i = 0; $i < 15; $i++) {
        $hedge .= '<circle class="fp-hedge' . ($i % 2 ? ' fp-hedge--alt' : '') . '" cx="1163" cy="' . (262 + $i * 31) . '" r="' . (12 + ($i % 3) * 2) . '"/>';
    }
    for ($i = 0; $i < 8; $i++) {
        $hedge .= '<circle class="fp-hedge' . ($i % 2 ? '' : ' fp-hedge--alt') . '" cx="' . (918 + $i * 32) . '" cy="714" r="' . (11 + ($i % 2) * 3) . '"/>';
    }

    $jars = '';
    for ($k = 0; $k < 14; $k++) {
        $x = 356 + $k * 24;
        $jars .= $k % 3 === 2
            ? '<rect class="fp-bag" x="' . ($x - 7) . '" y="33" width="14" height="14" rx="2"/>'
            : '<circle class="fp-jar" cx="' . $x . '" cy="40" r="6"/><circle class="fp-jar-in" cx="' . $x . '" cy="40" r="3.5"/>';
    }

    $windows = '';
    foreach (floorplan_windows() as [$y, $h]) {
        $windows .= '<rect class="fp-frame" x="15" y="' . ($y - 3) . '" width="18" height="' . ($h + 6) . '"/>'
            . '<rect class="fp-glass" x="18" y="' . $y . '" width="12" height="' . $h . '"/>'
            . '<path class="fp-mullion" d="M24 ' . $y . 'v' . $h . 'M18 ' . ($y + $h / 2) . 'h12"/>'
            . '<path class="fp-glint" d="M20 ' . ($y + 8) . 'l7 10M20 ' . ($y + $h - 20) . 'l7 10"/>';
    }

    $monstera = static function (float $x, float $y, float $s): string {
        $leaf = '<path d="M0 0C-13-6-15-24 0-38 15-24 13-6 0 0Z"/><path class="fp-vein" d="M0-2V-33M0-12l-8-6M0-12l8-6M0-21l-7-5M0-21l7-5"/>';
        $out  = '<g transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')"><circle class="fp-pot-shadow" cx="3" cy="5" r="17"/><circle class="fp-pot" r="15"/><circle class="fp-soil" r="11"/>';
        for ($i = 0; $i < 8; $i++) {
            $out .= '<g class="fp-leaf' . ($i % 2 ? ' fp-leaf--alt' : '') . '" transform="rotate(' . ($i * 45 + ($i % 3) * 7) . ') scale(' . ($i % 2 ? 0.78 : 1) . ')">' . $leaf . '</g>';
        }
        return $out . '</g>';
    };
    $ficus = static function (float $x, float $y, float $s): string {
        $out = '<g transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')"><circle class="fp-pot-shadow" cx="3" cy="5" r="16"/><circle class="fp-pot" r="14"/><circle class="fp-soil" r="10"/>';
        for ($i = 0; $i < 14; $i++) {
            $out .= '<ellipse class="fp-leaf-oval' . ($i % 3 === 0 ? ' fp-leaf-oval--alt' : '') . '" cy="' . ($i < 6 ? -8 : -17) . '" rx="5.5" ry="11" transform="rotate(' . ($i * 51) . ')"/>';
        }
        return $out . '</g>';
    };

    return
        /* Zeminler: salon parkesi, giriş karosu, teras taşı */
        '<rect class="fp-outside" width="1200" height="750"/>'
        . '<path d="M24 24H890V726H24Z" fill="url(#fpWood)"/>'
        . '<path d="M890 24H1176V236H890Z" fill="url(#fpTile)"/>'
        . '<path d="M890 236H1176V726H890Z" fill="url(#fpStone)"/>'
        . '<path class="fp-shade" d="M24 24H1176V34H34V726H24Z"/>'

        /* Salon halıları */
        . '<g class="fp-rug"><ellipse cx="328" cy="386" rx="196" ry="142"/><ellipse class="fp-rug-line" cx="328" cy="386" rx="183" ry="130"/><ellipse class="fp-rug-line" cx="328" cy="386" rx="170" ry="118"/></g>'
        . '<g class="fp-rug fp-rug--sage"><rect x="488" y="402" width="222" height="146" rx="6"/><rect class="fp-rug-line" x="498" y="412" width="202" height="126" rx="3"/></g>'

        /* Kış bahçesinin cam tavan çıtaları */
        . '<path class="fp-roof" d="M890 338H1176M890 440H1176M890 542H1176M890 644H1176M962 236V726M1034 236V726M1106 236V726"/>'
        . '<rect class="fp-planter" x="1150" y="244" width="26" height="482"/><rect class="fp-planter" x="900" y="702" width="276" height="24"/>' . $hedge

        /* Pencere önü ahşap bar */
        . '<rect class="fp-soft" x="46" y="76" width="42" height="424" rx="6"/><rect class="fp-counter" x="40" y="70" width="46" height="424" rx="5"/>'
        . '<path class="fp-grain" d="M50 74V490M59 74V490M68 74V490M77 74V490"/>'

        /* Arka raf */
        . '<rect class="fp-shelf" x="342" y="30" width="334" height="20" rx="2"/>' . $jars

        /* Kavisli mermer espresso barı */
        . '<path class="fp-bar-shadow" d="M314 36V110Q314 182 386 182H636Q708 182 708 110V36"/>'
        . '<path class="fp-bar-wood" d="M310 32V106Q310 176 382 176H632Q704 176 704 106V32"/>'
        . '<path d="M310 32V106Q310 176 382 176H632Q704 176 704 106V32" fill="none" stroke="url(#fpMarble)" stroke-width="34"/>'
        . '<path class="fp-marble-vein" d="M298 48q14 14 22 36t-12 42M324 134q14 24 34 26t30 22M400 164q32 20 48 4t44 12M506 186q12-16 38-14t32-10M640 162q20 12 30-6t30-20M696 98q8-18 20-20M692 54q12 8 24-8"/>'

        /* Espresso makinesi */
        . '<g transform="translate(404 175)"><rect class="fp-soft" x="-37" y="-13" width="80" height="32" rx="5"/><rect x="-40" y="-16" width="80" height="32" rx="5" fill="url(#fpSteel)" stroke="#7D7973"/><rect x="-33" y="-12" width="66" height="10" rx="2" fill="#6B665F"/><g fill="#F7F3EC"><circle cx="-24" cy="-7" r="3"/><circle cx="-15" cy="-7" r="3"/><circle cx="-6" cy="-7" r="3"/><circle cx="3" cy="-7" r="3"/><circle cx="12" cy="-7" r="3"/><circle cx="21" cy="-7" r="3"/></g><g fill="#241B18"><rect x="-26" y="3" width="13" height="8" rx="4"/><rect x="13" y="3" width="13" height="8" rx="4"/><path d="M-21-16h3v-9h-3zM18-16h3v-9h-3z"/></g><circle cy="7" r="4" fill="#C66B49"/></g>'
        /* Değirmenler */
        . '<g transform="translate(476 175)"><rect x="-11" y="-12" width="22" height="25" rx="4" fill="#241B18"/><circle cy="-2" r="8.5" fill="#8A5C37" stroke="#E9E4DC" stroke-width="1.5"/><g fill="#3B241A"><ellipse cx="-3" cy="-4" rx="2" ry="1.3"/><ellipse cx="3" cy="-1" rx="2" ry="1.3"/><ellipse cx="-1" cy="2" rx="2" ry="1.3"/></g></g>'
        . '<g transform="translate(505 175)"><rect x="-9" y="-11" width="18" height="23" rx="4" fill="#5C524B"/><circle cy="-2" r="7" fill="#6B4430" stroke="#E9E4DC" stroke-width="1.5"/></g>'
        /* Tatlı vitrini */
        . '<g transform="translate(588 175)"><rect x="-54" y="-15" width="108" height="30" rx="4" fill="#F6EEDF" stroke="#7D6A58" stroke-width="1.5"/><path d="M-44 6l10-13 8 13z" fill="#F2CF83"/><path d="M-44 6l10-13 2 3-9 12z" fill="#8A5636"/><path d="M-19 3c0-9 18-9 18 0-5-3-13-3-18 0z" fill="#D08C45"/><circle cx="14" cy="1" r="6" fill="#B97A45"/><circle cx="13" r="1.2" fill="#3B241A"/><circle cx="16" cy="3" r="1.2" fill="#3B241A"/><rect x="28" y="-6" width="15" height="12" rx="2" fill="#5A3524"/><path d="M28-1h15" stroke="#F7E8CF" stroke-width="3"/><path d="M-54-11a4 4 0 0 1 4-4H50a4 4 0 0 1 4 4V0H-54z" fill="#DDF0F0" opacity=".45"/><path d="M-46-11l-6 10M-34-11l-6 10M24-11l-6 10" stroke="#fff" stroke-width="2" opacity=".8"/></g>'
        /* Kasa ve barista */
        . '<g transform="translate(310 86)"><rect x="-11" y="-9" width="22" height="18" rx="2" fill="#241B18"/><rect x="-8" y="-6" width="16" height="10" rx="1" fill="#8FB59A"/></g>'
        . '<g class="fp-barista" transform="translate(452 112)"><ellipse rx="19" ry="11"/><path d="M-12 4q-6 14 2 20M12 4q6 14-2 20"/><circle cy="-1" r="8"/></g>'
        . '<g class="fp-barista fp-barista--2" transform="translate(586 106) rotate(14)"><ellipse rx="19" ry="11"/><path d="M-12 4q-6 14 2 20M12 4q6 14-2 20"/><circle cy="-1" r="8"/></g>'

        /* Kavurma makinesi ve çuvallar */
        . '<g transform="translate(800 92)"><rect class="fp-soft" x="-30" y="-26" width="66" height="62" rx="6"/><rect x="-33" y="-30" width="66" height="60" rx="6" fill="#4A3A32"/><circle cx="-6" cy="4" r="19" fill="#241B18"/><circle cx="-6" cy="4" r="15" fill="#6B4430"/><path d="M-6-11V19M-21 4H9" stroke="#C08F5E" stroke-width="2.5"/><rect x="14" y="-22" width="14" height="22" rx="3" fill="url(#fpSteel)"/><path d="M8-30V-60" stroke="#8D867D" stroke-width="9"/><circle cx="21" cy="15" r="4" fill="#D89A4E"/></g>'
        . '<g class="fp-sack"><ellipse cx="772" cy="152" rx="18" ry="15"/><ellipse cx="812" cy="156" rx="19" ry="15"/><ellipse cx="848" cy="148" rx="15" ry="13"/><path d="M763 148q9 7 17 0M803 151q9 7 18 0M841 144q7 6 14 0"/></g>'

        /* Plak rafı ve pikap */
        . '<g transform="translate(172 560)"><rect class="fp-shelf" x="-62" y="-13" width="124" height="26" rx="3"/><path d="M-52-8V8M-47-8V8M-42-8V8M-37-8V8M-32-8V8M-27-8V8M32-8V8M37-8V8M42-8V8M47-8V8M52-8V8" stroke="#E9D9C2" stroke-width="2.5"/><rect x="-18" y="-11" width="38" height="22" rx="2" fill="#E9D9C2"/><circle cx="-2" r="9" fill="#241B18"/><circle cx="-2" r="3" fill="#C66B49"/><path d="M14-7 6 3" stroke="#6B4629" stroke-width="2"/></g>'

        /* Vestiyer, bekleme bankı, paspas */
        . '<rect class="fp-shelf" x="930" y="30" width="136" height="26" rx="3"/><path d="M936 43h124" stroke="#D9C2A0" stroke-width="2"/><g><ellipse cx="952" cy="46" rx="6" ry="13" fill="#3E7B56"/><ellipse cx="967" cy="46" rx="6" ry="13" fill="#C66B49"/><ellipse cx="982" cy="46" rx="6" ry="13" fill="#3D4A5C"/><ellipse cx="997" cy="46" rx="6" ry="13" fill="#D89A4E"/><ellipse cx="1030" cy="46" rx="6" ry="13" fill="#8C7B6E"/></g>'
        . '<rect class="fp-soft" x="937" y="200" width="122" height="24" rx="6"/><rect x="934" y="196" width="122" height="24" rx="6" fill="#7B8F7F"/><path d="M974 196v24M1015 196v24" stroke="#64786A" stroke-width="1.5"/>'
        . '<rect x="1106" y="96" width="52" height="64" rx="3" fill="#6F5E52"/><rect x="1111" y="101" width="42" height="54" rx="2" fill="none" stroke="#B9A58F" stroke-width="1.5" stroke-dasharray="3 3"/>'

        /* Loca arkası lambri */
        . '<rect class="fp-wainscot" x="44" y="713" width="840" height="11" rx="2"/>'

        /* Duvarlar, pencereler, kapılar */
        . '<path class="fp-wall" d="M24 24H1176M24 19V731M19 726H895M890 24V78M890 182V380M890 530V726M890 236H1176M1176 19V92M1176 164V241"/>'
        . $windows
        . '<path class="fp-door-arc" d="M1104 164A72 72 0 0 1 1176 92"/><path class="fp-door" d="M1176 164H1104"/><circle cx="1176" cy="164" r="4" fill="#241B18"/>'
        . '<path class="fp-arrow" d="M1196 128h-28m8-7-8 7 8 7"/>'
        . '<rect class="fp-frame" x="883" y="380" width="14" height="150"/><rect class="fp-glass" x="885" y="384" width="5" height="78"/><rect class="fp-glass" x="891" y="448" width="5" height="78"/>'

        /* Bitkiler */
        . $monstera(56, 548, 0.9) . $ficus(232, 62, 0.95) . $ficus(130, 62, 0.75) . $monstera(854, 222, 0.95) . $ficus(856, 566, 0.9)
        . $ficus(1126, 284, 1) . $monstera(914, 262, 0.62) . $ficus(920, 420, 0.75) . $monstera(1128, 516, 0.85) . $ficus(958, 668, 1) . $ficus(1082, 208, 0.65);
}

/** Sol cephedeki pencereler: [y, yükseklik] */
function floorplan_windows(): array
{
    return [[66, 100], [180, 100], [294, 100], [408, 100], [596, 96]];
}

/* =====================================================================
 * 2) IŞIK, ETİKETLER VE DESENLER
 * =================================================================== */

function floorplan_defs(): string
{
    return '<defs>'
        . '<pattern id="fpWood" width="150" height="44" patternUnits="userSpaceOnUse"><rect width="150" height="44" fill="#DDBF98"/><rect y="11" width="150" height="11" fill="#D6B58B"/><rect y="33" width="150" height="11" fill="#E2C6A1"/><path d="M0 0H150M0 11H150M0 22H150M0 33H150" stroke="#B8936A" stroke-width=".7" opacity=".7"/><path d="M38 0V11M112 11V22M66 22V33M132 33V44" stroke="#B8936A" stroke-width=".8" opacity=".8"/><path d="M8 5q18-3 26 1M74 16q20 3 34 0M10 27q22-3 40 1M84 39q20-3 38 0" stroke="#B8936A" stroke-width=".5" fill="none" opacity=".5"/></pattern>'
        . '<pattern id="fpStone" width="92" height="72" patternUnits="userSpaceOnUse"><rect width="92" height="72" fill="#BDB6A6"/><g fill="#CFC9BA"><path d="M2 3h38l3 18-12 11H3z"/><path d="M45 2h43l2 22-30 5-14-9z"/><path d="M34 35l12-11 13 8 2 22-25 4z"/><path d="M64 33l26-5v30l-24-3z"/><path d="M2 36h28l3 23-7 11H2z"/><path d="M30 70l6-9 26-4 28 5v8z"/></g></pattern>'
        . '<pattern id="fpTile" width="28" height="28" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="28" height="28" fill="#EFE6D8"/><rect width="14" height="14" fill="#E2D5C1"/><rect x="14" y="14" width="14" height="14" fill="#E2D5C1"/></pattern>'
        . '<linearGradient id="fpMarble" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FDFBF8"/><stop offset=".45" stop-color="#ECE6DE"/><stop offset=".6" stop-color="#FAF7F2"/><stop offset="1" stop-color="#E3DBD0"/></linearGradient>'
        . '<linearGradient id="fpSteel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#F1F0EE"/><stop offset=".5" stop-color="#B4B1AC"/><stop offset="1" stop-color="#DAD8D4"/></linearGradient>'
        . '<linearGradient id="fpBeam" x1="0" y1="0" x2="1" y2=".35"><stop offset="0" stop-color="#FFE9A8" stop-opacity=".7"/><stop offset=".55" stop-color="#FFE7AC" stop-opacity=".28"/><stop offset="1" stop-color="#FFE9B8" stop-opacity="0"/></linearGradient>'
        . '<radialGradient id="fpNoon" cx=".35" cy=".3" r=".9"><stop offset="0" stop-color="#FFD58A" stop-opacity=".3"/><stop offset=".6" stop-color="#F3B568" stop-opacity=".14"/><stop offset="1" stop-color="#E39B57" stop-opacity=".1"/></radialGradient>'
        . '<radialGradient id="fpLamp"><stop offset="0" stop-color="#FFD591" stop-opacity=".95"/><stop offset=".4" stop-color="#EFA94F" stop-opacity=".55"/><stop offset=".75" stop-color="#D9822F" stop-opacity=".16"/><stop offset="1" stop-color="#D9822F" stop-opacity="0"/></radialGradient>'
        . '<radialGradient id="fpTop" cx=".38" cy=".3" r=".9"><stop offset="0" stop-color="#C08F5E"/><stop offset="1" stop-color="#8A5C37"/></radialGradient>'
        . '</defs>';
}

function floorplan_lights(array $tables): string
{
    $beams = '';
    foreach (floorplan_windows() as [$y, $h]) {
        $beams .= '<path d="M30 ' . $y . 'V' . ($y + $h) . 'L560 ' . min(726, $y + $h + 180) . 'V' . min(720, $y + 140) . 'Z" fill="url(#fpBeam)"/>';
    }
    $halos = '';
    foreach ($tables as $t) {
        [$w] = floorplan_geometry($t);
        $halos .= '<circle cx="' . (int) $t['pos_x'] . '" cy="' . (int) $t['pos_y'] . '" r="' . ($w + 68) . '" fill="url(#fpLamp)"/>';
    }
    return '<g class="fp-light fp-light--morning">' . $beams . '<path d="M890 236H1176V726H890Z" fill="#FFF0BE" opacity=".2"/></g>'
        . '<g class="fp-light fp-light--afternoon"><rect width="1200" height="750" fill="url(#fpNoon)"/></g>'
        . '<g class="fp-light fp-light--evening"><rect width="1200" height="750" fill="#1B1322" opacity=".6"/>'
        . '<path class="fp-string" d="M898 256Q968 292 1034 258T1172 266"/><g class="fp-bulbs"><circle cx="930" cy="270" r="3.5"/><circle cx="966" cy="277" r="3.5"/><circle cx="1004" cy="270" r="3.5"/><circle cx="1050" cy="252" r="3.5"/><circle cx="1096" cy="251" r="3.5"/><circle cx="1138" cy="260" r="3.5"/></g>' . $halos . '</g>';
}

function floorplan_labels(): string
{
    return '<g class="fp-labels"><text x="507" y="84">ESPRESSO BARI</text><text x="588" y="214" class="fp-label-s">TATLI VİTRİNİ</text>'
        . '<text x="800" y="186" class="fp-label-s">KAVURMA</text><text x="998" y="78" class="fp-label-s">VESTİYER</text><text x="1042" y="134">GİRİŞ</text>'
        . '<text x="1032" y="188" class="fp-label-s">BEKLEME</text><text x="172" y="590" class="fp-label-s">PLAK RAFI</text>'
        . '<text x="452" y="390">ANA SALON</text><text x="448" y="592">KADİFE LOCALAR</text><text x="1072" y="524">KIŞ BAHÇESİ</text>'
        . '<text transform="translate(146 330) rotate(-90)">PENCERE ÖNÜ BAR</text></g>';
}

/* =====================================================================
 * 3) MASALAR
 * =================================================================== */

/** Masa tablasının yarı genişliği ve yarı yüksekliği (yuvarlakta yarıçap). */
function floorplan_geometry(array $t): array
{
    $c = (int) $t['capacity'];
    switch ($t['shape']) {
        case 'square':
            return $c >= 6 ? [60, 34] : ($c >= 4 ? [34, 34] : [27, 27]);
        case 'booth':
            return $c >= 6 ? [88, 26] : ($c >= 4 ? [56, 26] : [38, 26]);
        case 'bar':
            return [19, max(28, $c * 25)];
        default:
            $r = $c >= 6 ? 44 : ($c >= 4 ? 36 : 29);
            return [$r, $r];
    }
}

function floorplan_seats(array $t, int $w, int $h): string
{
    $c   = (int) $t['capacity'];
    $out = '';
    $chair = static fn(float $x, float $y, float $rot): string =>
        '<g transform="translate(' . round($x, 1) . ' ' . round($y, 1) . ') rotate(' . $rot . ')"><rect class="fp-chair-shadow" x="-9" y="-11" width="22" height="22" rx="6"/><rect class="fp-seat" x="-10.5" y="-9" width="21" height="19" rx="6"/><path class="fp-chair-back" d="M-11.5-7Q0-16 11.5-7"/></g>';

    if ($t['shape'] === 'bar') {
        for ($i = 0; $i < $c; $i++) {
            $y = -$h + ($h * 2 / $c) * ($i + 0.5);
            $out .= '<circle class="fp-chair-shadow" cx="38" cy="' . ($y + 2) . '" r="12"/><circle class="fp-seat" cx="36" cy="' . $y . '" r="12"/><circle class="fp-stool-in" cx="36" cy="' . $y . '" r="7.5"/>';
        }
        return $out;
    }
    if ($t['shape'] === 'booth') {
        $o = $w + 34;
        $b = $h + 38;
        $out = '<path class="fp-velvet" d="M' . -$o . '-22a12 12 0 0 1 12-12h10a8 8 0 0 1 8 8V' . ($h + 6) . 'H' . ($w + 4) . 'V-26a8 8 0 0 1 8-8h10a12 12 0 0 1 12 12V' . ($b - 12) . 'a12 12 0 0 1-12 12H' . (-$o + 12) . 'a12 12 0 0 1-12-12Z"/>'
            . '<path class="fp-velvet-back" d="M' . (-$o + 5) . '-20V' . ($b - 13) . 'a8 8 0 0 0 8 8H' . ($o - 13) . 'a8 8 0 0 0 8-8V-20"/>';
        $n = (int) round($w * 2 / 28);
        for ($i = 0; $i <= $n; $i++) {
            $x = round(-$w + ($w * 2 / $n) * $i, 1);
            $out .= '<path class="fp-tuft" d="M' . $x . ' ' . ($h + 9) . 'V' . ($b - 7) . '"/><circle class="fp-button" cx="' . $x . '" cy="' . ($h + 19) . '" r="1.6"/>';
        }
        return $out;
    }
    if ($t['shape'] === 'square') {
        if ($c >= 6) {
            foreach ([-38, 0, 38] as $x) {
                $out .= $chair($x, -$h - 9, 0) . $chair($x, $h + 9, 180);
            }
            return $out;
        }
        $sides = [[0, -$h - 9, 0], [0, $h + 9, 180], [$w + 9, 0, 90], [-$w - 9, 0, 270]];
        foreach ($c <= 2 ? array_slice($sides, 2, $c) : $sides as [$x, $y, $r]) {
            $out .= $chair($x, $y, $r);
        }
        return $out;
    }
    for ($i = 0; $i < $c; $i++) {
        $a = ($c === 4 ? 45 : 0) + $i * 360 / $c;
        $out .= $chair(cos(deg2rad($a)) * ($w + 9), sin(deg2rad($a)) * ($w + 9), $a + 90);
    }
    return $out;
}

/** Tek masa. Durum sınıfını ve etiketi sayfadaki JavaScript günceller. */
function floorplan_table(array $t): string
{
    [$w, $h] = floorplan_geometry($t);
    $round = $t['shape'] === 'round';
    $top = static fn(string $cls, float $d, string $extra = ''): string => $round
        ? '<circle class="' . $cls . '" r="' . ($w + $d) . '"' . $extra . '/>'
        : '<rect class="' . $cls . '" x="' . (-$w - $d) . '" y="' . (-$h - $d) . '" width="' . ($w + $d) * 2 . '" height="' . ($h + $d) * 2 . '" rx="' . (7 + $d) . '"' . $extra . '/>';

    $badges = [];
    if ((int) $t['has_outlet'] === 1) {
        $badges[] = ['outlet', '<path d="M1-6-4 1h3.5L-1 6 4.5-1H1z" fill="currentColor"/>'];
    }
    if ((int) $t['is_quiet'] === 1) {
        $badges[] = ['quiet', '<path d="M-5-3.5C-3-4.5-1.2-4 0-2.8 1.2-4 3-4.5 5-3.5V3.5C3 2.7 1.2 3 0 4.2-1.2 3-3 2.7-5 3.500ZM0-2.8V4" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/>'];
    }
    $badgeSvg = '';
    foreach ($badges as $i => [$cls, $path]) {
        $x = count($badges) > 1 ? ($i ? 10 : -10) : 0;
        $badgeSvg .= '<g class="fp-badge fp-badge--' . $cls . '" transform="translate(' . $x . ' ' . (-$h) . ')"><circle r="8.5"/>' . $path . '</g>';
    }

    $small = $t['shape'] === 'bar' || $w < 32;
    $label = floorplan_label($t);
    return '<g class="tbl"data-id="' . (int) $t['id'] . '" data-label="' . e($label) . '" tabindex="0" role="button" aria-label="' . e($label) . '" transform="translate(' . (int) $t['pos_x'] . ' ' . (int) $t['pos_y'] . ')">'
        . '<g class="tbl__body">' . floorplan_seats($t, $w, $h)
        . $top('tbl__glow', 6)
        . $top('fp-chair-shadow', 1, ' transform="translate(3 5)"')
        . $top('tbl__rim', 0, ' fill="url(#fpTop)"')
        . $top('tbl__fill', -4.5)
        . '<text class="tbl__code" y="' . ($small ? 2 : 3) . '">' . e($t['table_code']) . '</text>'
        . '<text class="tbl__state' . ($small ? ' tbl__state--s' : '') . '" y="' . ($small ? 12 : 16) . '"></text>'
        . $badgeSvg . '</g></g>';
}

/** Masanın erişilebilir adı; SVG ve rozet kroki aynı metni kullanır. */
function floorplan_label(array $t): string
{
    return 'Masa ' . $t['table_code'] . ', ' . $t['table_name'] . ', ' . $t['zone'] . ', ' . (int) $t['capacity'] . ' kişilik';
}

/**
 * 2D kroki görseli varken masanın üzerine konan canlı rozet. Konum 1200x750 düzleminin yüzdesidir;
 * durum sınıfını ve etiketi sayfadaki JavaScript SVG kroki ile aynı şekilde günceller.
 */
function floorplan_badge(array $t): string
{
    $label = floorplan_label($t);
    return '<button type="button" class="tbl tbl--badge" data-id="' . (int) $t['id'] . '" data-label="' . e($label) . '" aria-label="' . e($label) . '"'
        . ' style="--x:' . round((int) $t['pos_x'] / 1200 * 100, 3) . '%;--y:' . round((int) $t['pos_y'] / 750 * 100, 3) . '%">'
        . '<span class="tbl__code">' . e($t['table_code']) . '</span><span class="tbl__state"></span></button>';
}

/**
 * Krokinin tamamı. assets/images/cafe/floorplan-2d.(jpg|png|webp) varsa o görsel zemin olur ve masalar
 * üzerine rozet olarak yerleşir; yoksa mevcut SVG kroki çizilir, kırık görsel oluşmaz.
 * @param array  $tables cafe_tables satırları
 * @param string $light  morning | afternoon | evening
 */
function render_floorplan(array $tables, string $light = 'afternoon', string $label = 'Kafe krokisi'): string
{
    $img = cafe_image('floorplan-2d', ['jpg', 'jpeg', 'png', 'webp']);
    if ($img) {
        $zones = [['Pencere Önü', 17.5, 22.5], ['Ana Salon', 43.5, 47.5], ['Espresso Bar', 49, 33], ['Kitaplık & Localar', 80.5, 21.5], ['Açık Bahçe', 25.5, 69.5]];
        $zoneHtml = '';
        foreach ($zones as [$zn, $zx, $zy]) {
            $zoneHtml .= '<span class="plan-zone" aria-hidden="true" style="--x:' . $zx . '%;--y:' . $zy . '%">' . e($zn) . '</span>';
        }
        $plan = '<div class="plan plan--photo light-' . e($light) . '" id="plan" role="group" aria-label="' . e($label) . '">'
            . '<img src="' . e($img) . '" alt="" width="2496" height="1664">' . $zoneHtml
            . implode('', array_map('floorplan_badge', $tables)) . '</div>';
    } else {
        $plan = '<svg class="plan light-' . e($light) . '" id="plan" viewBox="0 0 1200 750" role="group" aria-label="' . e($label) . '">'
            . floorplan_defs()
            . '<g class="fp-arch" aria-hidden="true">' . floorplan_background() . '</g>'
            . '<g class="fp-over" aria-hidden="true">' . floorplan_lights($tables) . floorplan_labels() . '</g>'
            . '<g class="fp-tables">' . implode('', array_map('floorplan_table', $tables)) . '</g>'
            . '</svg>';
    }
    return '<div class="plan-frame" id="planFrame"><div class="plan-scroll">' . $plan . '</div>'
        . '<div class="plan-zoom" role="group" aria-label="Yakınlaştırma">'
        . '<button type="button" data-z="1" aria-label="Yakınlaştır">' . icon('plus') . '</button>'
        . '<button type="button" data-z="-1" aria-label="Uzaklaştır">' . icon('minus') . '</button>'
        . '<button type="button" data-z="0" aria-label="Sığdır">' . icon('expand') . '</button></div>'
        . '</div>';
}

/** Kroki sayfalarının kullandığı masa listesi. */
function all_tables(): array
{
    return db()->query('SELECT * FROM cafe_tables ORDER BY zone, table_code')->fetchAll();
}

/** JavaScript'e verilen sade masa bilgisi. */
function table_js(array $t): array
{
    return [
        'id'          => (int) $t['id'],
        'code'        => $t['table_code'],
        'name'        => $t['table_name'],
        'zone'        => $t['zone'],
        'capacity'    => (int) $t['capacity'],
        'outlet'      => (int) $t['has_outlet'],
        'quiet'       => (int) $t['is_quiet'],
        'description' => $t['description'],
    ];
}

/** Bölgenin atmosfer illüstrasyonu (rezervasyon onayında ve check-in ekranında). */
function zone_scene(string $zone): string
{
    $lamp = '<path d="M140 0V22" stroke="#241B18" stroke-width="2"/><path d="M122 36Q124 22 140 22T158 36Z" fill="#241B18"/><path d="M122 36H158L190 110H90Z" fill="#FFDFA0" opacity=".28"/>';
    $art = [
        'Pencere Önü Bar' => '<rect width="280" height="110" fill="#E9D9C2"/><rect x="28" y="8" width="224" height="76" rx="3" fill="#241B18"/><rect x="34" y="14" width="66" height="64" fill="#BFD9DB"/><rect x="107" y="14" width="66" height="64" fill="#CBE0DF"/><rect x="180" y="14" width="66" height="64" fill="#BFD9DB"/><path d="M34 60l20-16 18 12 28-20v42H34zM107 56l24-14 20 18 22-12v30h-66zM180 52l26 10 18-18 22 14v20h-66z" fill="#8FAF94"/><circle cx="222" cy="28" r="9" fill="#FFE5A0"/><path d="M120 14h20l-26 64h-20zM196 14h10l-26 64h-10z" fill="#fff" opacity=".28"/><rect y="84" width="280" height="10" fill="#9A6B42"/><rect y="94" width="280" height="16" fill="#7A5233"/><path d="M130 72h22v6a8 8 0 0 1-8 8h-6a8 8 0 0 1-8-8z" fill="#fff"/><path d="M152 74q8 0 6 6-2 3-7 2" fill="none" stroke="#fff" stroke-width="2.5"/><path d="M60 84V72h26l4 12z" fill="#3D4A5C"/>',
        'Ana Salon' => '<rect width="280" height="110" fill="#E4CFB2"/><path d="M0 70h280v40H0z" fill="#C79E70"/><path d="M0 82h280M0 96h280M60 70v12M180 70v12M110 82v14M230 82v14" stroke="#A67C50"/><rect x="14" y="14" width="76" height="4" fill="#7A5233"/><g fill="#C66B49"><rect x="20" y="4" width="8" height="10"/><rect x="46" y="2" width="9" height="12"/></g><g fill="#3E7B56"><rect x="32" y="5" width="10" height="9"/><rect x="60" y="4" width="10" height="10"/></g>' . $lamp . '<ellipse cx="140" cy="72" rx="52" ry="10" fill="#8A5C37"/><ellipse cx="140" cy="70" rx="52" ry="10" fill="#B98652"/><path d="M137 80h6v24h-6zM122 104h36v3h-36z" fill="#4A3A32"/><path d="M130 58h14v5a5 5 0 0 1-5 5h-4a5 5 0 0 1-5-5z" fill="#fff"/><path d="M60 62q0-12 12-12h4v44h-5V78H66v22h-5zM220 62q0-12-12-12h-4v44h5V78h5v22h5z" fill="#5C4030"/>',
        'Kadife Localar' => '<rect width="280" height="110" fill="#3B2C27"/><path d="M0 0h280v30H0z" fill="#4A3832"/><path d="M30 34q0-12 12-12h196q12 0 12 12v66H30z" fill="#2F5A44"/><path d="M58 24v44M86 24v44M114 24v44M142 24v44M170 24v44M198 24v44M226 24v44" stroke="#24483A" stroke-width="2"/><g fill="#D89A4E"><circle cx="72" cy="44" r="2"/><circle cx="100" cy="44" r="2"/><circle cx="128" cy="44" r="2"/><circle cx="156" cy="44" r="2"/><circle cx="184" cy="44" r="2"/><circle cx="212" cy="44" r="2"/></g><rect x="24" y="66" width="232" height="26" rx="8" fill="#3C6E54"/>' . $lamp . '<rect x="78" y="76" width="124" height="9" rx="3" fill="#B98652"/><path d="M134 85h12v25h-12z" fill="#1E1613"/><path d="M108 64h14v7a5 5 0 0 1-5 5h-4a5 5 0 0 1-5-5z" fill="#fff"/><path d="M154 64h14v7a5 5 0 0 1-5 5h-4a5 5 0 0 1-5-5z" fill="#E9B79F"/>',
        'Kış Bahçesi & Teras' => '<rect width="280" height="110" fill="#DCE6D2"/><circle cx="226" cy="30" r="14" fill="#F6D68C"/><path d="M0 46q30-24 62-8t60-8 66 6 92-6v50H0z" fill="#8DB08F"/><path d="M0 58q40-18 78-4t84-6 118 4v30H0z" fill="#5E8A68"/><path d="M0 22 140 2l140 20M0 42 140 22l140 20M46 15v67M93 8v74M140 2v80M187 8v74M234 15v67" fill="none" stroke="#F7F3EC" stroke-width="2.500" opacity=".85"/><path d="M0 80h280v30H0z" fill="#C6BFAF"/><path d="M0 92h280M40 80v12M120 80v12M206 80v12M80 92v18M160 92v18M244 92v18" stroke="#A59E8E" stroke-width="1.5"/><ellipse cx="146" cy="74" rx="44" ry="8" fill="#F7F3EC"/><path d="M143 80h6v22h-6z" fill="#5C524B"/><path d="M138 60h14v6a5 5 0 0 1-5 5h-4a5 5 0 0 1-5-5z" fill="#C66B49"/><path d="M32 84h26l-4 20H36z" fill="#C66B49"/><path d="M45 84q-24-14-16-32 14 6 16 32zM45 84q-2-26 12-38 10 18-12 38z" fill="#3F6B4C"/>',
    ];
    return '<svg class="zone-scene" viewBox="0 0 280 110" preserveAspectRatio="xMidYMid slice" aria-hidden="true">' . ($art[$zone] ?? $art['Ana Salon']) . '</svg>';
}
