{{--
    Cut-paper collage for The Merry Gazette.
    Flat shapes, offset paper shadows and a limited palette: no photographic trees,
    no lanterns, no night sky. A few pieces are keyboard-focusable surprises.
--}}
<svg
    class="collage__svg"
    viewBox="0 0 720 640"
    role="group"
    aria-labelledby="collage-title collage-desc"
    xmlns="http://www.w3.org/2000/svg"
>
    <title id="collage-title">A cut-paper Christmas still life</title>
    <desc id="collage-desc">
        A forest-green paper cutout holds a layered evergreen tree, a burgundy bauble, a golden bell,
        a pink present and a little red parcel under falling snow and stars. Several pieces can be
        tapped or pressed with Enter for a tiny celebration.
    </desc>

    <defs>
        <clipPath id="collage-blob-clip">
            <path d="M368 30C470 24 566 72 612 154C656 232 666 326 636 406C606 486 536 564 444 594C356 622 252 606 174 550C100 496 64 406 68 312C72 214 124 122 210 72C258 44 312 34 368 30Z"/>
        </clipPath>

        <pattern id="collage-dots" width="26" height="26" patternUnits="userSpaceOnUse">
            <circle cx="5" cy="5" r="1.7" fill="#F8F1E7"/>
        </pattern>

        <pattern id="collage-gift-dots" width="16" height="16" patternUnits="userSpaceOnUse">
            <circle cx="4" cy="4" r="1.25" fill="#762F3B"/>
        </pattern>

        <path id="collage-sparkle" d="M0-18C2-6 6-2 18 0C6 2 2 6 0 18C-2 6-6 2-18 0C-6-2-2-6 0-18Z"/>

        <g id="collage-flake">
            <g fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round">
                <path d="M0-17V17M-14.7-8.5L14.7 8.5M-14.7 8.5L14.7-8.5"/>
                <path d="M0-17L-4-12M0-17L4-12M0 17L-4 12M0 17L4 12M-14.7-8.5L-8.2-9.8M-14.7-8.5L-13.4-2M14.7 8.5L8.2 9.8M14.7 8.5L13.4 2M-14.7 8.5L-8.2 9.8M-14.7 8.5L-10.2 12.2M14.7-8.5L8.2-9.8M14.7-8.5L10.2-12.2"/>
            </g>
        </g>
    </defs>

    {{-- 1. Paper backdrop: forest blob, dotted texture, gold halo, snowbank --}}
    <g class="collage__layer" data-depth="0.3" style="--depth: 0.3">
        <path transform="translate(13 19)" d="M368 30C470 24 566 72 612 154C656 232 666 326 636 406C606 486 536 564 444 594C356 622 252 606 174 550C100 496 64 406 68 312C72 214 124 122 210 72C258 44 312 34 368 30Z" fill="#292725" opacity="0.11"/>
        <path d="M368 30C470 24 566 72 612 154C656 232 666 326 636 406C606 486 536 564 444 594C356 622 252 606 174 550C100 496 64 406 68 312C72 214 124 122 210 72C258 44 312 34 368 30Z" fill="#28513D"/>

        <g clip-path="url(#collage-blob-clip)">
            <rect x="40" y="10" width="660" height="620" fill="url(#collage-dots)" opacity="0.22"/>

            {{-- Warm gold sun-disc behind the tree --}}
            <circle cx="404" cy="298" r="176" fill="#D8AF68"/>
            <circle cx="404" cy="298" r="196" fill="none" stroke="#D8AF68" stroke-width="2.5" stroke-dasharray="2 13" stroke-linecap="round" opacity="0.55"/>

            {{-- Cream paper snowbank --}}
            <path d="M60 544C128 512 198 506 268 532C328 554 372 550 420 540C484 526 538 524 590 540C620 548 646 548 676 528V640H60Z" fill="#EFE2D0"/>
            <path d="M60 558C128 528 198 520 268 546C328 568 372 564 420 554C484 540 538 538 590 554C620 562 646 562 676 542V640H60Z" fill="#F8F1E7"/>

            {{-- A curling ribbon peeking out at the lower right --}}
            <path d="M590 594C618 574 646 580 656 550C662 532 678 530 692 538" fill="none" stroke="#C65B54" stroke-width="11" stroke-linecap="round"/>
            <path d="M596 592C622 576 646 580 654 558" fill="none" stroke="#EBD1CB" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="3 9"/>

            {{-- Tiny printed dots in the grass --}}
            <g fill="#F8F1E7" opacity="0.5">
                <circle cx="108" cy="480" r="4"/>
                <circle cx="132" cy="520" r="2.5"/>
                <circle cx="318" cy="118" r="4"/>
                <circle cx="118" cy="170" r="2.5"/>
                <circle cx="630" cy="372" r="3.5"/>
                <circle cx="624" cy="438" r="2.5"/>
            </g>
        </g>
    </g>

    {{-- 2. Burgundy bauble, hanging at the upper left --}}
    <g class="collage__layer" data-depth="1.05" style="--depth: 1.05">
        <g class="collage__float collage__float--slow">
            <g class="deco" data-deco="bauble" tabindex="0" role="button" aria-label="Bounce the burgundy bauble">
                <circle class="deco__halo" cx="180" cy="198" r="86" fill="none" stroke="#D8AF68" stroke-width="2.5" stroke-dasharray="3 9" stroke-linecap="round"/>
                <g class="deco__body">
                    <path d="M180 36C188 62 174 92 180 114" fill="none" stroke="#292725" stroke-width="2.6" stroke-linecap="round"/>
                    <circle cx="180" cy="114" r="7" fill="none" stroke="#292725" stroke-width="2.6"/>
                    <rect x="165" y="122" width="30" height="17" rx="4.5" fill="#D8AF68" stroke="#292725" stroke-width="1.8"/>
                    <circle cx="186" cy="211" r="62" fill="#292725" opacity="0.17"/>
                    <circle cx="180" cy="202" r="62" fill="#762F3B"/>
                    <path d="M132 226C156 252 204 252 228 226" fill="none" stroke="#D8AF68" stroke-width="5" stroke-linecap="round" opacity="0.95"/>
                    <path d="M141 182C148 162 164 151 178 149" fill="none" stroke="#EBD1CB" stroke-width="7" stroke-linecap="round" opacity="0.8"/>
                    <use href="#collage-sparkle" transform="translate(205 190) scale(0.8)" fill="#F8F1E7"/>
                    <circle cx="152" cy="213" r="4" fill="#F8F1E7" opacity="0.55"/>
                </g>
            </g>
        </g>
    </g>

    {{-- 3. Layered cut-paper evergreen --}}
    <g class="collage__layer" data-depth="0.45" style="--depth: 0.45">
        <g class="deco" data-deco="tree" tabindex="0" role="button" aria-label="Give the paper Christmas tree a little sway">
            <ellipse class="deco__halo" cx="402" cy="328" rx="168" ry="262" fill="none" stroke="#F8F1E7" stroke-width="2.5" stroke-dasharray="4 11" stroke-linecap="round"/>
            <g class="deco__body">
                {{-- Trunk --}}
                <path d="M380 486H424L428 550Q402 560 376 550Z" fill="#762F3B" stroke="#F8F1E7" stroke-width="10" stroke-linejoin="round" paint-order="stroke"/>

                {{-- Three paper tiers, bottom to top --}}
                <path d="M402 298Q330 392 256 486Q402 520 548 486Q474 392 402 298Z" fill="#1E3F30" stroke="#F8F1E7" stroke-width="14" stroke-linejoin="round" paint-order="stroke"/>
                <path d="M402 206Q348 288 292 374Q402 402 512 374Q456 288 402 206Z" fill="#1E3F30" stroke="#F8F1E7" stroke-width="14" stroke-linejoin="round" paint-order="stroke"/>
                <path d="M402 94Q362 172 324 258Q402 282 480 258Q442 172 402 94Z" fill="#1E3F30" stroke="#F8F1E7" stroke-width="14" stroke-linejoin="round" paint-order="stroke"/>

                {{-- Gold garlands --}}
                <g fill="none" stroke="#D8AF68" stroke-width="4" stroke-linecap="round">
                    <path d="M350 236Q376 250 402 236T454 236"/>
                    <path d="M318 350Q348 366 378 350T438 350T498 350"/>
                    <path d="M286 456Q324 474 362 456T438 456T516 456"/>
                </g>

                {{-- Baubles and paper confetti --}}
                <g>
                    <circle cx="377" cy="186" r="10" fill="#C65B54"/>
                    <circle cx="430" cy="222" r="8" fill="#D8AF68"/>
                    <circle cx="344" cy="324" r="11" fill="#D8AF68"/>
                    <circle cx="470" cy="336" r="10" fill="#C65B54"/>
                    <circle cx="402" cy="360" r="8.5" fill="#F8F1E7"/>
                    <circle cx="292" cy="428" r="11" fill="#F8F1E7"/>
                    <circle cx="498" cy="420" r="12" fill="#D8AF68"/>
                    <circle cx="354" cy="462" r="8.5" fill="#EBD1CB"/>
                    <circle cx="440" cy="470" r="8.5" fill="#C65B54"/>
                    <path d="M420 190l2.5 6 6 2.5-6 2.5-2.5 6-2.5-6-6-2.5 6-2.5z" fill="#F8F1E7"/>
                </g>
            </g>
        </g>
    </g>

    {{-- 4. Red star crowning the tree (interactive) --}}
    <g class="collage__layer" data-depth="0.62" style="--depth: 0.62">
        <g class="deco" data-deco="star" tabindex="0" role="button" aria-label="Twirl the red star on top of the tree">
            <circle class="deco__halo" cx="402" cy="58" r="40" fill="none" stroke="#F8F1E7" stroke-width="2.5" stroke-dasharray="3 8" stroke-linecap="round"/>
            <g class="deco__body">
                <use href="#collage-sparkle" transform="translate(402 58) scale(1.72)" fill="#C65B54" stroke="#F8F1E7" stroke-width="2.8" stroke-linejoin="round" paint-order="stroke"/>
                <circle cx="402" cy="58" r="5" fill="#F8F1E7"/>
            </g>
        </g>
    </g>

    {{-- 5. Pink present with gold bow and "for you" tag --}}
    <g class="collage__layer" data-depth="0.88" style="--depth: 0.88">
        <g class="collage__float collage__float--late">
            <g class="deco" data-deco="gift" tabindex="0" role="button" aria-label="Shake the pink present">
                <ellipse class="deco__halo" cx="232" cy="488" rx="112" ry="88" fill="none" stroke="#762F3B" stroke-width="2.5" stroke-dasharray="3 9" stroke-linecap="round"/>
                <g class="deco__body">
                    <rect x="176" y="468" width="132" height="96" rx="8" fill="#292725" opacity="0.16"/>
                    <rect x="168" y="458" width="132" height="96" rx="8" fill="#EBD1CB"/>
                    <rect x="168" y="458" width="132" height="96" rx="8" fill="url(#collage-gift-dots)" opacity="0.4"/>
                    <rect x="222" y="458" width="24" height="96" fill="#762F3B"/>
                    <rect x="164" y="473" width="140" height="6" fill="#762F3B" opacity="0.2"/>
                    <rect x="156" y="444" width="156" height="29" rx="7" fill="#F3DBD6"/>
                    <rect x="222" y="444" width="24" height="29" fill="#762F3B"/>
                    <path d="M234 444C214 404 182 404 184 428C186 446 214 448 234 444Z" fill="#D8AF68" stroke="#B98B43" stroke-width="2"/>
                    <path d="M234 444C254 404 286 404 284 428C282 446 254 448 234 444Z" fill="#D8AF68" stroke="#B98B43" stroke-width="2"/>
                    <path d="M226 438C214 420 200 418 198 428" fill="none" stroke="#B98B43" stroke-width="2.5" stroke-linecap="round"/>
                    <path d="M242 438C254 420 268 418 270 428" fill="none" stroke="#B98B43" stroke-width="2.5" stroke-linecap="round"/>
                    <circle cx="234" cy="444" r="9.5" fill="#B98B43"/>
                </g>
            </g>

            {{-- A hand-lettered gift tag --}}
            <g transform="translate(66 392) rotate(-8)">
                <rect x="3" y="4" width="88" height="38" rx="5" fill="#292725" opacity="0.16"/>
                <rect width="88" height="38" rx="5" fill="#FFF8EE" stroke="#292725" stroke-width="1.6"/>
                <circle cx="75" cy="19" r="4.5" fill="#F8F1E7" stroke="#292725" stroke-width="1.6"/>
                <text x="36" y="25" text-anchor="middle" fill="#762F3B" font-family="Fraunces, Georgia, serif" font-size="21" font-style="italic" font-weight="500">for you</text>
            </g>
            <path d="M145 405C158 396 180 400 194 418" fill="none" stroke="#292725" stroke-width="2" stroke-linecap="round"/>
        </g>
    </g>

    {{-- 6. Little red parcel at the foot of the tree --}}
    <g class="collage__layer" data-depth="0.78" style="--depth: 0.78">
        <g class="collage__float collage__float--slow">
            <g class="deco" data-deco="parcel" tabindex="0" role="button" aria-label="Wiggle the little red parcel">
                <ellipse class="deco__halo" cx="562" cy="520" rx="66" ry="52" fill="none" stroke="#762F3B" stroke-width="2.5" stroke-dasharray="3 9" stroke-linecap="round"/>
                <g class="deco__body">
                    <rect x="526" y="500" width="88" height="68" rx="7" fill="#292725" opacity="0.16"/>
                    <rect x="518" y="492" width="88" height="68" rx="7" fill="#C65B54"/>
                    <rect x="518" y="492" width="88" height="68" rx="7" fill="url(#collage-gift-dots)" opacity="0.28"/>
                    <rect x="552" y="492" width="18" height="68" fill="#F8F1E7"/>
                    <rect x="512" y="481" width="100" height="23" rx="6" fill="#D26A62"/>
                    <rect x="552" y="481" width="18" height="23" fill="#F8F1E7"/>
                    <path d="M561 482C544 460 528 466 536 479C541 487 553 485 561 482Z" fill="#D8AF68" stroke="#B98B43" stroke-width="1.8"/>
                    <path d="M561 482C578 460 594 466 586 479C581 487 569 485 561 482Z" fill="#D8AF68" stroke="#B98B43" stroke-width="1.8"/>
                    <circle cx="561" cy="482" r="6.5" fill="#B98B43"/>
                </g>
            </g>
        </g>
    </g>

    {{-- 7. Golden bell with a burgundy bow --}}
    <g class="collage__layer" data-depth="1.1" style="--depth: 1.1">
        <g class="collage__float collage__float--slow">
            <g class="deco" data-deco="bell" tabindex="0" role="button" aria-label="Ring the golden bell">
                <circle class="deco__halo" cx="604" cy="228" r="88" fill="none" stroke="#F8F1E7" stroke-width="2.5" stroke-dasharray="3 9" stroke-linecap="round"/>
                <g class="deco__body">
                    <path d="M608 74C600 108 611 134 604 162" fill="none" stroke="#292725" stroke-width="2.6" stroke-linecap="round"/>
                    <path d="M604 168C590 150 571 155 574 168C577 181 594 178 604 168Z" fill="#762F3B"/>
                    <path d="M604 168C618 150 637 155 634 168C631 181 614 178 604 168Z" fill="#762F3B"/>
                    <circle cx="604" cy="168" r="7" fill="#C65B54"/>

                    <path d="M604 176C588 176 578 192 578 217C578 238 566 251 552 261Q604 275 656 261C642 251 630 238 630 217C630 192 620 176 604 176Z" fill="#D8AF68"/>
                    <path d="M591 201C588 213 587 224 581 236" fill="none" stroke="#F5E3BD" stroke-width="6" stroke-linecap="round" opacity="0.85"/>
                    <rect x="544" y="252" width="120" height="22" rx="11" fill="#C99C52"/>
                    <path d="M560 263H606" fill="none" stroke="#EBD1CB" stroke-width="3" stroke-linecap="round" opacity="0.65"/>
                    <circle cx="604" cy="287" r="13" fill="#762F3B"/>
                    <circle cx="600" cy="283" r="3.2" fill="#EBD1CB" opacity="0.7"/>
                </g>
            </g>
        </g>
    </g>

    {{-- 8. Scattered stars, snowflakes and interactive sparkles --}}
    <g class="collage__layer" data-depth="1.35" style="--depth: 1.35">
        <g class="collage__twinkle">
            <use href="#collage-sparkle" transform="translate(72 84) scale(0.56) rotate(12)" fill="#C65B54"/>
        </g>
        <g class="collage__twinkle collage__twinkle--late">
            <use href="#collage-sparkle" transform="translate(330 42) scale(0.46) rotate(-8)" fill="#D8AF68"/>
        </g>
        <g class="collage__twinkle collage__twinkle--slower">
            <use href="#collage-sparkle" transform="translate(680 112) scale(0.48)" fill="#28513D"/>
        </g>
        <g class="collage__twinkle collage__twinkle--late">
            <use href="#collage-sparkle" transform="translate(42 476) scale(0.44)" fill="#D8AF68"/>
        </g>
        <g class="collage__twinkle">
            <use href="#collage-sparkle" transform="translate(696 352) scale(0.38)" fill="#762F3B"/>
        </g>

        <g class="collage__twinkle collage__twinkle--late">
            <g class="deco" data-deco="flake" tabindex="0" role="button" aria-label="Scatter the burgundy snowflake">
                <circle class="deco__halo" cx="102" cy="262" r="28" fill="none" stroke="#762F3B" stroke-width="2.2" stroke-dasharray="3 7" stroke-linecap="round"/>
                <g class="deco__body">
                    <use href="#collage-flake" transform="translate(102 262) scale(0.92)" style="color: #762F3B"/>
                </g>
            </g>
        </g>
        <g class="collage__twinkle collage__twinkle--slower">
            <g class="deco" data-deco="flake" tabindex="0" role="button" aria-label="Scatter the holly snowflake">
                <circle class="deco__halo" cx="608" cy="72" r="26" fill="none" stroke="#C65B54" stroke-width="2.2" stroke-dasharray="3 7" stroke-linecap="round"/>
                <g class="deco__body">
                    <use href="#collage-flake" transform="translate(608 72) scale(0.82)" style="color: #C65B54"/>
                </g>
            </g>
        </g>
        <g class="collage__twinkle">
            <g class="deco" data-deco="flake" tabindex="0" role="button" aria-label="Scatter the forest snowflake">
                <circle class="deco__halo" cx="686" cy="250" r="24" fill="none" stroke="#28513D" stroke-width="2.2" stroke-dasharray="3 7" stroke-linecap="round"/>
                <g class="deco__body">
                    <use href="#collage-flake" transform="translate(686 250) scale(0.72)" style="color: #28513D"/>
                </g>
            </g>
        </g>
        <g class="collage__twinkle collage__twinkle--late">
            <g class="deco" data-deco="flake" tabindex="0" role="button" aria-label="Scatter the lower burgundy snowflake">
                <circle class="deco__halo" cx="110" cy="596" r="24" fill="none" stroke="#762F3B" stroke-width="2.2" stroke-dasharray="3 7" stroke-linecap="round"/>
                <g class="deco__body">
                    <use href="#collage-flake" transform="translate(110 596) scale(0.76)" style="color: #762F3B"/>
                </g>
            </g>
        </g>
        <g class="collage__twinkle collage__twinkle--slower">
            <g class="deco" data-deco="flake" tabindex="0" role="button" aria-label="Scatter the lower forest snowflake">
                <circle class="deco__halo" cx="330" cy="598" r="22" fill="none" stroke="#28513D" stroke-width="2.2" stroke-dasharray="3 7" stroke-linecap="round"/>
                <g class="deco__body">
                    <use href="#collage-flake" transform="translate(330 598) scale(0.66)" style="color: #28513D"/>
                </g>
            </g>
        </g>

        {{-- Interactive sparkle resting in the greenery --}}
        <g class="collage__float collage__float--late">
            <g class="deco" data-deco="star" tabindex="0" role="button" aria-label="Twirl the golden star in the greenery">
                <circle class="deco__halo" cx="118" cy="358" r="34" fill="none" stroke="#F8F1E7" stroke-width="2.5" stroke-dasharray="3 8" stroke-linecap="round"/>
                <g class="deco__body">
                    <use href="#collage-sparkle" transform="translate(118 358) scale(1.05) rotate(10)" fill="#D8AF68" stroke="#F8F1E7" stroke-width="3" stroke-linejoin="round" paint-order="stroke"/>
                    <circle cx="118" cy="358" r="3.2" fill="#F8F1E7"/>
                </g>
            </g>
        </g>

        {{-- Interactive sparkle floating beside the parcel --}}
        <g class="collage__float collage__float--slow">
            <g class="deco" data-deco="star" tabindex="0" role="button" aria-label="Twirl the little golden star beside the parcel">
                <circle class="deco__halo" cx="654" cy="414" r="30" fill="none" stroke="#762F3B" stroke-width="2.5" stroke-dasharray="3 8" stroke-linecap="round"/>
                <g class="deco__body">
                    <use href="#collage-sparkle" transform="translate(654 414) scale(0.9)" fill="#D8AF68" stroke="#292725" stroke-width="2" stroke-linejoin="round" paint-order="stroke"/>
                    <circle cx="654" cy="414" r="2.8" fill="#292725"/>
                </g>
            </g>
        </g>
    </g>
</svg>
